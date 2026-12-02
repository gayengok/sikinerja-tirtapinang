@extends('layouts.app')
@section('title', 'Template Surat Cuti')
@push('styles')
<style>
    .cuti-category {
        --cc-primary: #0875a5;
        --cc-dark: #075d85;
        --cc-text: #202b36;
        --cc-muted: #64748b;
        --cc-border: #e2e8ed;
        width: 100%;
        min-width: 0;
        padding: 24px 28px 32px;
        color: var(--cc-text);
    }

    .cuti-category *,
    .cuti-category *::before,
    .cuti-category *::after {
        box-sizing: border-box;
    }

    .cuti-category [hidden] {
        display: none !important;
    }

    .cc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .cc-eyebrow {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--cc-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: 1px;
    }

    .cc-eyebrow-dot {
        width: 9px;
        height: 9px;
        background: #10b981;
        border-radius: 50%;
    }

    .cc-header h1 {
        margin: 7px 0 0;
        font-size: 30px;
        font-weight: 750;
        line-height: 1.3;
        letter-spacing: -.8px;
        color: var(--cc-text);
    }

    .cc-header p {
        margin: 7px 0 0;
        color: var(--cc-muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .cc-header-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 13px 16px;
        border: 1px solid #d6eaf3;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--cc-primary);
        font-size: 13px;
        font-weight: 650;
        white-space: nowrap;
    }

    .cc-panel {
        padding: 24px;
        margin-bottom: 20px;
        background: #fff;
        border: 1px solid var(--cc-border);
        border-radius: 13px;
        min-width: 0;
    }

    .cc-section-label {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 7px;
        color: var(--cc-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .6px;
        text-transform: uppercase;
    }

    .cc-section-heading {
        margin-bottom: 20px;
    }

    .cc-section-heading h2 {
        margin: 0;
        font-size: 21px;
        line-height: 1.4;
        font-weight: 750;
        color: var(--cc-text);
    }

    .cc-section-heading p {
        margin: 5px 0 0;
        color: var(--cc-muted);
        font-size: 13px;
        line-height: 1.7;
    }

    .cc-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .cc-stat {
        display: flex;
        align-items: center;
        gap: 15px;
        min-width: 0;
        min-height: 112px;
        padding: 18px;
        border-radius: 13px;
        border-left: 4px solid #0891b2;
        background: #e6f4fa;
    }

    .cc-stat.is-active {
        background: #e7f8f0;
        border-left-color: #10a578;
    }

    .cc-stat.is-inactive {
        background: #fcf6e5;
        border-left-color: #e5a529;
    }

    .cc-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .75);
        color: #0875a5;
        font-size: 19px;
    }

    .cc-stat.is-active .cc-stat-icon {
        color: #10a578;
    }

    .cc-stat.is-inactive .cc-stat-icon {
        color: #c28a17;
    }

    .cc-stat-content {
        min-width: 0;
    }

    .cc-stat-label {
        font-size: 13px;
        font-weight: 650;
        color: #475569;
    }

    .cc-stat-value {
        margin: 3px 0;
        color: var(--cc-text);
        font-size: 31px;
        font-weight: 750;
        line-height: 1.2;
    }

    .cc-stat-description {
        color: var(--cc-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .cc-toolbar {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto;
        align-items: end;
        gap: 12px;
        padding: 17px;
        margin-bottom: 25px;
        border: 1px solid #e4ebf0;
        border-radius: 13px;
        background: #f4f8fa;
    }

    .cc-field {
        min-width: 0;
    }

    .cc-field > label {
        display: block;
        margin-bottom: 7px;
        font-size: 12px;
        font-weight: 650;
        color: #475569;
    }

    .cc-search {
        position: relative;
    }

    .cc-search > i {
        position: absolute;
        top: 50%;
        left: 14px;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .cc-input,
    .cc-select {
        display: block;
        width: 100%;
        height: 45px;
        padding: 0 13px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        background: #fff;
        color: var(--cc-text);
        font: inherit;
        font-size: 13px;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }

    .cc-search .cc-input {
        padding-left: 39px;
        padding-right: 38px;
    }

    .cc-input:focus,
    .cc-select:focus {
        border-color: var(--cc-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .09);
    }

    .cc-clear {
        position: absolute;
        top: 50%;
        right: 9px;
        transform: translateY(-50%);
        display: flex;
        align-items: center;
        justify-content: center;
        width: 27px;
        height: 27px;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: var(--cc-muted);
        cursor: pointer;
    }

    .cc-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 45px;
        height: 45px;
        padding: 0;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        background: #fff;
        color: var(--cc-primary);
        cursor: pointer;
    }

    .cc-reset:hover,
    .cc-clear:hover {
        background: #e8f5fa;
    }

    .cc-table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 17px;
    }

    .cc-table-heading h3 {
        margin: 0;
        font-size: 20px;
        font-weight: 750;
        line-height: 1.4;
    }

    .cc-table-heading p {
        margin: 5px 0 0;
        color: var(--cc-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .cc-table-tools {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .cc-count {
        display: inline-flex;
        align-items: center;
        padding: 8px 11px;
        border: 1px solid #e2e8ed;
        border-radius: 8px;
        background: #f4f7f9;
        color: var(--cc-muted);
        font-size: 12px;
        font-weight: 650;
        white-space: nowrap;
    }

    .cc-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 41px;
        padding: 10px 15px;
        border: 1px solid transparent;
        border-radius: 9px;
        font: inherit;
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        cursor: pointer;
        transition: background .2s, border-color .2s;
    }

    .cc-button-primary {
        background: var(--cc-primary);
        color: #fff;
    }

    .cc-button-primary:hover {
        background: var(--cc-dark);
        color: #fff;
    }

    .cc-button-secondary {
        border-color: #dce5eb;
        background: #fff;
        color: #475569;
    }

    .cc-button-secondary:hover {
        background: #f4f7f9;
    }

    .cc-button-danger {
        background: #dc2626;
        color: #fff;
    }

    .cc-button-danger:hover {
        background: #b91c1c;
    }

    .cc-table-wrap {
        overflow-x: auto;
        border: 1px solid var(--cc-border);
        border-radius: 13px;
    }

    .cc-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .cc-table thead {
        background: #f6f8fa;
    }

    .cc-table th {
        padding: 15px 13px;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        border-bottom: 1px solid var(--cc-border);
    }

    .cc-table td {
        padding: 19px 13px;
        border-bottom: 1px solid #edf1f5;
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
        vertical-align: middle;
    }

    .cc-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .cc-table tbody tr:hover {
        background: #fafcfd;
    }

    .cc-table th:first-child,
    .cc-table td:first-child {
        width: 48px;
        text-align: center;
    }

    .cc-table th:last-child,
    .cc-table td:last-child {
        width: 105px;
        text-align: center;
    }

    .cc-category-identity {
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .cc-category-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 40px;
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #e8f5fa;
        color: var(--cc-primary);
        font-size: 16px;
    }

    .cc-category-name {
        color: var(--cc-text);
        font-size: 13px;
        font-weight: 700;
        line-height: 1.5;
    }

    .cc-category-code {
        margin-top: 3px;
        color: var(--cc-muted);
        font-size: 11px;
        font-weight: 500;
    }

    .cc-description {
        max-width: 340px;
        overflow-wrap: anywhere;
    }

    .cc-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 9px;
        border-radius: 7px;
        background: #f0f4f7;
        color: #64748b;
        font-size: 10px;
        font-weight: 700;
        line-height: 1.5;
        white-space: nowrap;
    }

    .cc-status::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .cc-status.is-active {
        background: #e4f7ec;
        color: #15803d;
    }

    .cc-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
    }

    .cc-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        padding: 0;
        border: 1px solid #e0eaf0;
        border-radius: 9px;
        background: #edf5f9;
        color: var(--cc-primary);
        font-size: 13px;
        cursor: pointer;
        transition: background .2s, color .2s;
    }

    .cc-action:hover {
        background: var(--cc-primary);
        color: #fff;
    }

    .cc-action.is-danger {
        border-color: #f4dede;
        background: #fff1f2;
        color: #dc2626;
    }

    .cc-action.is-danger:hover {
        background: #dc2626;
        color: #fff;
    }

    .cc-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 235px;
        padding: 25px;
        text-align: center;
    }

    .cc-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 58px;
        height: 58px;
        margin-bottom: 14px;
        border-radius: 15px;
        background: #edf5f9;
        color: var(--cc-primary);
        font-size: 23px;
    }

    .cc-empty h4 {
        margin: 0;
        color: var(--cc-text);
        font-size: 15px;
        font-weight: 700;
    }

    .cc-empty p {
        margin: 7px 0 0;
        color: var(--cc-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .cc-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 17px;
        color: var(--cc-muted);
        font-size: 12px;
    }

    .cc-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 16px;
        margin-bottom: 18px;
        border: 1px solid #ccebdc;
        border-radius: 10px;
        background: #ecfdf5;
        color: #15803d;
        font-size: 13px;
        line-height: 1.7;
    }

    .cc-alert.is-error {
        border-color: #f4d5d5;
        background: #fff1f2;
        color: #b91c1c;
    }

    .cc-alert i {
        margin-top: 4px;
    }

    .cc-alert ul {
        margin: 0;
        padding-left: 17px;
    }

    .cc-mobile-label {
        display: none;
    }

    .cc-dialog {
        width: min(520px, calc(100% - 32px));
        max-height: calc(100dvh - 40px);
        padding: 0;
        margin: auto;
        overflow: auto;
        border: 1px solid var(--cc-border);
        border-radius: 15px;
        background: #fff;
        color: var(--cc-text);
        box-shadow: 0 20px 70px rgba(15, 23, 42, .18);
    }

    .cc-dialog::backdrop {
        background: rgba(15, 23, 42, .45);
        backdrop-filter: blur(2px);
    }

    .cc-dialog-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
        padding: 22px 24px;
        border-bottom: 1px solid #e8edf1;
    }

    .cc-dialog-heading {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .cc-dialog-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--cc-primary);
        font-size: 18px;
    }

    .cc-dialog-icon.is-danger {
        background: #fff1f2;
        color: #dc2626;
    }

    .cc-dialog-header h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 750;
    }

    .cc-dialog-header p {
        margin: 5px 0 0;
        color: var(--cc-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .cc-dialog-close {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 30px;
        width: 30px;
        height: 30px;
        padding: 0;
        border: 0;
        border-radius: 8px;
        background: #f1f5f9;
        color: var(--cc-muted);
        cursor: pointer;
    }

    .cc-dialog-body {
        padding: 23px 24px;
    }

    .cc-form-grid {
        display: grid;
        gap: 17px;
    }

    .cc-form-label {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 13px;
        font-weight: 650;
    }

    .cc-required {
        color: #dc2626;
    }

    .cc-textarea {
        display: block;
        width: 100%;
        min-height: 100px;
        padding: 12px 13px;
        resize: vertical;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        background: #fff;
        color: var(--cc-text);
        font: inherit;
        font-size: 13px;
        line-height: 1.7;
        outline: none;
    }

    .cc-textarea:focus {
        border-color: var(--cc-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .09);
    }

    .cc-switch-field {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 15px;
        border: 1px solid #e2e8ed;
        border-radius: 10px;
        background: #f8fafc;
    }

    .cc-switch-title {
        font-size: 13px;
        font-weight: 700;
    }

    .cc-switch-description {
        margin-top: 4px;
        color: var(--cc-muted);
        font-size: 11px;
        line-height: 1.6;
    }

    .cc-switch {
        position: relative;
        display: inline-block;
        flex: 0 0 44px;
        width: 44px;
        height: 25px;
        cursor: pointer;
    }

    .cc-switch input {
        position: absolute;
        width: 100%;
        height: 100%;
        margin: 0;
        opacity: 0;
        cursor: pointer;
    }

    .cc-switch-track {
        display: block;
        width: 44px;
        height: 25px;
        border-radius: 20px;
        background: #cbd5e1;
        transition: background .2s;
        pointer-events: none;
    }

    .cc-switch-track::after {
        content: '';
        position: absolute;
        top: 3px;
        left: 3px;
        width: 19px;
        height: 19px;
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 1px 4px rgba(0, 0, 0, .12);
        transition: transform .2s;
    }

    .cc-switch input:checked + .cc-switch-track {
        background: #10a578;
    }

    .cc-switch input:checked + .cc-switch-track::after {
        transform: translateX(19px);
    }

    .cc-switch input:focus-visible + .cc-switch-track {
        outline: 3px solid rgba(8, 117, 165, .25);
    }

    .cc-dialog-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 9px;
        padding: 17px 24px;
        border-top: 1px solid #e8edf1;
        background: #fafcfd;
    }

    .cc-delete-message {
        margin: 0;
        color: #475569;
        font-size: 13px;
        line-height: 1.8;
    }

    .cc-delete-name {
        color: var(--cc-text);
        font-weight: 750;
    }

    .cc-delete-warning {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px;
        margin-top: 16px;
        border: 1px solid #f3d8d8;
        border-radius: 9px;
        background: #fff5f5;
        color: #b91c1c;
        font-size: 12px;
        line-height: 1.7;
    }

    .cc-button:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    @media (max-width: 991.98px) {
        .cuti-category {
            padding: 20px;
        }

        .cc-stat {
            padding: 14px;
            gap: 10px;
        }

        .cc-stat-icon {
            flex-basis: 40px;
            width: 40px;
            height: 40px;
        }
    }

    @media (max-width: 767.98px) {
        .cuti-category {
            padding: 16px 16px 28px;
        }

        .cc-header {
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .cc-header h1 {
            font-size: 24px;
        }

        .cc-header p {
            font-size: 12px;
        }

        .cc-header-badge {
            padding: 9px 12px;
            font-size: 11px;
        }

        .cc-panel {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 15px;
        }

        .cc-section-heading h2 {
            font-size: 18px;
        }

        .cc-section-heading p {
            font-size: 12px;
        }

        .cc-stats {
            gap: 7px;
        }

        .cc-stat {
            flex-direction: column;
            align-items: flex-start;
            justify-content: flex-start;
            gap: 9px;
            min-height: 126px;
            padding: 11px 9px;
            border-left-width: 3px;
            border-radius: 10px;
        }

        .cc-stat-icon {
            flex: 0 0 32px;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 14px;
        }

        .cc-stat-label {
            font-size: 10px;
            line-height: 1.5;
        }

        .cc-stat-value {
            font-size: 25px;
        }

        .cc-stat-description {
            font-size: 9px;
        }

        .cc-toolbar {
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 11px;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 11px;
        }

        .cc-toolbar .cc-field:first-child {
            grid-column: 1 / -1;
        }

        .cc-table-heading {
            flex-wrap: wrap;
            gap: 12px;
        }

        .cc-table-heading h3 {
            font-size: 18px;
        }

        .cc-table-tools {
            width: 100%;
            justify-content: space-between;
        }

        .cc-table-wrap {
            overflow: visible;
            border: 0;
            border-radius: 0;
        }

        .cc-table,
        .cc-table tbody {
            display: block;
            width: 100%;
        }

        .cc-table thead {
            display: none;
        }

        .cc-table tbody tr.cc-data-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 14px;
            margin-bottom: 11px;
            border: 1px solid var(--cc-border);
            border-radius: 11px;
            background: #fff;
        }

        .cc-table tbody tr.cc-data-row td {
            display: block;
            width: auto;
            min-width: 0;
            padding: 0;
            border: 0;
            text-align: left;
        }

        .cc-table tbody tr.cc-data-row td:first-child {
            display: none;
        }

        .cc-table tbody tr.cc-data-row td.cc-identity-cell {
            grid-column: 1 / -1;
            padding-bottom: 12px;
            border-bottom: 1px solid #edf1f5;
        }

        .cc-table tbody tr.cc-data-row td.cc-description-cell {
            grid-column: 1 / -1;
        }

        .cc-table tbody tr.cc-data-row td.cc-action-cell {
            display: flex;
            align-items: flex-end;
            justify-content: flex-end;
        }

        .cc-mobile-label {
            display: block;
            margin-bottom: 5px;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 650;
        }

        .cc-description {
            max-width: none;
        }

        .cc-empty-row {
            display: block;
            border: 1px dashed #dce5eb;
            border-radius: 11px;
        }

        .cc-table tbody .cc-empty-row td {
            display: block;
            width: 100%;
            padding: 0;
            border: 0;
        }

        .cc-footer {
            flex-wrap: wrap;
            font-size: 11px;
        }

        .cc-dialog-header,
        .cc-dialog-body,
        .cc-dialog-footer {
            padding: 17px;
        }
    }
</style>
@endpush

@section('content')
<div class="cuti-category">
    <header class="cc-header">
        <div>
            <div class="cc-eyebrow"><span class="cc-eyebrow-dot"></span> MANAJEMEN CUTI</div>
            <h1>{{ $versiBaru ? 'Buat Versi Baru' : ($template->exists ? 'Ubah Template' : 'Tambah Template') }}</h1>
            <p>Kelola identitas perusahaan, isi surat dan pengaturan tampilan.</p>
        </div>
        <a class="cc-button cc-button-secondary" href="{{ route('master.template-surat-cuti.index') }}"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
    </header>
    @if($errors->any())
        <div class="cc-alert is-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" enctype="multipart/form-data" action="{{ $versiBaru ? route('master.template-surat-cuti.versi', $template) : ($template->exists ? route('master.template-surat-cuti.update', $template) : route('master.template-surat-cuti.store')) }}">
        @csrf
        @if($template->exists && !$versiBaru) @method('PUT') @endif
        @php
            $groups = [
                'Identitas Perusahaan' => ['nama_template'=>'Nama Template','nama_perusahaan'=>'Nama Perusahaan','alamat_perusahaan'=>'Alamat','telepon_perusahaan'=>'Telepon','email_perusahaan'=>'Email','website_perusahaan'=>'Website'],
                'Isi Surat' => ['judul_surat'=>'Judul Surat','format_nomor_surat'=>'Format Nomor','isi_pembuka'=>'Isi Pembuka','isi_penutup'=>'Isi Penutup','tempat_terbit'=>'Tempat Terbit','footer_surat'=>'Footer'],
            ];
            $defaults = ['nama_perusahaan'=>'PDAM Tirta Pinang','judul_surat'=>'SURAT PERMOHONAN CUTI','format_nomor_surat'=>'{nomor_pengajuan}'];
        @endphp
        @foreach($groups as $heading => $fields)
            <section class="cc-panel">
                <div class="cc-section-heading"><div class="cc-section-label"><i class="fa-solid fa-file-lines"></i> Konfigurasi</div><h2>{{ $heading }}</h2></div>
                <div class="cc-form-grid">
                    @foreach($fields as $field => $label)
                        <div>
                            <label class="cc-form-label" for="{{ $field }}">{{ $label }}</label>
                            @if(in_array($field, ['alamat_perusahaan','isi_pembuka','isi_penutup','footer_surat']))
                                <textarea class="cc-textarea" id="{{ $field }}" name="{{ $field }}" rows="3">{{ old($field, $template->$field ?? '') }}</textarea>
                            @else
                                <input class="cc-input" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $template->$field ?? ($defaults[$field] ?? '')) }}">
                            @endif
                            @error($field)<div class="cc-alert is-error">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
        <section class="cc-panel">
            <div class="cc-section-heading"><div class="cc-section-label"><i class="fa-solid fa-image"></i> Identitas Visual</div><h2>Logo dan Pengaturan Tampilan</h2></div>
            <div class="cc-form-grid">
                <div>
                    <label class="cc-form-label" for="tindakan_logo">Logo</label>
                    <select class="cc-select" id="tindakan_logo" name="tindakan_logo">
                        @foreach(($template->exists ? ['tetap'=>'Pertahankan'] : []) + ['tanpa_logo'=>'Tanpa logo','bawaan'=>'Logo bawaan','upload'=>'Unggah logo'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('tindakan_logo', $template->exists ? 'tetap' : 'tanpa_logo') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="cc-form-label" for="logo">File Logo</label><input id="logo" type="file" name="logo" accept="image/png,image/jpeg"></div>
                <div><label class="cc-form-label" for="pengaturan_json">Pengaturan Tampilan (JSON)</label><textarea class="cc-textarea" id="pengaturan_json" name="pengaturan_json" rows="16">{{ old('pengaturan_json', json_encode($template->pengaturan_tampilan ?? $template->pengaturanDefault(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea></div>
            </div>
        </section>
        <div class="cc-panel"><div class="cc-actions" style="justify-content:flex-end"><a class="cc-button cc-button-secondary" href="{{ route('master.template-surat-cuti.index') }}">Batal</a><button class="cc-button cc-button-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Template</button></div></div>
    </form>
</div>
@endsection
