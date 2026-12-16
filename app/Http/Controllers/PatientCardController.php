<?php

namespace App\Http\Controllers;

use App\Models\Measurement;
use App\Models\Subject;
use App\Support\MobileLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PatientCardController extends Controller
{
    /**
     * Display public patient health card with full history and QR verification.
     * Enforces unguessable cryptographic card_token for public access, preventing
     * integer enumeration and brute-force attacks.
     */
    public function show(Request $request, int|string $subject): View
    {
        $subjectModel = Subject::withTrashed()
            ->with([
                'measurements' => function ($query) {
                    $query->with('user')
                        ->orderBy('measurement_date', 'desc')
                        ->orderBy('created_at', 'desc');
                },
                'user',
            ])
            ->where('card_token', (string) $subject)
            ->first();

        // Fallback for numeric IDs: ONLY allow if authenticated user or signed URL
        if (!$subjectModel && is_numeric($subject)) {
            if ($request->user() || $request->hasValidSignature()) {
                $subjectModel = Subject::withTrashed()
                    ->with([
                        'measurements' => function ($query) {
                            $query->with('user')
                                ->orderBy('measurement_date', 'desc')
                                ->orderBy('created_at', 'desc');
                        },
                        'user',
                    ])
                    ->find($subject);
            }
        }

        if (!$subjectModel) {
            abort(404, 'Kartu Pasien Tidak Ditemukan. Pastikan tautan valid atau pindai ulang kode QR kartu pasien.');
        }

        $measurements = $subjectModel->measurements;
        $latest = $measurements->first();
        $previous = $measurements->count() > 1 ? $measurements->get(1) : null;

        $dob = $subjectModel->date_of_birth;
        $currentAgeMonths = $dob ? (int) $dob->diffInMonths(now()) : 0;
        $currentAgeYears = $dob ? (int) $dob->diffInYears(now()) : 0;

        $secureToken = $subjectModel->getSecureCardToken();
        $cardUrl = route('patient.card', ['subject' => $secureToken]);
        $appUrl = MobileLink::schemeUrl('/card/patient/' . $secureToken);
        $playStoreUrl = config('app.mobile_play_store_url', 'https://play.google.com/store/apps/details?id=com.samrifa.antropometri');

        $categoryRaw = strtolower((string) ($latest?->category ?? ''));
        if ($latest?->is_pregnant || $categoryRaw === 'bumil') {
            $categoryLabel = 'Ibu Hamil';
        } elseif ($categoryRaw === 'balita' || $currentAgeMonths <= 60) {
            $categoryLabel = 'Balita';
        } elseif ($categoryRaw === 'remaja' || $currentAgeMonths <= 216) {
            $categoryLabel = 'Remaja';
        } else {
            $categoryLabel = 'Dewasa';
        }

        return view('patient-card', [
            'subject' => $subjectModel,
            'measurements' => $measurements,
            'latest' => $latest,
            'previous' => $previous,
            'currentAgeMonths' => $currentAgeMonths,
            'currentAgeYears' => $currentAgeYears,
            'categoryLabel' => $categoryLabel,
            'cardUrl' => $cardUrl,
            'appUrl' => $appUrl,
            'playStoreUrl' => $playStoreUrl,
        ]);
    }

    /**
     * Display card directly from a measurement reference, redirecting to the secure token URL.
     */
    public function showMeasurement(Request $request, int|string $measurement): RedirectResponse
    {
        if (!$request->user() && !$request->hasValidSignature()) {
            abort(404, 'Data Pemeriksaan Tidak Ditemukan.');
        }

        $measurementModel = Measurement::withTrashed()
            ->with(['subject' => fn ($q) => $q->withoutGlobalScope('user')->withTrashed()])
            ->find($measurement);

        if (!$measurementModel || !$measurementModel->subject) {
            abort(404, 'Data Pemeriksaan Tidak Ditemukan.');
        }

        $secureToken = $measurementModel->subject->getSecureCardToken();

        return redirect()->route('patient.card', ['subject' => $secureToken]);
    }
}
