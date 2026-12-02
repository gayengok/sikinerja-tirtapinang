
@extends('layouts.app')

@section('title', 'Kategori Cuti')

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
@php
    $isPaginated = $kategoris instanceof \Illuminate\Contracts\Pagination\Paginator;

    $daftarKategori = $isPaginated
        ? collect($kategoris->items())
        : collect($kategoris);

    $totalKategori = $daftarKategori->count();

    $kategoriAktif = $daftarKategori
        ->filter(fn ($kategori) => (bool) $kategori->is_active)
        ->count();

    $kategoriNonaktif = $totalKategori - $kategoriAktif;

    $statistik = [
        [
            'label' => 'Total Kategori',
            'value' => $totalKategori,
            'description' => 'Kategori terdaftar',
            'icon' => 'fa-layer-group',
            'class' => '',
        ],
        [
            'label' => 'Kategori Aktif',
            'value' => $kategoriAktif,
            'description' => 'Dapat digunakan',
            'icon' => 'fa-circle-check',
            'class' => 'is-active',
        ],
        [
            'label' => 'Kategori Nonaktif',
            'value' => $kategoriNonaktif,
            'description' => 'Tidak digunakan',
            'icon' => 'fa-circle-pause',
            'class' => 'is-inactive',
        ],
    ];
@endphp

