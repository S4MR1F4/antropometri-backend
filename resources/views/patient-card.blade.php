@php
    $classifyTone = function (?string $status): string {
        if (!$status) return 'neutral';
        $s = strtolower($status);
        if (
            str_contains($s, 'buruk') ||
            str_contains($s, 'sangat pendek') ||
            str_contains($s, 'sangat kurus') ||
            str_contains($s, 'obesitas') ||
            (str_contains($s, 'kek') && !str_contains($s, 'tidak') && !str_contains($s, 'normal'))
        ) {
            return 'danger';
        }
        if (
            str_contains($s, 'kurang') ||
            str_contains($s, 'pendek') ||
            str_contains($s, 'kurus') ||
            str_contains($s, 'lebih') ||
            str_contains($s, 'gemuk') ||
            str_contains($s, 'risiko') ||
            str_contains($s, 'wasting') ||
            str_contains($s, 'stunt')
        ) {
            return 'warning';
        }
        if (str_contains($s, 'normal') || str_contains($s, 'baik') || str_contains($s, 'ideal')) {
            return 'success';
        }
        return 'neutral';
    };

    $weightDelta = ($latest && $previous && $latest->weight !== null && $previous->weight !== null)
        ? round((float) $latest->weight - (float) $previous->weight, 1)
        : null;
    $heightDelta = ($latest && $previous && $latest->height !== null && $previous->height !== null)
        ? round((float) $latest->height - (float) $previous->height, 1)
        : null;

    $isMale = strtoupper((string) ($subject->gender ?? '')) === 'L';
    $examinerName = $latest?->user?->name ?? $subject->user?->name ?? 'Petugas Pemeriksa';
    $patientCode = '#' . str_pad((string) $subject->id, 5, '0', STR_PAD_LEFT);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Pasien - {{ $subject->name }} | Antropometri</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset('landing-assets/images/icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('landing-assets/images/icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --brand-900: #1B4332;
            --brand-700: #246B4A;
            --brand-100: #E7F3EC;
            --brand-50: #F4F9F6;

            --canvas: #F5F6F4;
            --surface: #FFFFFF;
            --surface-muted: #F8FAFC;
            --border: #E2E8F0;
            --border-strong: #CBD5E1;

            --ink-900: #0F172A;
            --ink-700: #334155;
            --ink-500: #64748B;

            --ok-fg: #065F46;
            --ok-bg: #ECFDF5;
            --ok-border: #A7F3D0;

            --warn-fg: #92400E;
            --warn-bg: #FFFBEB;
            --warn-border: #FDE68A;

            --err-fg: #991B1B;
            --err-bg: #FEF2F2;
            --err-border: #FECACA;

            --radius-lg: 16px;
            --radius-md: 12px;
            --radius-sm: 8px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--canvas);
            color: var(--ink-900);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }

        .visually-hidden:where(:not(:focus-within, :active)) {
            position: absolute !important;
            clip-path: inset(50%) !important;
            overflow: hidden !important;
            width: 1px !important;
            height: 1px !important;
            margin: -1px !important;
            padding: 0 !important;
            border: 0 !important;
            white-space: nowrap !important;
        }

        .skip-link:focus {
            position: fixed;
            top: 12px;
            left: 12px;
            z-index: 100;
            background: var(--brand-900);
            color: #FFFFFF;
            padding: 10px 16px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            text-decoration: none;
        }

        :where(a:any-link, button, [tabindex="0"]):focus-visible {
            outline: 2px solid var(--brand-700);
            outline-offset: 2px;
        }

        .tabular {
            font-variant-numeric: tabular-nums;
        }

        /* Sticky Top Header */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(255, 255, 255, 0.96);
            border-bottom: 1px solid var(--border);
        }

        .header-inner {
            max-width: 960px;
            margin: 0 auto;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .brand-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--ink-900);
        }

        .brand-logo {
            width: 34px;
            height: 34px;
            aspect-ratio: 1;
            border-radius: 9px;
            object-fit: cover;
            border: 1px solid var(--border);
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .brand-name {
            font-size: 0.9375rem;
            font-weight: 800;
            letter-spacing: -0.01em;
            color: var(--brand-900);
        }

        .brand-caption {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--ink-500);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-block-size: 38px;
            padding: 0 14px;
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.8125rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
            white-space: nowrap;
        }

        .btn-primary {
            background: var(--brand-900);
            color: #FFFFFF;
        }

        .btn-primary:hover {
            background: var(--brand-700);
        }

        .btn-secondary {
            background: var(--surface);
            color: var(--ink-900);
            border-color: var(--border-strong);
        }

        .btn-secondary:hover {
            background: var(--surface-muted);
        }

        .btn-ghost {
            background: var(--brand-50);
            color: var(--brand-900);
            border-color: var(--brand-100);
        }

        .btn-ghost:hover {
            background: var(--brand-100);
        }

        @media (pointer: coarse) {
            .btn {
                min-block-size: 44px;
                padding: 0 16px;
            }
        }

        /* Main Sheet Container */
        .page-shell {
            max-width: 960px;
            margin: 0 auto;
            padding: 24px 16px 48px;
        }

        .record-sheet {
            background: var(--surface);
            border: 1px solid var(--border);
            border-top: 4px solid var(--brand-900);
            border-radius: var(--radius-lg);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }

        .sheet-section {
            padding: 24px 28px;
            border-bottom: 1px solid var(--border);
        }

        .sheet-section:last-child {
            border-bottom: none;
        }

        /* Identity Header */
        .identity-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .doc-eyebrow {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--brand-700);
            margin-bottom: 6px;
        }

        .patient-title {
            margin: 0;
            font-size: clamp(1.375rem, 1.05rem + 1.2vw, 1.875rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--ink-900);
            line-height: 1.2;
        }

        .identity-tags {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            border: 1px solid transparent;
        }

        .pill-male {
            background: #EFF6FF;
            color: #1D4ED8;
            border-color: #BFDBFE;
        }

        .pill-female {
            background: #FDF2F8;
            color: #BE185D;
            border-color: #FBCFE8;
        }

        .pill-category {
            background: var(--brand-50);
            color: var(--brand-900);
            border-color: var(--brand-100);
        }

        .pill-code {
            background: var(--surface-muted);
            color: var(--ink-700);
            border-color: var(--border);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .record-status-meta {
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
        }

        .record-meta-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--ink-500);
        }

        .record-meta-date {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--ink-900);
        }

        /* Demographics Definition Grid */
        .demo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 12px;
            margin: 0;
        }

        .demo-card {
            background: var(--surface-muted);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 12px 14px;
        }

        .demo-card-pregnant {
            background: var(--ok-bg);
            border-color: var(--ok-border);
        }

        .demo-card dt {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--ink-500);
            margin-bottom: 3px;
        }

        .demo-card dd {
            margin: 0;
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--ink-900);
        }

        /* Section Headings */
        .section-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .section-heading {
            margin: 0;
            font-size: clamp(0.95rem, 0.9rem + 0.25vw, 1.05rem);
            font-weight: 800;
            color: var(--ink-900);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .section-heading svg {
            color: var(--brand-700);
            flex-shrink: 0;
        }

        .section-sub {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--ink-500);
        }

        /* Anthropometric Metrics Row */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .metric-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 14px 16px;
        }

        .metric-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--ink-500);
            margin-bottom: 6px;
        }

        .metric-row {
            display: flex;
            align-items: baseline;
            gap: 5px;
            flex-wrap: wrap;
        }

        .metric-value {
            font-size: clamp(1.35rem, 1.15rem + 0.6vw, 1.6rem);
            font-weight: 800;
            color: var(--ink-900);
            line-height: 1.1;
        }

        .metric-unit {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--ink-500);
        }

        .metric-delta {
            margin-top: 6px;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--brand-700);
        }

        /* Clinical Status Grid */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }

        .status-tile {
            padding: 12px 14px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            background: var(--surface-muted);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .status-tile[data-tone="success"] {
            background: var(--ok-bg);
            border-color: var(--ok-border);
            color: var(--ok-fg);
        }

        .status-tile[data-tone="warning"] {
            background: var(--warn-bg);
            border-color: var(--warn-border);
            color: var(--warn-fg);
        }

        .status-tile[data-tone="danger"] {
            background: var(--err-bg);
            border-color: var(--err-border);
            color: var(--err-fg);
        }

        .status-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            opacity: 0.88;
        }

        .status-value {
            font-size: 0.92rem;
            font-weight: 800;
            line-height: 1.3;
        }

        /* Clinical Note */
        .clinical-note {
            background: var(--brand-50);
            border: 1px solid var(--brand-100);
            border-left: 3px solid var(--brand-700);
            border-radius: var(--radius-sm);
            padding: 13px 16px;
            font-size: 0.85rem;
            color: var(--ink-700);
        }

        .clinical-note strong {
            color: var(--brand-900);
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 3px;
        }

        /* Responsive Table (Modern Web Guidance: container-query stacked cards) */
        .table-wrapper {
            overflow-x: auto;
            max-inline-size: 100%;
            container-type: inline-size;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--surface);
        }

        table.history-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.8125rem;
            text-align: left;
            --label-age: "Usia";
            --label-weight: "Berat Badan";
            --label-height: "Tinggi / Panjang";
            --label-lila: "LILA";
            --label-status: "Status Gizi";
            --label-note: "Catatan / Rekomendasi";
        }

        table.history-table caption {
            caption-side: top;
            text-align: left;
        }

        table.history-table thead {
            position: sticky;
            inset-block-start: 0;
            z-index: 1;
        }

        table.history-table th[scope="col"] {
            background: var(--surface-muted);
            color: var(--ink-500);
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 11px 14px;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        table.history-table tbody th[scope="row"],
        table.history-table tbody td {
            padding: 12px 14px;
            border-bottom: 1px solid #F1F5F9;
            color: var(--ink-900);
            vertical-align: middle;
        }

        table.history-table tbody th[scope="row"] {
            font-weight: 700;
            white-space: nowrap;
            background: var(--surface);
        }

        table.history-table tbody tr:last-child th,
        table.history-table tbody tr:last-child td {
            border-bottom: none;
        }

        table.history-table tbody tr:hover th,
        table.history-table tbody tr:hover td {
            background: #FAFBF9;
        }

        .cell-note {
            max-width: 240px;
            color: var(--ink-700);
            font-size: 0.78rem;
            line-height: 1.45;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 6px;
            font-size: 0.72rem;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .status-badge[data-tone="success"] {
            background: var(--ok-bg);
            border-color: var(--ok-border);
            color: var(--ok-fg);
        }

        .status-badge[data-tone="warning"] {
            background: var(--warn-bg);
            border-color: var(--warn-border);
            color: var(--warn-fg);
        }

        .status-badge[data-tone="danger"] {
            background: var(--err-bg);
            border-color: var(--err-border);
            color: var(--err-fg);
        }

        .status-badge[data-tone="neutral"] {
            background: var(--surface-muted);
            border-color: var(--border);
            color: var(--ink-700);
        }

        @container (width < 600px) {
            .table-wrapper {
                border: none;
                background: transparent;
                overflow: visible;
            }

            table.history-table,
            table.history-table tbody,
            table.history-table tr,
            table.history-table th,
            table.history-table td {
                display: block;
            }

            table.history-table thead {
                display: none;
            }

            table.history-table tbody tr {
                background: var(--surface);
                border: 1px solid var(--border);
                border-radius: var(--radius-md);
                margin-block-end: 12px;
                overflow: hidden;
            }

            table.history-table tbody tr:last-child {
                margin-block-end: 0;
            }

            table.history-table tbody th[scope="row"] {
                background: var(--surface-muted);
                border-bottom: 1px solid var(--border);
                padding: 10px 14px;
                font-size: 0.82rem;
                color: var(--brand-900);
            }

            table.history-table tbody td {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 12px;
                padding: 8px 14px;
                border-bottom: 1px solid #F1F5F9;
                text-align: right;
            }

            table.history-table tbody td::before {
                font-size: 0.72rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: var(--ink-500);
                text-align: left;
                flex-shrink: 0;
            }

            table.history-table tbody td:nth-child(2)::before { content: var(--label-age); }
            table.history-table tbody td:nth-child(3)::before { content: var(--label-weight); }
            table.history-table tbody td:nth-child(4)::before { content: var(--label-height); }
            table.history-table tbody td:nth-child(5)::before { content: var(--label-lila); }
            table.history-table tbody td:nth-child(6)::before { content: var(--label-status); }
            table.history-table tbody td:nth-child(7)::before { content: var(--label-note); }

            .cell-note {
                max-width: none;
                text-align: right;
            }
        }

        /* Verification & QR Footer */
        .verification-grid {
            background: var(--surface-muted);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
        }

        .verify-info {
            flex: 1 1 300px;
        }

        .verify-eyebrow {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--brand-700);
            margin-bottom: 6px;
        }

        .verify-desc {
            margin: 0 0 14px;
            font-size: 0.82rem;
            color: var(--ink-700);
        }

        .verify-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 8px 16px;
            margin: 0 0 16px;
            font-size: 0.78rem;
            color: var(--ink-500);
        }

        .verify-meta strong {
            display: block;
            color: var(--ink-900);
            font-size: 0.82rem;
        }

        .verify-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .qr-frame {
            background: var(--surface);
            border: 1px solid var(--border-strong);
            border-radius: var(--radius-md);
            padding: 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            text-align: center;
        }

        .qr-canvas {
            width: 116px;
            height: 116px;
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qr-label {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--brand-900);
        }

        .qr-sub {
            font-size: 0.68rem;
            color: var(--ink-500);
            font-weight: 600;
        }

        /* Non-Government Compliance Footer */
        .sheet-footer {
            padding: 18px 28px;
            background: var(--surface);
            font-size: 0.75rem;
            color: var(--ink-500);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .sheet-footer a {
            color: var(--brand-700);
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .footer-bottom-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 8px;
            border-top: 1px solid var(--border);
            font-size: 0.72rem;
        }

        /* Live Region Toast */
        .toast {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%) translateY(16px);
            background: var(--ink-900);
            color: #FFFFFF;
            padding: 10px 16px;
            border-radius: var(--radius-sm);
            font-size: 0.8125rem;
            font-weight: 600;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
            z-index: 60;
        }

        .toast.is-visible {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        @media (max-width: 640px) {
            .page-shell {
                padding: 14px 12px 36px;
            }
            .sheet-section {
                padding: 18px 16px;
            }
            .sheet-footer {
                padding: 16px;
            }
            .record-status-meta {
                align-items: flex-start;
                text-align: left;
            }
            .qr-frame {
                width: 100%;
            }
        }

        @media print {
            body {
                background: #FFFFFF;
            }
            .site-header,
            .verify-actions,
            .toast,
            .skip-link {
                display: none !important;
            }
            .page-shell {
                max-width: 100%;
                padding: 0;
            }
            .record-sheet {
                border: 1px solid #CBD5E1;
                box-shadow: none;
                border-radius: 6px;
            }
            .sheet-section {
                padding: 16px 20px;
            }
            .status-tile,
            .status-badge,
            .pill,
            .clinical-note {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .table-wrapper {
                overflow: visible;
                container-type: normal;
            }
        }
    </style>
</head>
<body>
    <a href="#main-content" class="skip-link visually-hidden">Langsung ke ringkasan pasien</a>

    <header class="site-header">
        <div class="header-inner">
            <a href="/" class="brand-link">
                <img src="{{ asset('landing-assets/images/icon.png') }}" alt="Logo Antropometri" class="brand-logo" width="34" height="34">
                <span class="brand-text">
                    <span class="brand-name">Antropometri</span>
                    <span class="brand-caption">Kartu Rekam Pertumbuhan</span>
                </span>
            </a>

            <div class="header-actions">
                <button type="button" class="btn btn-secondary" id="copyLinkBtn">
                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                    </svg>
                    Salin Tautan
                </button>
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    Cetak / PDF
                </button>
                <a href="{{ $appUrl }}" class="btn btn-ghost">
                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                        <line x1="12" y1="18" x2="12.01" y2="18"></line>
                    </svg>
                    Buka di Aplikasi
                </a>
            </div>
        </div>
    </header>

    <main id="main-content" class="page-shell">
        <article class="record-sheet" aria-labelledby="patient-name-heading">
            <!-- 1. Patient Identity -->
            <section class="sheet-section">
                <div class="identity-top">
                    <div>
                        <div class="doc-eyebrow">Rekam Digital Antropometri</div>
                        <h1 id="patient-name-heading" class="patient-title">{{ $subject->name }}</h1>
                        <div class="identity-tags">
                            <span class="pill {{ $isMale ? 'pill-male' : 'pill-female' }}">
                                {{ $isMale ? 'Laki-laki' : 'Perempuan' }}
                            </span>
                            <span class="pill pill-category">{{ $categoryLabel }}</span>
                            <span class="pill pill-code tabular">ID {{ $patientCode }}</span>
                        </div>
                    </div>

                    @if($latest && $latest->measurement_date)
                    <div class="record-status-meta">
                        <span class="record-meta-label">Pemeriksaan Terakhir</span>
                        <span class="record-meta-date tabular">{{ $latest->measurement_date->translatedFormat('d F Y') }}</span>
                    </div>
                    @endif
                </div>

                <dl class="demo-grid">
                    <div class="demo-card">
                        <dt>Tanggal Lahir</dt>
                        <dd class="tabular">{{ $subject->date_of_birth ? $subject->date_of_birth->translatedFormat('d F Y') : '-' }}</dd>
                    </div>
                    <div class="demo-card">
                        <dt>Usia Terkini</dt>
                        <dd class="tabular">
                            @if($currentAgeYears > 0)
                                {{ $currentAgeYears }} Thn ({{ $currentAgeMonths }} Bln)
                            @else
                                {{ $currentAgeMonths }} Bulan
                            @endif
                        </dd>
                    </div>
                    <div class="demo-card">
                        <dt>Orang Tua / Wali</dt>
                        <dd>{{ $subject->parent_name ?: '-' }}</dd>
                    </div>
                    <div class="demo-card">
                        <dt>Total Kunjungan</dt>
                        <dd class="tabular">{{ $measurements->count() }} Pemeriksaan</dd>
                    </div>
                    @if($subject->pregnancy_start_date || ($latest && $latest->is_pregnant))
                    <div class="demo-card demo-card-pregnant">
                        <dt>Status Kehamilan</dt>
                        <dd>
                            @if($latest && $latest->is_pregnant)
                                Hamil ({{ $latest->gestational_age_weeks ? $latest->gestational_age_weeks . ' Mgg' : 'Trimester ' . ($latest->trimester ?? 1) }})
                            @else
                                Riwayat Kehamilan Terdata
                            @endif
                        </dd>
                    </div>
                    @endif
                </dl>
            </section>

            @if($latest)
            <!-- 2. Latest Examination Overview -->
            <section class="sheet-section" aria-labelledby="latest-heading">
                <div class="section-head">
                    <h2 id="latest-heading" class="section-heading">
                        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                        </svg>
                        Ringkasan Pemeriksaan Terakhir
                    </h2>
                    <span class="section-sub tabular">
                        Petugas: {{ $examinerName }}
                    </span>
                </div>

                <div class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-label">Berat Badan</div>
                        <div class="metric-row">
                            <span class="metric-value tabular">{{ $latest->weight !== null ? number_format((float) $latest->weight, 1) : '-' }}</span>
                            <span class="metric-unit">kg</span>
                        </div>
                        @if($weightDelta !== null)
                            <div class="metric-delta tabular">
                                {{ $weightDelta >= 0 ? '+' : '' }}{{ number_format($weightDelta, 1) }} kg dari kunjungan lalu
                            </div>
                        @endif
                    </div>

                    <div class="metric-card">
                        <div class="metric-label">Tinggi / Panjang</div>
                        <div class="metric-row">
                            <span class="metric-value tabular">{{ $latest->height !== null ? number_format((float) $latest->height, 1) : '-' }}</span>
                            <span class="metric-unit">cm</span>
                        </div>
                        @if($heightDelta !== null)
                            <div class="metric-delta tabular">
                                {{ $heightDelta >= 0 ? '+' : '' }}{{ number_format($heightDelta, 1) }} cm dari kunjungan lalu
                            </div>
                        @endif
                    </div>

                    @if($latest->bmi !== null)
                    <div class="metric-card">
                        <div class="metric-label">Indeks Massa Tubuh</div>
                        <div class="metric-row">
                            <span class="metric-value tabular">{{ number_format((float) $latest->bmi, 1) }}</span>
                            <span class="metric-unit">kg/m²</span>
                        </div>
                    </div>
                    @endif

                    @if($latest->arm_circumference !== null)
                    <div class="metric-card">
                        <div class="metric-label">Lingkar Lengan (LILA)</div>
                        <div class="metric-row">
                            <span class="metric-value tabular">{{ number_format((float) $latest->arm_circumference, 1) }}</span>
                            <span class="metric-unit">cm</span>
                        </div>
                    </div>
                    @endif

                    @if($latest->head_circumference !== null)
                    <div class="metric-card">
                        <div class="metric-label">Lingkar Kepala</div>
                        <div class="metric-row">
                            <span class="metric-value tabular">{{ number_format((float) $latest->head_circumference, 1) }}</span>
                            <span class="metric-unit">cm</span>
                        </div>
                    </div>
                    @endif

                    @if($latest->waist_circumference !== null)
                    <div class="metric-card">
                        <div class="metric-label">Lingkar Perut</div>
                        <div class="metric-row">
                            <span class="metric-value tabular">{{ number_format((float) $latest->waist_circumference, 1) }}</span>
                            <span class="metric-unit">cm</span>
                        </div>
                    </div>
                    @endif
                </div>

                @php
                    $statusItems = [];
                    if ($latest->status_bbu) {
                        $statusItems[] = ['label' => 'Berat / Umur (BB/U)', 'z' => $latest->zscore_bbu, 'value' => $latest->status_bbu];
                    }
                    if ($latest->status_tbu) {
                        $statusItems[] = ['label' => 'Tinggi / Umur (TB/U)', 'z' => $latest->zscore_tbu, 'value' => $latest->status_tbu];
                    }
                    if ($latest->status_bbtb) {
                        $statusItems[] = ['label' => 'Berat / Tinggi (BB/TB)', 'z' => $latest->zscore_bbtb, 'value' => $latest->status_bbtb];
                    }
                    if ($latest->status_imtu) {
                        $statusItems[] = ['label' => 'IMT / Umur (IMT/U)', 'z' => $latest->zscore_imtu, 'value' => $latest->status_imtu];
                    }
                    if ($latest->status_bmi) {
                        $statusItems[] = ['label' => 'Kategori IMT', 'z' => null, 'value' => $latest->status_bmi];
                    }
                    if ($latest->status_kek ?? $latest->status_lila) {
                        $statusItems[] = ['label' => 'Status LILA / KEK', 'z' => null, 'value' => $latest->status_kek ?? $latest->status_lila];
                    }
                    if ($latest->has_central_obesity) {
                        $statusItems[] = ['label' => 'Obesitas Sentral', 'z' => null, 'value' => 'Terindikasi Obesitas Sentral'];
                    }
                @endphp

                @if(!empty($statusItems))
                <div class="status-grid">
                    @foreach($statusItems as $st)
                    <div class="status-tile" data-tone="{{ $classifyTone($st['value']) }}">
                        <div class="status-top">
                            <span>{{ $st['label'] }}</span>
                            @if($st['z'] !== null)
                                <span class="tabular">{{ number_format((float) $st['z'], 2) }} SD</span>
                            @endif
                        </div>
                        <div class="status-value">{{ $st['value'] }}</div>
                    </div>
                    @endforeach
                </div>
                @endif

                @if($latest->recommendation || $latest->notes)
                <div class="clinical-note">
                    <strong>Catatan &amp; Rekomendasi Petugas</strong>
                    {{ $latest->recommendation ?: $latest->notes }}
                </div>
                @endif
            </section>
            @endif

            <!-- 3. History Table (Responsive Container Query) -->
            <section class="sheet-section" aria-labelledby="history-heading">
                <div class="section-head">
                    <h2 id="history-heading" class="section-heading">
                        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Riwayat Pemeriksaan Pasien ({{ $measurements->count() }} Data)
                    </h2>
                    <span class="section-sub">Urutan terbaru ke terlama</span>
                </div>

                @if($measurements->isEmpty())
                    <p style="margin: 0; color: var(--ink-500); font-size: 0.875rem;">
                        Belum ada catatan riwayat pemeriksaan untuk pasien ini.
                    </p>
                @else
                    <div tabindex="0" role="region" aria-labelledby="history-heading" class="table-wrapper">
                        <table class="history-table">
                            <caption class="visually-hidden">Daftar riwayat pengukuran antropometri untuk {{ $subject->name }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col">Usia</th>
                                    <th scope="col">BB (kg)</th>
                                    <th scope="col">TB (cm)</th>
                                    <th scope="col">LILA (cm)</th>
                                    <th scope="col">Status Gizi</th>
                                    <th scope="col">Catatan / Rekomendasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($measurements as $item)
                                @php
                                    $mainStatus = $item->status_bbtb
                                        ?: ($item->status_imtu
                                        ?: ($item->status_bmi
                                        ?: ($item->status_bbu
                                        ?: ($item->status_tbu
                                        ?: ($item->status_kek ?: ($item->status_lila ?: '-'))))));
                                @endphp
                                <tr>
                                    <th scope="row" class="tabular">
                                        {{ $item->measurement_date ? $item->measurement_date->format('d/m/Y') : '-' }}
                                    </th>
                                    <td class="tabular">{{ $item->age_in_months !== null ? $item->age_in_months . ' bln' : '-' }}</td>
                                    <td class="tabular">{{ $item->weight !== null ? number_format((float) $item->weight, 1) : '-' }}</td>
                                    <td class="tabular">{{ $item->height !== null ? number_format((float) $item->height, 1) : '-' }}</td>
                                    <td class="tabular">{{ $item->arm_circumference !== null ? number_format((float) $item->arm_circumference, 1) : '-' }}</td>
                                    <td>
                                        <span class="status-badge" data-tone="{{ $classifyTone($mainStatus) }}">
                                            {{ $mainStatus }}
                                        </span>
                                    </td>
                                    <td class="cell-note">
                                        {{ $item->recommendation ?: ($item->notes ?: '-') }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <!-- 4. Digital Verification & QR Stamp -->
            <section class="sheet-section verification-grid" aria-label="Verifikasi Kartu Digital">
                <div class="verify-info">
                    <div class="verify-eyebrow">Tautan Kartu Digital &amp; QR</div>
                    <p class="verify-desc">
                        Kartu ini menampilkan riwayat pengukuran antropometri yang tercatat di aplikasi Antropometri. Pindai kode QR di samping untuk membuka ulang tautan kartu ini pada perangkat lain atau simpan sebagai PDF.
                    </p>
                    <div class="verify-meta">
                        <div>
                            Diakses Pada
                            <strong class="tabular">{{ now()->translatedFormat('d F Y, H:i') }} WIB</strong>
                        </div>
                        <div>
                            Petugas Pemeriksa
                            <strong>{{ $examinerName }}</strong>
                        </div>
                        <div>
                            Nomor Referensi
                            <strong class="tabular">DOC-{{ str_pad((string) $subject->id, 5, '0', STR_PAD_LEFT) }}-{{ now()->format('Ymd') }}</strong>
                        </div>
                    </div>
                    <div class="verify-actions">
                        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Dokumen</button>
                        <button type="button" class="btn btn-secondary" id="copyLinkBtnFooter">Salin Tautan Kartu</button>
                        <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener" class="btn btn-ghost">Unduh Aplikasi</a>
                    </div>
                </div>

                <div class="qr-frame">
                    <div class="qr-canvas" id="qrcode" role="img" aria-label="Kode QR tautan kartu pasien {{ $subject->name }}"></div>
                    <div class="qr-label">Pindai Kode QR</div>
                    <div class="qr-sub">Buka Riwayat Online</div>
                </div>
            </section>

            <!-- 5. Transparent Non-Government Disclaimer Footer -->
            <footer class="sheet-footer">
                <div>
                    <strong>Catatan &amp; Penyangkalan:</strong> Antropometri adalah aplikasi pencatatan independen (non-pemerintah) oleh SAMRIFA Studio Teknologi dan tidak berafiliasi dengan Kemenkes RI atau instansi pemerintah mana pun. Hasil kalkulasi berfungsi sebagai alat bantu skrining awal (bukan pengganti diagnosis medis) yang mengacu pada referensi publik
                    <a href="https://peraturan.bpk.go.id/Details/152505/permenkes-no-2-tahun-2020" target="_blank" rel="noopener">Permenkes RI No. 2 Tahun 2020</a>
                    dan
                    <a href="https://www.who.int/tools/child-growth-standards" target="_blank" rel="noopener">WHO Child Growth Standards 2006</a>.
                </div>
                <div class="footer-bottom-row">
                    <span>&copy; {{ date('Y') }} Antropometri &mdash; SAMRIFA Studio Teknologi</span>
                    <span>
                        <a href="/privacy-policy">Kebijakan Privasi</a> &bull;
                        <a href="/terms">Syarat &amp; Ketentuan</a>
                    </span>
                </div>
            </footer>
        </article>
    </main>

    <div id="toast" class="toast" role="status" aria-live="polite" aria-atomic="true"></div>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cardUrl = @json($cardUrl);
            const qrContainer = document.getElementById('qrcode');
            if (qrContainer && typeof QRCode !== 'undefined') {
                new QRCode(qrContainer, {
                    text: cardUrl,
                    width: 116,
                    height: 116,
                    colorDark: '#1B4332',
                    colorLight: '#FFFFFF',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }

            const toast = document.getElementById('toast');
            let toastTimer = null;

            function showToast(message) {
                if (!toast) return;
                toast.textContent = message;
                toast.classList.add('is-visible');
                if (toastTimer) clearTimeout(toastTimer);
                toastTimer = setTimeout(function () {
                    toast.classList.remove('is-visible');
                }, 2400);
            }

            function copyCardLink() {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(cardUrl).then(function () {
                        showToast('Tautan kartu pasien berhasil disalin.');
                    }).catch(function () {
                        showToast('Salin tautan dari bilah alamat browser.');
                    });
                } else {
                    const input = document.createElement('input');
                    input.value = cardUrl;
                    document.body.appendChild(input);
                    input.select();
                    try {
                        document.execCommand('copy');
                        showToast('Tautan kartu pasien berhasil disalin.');
                    } catch (_) {
                        showToast('Salin tautan dari bilah alamat browser.');
                    }
                    document.body.removeChild(input);
                }
            }

            const copyBtnTop = document.getElementById('copyLinkBtn');
            const copyBtnFooter = document.getElementById('copyLinkBtnFooter');
            if (copyBtnTop) copyBtnTop.addEventListener('click', copyCardLink);
            if (copyBtnFooter) copyBtnFooter.addEventListener('click', copyCardLink);
        });
    </script>
</body>
</html>
