<!DOCTYPE html>
<html lang="id">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laporan Ringkasan Antropometri</title>
    <style>
        body {
            font-family: 'DejaVu Sans', 'Helvetica', sans-serif;
            color: #1E293B;
            line-height: 1.45;
            font-size: 11px;
            margin: 0;
        }

        .header {
            border-bottom: 2px solid #1B4332;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .eyebrow {
            font-size: 9px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #246B4A;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .title {
            font-size: 20px;
            font-weight: bold;
            color: #0F172A;
            margin: 0 0 3px 0;
        }

        .subtitle {
            font-size: 11px;
            color: #475569;
            margin: 0;
        }

        .meta-bar {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            padding: 10px 12px;
            margin-bottom: 18px;
        }

        .meta-bar table {
            margin: 0;
            border: none;
        }

        .meta-bar td {
            border: none;
            padding: 2px 6px 2px 0;
            font-size: 10.5px;
        }

        .section-title {
            font-size: 13px;
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 8px;
            color: #1B4332;
            border-left: 3px solid #246B4A;
            padding-left: 8px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        th,
        td {
            border: 1px solid #E2E8F0;
            padding: 7px 9px;
            text-align: left;
        }

        th {
            background-color: #F1F5F9;
            color: #334155;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 9px;
            color: #64748B;
            border-top: 1px solid #E2E8F0;
            padding-top: 6px;
        }

        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: bold;
            color: #FFFFFF;
            background-color: #1B4332;
        }
    </style>
</head>

