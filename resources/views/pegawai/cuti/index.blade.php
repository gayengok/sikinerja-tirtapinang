@extends(auth()->user()->role === 'pegawai' ? 'layouts.apps' : 'layouts.app')

@section('title', 'Cuti Saya')

@push('styles')
<link href="{{ asset('css/pegawai/cuti.css') }}" rel="stylesheet">

<style>
    .leave-dashboard {
        width: 100%;
        max-width: 1440px;
        margin: 0 auto;
        padding: 24px 28px 32px;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .leave-dashboard * {
        box-sizing: border-box;
    }

    .leave-panel {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        overflow: hidden;
    }

    .leave-panel-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 18px 20px;
    }

    .leave-panel-icon {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        background: #eaf5fb;
        color: #0875a5;
        font-size: 17px;
    }

    .leave-panel-heading h2 {
        font-size: 16px;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }

    .leave-panel-heading p {
        font-size: 12px;
        color: #64748b;
        margin: 3px 0 0;
    }

    .leave-information summary {
        list-style: none;
        cursor: pointer;
    }

    .leave-information summary::-webkit-details-marker {
        display: none;
    }

    .leave-information-arrow {
        margin-left: auto;
        color: #64748b;
        transition: transform .2s ease;
    }

    .leave-information[open] .leave-information-arrow {
        transform: rotate(180deg);
    }

    .leave-information-body {
        padding: 0 20px 20px;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .leave-information-item {
        padding: 15px;
        background: #f8fafc;
        border-radius: 12px;
    }

    .leave-information-item i {
        color: #0875a5;
        margin-bottom: 10px;
    }

    .leave-information-item strong {
        display: block;
        font-size: 13px;
        color: #1e293b;
        margin-bottom: 5px;
    }

    .leave-information-item p {
        font-size: 12px;
        color: #64748b;
        line-height: 1.6;
        margin: 0;
    }

    .leave-quota-card {
        background: #0875a5;
        border-radius: 18px;
        color: #fff;
        padding: 26px;
        min-width: 0;
        overflow: hidden;
    }

    .leave-carousel {
        width: 100%;
        overflow: hidden;
        touch-action: pan-y;
    }

    .leave-carousel-track {
        display: flex;
        align-items: stretch;
        transition: transform .4s ease;
    }

    .leave-carousel-slide {
        flex: 0 0 100%;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .leave-quota-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .leave-quota-title {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .leave-quota-icon {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        border-radius: 12px;
        background: rgba(255, 255, 255, .15);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .leave-quota-title h2 {
        color: #fff;
        font-size: 17px;
        font-weight: 700;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .leave-quota-period {
        background: rgba(255, 255, 255, .15);
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        max-width: 100%;
    }

    .leave-quota-balance {
        display: flex;
        align-items: baseline;
        flex-wrap: wrap;
        gap: 10px;
    }

    .leave-quota-number {
        font-size: 52px;
        line-height: 1.1;
        font-weight: 700;
        letter-spacing: -2px;
    }

    .leave-quota-number.is-unlimited {
        font-size: 30px;
        letter-spacing: -.5px;
    }

    .leave-quota-unit {
        font-size: 15px;
        color: #e0f2fe;
    }

    .leave-quota-description {
        color: #e0f2fe;
        font-size: 13px;
        margin: 0;
    }

    .leave-quota-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    .leave-quota-stat {
        background: rgba(255, 255, 255, .11);
        border-radius: 12px;
        padding: 14px;
        min-width: 0;
    }

    .leave-quota-stat-label {
        display: block;
        font-size: 12px;
        color: #e0f2fe;
        margin-bottom: 7px;
    }

    .leave-quota-stat-value {
        font-size: 25px;
        font-weight: 700;
        line-height: 1.2;
    }

    .leave-quota-stat-value small {
        font-size: 11px;
        font-weight: 400;
        color: #e0f2fe;
    }

    .leave-quota-progress {
        height: 8px;
        background: rgba(255, 255, 255, .2);
        border-radius: 20px;
        display: flex;
        overflow: hidden;
    }

    .leave-quota-progress span {
        display: block;
        height: 100%;
        flex-shrink: 0;
    }

    .leave-progress-used {
        background: #93c5fd;
    }

    .leave-progress-pending {
        background: #fbbf24;
    }

    .leave-progress-expired {
        background: #f87171;
    }

    .leave-progress-available {
        background: #4ade80;
    }

    .leave-quota-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 16px;
        margin-top: 12px;
    }

    .leave-quota-legend-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        color: #e0f2fe;
    }

    .leave-quota-legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .leave-quota-details {
        border-top: 1px solid rgba(255, 255, 255, .2);
        padding-top: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .leave-quota-detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        font-size: 13px;
    }

    .leave-quota-detail-row span {
        color: #e0f2fe;
    }

    .leave-quota-detail-row strong {
        color: #fff;
        font-weight: 600;
        text-align: right;
    }

    .leave-carousel-navigation {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 20px;
    }

    .leave-carousel-arrow {
        border: 0;
        background: rgba(255, 255, 255, .15);
        color: #fff;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        cursor: pointer;
    }

    .leave-carousel-arrow:hover {
        background: rgba(255, 255, 255, .25);
    }

    .leave-carousel-indicators {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: 2px;
    }

    .leave-carousel-dot {
        width: 20px;
        height: 24px;
        padding: 0;
        border: 0;
        background: transparent;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .leave-carousel-dot::after {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 10px;
        background: rgba(255, 255, 255, .4);
        transition: width .2s ease, background .2s ease;
    }

    .leave-carousel-dot.active::after {
        width: 18px;
        background: #fff;
    }

    .leave-apply-button {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        width: 100%;
        min-height: 48px;
        margin-top: 20px;
        padding: 12px 16px;
        border-radius: 10px;
        background: #fff;
        color: #0875a5;
        text-decoration: none;
        font-size: 14px;
        font-weight: 700;
        transition: background .2s ease;
    }

    .leave-apply-button:hover {
        background: #eaf5fb;
        color: #075985;
    }

    .leave-quota-empty {
        padding: 20px 0;
        text-align: center;
    }

    .leave-quota-empty i {
        font-size: 30px;
        margin-bottom: 15px;
    }

    .leave-quota-empty h2 {
        color: #fff;
        font-size: 18px;
        font-weight: 700;
    }

    .leave-quota-empty p {
        color: #e0f2fe;
        font-size: 13px;
        margin: 0;
    }

    .leave-history-count {
        margin-left: auto;
        padding: 6px 10px;
        border-radius: 7px;
        background: #f1f5f9;
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .leave-history-body {
        padding: 0 20px 20px;
    }

    .leave-history-filters {
        display: flex;
        align-items: center;
        gap: 7px;
        overflow-x: auto;
        padding-bottom: 12px;
        margin-bottom: 4px;
        scrollbar-width: none;
    }

    .leave-history-filters::-webkit-scrollbar {
        display: none;
    }

    .leave-filter {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 9px 13px;
        border-radius: 9px;
        background: #f1f5f9;
        color: #64748b;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .leave-filter.active {
        background: #0875a5;
        color: #fff;
    }

    .leave-filter-count {
        background: rgba(100, 116, 139, .12);
        border-radius: 5px;
        padding: 1px 5px;
        font-size: 10px;
    }

    .leave-filter.active .leave-filter-count {
        background: rgba(255, 255, 255, .2);
    }

    .leave-history-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .leave-history-item {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
    }

    .leave-history-main {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px;
        text-decoration: none;
        color: #1e293b;
    }

    .leave-history-main:hover {
        background: #f8fafc;
        color: #1e293b;
    }

    .leave-history-icon {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        border-radius: 10px;
        background: #eaf5fb;
        color: #0875a5;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .leave-history-content {
        flex: 1;
        min-width: 0;
    }

    .leave-history-title {
        font-size: 14px;
        font-weight: 700;
        margin: 0 0 5px;
        overflow-wrap: anywhere;
    }

    .leave-history-date {
        font-size: 12px;
        color: #64748b;
        line-height: 1.6;
    }

    .leave-history-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 7px;
    }

    .leave-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 8px;
        border-radius: 6px;
        font-size: 10px;
        font-weight: 600;
    }

    .leave-status-success {
        background: #dcfce7;
        color: #15803d;
    }

    .leave-status-warning {
        background: #fef3c7;
        color: #a16207;
    }

    .leave-status-info {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .leave-status-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .leave-status-secondary {
        background: #f1f5f9;
        color: #64748b;
    }

    .leave-history-duration {
        color: #64748b;
        font-size: 11px;
    }

    .leave-history-chevron {
        color: #94a3b8;
        font-size: 12px;
    }

    .leave-history-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 7px;
        padding: 10px 14px;
        border-top: 1px solid #f1f5f9;
        background: #f8fafc;
    }

    .leave-history-actions form {
        margin: 0;
    }

    .leave-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 11px;
        border-radius: 7px;
        border: 0;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
    }

    .leave-action-primary {
        background: #0875a5;
        color: #fff;
    }

    .leave-action-edit {
        background: #e0f2fe;
        color: #0369a1;
    }

    .leave-action-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .leave-cancel {
        width: 100%;
    }

    .leave-cancel summary {
        width: fit-content;
        list-style: none;
    }

    .leave-cancel summary::-webkit-details-marker {
        display: none;
    }

    .leave-cancel-form {
        padding-top: 12px;
    }

    .leave-cancel-form textarea {
        font-size: 12px;
        margin-bottom: 10px;
    }

    .leave-history-empty {
        text-align: center;
        padding: 36px 16px;
        color: #64748b;
    }

    .leave-history-empty i {
        font-size: 30px;
        color: #94a3b8;
        margin-bottom: 14px;
    }

    .leave-history-empty h3 {
        font-size: 14px;
        font-weight: 600;
        color: #334155;
    }

    .leave-history-empty p {
        font-size: 12px;
        margin: 0;
    }

    .leave-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 18px;
    }

    .leave-pagination-label {
        font-size: 12px;
        color: #64748b;
    }

    .leave-pagination-buttons {
        display: flex;
        gap: 7px;
    }

    .leave-pagination-button {
        width: 34px;
        height: 34px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f1f5f9;
        color: #334155;
        border-radius: 8px;
        text-decoration: none;
    }

    .leave-pagination-button.disabled {
        opacity: .4;
        pointer-events: none;
    }

    @media (min-width: 992px) {
        .leave-quota-card {
            padding: 28px 32px;
        }

        .leave-carousel-slide {
            display: grid;
            grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr);
            column-gap: 36px;
            row-gap: 18px;
            align-content: start;
        }

        .leave-quota-header {
            grid-column: 1 / -1;
        }

        .leave-quota-overview {
            align-self: center;
        }

        .leave-quota-details {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 36px;
        }

        .leave-quota-number {
            font-size: 64px;
        }

        .leave-quota-description {
            margin-top: 10px;
        }

        .leave-apply-button {
            max-width: 340px;
            margin-left: auto;
            margin-right: auto;
        }
    }

    @media (max-width: 767.98px) {
        .leave-dashboard {
            padding: 16px 16px 28px;
            gap: 14px;
        }

        .leave-panel {
            border-radius: 15px;
        }

        .leave-panel-heading {
            padding: 15px;
            gap: 10px;
        }

        .leave-panel-icon {
            width: 36px;
            height: 36px;
            font-size: 15px;
        }

        .leave-panel-heading h2 {
            font-size: 14px;
        }

        .leave-panel-heading p {
            font-size: 11px;
        }

        .leave-information-body {
            grid-template-columns: 1fr;
            padding: 0 15px 15px;
        }

        .leave-quota-card {
            padding: 18px;
            border-radius: 15px;
        }

        .leave-quota-title h2 {
            font-size: 15px;
        }

        .leave-quota-icon {
            width: 36px;
            height: 36px;
        }

        .leave-quota-period {
            font-size: 11px;
            padding: 6px 9px;
        }

        .leave-quota-number {
            font-size: 46px;
        }

        .leave-quota-number.is-unlimited {
            font-size: 27px;
        }

        .leave-quota-unit {
            font-size: 13px;
        }

        .leave-quota-description {
            font-size: 12px;
            margin-top: 7px;
        }

        .leave-quota-stats {
            gap: 7px;
        }

        .leave-quota-stat {
            padding: 11px 9px;
        }

        .leave-quota-stat-label {
            font-size: 10px;
        }

        .leave-quota-stat-value {
            font-size: 21px;
        }

        .leave-quota-stat-value small {
            font-size: 10px;
        }

        .leave-quota-detail-row {
            font-size: 12px;
        }

        .leave-history-body {
            padding: 0 13px 15px;
        }

        .leave-history-main {
            padding: 12px;
            gap: 10px;
        }

        .leave-history-icon {
            width: 36px;
            height: 36px;
        }

        .leave-history-title {
            font-size: 13px;
        }

        .leave-history-date {
            font-size: 11px;
        }

        .leave-history-count {
            font-size: 10px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .leave-carousel-track {
            transition: none;
        }
    }
</style>
@endpush

@section('content')
@php
    $prefix = auth()->user()->role . '.cuti.';

    $statusIcons = [
        'draft' => 'fa-pen',
        'pending_atasan' => 'fa-clock',
        'pending_kepala_bagian' => 'fa-clock',
        'pending_direktur' => 'fa-clock',
        'pending_konfirmasi_pemohon' => 'fa-user-check',
        'pending_penerbitan_sk' => 'fa-file-pdf',
        'approved' => 'fa-circle-check',
        'partially_approved' => 'fa-circle-half-stroke',
        'rejected' => 'fa-circle-xmark',
        'cancelled' => 'fa-ban',
    ];
@endphp

<div class="leave-dashboard">

    @if(session('success'))
        <div class="alert alert-success mb-0">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger mb-0">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-0">
            {{ $errors->first() }}
        </div>
    @endif

    <details class="leave-panel leave-information">
        <summary class="leave-panel-heading">
            <span class="leave-panel-icon">
                <i class="fa-solid fa-circle-info"></i>
            </span>

            <div>
                <h2>Informasi Cuti</h2>
                <p>Ketentuan dan proses pengajuan cuti</p>
            </div>

            <i class="fa-solid fa-chevron-down leave-information-arrow"></i>
        </summary>

        <div class="leave-information-body">
            <div class="leave-information-item">
                <i class="fa-regular fa-calendar-check"></i>
                <strong>Ketentuan Pengajuan</strong>
                <p>
                    Waktu pengajuan dan jumlah hari cuti
                    mengikuti ketentuan setiap jenis cuti.
                </p>
            </div>

            <div class="leave-information-item">
                <i class="fa-solid fa-users"></i>
                <strong>Persetujuan Bertingkat</strong>
                <p>
                    Pengajuan diproses sesuai hierarki
                    persetujuan yang berlaku.
                </p>
            </div>

            <div class="leave-information-item">
                <i class="fa-solid fa-file-circle-check"></i>
                <strong>Surat Keputusan Cuti</strong>
                <p>
                    Cuti dinyatakan resmi setelah persetujuan
                    akhir dan penerbitan SK.
                </p>
            </div>
        </div>
    </details>

    <section class="leave-quota-card" id="leaveQuotaCard">

        @if($daftarKuota->isNotEmpty())

            <div class="leave-carousel" id="leaveCarousel">
                <div class="leave-carousel-track" id="leaveCarouselTrack">

                    @foreach($daftarKuota as $saldo)
                       <div
    class="leave-carousel-slide"
    data-jenis-cuti-id="{{ $saldo['jenis_cuti_id'] }}"
    aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
>
                            <div class="leave-quota-header">
                                <div class="leave-quota-title">
                                    <span class="leave-quota-icon">
                                        <i class="fa-solid fa-calendar-days"></i>
                                    </span>

                                    <h2>Sisa {{ $saldo['nama'] }}</h2>
                                </div>

                                <span class="leave-quota-period">
                                    {{ $saldo['periode'] }}
                                </span>
                            </div>

                            <div class="leave-quota-overview">
                                <div class="leave-quota-balance">
                                    @if($saldo['tanpa_batas'])
                                        <span class="leave-quota-number is-unlimited">
                                            Tanpa Batas
                                        </span>
                                    @else
                                        <span class="leave-quota-number">
                                            {{ $saldo['tersedia'] }}
                                        </span>

                                        <span class="leave-quota-unit">
                                            hari tersedia
                                        </span>
                                    @endif
                                </div>

                                <p class="leave-quota-description">
                                    @if($saldo['tanpa_batas'])
                                        Pengajuan mengikuti ketentuan jenis cuti.
                                    @elseif($saldo['tersedia'] > 0)
                                        Kuota cuti yang masih dapat digunakan.
                                    @else
                                        Kuota tersedia saat ini telah habis.
                                    @endif
                                </p>
                            </div>

                            <div class="leave-quota-summary">
                                <div class="leave-quota-stats">
                                    <div class="leave-quota-stat">
                                        <span class="leave-quota-stat-label">
                                            Total Kuota
                                        </span>

                                        <div class="leave-quota-stat-value">
                                            @if($saldo['tanpa_batas'])
                                                &infin;
                                            @else
                                                {{ $saldo['total'] }}
                                                <small>hari</small>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="leave-quota-stat">
                                        <span class="leave-quota-stat-label">
                                            Terpakai
                                        </span>

                                        <div class="leave-quota-stat-value">
                                            {{ $saldo['terpakai'] }}
                                            <small>hari</small>
                                        </div>
                                    </div>

                                    <div class="leave-quota-stat">
                                        <span class="leave-quota-stat-label">
                                            Pengajuan
                                        </span>

                                        <div class="leave-quota-stat-value">
                                            {{ $saldo['pengajuan'] }}
                                            <small>hari</small>
                                        </div>
                                    </div>
                                </div>

                                @unless($saldo['tanpa_batas'])
                                    <div class="mt-3">
                                        <div class="leave-quota-progress">
                                            <span
                                                class="leave-progress-used"
                                                style="width: {{ $saldo['persentase']['terpakai'] }}%"
                                            ></span>

                                            <span
                                                class="leave-progress-pending"
                                                style="width: {{ $saldo['persentase']['pengajuan'] }}%"
                                            ></span>

                                            <span
                                                class="leave-progress-expired"
                                                style="width: {{ $saldo['persentase']['hangus'] }}%"
                                            ></span>

                                            <span
                                                class="leave-progress-available"
                                                style="width: {{ $saldo['persentase']['tersedia'] }}%"
                                            ></span>
                                        </div>

                                        <div class="leave-quota-legend">
                                            <div class="leave-quota-legend-item">
                                                <span class="leave-quota-legend-dot leave-progress-used"></span>
                                                Terpakai
                                            </div>

                                            <div class="leave-quota-legend-item">
                                                <span class="leave-quota-legend-dot leave-progress-pending"></span>
                                                Pengajuan
                                            </div>

                                            @if($saldo['hangus'] > 0)
                                                <div class="leave-quota-legend-item">
                                                    <span class="leave-quota-legend-dot leave-progress-expired"></span>
                                                    Hangus
                                                </div>
                                            @endif

                                            <div class="leave-quota-legend-item">
                                                <span class="leave-quota-legend-dot leave-progress-available"></span>
                                                Tersedia
                                            </div>
                                        </div>
                                    </div>
                                @endunless
                            </div>

                            @unless($saldo['tanpa_batas'])
                                <div class="leave-quota-details">
                                    <div class="leave-quota-detail-row">
                                        <span>Kuota dasar</span>
                                        <strong>
                                            {{ $saldo['dasar'] ?? 0 }} hari
                                        </strong>
                                    </div>

                                    <div class="leave-quota-detail-row">
                                        <span>Tambahan akumulasi</span>
                                        <strong>
                                            {{ $saldo['akumulasi'] }} hari
                                        </strong>
                                    </div>

                                    @if($saldo['penyesuaian'] !== 0)
                                        <div class="leave-quota-detail-row">
                                            <span>Penyesuaian kuota</span>
                                            <strong>
                                                {{ $saldo['penyesuaian'] > 0 ? '+' : '' }}{{ $saldo['penyesuaian'] }} hari
                                            </strong>
                                        </div>
                                    @endif

                                    @if($saldo['hangus'] > 0)
                                        <div class="leave-quota-detail-row">
                                            <span>Kuota hangus</span>
                                            <strong>
                                                {{ $saldo['hangus'] }} hari
                                            </strong>
                                        </div>
                                    @endif
                                </div>
                            @endunless
                        </div>
                    @endforeach

                </div>
            </div>

            @if($daftarKuota->count() > 1)
                <div class="leave-carousel-navigation">
                    <button
                        type="button"
                        class="leave-carousel-arrow"
                        id="leaveCarouselPrev"
                        aria-label="Kuota sebelumnya"
                    >
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>

                    <div class="leave-carousel-indicators">
                        @foreach($daftarKuota as $saldo)
                            <button
                                type="button"
                                class="leave-carousel-dot {{ $loop->first ? 'active' : '' }}"
                                data-slide="{{ $loop->index }}"
                                aria-label="Tampilkan {{ $saldo['nama'] }}"
                                aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            ></button>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        class="leave-carousel-arrow"
                        id="leaveCarouselNext"
                        aria-label="Kuota berikutnya"
                    >
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            @endif

        @else

            <div class="leave-quota-empty">
                <i class="fa-regular fa-calendar-xmark"></i>

                <h2>Belum Ada Kuota Aktif</h2>

                <p>
                    Kuota cuti yang tersedia akan ditampilkan
                    pada bagian ini.
                </p>
            </div>

        @endif
<a
    href="{{ route($prefix . 'create', $daftarKuota->isNotEmpty() ? ['jenis_cuti_id' => $daftarKuota->first()['jenis_cuti_id']] : []) }}"
    data-base-url="{{ route($prefix . 'create') }}"
    class="leave-apply-button"
    id="leaveApplyButton"
>
    <i class="fa-solid fa-plus"></i>
    Ajukan Cuti
</a>

    </section>

    <section class="leave-panel" id="riwayatPengajuan">
        <div class="leave-panel-heading">
            <span class="leave-panel-icon">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </span>

            <div>
                <h2>Riwayat Pengajuan</h2>
                <p>Pantau status pengajuan cuti</p>
            </div>

            <span class="leave-history-count">
                {{ $jumlahPengajuan['semua'] }} Pengajuan
            </span>
        </div>

        <div class="leave-history-body">
            <div class="leave-history-filters">
                @foreach($daftarFilter as $key => $label)
                    <a
                        href="{{ route($prefix . 'index', ['filter' => $key]) }}#riwayatPengajuan"
                        class="leave-filter {{ $filter === $key ? 'active' : '' }}"
                    >
                        {{ $label }}

                        <span class="leave-filter-count">
                            {{ $jumlahPengajuan[$key] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="leave-history-list">

                @forelse($pengajuan as $item)
                    <article class="leave-history-item">
                        <a
                            href="{{ route($prefix . 'show', $item->id) }}"
                            class="leave-history-main"
                        >
                            <span class="leave-history-icon">
                                <i class="fa-solid fa-calendar-day"></i>
                            </span>

                            <div class="leave-history-content">
                                <h3 class="leave-history-title">
                                    {{ $item->jenisCuti?->nama ?? 'Pengajuan Cuti' }}
                                </h3>

                                <div class="leave-history-date">
                                    {{ $item->tanggal_mulai->copy()->locale('id')->translatedFormat('d M Y') }}
                                    -
                                    {{ $item->tanggal_selesai->copy()->locale('id')->translatedFormat('d M Y') }}
                                </div>

                                <div class="leave-history-meta">
                                    <span class="leave-status leave-status-{{ $item->status_color }}">
                                        <i class="fa-solid {{ $statusIcons[$item->status] ?? 'fa-circle-info' }}"></i>

                                        {{ $item->status_label }}
                                    </span>

                                    <span class="leave-history-duration">
                                        {{ $item->jumlah_hari_diajukan }} hari diajukan

                                        @if(in_array($item->status, ['approved', 'partially_approved'], true))
                                            &middot; {{ $item->jumlah_hari_disetujui }} disetujui
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <i class="fa-solid fa-chevron-right leave-history-chevron"></i>
                        </a>

                        @if($item->status === 'draft')
                            <div class="leave-history-actions">
                                <a
                                    href="{{ route($prefix . 'edit', $item->id) }}"
                                    class="leave-action leave-action-edit"
                                >
                                    <i class="fa-solid fa-pen"></i>
                                    Ubah
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route($prefix . 'ajukan', $item->id) }}"
                                    onsubmit="return confirm('Kirim pengajuan cuti ini?')"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="leave-action leave-action-primary"
                                    >
                                        <i class="fa-solid fa-paper-plane"></i>
                                        Ajukan
                                    </button>
                                </form>

                                <form
                                    method="POST"
                                    action="{{ route($prefix . 'destroy', $item->id) }}"
                                    onsubmit="return confirm('Hapus draft pengajuan ini?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="leave-action leave-action-danger"
                                    >
                                        <i class="fa-solid fa-trash"></i>
                                        Hapus
                                    </button>
                                </form>
                            </div>

                        @elseif(in_array($item->status, [
                            'pending_atasan',
                            'pending_kepala_bagian',
                            'pending_direktur',
                        ], true))

                            <div class="leave-history-actions">
                                <details class="leave-cancel">
                                    <summary class="leave-action leave-action-danger">
                                        <i class="fa-solid fa-ban"></i>
                                        Batalkan Pengajuan
                                    </summary>

                                    <form
                                        class="leave-cancel-form"
                                        method="POST"
                                        action="{{ route($prefix . 'batal', $item->id) }}"
                                        onsubmit="return confirm('Batalkan pengajuan cuti ini?')"
                                    >
                                        @csrf

                                        <textarea
                                            class="form-control"
                                            name="alasan"
                                            rows="3"
                                            maxlength="10000"
                                            placeholder="Masukkan alasan pembatalan"
                                            required
                                        ></textarea>

                                        <button
                                            type="submit"
                                            class="leave-action leave-action-danger"
                                        >
                                            Konfirmasi Pembatalan
                                        </button>
                                    </form>
                                </details>
                            </div>
                        @endif
                    </article>

                @empty

                    <div class="leave-history-empty">
                        <i class="fa-regular fa-folder-open"></i>

                        <h3>Belum Ada Pengajuan</h3>

                        <p>
                            Tidak ada pengajuan cuti pada kategori ini.
                        </p>
                    </div>

                @endforelse

            </div>

            @if($pengajuan->hasPages())
                <div class="leave-pagination">
                    <span class="leave-pagination-label">
                        {{ $pengajuan->firstItem() }}
                        -
                        {{ $pengajuan->lastItem() }}
                        dari
                        {{ $pengajuan->total() }}
                    </span>

                    <div class="leave-pagination-buttons">
                        @if($pengajuan->onFirstPage())
                            <span class="leave-pagination-button disabled">
                                <i class="fa-solid fa-chevron-left"></i>
                            </span>
                        @else
                            <a
                                href="{{ $pengajuan->previousPageUrl() }}#riwayatPengajuan"
                                class="leave-pagination-button"
                                aria-label="Halaman sebelumnya"
                            >
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        @endif

                        @if($pengajuan->hasMorePages())
                            <a
                                href="{{ $pengajuan->nextPageUrl() }}#riwayatPengajuan"
                                class="leave-pagination-button"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <span class="leave-pagination-button disabled">
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        @endif
                    </div>
                </div>
            @endif

        </div>
    </section>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const card = document.getElementById('leaveQuotaCard');
        const carousel = document.getElementById('leaveCarousel');
        const track = document.getElementById('leaveCarouselTrack');
        const applyButton = document.getElementById('leaveApplyButton');

        if (!card || !carousel || !track || !applyButton) {
            return;
        }

        const slides = Array.from(
            track.querySelectorAll('.leave-carousel-slide')
        );

        if (slides.length === 0) {
            return;
        }

        const dots = Array.from(
            card.querySelectorAll('.leave-carousel-dot')
        );

        const previous = document.getElementById('leaveCarouselPrev');
        const next = document.getElementById('leaveCarouselNext');

        const reducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        );

        let currentIndex = 0;
        let autoplay = null;
        let touchStartX = 0;
        let touchStartY = 0;
        let isTouching = false;
        let isHovered = false;
        let isFocused = false;

        function updateApplyButton() {
            const jenisCutiId = slides[currentIndex].dataset.jenisCutiId;

            const url = new URL(
                applyButton.dataset.baseUrl,
                window.location.origin
            );

            if (jenisCutiId) {
                url.searchParams.set(
                    'jenis_cuti_id',
                    jenisCutiId
                );
            }

            applyButton.href = url.toString();
        }

        function showSlide(index) {
            currentIndex = (
                index + slides.length
            ) % slides.length;

            track.style.transform =
                `translateX(-${currentIndex * 100}%)`;

            slides.forEach(function (slide, position) {
                slide.setAttribute(
                    'aria-hidden',
                    position === currentIndex ? 'false' : 'true'
                );
            });

            dots.forEach(function (dot, position) {
                const active = position === currentIndex;

                dot.classList.toggle('active', active);

                dot.setAttribute(
                    'aria-pressed',
                    active ? 'true' : 'false'
                );
            });

            updateApplyButton();
        }

        function stopAutoplay() {
            if (autoplay !== null) {
                clearInterval(autoplay);
                autoplay = null;
            }
        }

        function startAutoplay() {
            stopAutoplay();

            if (
                slides.length <= 1 ||
                reducedMotion.matches ||
                isHovered ||
                isFocused ||
                isTouching ||
                document.hidden
            ) {
                return;
            }

            autoplay = setInterval(function () {
                showSlide(currentIndex + 1);
            }, 5000);
        }

        function navigate(index) {
            showSlide(index);
            startAutoplay();
        }

        showSlide(0);

        if (slides.length <= 1) {
            return;
        }

        previous?.addEventListener('click', function () {
            navigate(currentIndex - 1);
        });

        next?.addEventListener('click', function () {
            navigate(currentIndex + 1);
        });

        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                navigate(Number(dot.dataset.slide));
            });
        });

        card.addEventListener('mouseenter', function () {
            isHovered = true;
            stopAutoplay();
        });

        card.addEventListener('mouseleave', function () {
            isHovered = false;
            startAutoplay();
        });

        card.addEventListener('focusin', function () {
            isFocused = true;
            stopAutoplay();
        });

        card.addEventListener('focusout', function (event) {
            if (!card.contains(event.relatedTarget)) {
                isFocused = false;
                startAutoplay();
            }
        });

        carousel.addEventListener('touchstart', function (event) {
            if (event.touches.length !== 1) {
                return;
            }

            isTouching = true;

            touchStartX = event.touches[0].clientX;
            touchStartY = event.touches[0].clientY;

            stopAutoplay();
        }, { passive: true });

        carousel.addEventListener('touchend', function (event) {
            if (!isTouching) {
                return;
            }

            const touch = event.changedTouches[0];

            const distanceX = touchStartX - touch.clientX;
            const distanceY = touchStartY - touch.clientY;

            if (
                Math.abs(distanceX) > 45 &&
                Math.abs(distanceX) > Math.abs(distanceY)
            ) {
                showSlide(
                    currentIndex + (distanceX > 0 ? 1 : -1)
                );
            }

            isTouching = false;
            startAutoplay();
        }, { passive: true });

        carousel.addEventListener('touchcancel', function () {
            isTouching = false;
            startAutoplay();
        });

        document.addEventListener('visibilitychange', function () {
            startAutoplay();
        });

        reducedMotion.addEventListener('change', function () {
            startAutoplay();
        });

        startAutoplay();
    });
</script>
@endpush
