<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\MeasurementSummaryResource;

/**
 * Grouped history resource for unique subjects in Riwayat view.
 * Per approved implementation plan.
 */
class HistoryGroupedResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'card_token' => $this->getSecureCardToken(),
            'name' => $this->name,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'is_deleted' => (bool) $this->trashed(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'restore_available' => (bool) $this->trashed(),
            'measurement_count' => $this->measurements_count ?? 0,

            // Latest measurement formatted as a summary (null-safe for subjects with 0 measurements)
            'latest_measurement' => $this->whenLoaded('latestMeasurement', function () {
                return $this->latestMeasurement
                    ? new MeasurementSummaryResource($this->latestMeasurement)
                    : null;
            }),
        ];
    }
}