<body>
    @php
        $isPetugasScope = !empty($filters['user_id']);
        $scopeLabel = $isPetugasScope
            ? 'Petugas: ' . ($filters['scope_user_name'] ?? 'Akun Aktif')
            : 'Seluruh Tim (Admin)';
        $categoryLabel = !empty($filters['category'])
            ? ($filters['category'] === 'bumil' ? 'Ibu Hamil' : ucfirst($filters['category']))
            : 'Semua Kategori';
    @endphp

    <div class="header">
        <div class="eyebrow">Antropometri — Laporan Ringkasan Klinis</div>
        <div class="title">Laporan Ringkasan Status Gizi</div>
        <div class="subtitle">Referensi WHO Child Growth Standards 2006 &amp; Permenkes RI No. 2 Tahun 2020</div>
    </div>

    <div class="meta-bar">
        <table>
            <tr>
                <td style="width: 50%;"><strong>{{ $period }}</strong></td>
                <td style="width: 50%;"><strong>Cakupan:</strong> {{ $scopeLabel }}</td>
            </tr>
            <tr>
                <td><strong>Kategori:</strong> {{ $categoryLabel }}</td>
                <td><strong>Dicetak pada:</strong> {{ $date }}</td>
            </tr>
        </table>
    </div>

    <div class="section-title">Ringkasan Umum</div>
    <table>
        <tr>
            <th>Parameter</th>
            <th style="width: 120px; text-align: right;">Total</th>
        </tr>
        @if(!$isPetugasScope)
            <tr>
                <td>Total Pengguna (Petugas)</td>
                <td style="text-align: right; font-weight: bold;">{{ $stats['total_users'] }}</td>
            </tr>
        @endif
        <tr>
            <td>Total Pasien Terdaftar</td>
            <td style="text-align: right; font-weight: bold;">{{ $stats['total_subjects'] }}</td>
        </tr>
        <tr>
            <td>Total Pemeriksaan (Sesuai Filter)</td>
            <td style="text-align: right; font-weight: bold;">{{ $stats['total_measurements'] }}</td>
        </tr>
        <tr>
            <td>Pemeriksaan Hari Ini</td>
            <td style="text-align: right; font-weight: bold;">{{ $stats['measurements_today'] }}</td>
        </tr>
    </table>

    <!-- 1. DISTRIBUTION BY GENDER -->
    @if(count($byGender) > 0)
    <div class="section-title">Distribusi Jenis Kelamin</div>
    @php
        $maxGender = max(1, ...array_values($byGender->toArray()));
    @endphp
    <table style="border: none; margin-bottom: 16px;">
        @foreach($byGender as $key => $val)
            @php
                $percent = max(8, ($val / $maxGender) * 100);
                $label = $key === 'L' ? 'Laki-Laki' : ($key === 'P' ? 'Perempuan' : 'Lainnya');
                $color = $key === 'L' ? '#1D4ED8' : '#BE185D';
            @endphp
            <tr style="border: none;">
                <td style="width: 130px; border: none; padding: 4px 6px; font-weight: bold;">{{ $label }}</td>
                <td style="border: none; padding: 4px 6px;">
                    <div style="background-color: #E2E8F0; width: 100%; height: 18px; border-radius: 3px;">
                        <div style="background-color: {{ $color }}; width: {{ $percent }}%; height: 100%; border-radius: 3px; color: #FFFFFF; text-align: right; padding-right: 6px; font-size: 10px; line-height: 18px; font-weight: bold;">
                            {{ $val }}
                        </div>
                    </div>
                </td>
            </tr>
        @endforeach
    </table>
    @endif

    <!-- 2. DISTRIBUTION BY CATEGORY -->
    @if(!empty($stats['by_category']))
    <div class="section-title">Distribusi Kategori Usia</div>
    <table>
        <thead>
            <tr>
                <th>Kategori</th>
                <th style="width: 140px; text-align: right;">Jumlah Pengukuran</th>
            </tr>
        </thead>
        <tbody>
            @foreach($stats['by_category'] as $category => $count)
                <tr>
                    <td>{{ $category === 'bumil' ? 'Ibu Hamil' : ucfirst($category) }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ $count }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <!-- 3. MONTHLY TREND -->
    @if(count($monthlyTrend) > 0)
    <div class="section-title">Tren Pemeriksaan Bulanan</div>
    <table style="font-size: 10.5px;">
        <thead>
            <tr>
                <th style="width: 130px;">Bulan</th>
                <th style="width: 60px; text-align: center;">Jumlah</th>
                <th>Grafik</th>
            </tr>
        </thead>
        <tbody>
            @php
                $maxTrend = max(1, ...array_values($monthlyTrend->toArray()));
            @endphp
            @foreach($monthlyTrend as $month => $count)
                @php
                    $percent = ($count / $maxTrend) * 100;
                    $monthName = \Carbon\Carbon::createFromFormat('!Y-m', $month)->locale('id')->translatedFormat('F Y');
                @endphp
                <tr>
                    <td>{{ $monthName }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $count }}</td>
                    <td>
                        <div style="background-color: #246B4A; width: {{ $percent }}%; height: 11px; border-radius: 2px;"></div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <!-- 4. DETAILED NUTRITIONAL STATUS -->
    <div style="page-break-before: always;"></div>
    <div class="section-title">Rekapitulasi Status Gizi &amp; Pertumbuhan</div>
    @php
        $maxVal = max(1, ...array_values($statusCounts));
        $colors = [
            'Sangat Kurus / Gizi Buruk' => '#B91C1C',
            'Kurus / Gizi Kurang' => '#D97706',
            'Normal / Gizi Baik' => '#15803D',
            'Gemuk / Gizi Lebih' => '#CA8A04',
            'Obesitas' => '#991B1B',
            'Sangat Pendek' => '#DC2626',
            'Pendek' => '#EA580C',
            'Tinggi' => '#1D4ED8',
            'Risiko KEK (Bumil)' => '#BE123C',
        ];
    @endphp
    <table style="border: none; margin-bottom: 18px;">
        @foreach($statusCounts as $key => $val)
            @php
                $percent = max(2, ($val / $maxVal) * 100);
            @endphp
            <tr style="border: none;">
                <td style="width: 170px; border: none; padding: 4px 6px; font-size: 10.5px;">{{ $key }}</td>
                <td style="border: none; padding: 4px 6px;">
                    <div style="background-color: #E2E8F0; width: 100%; height: 18px; border-radius: 3px;">
                        <div style="background-color: {{ $colors[$key] ?? '#475569' }}; width: {{ $percent }}%; height: 100%; border-radius: 3px; line-height: 18px; text-align: right; padding-right: 5px; color: #FFFFFF; font-size: 9.5px; font-weight: bold;">
                            {{ $val > 0 ? $val : '' }}
                        </div>
                    </div>
                </td>
                <td style="width: 36px; border: none; padding: 4px 6px; text-align: right; font-weight: bold;">{{ $val }}</td>
            </tr>
        @endforeach
    </table>

    @if(isset($measurements) && count($measurements) > 0)
        <div style="page-break-before: always;"></div>
        <div class="section-title">Daftar Pemeriksaan Detail ({{ count($measurements) }} Data)</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 32%;">Informasi Pasien</th>
                    <th style="width: 24%;">Pemeriksa &amp; Waktu</th>
                    <th style="width: 44%;">Hasil Pengukuran</th>
                </tr>
            </thead>
            <tbody>
                @foreach($measurements as $m)
                    <tr>
                        <td style="vertical-align: top;">
                            <div style="font-weight: bold; font-size: 11px; margin-bottom: 3px;">{{ $m->subject?->name ?? '-' }}</div>
                            <div style="font-size: 9.5px; color: #475569;">
                                JK: {{ ($m->subject?->gender ?? '') === 'L' ? 'Laki-laki' : 'Perempuan' }}<br>
                                Umur: {{ floor(($m->age_in_months ?? 0) / 12) }} Thn {{ ($m->age_in_months ?? 0) % 12 }} Bln
                            </div>
                            <div style="margin-top: 5px;">
                                <span class="badge">{{ ($m->is_pregnant || $m->category === 'bumil') ? 'Ibu Hamil' : ucfirst($m->category ?? '-') }}</span>
                            </div>
                        </td>
                        <td style="vertical-align: top; font-size: 9.5px;">
                            <strong>Petugas:</strong><br>
                            {{ $m->user?->name ?? 'Sistem' }}<br><br>
                            <strong>Tgl Ukur:</strong><br>
                            {{ $m->measurement_date ? \Carbon\Carbon::parse($m->measurement_date)->format('d-m-Y') : '-' }}
                        </td>
                        <td style="vertical-align: top;">
                            <div style="font-size: 10px;">
                                <strong>BB:</strong> {{ $m->weight ?? '-' }} kg | <strong>TB:</strong> {{ $m->height ?? '-' }} cm
                                @if($m->bmi) | <strong>IMT:</strong> {{ $m->bmi }} @endif
                                @if($m->head_circumference) | <strong>LK:</strong> {{ $m->head_circumference }} cm @endif
                                @if($m->arm_circumference) | <strong>LILA:</strong> {{ $m->arm_circumference }} cm @endif
                                @if($m->waist_circumference) | <strong>LP:</strong> {{ $m->waist_circumference }} cm @endif
                            </div>
                            <div style="margin-top: 5px; font-size: 9.5px; border-top: 1px dashed #CBD5E1; padding-top: 4px; color: #334155;">
                                @if($m->status_bbu) BB/U: <strong>{{ $m->status_bbu }}</strong><br> @endif
                                @if($m->status_tbu) TB/U: <strong>{{ $m->status_tbu }}</strong><br> @endif
                                @if($m->status_bbtb) BB/TB: <strong>{{ $m->status_bbtb }}</strong><br> @endif
                                @if($m->status_imtu) IMT/U: <strong>{{ $m->status_imtu }}</strong><br> @endif
                                @if($m->status_bmi) IMT: <strong>{{ $m->status_bmi }}</strong><br> @endif
                                @if($m->status_kek ?? $m->status_lila) LILA/KEK: <strong>{{ $m->status_kek ?? $m->status_lila }}</strong><br> @endif
                                @if($m->has_central_obesity) <strong>Obesitas Sentral: Ya</strong> @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Antropometri &bull; Platform Independen (SAMRIFA Studio Teknologi) &copy; {{ date('Y') }}
    </div>
</body>

</html>
