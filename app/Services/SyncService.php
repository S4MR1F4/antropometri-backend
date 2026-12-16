<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Measurement;
use App\Models\Subject;
use App\Models\SyncLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * SyncService - Handles offline sync with ownership verification and conflict resolution.
 */
class SyncService
{
    public function __construct(
        protected MeasurementService $measurementService,
        protected NotificationService $notificationService
    ) {
    }

    /**
     * Process a batch of offline measurements.
     *
     * @param array $records Array of measurement data with local_id, created_at_local, hash
     * @return array Sync results with synced, skipped, and conflicts
     */
    public function processBatch(array $records): array
    {
        $batchId = 'sync_' . Str::random(12);
        $user = auth()->user();
        $userId = $user?->id;

        $syncLog = SyncLog::create([
            'user_id' => $userId,
            'batch_id' => $batchId,
            'total_records' => count($records),
            'status' => 'processing',
        ]);

        $synced = 0;
        $skipped = 0;
        $conflicts = [];
        $savedMeasurements = [];

        DB::beginTransaction();

        try {
            foreach ($records as $record) {
                $result = $this->processRecord($record);

                switch ($result['status']) {
                    case 'synced':
                        $synced++;
                        if (isset($result['measurement'])) {
                            $savedMeasurements[] = $result['measurement'];
                        }
                        break;
                    case 'skipped':
                        $skipped++;
                        break;
                    case 'conflict':
                        ActivityLog::log(
                            'sync_record_conflict',
                            'SyncLog',
                            $syncLog->id,
                            [
                                'local_id' => $record['local_id'] ?? null,
                                'subject_id' => $record['subject_id'] ?? null,
                                'measurement_date' => $record['measurement_date'] ?? null,
                                'reason' => $result['reason'],
                            ]
                        );
                        $conflicts[] = [
                            'local_id' => $record['local_id'] ?? null,
                            'reason' => $result['reason'],
                        ];
                        break;
                }
            }

            DB::commit();

            ActivityLog::log(
                'sync_batch',
                'SyncLog',
                $syncLog->id,
                [
                    'batch_id' => $batchId,
                    'total' => count($records),
                    'synced' => $synced,
                    'skipped' => $skipped,
                    'conflicts' => count($conflicts),
                ]
            );

            // Send ONE consolidated batch notification summary (with clinical escalation if needed)
            if (count($savedMeasurements) > 0) {
                $this->notificationService->summarizeBatch($savedMeasurements, $user);
            }

            $syncLog->complete($synced, $skipped, $conflicts);
        } catch (\Throwable $e) {
            DB::rollBack();
            $syncLog->fail($e->getMessage());

            ActivityLog::log('sync_failed', 'SyncLog', $syncLog->id, ['error' => $e->getMessage()]);

            throw $e;
        }

        return [
            'batch_id' => $batchId,
            'total' => count($records),
            'synced' => $synced,
            'skipped' => $skipped,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * Process a single record with ownership check and conflict resolution.
     */
    protected function processRecord(array $record): array
    {
        if (!isset($record['subject_id'], $record['hash'], $record['measurement_date'])) {
            return [
                'status' => 'conflict',
                'reason' => 'Data tidak lengkap: subject_id, hash, atau measurement_date kosong',
            ];
        }

        // Enforce BelongsToUser scope so petugas cannot sync measurements into another user's subject
        $subject = Subject::find($record['subject_id']);
        if (!$subject) {
            return [
                'status' => 'conflict',
                'reason' => 'Subjek pasien tidak ditemukan atau tidak memiliki izin akses.',
            ];
        }

        $createdAtLocal = (string) ($record['created_at_local'] ?? now()->toIso8601String());

        // Find existing measurement by subject + date + physical values
        $existing = Measurement::where('subject_id', $subject->id)
            ->whereDate('measurement_date', $record['measurement_date'])
            ->where('weight', $record['weight'] ?? null)
            ->where('height', $record['height'] ?? null)
            ->first();

        if (!$existing) {
            $measurement = $this->measurementService->createFromSyncData($record);
            return ['status' => 'synced', 'measurement' => $measurement];
        }

        return $this->resolveConflict($existing, $record, $createdAtLocal);
    }

    /**
     * Resolve conflict between existing and incoming measurement.
     *
     * Rules:
     * - Same result OR incoming has no pre-calculated status -> idempotent skip / keep earliest timestamp
     * - Different explicit result -> flag conflict without auto-deleting local data
     */
    protected function resolveConflict(Measurement $existing, array $incoming, string $createdAtLocal): array
    {
        $existingResult = strtolower(trim($this->extractResult($existing)));
        $incomingResult = strtolower(trim($this->extractResultFromData($incoming)));

        // If incoming does not supply pre-calculated status, treat identical physical values as idempotent
        if ($incomingResult === '' || $existingResult === $incomingResult) {
            try {
                $localTime = Carbon::parse($createdAtLocal);
                if ($existing->created_at && $localTime->lt($existing->created_at)) {
                    $existing->forceFill(['created_at' => $localTime])->save();

                    ActivityLog::log(
                        'sync_update',
                        'Measurement',
                        $existing->id,
                        ['reason' => 'Keeping earlier timestamp from sync']
                    );

                    return ['status' => 'synced', 'measurement' => $existing];
                }
            } catch (\Throwable) {
                // Ignore invalid timestamp format and safely skip duplicate
            }

            return ['status' => 'skipped'];
        }

        ActivityLog::log(
            'sync_conflict',
            'Measurement',
            $existing->id,
            [
                'existing_result' => $existingResult,
                'incoming_result' => $incomingResult,
                'local_id' => $incoming['local_id'] ?? null,
            ]
        );

        return [
            'status' => 'conflict',
            'reason' => 'Hasil berbeda dengan data server. Data lokal tidak dihapus otomatis dan perlu direview.',
        ];
    }

    protected function normalizeHash(string $hash): string
    {
        return strtoupper(trim($hash));
    }

    protected function extractResult(Measurement $measurement): string
    {
        return match ($measurement->category) {
            'balita' => $measurement->status_bbtb ?? $measurement->status_bbu ?? '',
            'remaja' => $measurement->status_imtu ?? '',
            'dewasa' => $measurement->status_bmi ?? '',
            'bumil' => $measurement->status_lila ?? $measurement->status_kek ?? '',
            default => '',
        };
    }

    protected function extractResultFromData(array $data): string
    {
        return match ($data['category'] ?? '') {
            'balita' => $data['status_bbtb'] ?? $data['status_bbu'] ?? '',
            'remaja' => $data['status_imtu'] ?? '',
            'dewasa' => $data['status_bmi'] ?? '',
            'bumil' => $data['status_lila'] ?? $data['status_kek'] ?? '',
            default => '',
        };
    }
}