<div class="cuti-category" id="cutiCategory">
    <header class="cc-header">
        <div>
            <div class="cc-eyebrow">
                <span class="cc-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Kategori Cuti</h1>

            <p>Kelola pengelompokan jenis cuti berdasarkan kebijakan perusahaan.</p>
        </div>

        <div class="cc-header-badge">
            <i class="fa-solid fa-layer-group"></i>
            <span>{{ number_format($totalKategori, 0, ',', '.') }} total kategori</span>
        </div>
    </header>

    @if(session('success'))
        <div class="cc-alert" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="cc-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="cc-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="cc-panel">
        <div class="cc-section-heading">
            <div class="cc-section-label">
                <i class="fa-solid fa-chart-pie"></i>
                Ringkasan
            </div>

            <h2>Ringkasan Kategori Cuti</h2>

            <p>Informasi jumlah dan status kategori cuti yang tersedia.</p>
        </div>

        <div class="cc-stats">
            @foreach($statistik as $stat)
                <div class="cc-stat {{ $stat['class'] }}">
                    <div class="cc-stat-icon">
                        <i class="fa-solid {{ $stat['icon'] }}"></i>
                    </div>

                    <div class="cc-stat-content">
                        <div class="cc-stat-label">
                            {{ $stat['label'] }}
                        </div>

                        <div class="cc-stat-value">
                            {{ number_format($stat['value'], 0, ',', '.') }}
                        </div>

                        <div class="cc-stat-description">
                            {{ $stat['description'] }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="cc-panel">
        <div class="cc-section-heading">
            <div class="cc-section-label">
                <i class="fa-solid fa-list"></i>
                Data Master
            </div>

            <h2>Pengelolaan Kategori Cuti</h2>

            <p>Tambah, ubah, dan kelola status kategori cuti pegawai.</p>
        </div>

        <div class="cc-toolbar">
            <div class="cc-field">
                <label for="ccSearch">Pencarian</label>

                <div class="cc-search">
                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="text"
                        id="ccSearch"
                        class="cc-input"
                        placeholder="Cari kode atau nama kategori..."
                        autocomplete="off"
                    >

                    <button
                        type="button"
                        class="cc-clear"
                        id="ccClear"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian"
                        hidden
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="cc-field">
                <label for="ccStatusFilter">Status Kategori</label>

                <select id="ccStatusFilter" class="cc-select">
                    <option value="all">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>

            <button
                type="button"
                id="ccReset"
                class="cc-reset"
                title="Reset filter"
                aria-label="Reset filter"
            >
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </div>

        <div class="cc-table-heading">
            <div>
                <h3>Daftar Kategori Cuti</h3>
                <p>Daftar kategori cuti yang terdaftar dalam sistem.</p>
            </div>

            <div class="cc-table-tools">
                <span class="cc-count" id="ccResultCount" aria-live="polite">
                    {{ $totalKategori }} kategori
                </span>

                <button
                    type="button"
                    class="cc-button cc-button-primary"
                    id="ccAddButton"
                >
                    <i class="fa-solid fa-plus"></i>
                    Tambah Kategori
                </button>
            </div>
        </div>

        <div class="cc-table-wrap">
            <table class="cc-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kategori Cuti</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($daftarKategori as $kategori)
                        <tr
                            class="cc-data-row"
                            data-search="{{ $kategori->kode }} {{ $kategori->nama }} {{ $kategori->deskripsi }}"
                            data-status="{{ $kategori->is_active ? 'active' : 'inactive' }}"
                        >
                            <td class="cc-row-number">
                                {{ $loop->iteration }}
                            </td>

                            <td class="cc-identity-cell">
                                <div class="cc-category-identity">
                                    <div class="cc-category-icon">
                                        <i class="fa-solid fa-folder-open"></i>
                                    </div>

                                    <div>
                                        <div class="cc-category-name">
                                            {{ $kategori->nama }}
                                        </div>

                                        <div class="cc-category-code">
                                            {{ $kategori->kode }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="cc-description-cell">
                                <span class="cc-mobile-label">Deskripsi</span>

                                <div class="cc-description">
                                    {{ $kategori->deskripsi ?: '—' }}
                                </div>
                            </td>

                            <td>
                                <span class="cc-mobile-label">Status</span>

                                <span class="cc-status {{ $kategori->is_active ? 'is-active' : '' }}">
                                    {{ $kategori->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="cc-action-cell">
                                <div class="cc-actions">
                                    <button
                                        type="button"
                                        class="cc-action"
                                        data-edit
                                        data-id="{{ $kategori->id }}"
                                        data-url="{{ route('master.kategori-cuti.update', $kategori) }}"
                                        data-code="{{ $kategori->kode }}"
                                        data-name="{{ $kategori->nama }}"
                                        data-description="{{ $kategori->deskripsi }}"
                                        data-active="{{ $kategori->is_active ? '1' : '0' }}"
                                        title="Ubah kategori"
                                        aria-label="Ubah {{ $kategori->nama }}"
                                    >
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <button
                                        type="button"
                                        class="cc-action is-danger"
                                        data-delete
                                        data-url="{{ route('master.kategori-cuti.destroy', $kategori) }}"
                                        data-name="{{ $kategori->nama }}"
                                        title="Hapus kategori"
                                        aria-label="Hapus {{ $kategori->nama }}"
                                    >
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <tr
                        class="cc-empty-row"
                        id="ccEmptyRow"
                        @if($totalKategori > 0) hidden @endif
                    >
                        <td colspan="5">
                            <div class="cc-empty">
                                <div class="cc-empty-icon">
                                    <i class="fa-regular fa-folder-open"></i>
                                </div>

                                <h4 id="ccEmptyTitle">
                                    Belum ada kategori cuti
                                </h4>

                                <p id="ccEmptyDescription">
                                    Tambahkan kategori cuti untuk mulai mengelola data.
                                </p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="cc-footer">
            <span id="ccResultInfo" aria-live="polite">
                Menampilkan {{ $totalKategori }} dari {{ $totalKategori }} kategori
            </span>

            @if($isPaginated)
                <div>
                    {{ $kategoris->links() }}
                </div>
            @endif
        </div>
    </section>

    <dialog class="cc-dialog" id="ccFormDialog" aria-labelledby="ccFormTitle">
        <form
            method="POST"
            action="{{ route('master.kategori-cuti.store') }}"
            id="ccCategoryForm"
            data-store-url="{{ route('master.kategori-cuti.store') }}"
        >
            @csrf

            <input type="hidden" name="_method" id="ccFormMethod" value="PUT" disabled>
            <input type="hidden" name="_form_mode" id="ccFormMode" value="create">
            <input type="hidden" name="_kategori_id" id="ccCategoryId">

            <div class="cc-dialog-header">
                <div class="cc-dialog-heading">
                    <div class="cc-dialog-icon">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>

                    <div>
                        <h3 id="ccFormTitle">Tambah Kategori Cuti</h3>

                        <p id="ccFormDescription">
                            Lengkapi informasi kategori cuti baru.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    class="cc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="cc-dialog-body">
                <div class="cc-form-grid">
                    <div>
                        <label class="cc-form-label" for="ccCode">
                            Kode Kategori <span class="cc-required">*</span>
                        </label>

                        <input
                            type="text"
                            class="cc-input"
                            name="kode"
                            id="ccCode"
                            placeholder="Masukkan kode kategori"
                            required
                        >
                    </div>

                    <div>
                        <label class="cc-form-label" for="ccName">
                            Nama Kategori <span class="cc-required">*</span>
                        </label>

                        <input
                            type="text"
                            class="cc-input"
                            name="nama"
                            id="ccName"
                            placeholder="Masukkan nama kategori"
                            required
                        >
                    </div>

                    <div>
                        <label class="cc-form-label" for="ccDescription">
                            Deskripsi
                        </label>

                        <textarea
                            class="cc-textarea"
                            name="deskripsi"
                            id="ccDescription"
                            placeholder="Masukkan deskripsi kategori cuti"
                        ></textarea>
                    </div>

                    <div class="cc-switch-field">
                        <div>
                            <div class="cc-switch-title">
                                Status Aktif
                            </div>

                            <div class="cc-switch-description">
                                Aktifkan kategori agar dapat digunakan.
                            </div>
                        </div>

                        <input type="hidden" name="is_active" value="0">

                        <label class="cc-switch">
                            <input
                                type="checkbox"
                                name="is_active"
                                id="ccActive"
                                value="1"
                                aria-label="Status aktif kategori"
                                checked
                            >

                            <span class="cc-switch-track"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="cc-dialog-footer">
                <button
                    type="button"
                    class="cc-button cc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="cc-button cc-button-primary"
                    id="ccSaveButton"
                >
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span id="ccSaveLabel">Simpan Kategori</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog class="cc-dialog" id="ccDeleteDialog" aria-labelledby="ccDeleteTitle">
        <form method="POST" id="ccDeleteForm">
            @csrf
            @method('DELETE')

            <div class="cc-dialog-header">
                <div class="cc-dialog-heading">
                    <div class="cc-dialog-icon is-danger">
                        <i class="fa-solid fa-trash-can"></i>
                    </div>

                    <div>
                        <h3 id="ccDeleteTitle">Hapus Kategori Cuti</h3>
                        <p>Konfirmasi penghapusan kategori.</p>
                    </div>
                </div>

                <button
                    type="button"
                    class="cc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="cc-dialog-body">
                <p class="cc-delete-message">
                    Apakah kamu yakin ingin menghapus kategori
                    <span class="cc-delete-name" id="ccDeleteName"></span>?
                </p>

                <div class="cc-delete-warning">
                    <i class="fa-solid fa-triangle-exclamation"></i>

                    <span>
                        Kategori yang masih digunakan oleh jenis cuti
                        dapat ditolak oleh sistem saat penghapusan.
                    </span>
                </div>
            </div>

            <div class="cc-dialog-footer">
                <button
                    type="button"
                    class="cc-button cc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="cc-button cc-button-danger"
                    id="ccDeleteButton"
                >
                    <i class="fa-solid fa-trash-can"></i>
                    Hapus Kategori
                </button>
            </div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('cutiCategory');

        if (!root) {
            return;
        }

        const search = document.getElementById('ccSearch');
        const statusFilter = document.getElementById('ccStatusFilter');
        const clearButton = document.getElementById('ccClear');
        const resetButton = document.getElementById('ccReset');
        const resultCount = document.getElementById('ccResultCount');
        const resultInfo = document.getElementById('ccResultInfo');
        const emptyRow = document.getElementById('ccEmptyRow');
        const emptyTitle = document.getElementById('ccEmptyTitle');
        const emptyDescription = document.getElementById('ccEmptyDescription');

        const rows = Array.from(root.querySelectorAll('.cc-data-row'));

        const numberFormat = new Intl.NumberFormat('id-ID');

        function applyFilter() {
            const keyword = search.value.trim().toLowerCase();
            const status = statusFilter.value;

            let visibleCount = 0;

            rows.forEach(function (row) {
                const searchable = (row.dataset.search || '').toLowerCase();

                const matchesSearch = searchable.includes(keyword);

                const matchesStatus = status === 'all'
                    || row.dataset.status === status;

                const visible = matchesSearch && matchesStatus;

                row.hidden = !visible;

                if (visible) {
                    visibleCount++;

                    const number = row.querySelector('.cc-row-number');

                    if (number) {
                        number.textContent = visibleCount;
                    }
                }
            });

            clearButton.hidden = search.value.length === 0;

            resultCount.textContent =
                numberFormat.format(visibleCount) + ' kategori';

            resultInfo.textContent =
                'Menampilkan ' + numberFormat.format(visibleCount)
                + ' dari ' + numberFormat.format(rows.length)
                + ' kategori';

            emptyRow.hidden = visibleCount !== 0;

            if (rows.length === 0) {
                emptyTitle.textContent = 'Belum ada kategori cuti';

                emptyDescription.textContent =
                    'Tambahkan kategori cuti untuk mulai mengelola data.';
            } else {
                emptyTitle.textContent = 'Kategori tidak ditemukan';

                emptyDescription.textContent =
                    'Coba gunakan kata kunci atau filter status yang berbeda.';
            }
        }

        search.addEventListener('input', applyFilter);

        statusFilter.addEventListener('change', applyFilter);

        clearButton.addEventListener('click', function () {
            search.value = '';
            applyFilter();
            search.focus();
        });

        resetButton.addEventListener('click', function () {
            search.value = '';
            statusFilter.value = 'all';
            applyFilter();
        });

        const formDialog = document.getElementById('ccFormDialog');
        const deleteDialog = document.getElementById('ccDeleteDialog');

        const categoryForm = document.getElementById('ccCategoryForm');
        const deleteForm = document.getElementById('ccDeleteForm');

        const formMethod = document.getElementById('ccFormMethod');
        const formMode = document.getElementById('ccFormMode');
        const categoryId = document.getElementById('ccCategoryId');

        const formTitle = document.getElementById('ccFormTitle');
        const formDescription = document.getElementById('ccFormDescription');

        const codeInput = document.getElementById('ccCode');
        const nameInput = document.getElementById('ccName');
        const descriptionInput = document.getElementById('ccDescription');
        const activeInput = document.getElementById('ccActive');

        const saveButton = document.getElementById('ccSaveButton');
        const saveLabel = document.getElementById('ccSaveLabel');

        const deleteButton = document.getElementById('ccDeleteButton');
        const deleteName = document.getElementById('ccDeleteName');

        function openCreate() {
            categoryForm.reset();

            categoryForm.action = categoryForm.dataset.storeUrl;

            formMethod.disabled = true;
            formMode.value = 'create';
            categoryId.value = '';

            codeInput.value = '';
            nameInput.value = '';
            descriptionInput.value = '';
            activeInput.checked = true;

            formTitle.textContent = 'Tambah Kategori Cuti';

            formDescription.textContent =
                'Lengkapi informasi kategori cuti baru.';

            saveLabel.textContent = 'Simpan Kategori';
            saveButton.disabled = false;

            if (!formDialog.open) {
                formDialog.showModal();
            }
        }

        function openEdit(button) {
            categoryForm.reset();

            categoryForm.action = button.dataset.url;

            formMethod.disabled = false;
            formMode.value = 'edit';
            categoryId.value = button.dataset.id;

            codeInput.value = button.dataset.code || '';
            nameInput.value = button.dataset.name || '';
            descriptionInput.value = button.dataset.description || '';
            activeInput.checked = button.dataset.active === '1';

            formTitle.textContent = 'Ubah Kategori Cuti';

            formDescription.textContent =
                'Perbarui informasi kategori cuti yang dipilih.';

            saveLabel.textContent = 'Simpan Perubahan';
            saveButton.disabled = false;

            if (!formDialog.open) {
                formDialog.showModal();
            }
        }

        document.getElementById('ccAddButton')
            .addEventListener('click', openCreate);

        root.querySelectorAll('[data-edit]').forEach(function (button) {
            button.addEventListener('click', function () {
                openEdit(button);
            });
        });

        root.querySelectorAll('[data-delete]').forEach(function (button) {
            button.addEventListener('click', function () {
                deleteForm.action = button.dataset.url;
                deleteName.textContent = button.dataset.name;
                deleteButton.disabled = false;

                if (!deleteDialog.open) {
                    deleteDialog.showModal();
                }
            });
        });

        root.querySelectorAll('[data-close-dialog]').forEach(function (button) {
            button.addEventListener('click', function () {
                const dialog = button.closest('dialog');

                if (dialog && dialog.open) {
                    dialog.close();
                }
            });
        });

        [formDialog, deleteDialog].forEach(function (dialog) {
            dialog.addEventListener('click', function (event) {
                if (event.target !== dialog) {
                    return;
                }

                const rect = dialog.getBoundingClientRect();

                const outside =
                    event.clientX < rect.left
                    || event.clientX > rect.right
                    || event.clientY < rect.top
                    || event.clientY > rect.bottom;

                if (outside) {
                    dialog.close();
                }
            });
        });

        categoryForm.addEventListener('submit', function () {
            saveButton.disabled = true;
            saveLabel.textContent = 'Menyimpan...';
        });

        deleteForm.addEventListener('submit', function () {
            deleteButton.disabled = true;
        });

        window.addEventListener('pageshow', function () {
            saveButton.disabled = false;
            deleteButton.disabled = false;

            saveLabel.textContent = formMode.value === 'edit'
                ? 'Simpan Perubahan'
                : 'Simpan Kategori';
        });

        const oldForm = {{ \Illuminate\Support\Js::from([
            'hasErrors' => $errors->any(),
            'mode' => old('_form_mode'),
            'id' => old('_kategori_id'),
            'kode' => old('kode', ''),
            'nama' => old('nama', ''),
            'deskripsi' => old('deskripsi', ''),
            'is_active' => old('is_active', '1'),
        ]) }};

        if (oldForm.hasErrors && oldForm.mode) {
            if (oldForm.mode === 'edit') {
                const editButton = Array.from(
                    root.querySelectorAll('[data-edit]')
                ).find(function (button) {
                    return button.dataset.id === String(oldForm.id);
                });

                if (editButton) {
                    openEdit(editButton);
                }
            } else if (oldForm.mode === 'create') {
                openCreate();
            }

            if (formDialog.open) {
                codeInput.value = oldForm.kode || '';
                nameInput.value = oldForm.nama || '';
                descriptionInput.value = oldForm.deskripsi || '';

                activeInput.checked =
                    String(oldForm.is_active) === '1';
            }
        }

        applyFilter();
    });
</script>
@endpush
