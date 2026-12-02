
@extends('layouts.app')

@section('title', 'Master Riwayat Cuti')

@push('styles')
<style>
    .rc-page {
        --rc-primary: #0875a5;
        --rc-dark: #075d85;
        --rc-text: #202b36;
        --rc-muted: #64748b;
        --rc-border: #e2e8ed;
        width: 100%;
        min-width: 0;
        padding: 24px 28px 32px;
        color: var(--rc-text);
    }

    .rc-page *,
    .rc-page *::before,
    .rc-page *::after {
        box-sizing: border-box;
    }

    .rc-page [hidden] {
        display: none !important;
    }

    .rc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 24px;
    }

    .rc-eyebrow {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--rc-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: 1px;
    }

    .rc-eyebrow-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #10b981;
    }

    .rc-header h1 {
        margin: 7px 0 0;
        color: var(--rc-text);
        font-size: 30px;
        font-weight: 750;
        line-height: 1.3;
        letter-spacing: -.8px;
    }

    .rc-header p {
        margin: 7px 0 0;
        color: var(--rc-muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .rc-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 43px;
        padding: 11px 16px;
        border: 1px solid transparent;
        border-radius: 9px;
        font: inherit;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.5;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: background .2s, border-color .2s;
    }

    .rc-button-primary {
        background: var(--rc-primary);
        color: #fff;
    }

    .rc-button-primary:hover {
        background: var(--rc-dark);
        color: #fff;
    }

    .rc-button-secondary {
        border-color: #dce5eb;
        background: #fff;
        color: #475569;
    }

    .rc-button-secondary:hover {
        border-color: #b6d9e9;
        background: #edf7fb;
        color: var(--rc-primary);
    }

    .rc-button-danger {
        background: #dc2626;
        color: #fff;
    }

    .rc-button-danger:hover {
        background: #b91c1c;
    }

    .rc-button:disabled {
        border-color: #e2e8ed;
        background: #e9eef2;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .rc-panel {
        min-width: 0;
        padding: 24px;
        margin-bottom: 20px;
        border: 1px solid var(--rc-border);
        border-radius: 13px;
        background: #fff;
    }

    .rc-panel-heading {
        margin-bottom: 22px;
    }

    .rc-section-label {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 7px;
        color: var(--rc-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .6px;
        text-transform: uppercase;
    }

    .rc-panel-heading h2 {
        margin: 0;
        color: var(--rc-text);
        font-size: 21px;
        font-weight: 750;
    }

    .rc-panel-heading p {
        margin: 6px 0 0;
        color: var(--rc-muted);
        font-size: 13px;
        line-height: 1.7;
    }

    .rc-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 24px;
    }

    .rc-stat {
        display: flex;
        align-items: center;
        gap: 15px;
        min-width: 0;
        min-height: 112px;
        padding: 18px;
        border-left: 4px solid var(--stat-color);
        border-radius: 13px;
        background: var(--stat-background);
    }

    .rc-stat-blue {
        --stat-color: #0891b2;
        --stat-background: #e6f4fa;
    }

    .rc-stat-green {
        --stat-color: #10a578;
        --stat-background: #e7f8f0;
    }

    .rc-stat-yellow {
        --stat-color: #e5a529;
        --stat-background: #fcf6e5;
    }

    .rc-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .8);
        color: var(--stat-color);
        font-size: 19px;
    }

    .rc-stat-content {
        min-width: 0;
    }

    .rc-stat-label {
        color: #475569;
        font-size: 13px;
        font-weight: 650;
    }

    .rc-stat-value {
        margin: 5px 0;
        color: var(--stat-color);
        font-size: 31px;
        font-weight: 750;
        line-height: 1.15;
    }

    .rc-stat-description {
        color: var(--rc-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .rc-notice {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 15px 17px;
        margin-bottom: 20px;
        border: 1px solid #d6eaf3;
        border-radius: 11px;
        background: #edf7fb;
        color: #35627a;
        font-size: 12px;
        line-height: 1.8;
    }

    .rc-notice > i {
        flex-shrink: 0;
        margin-top: 4px;
        font-size: 15px;
    }

    .rc-notice strong {
        display: block;
        margin-bottom: 3px;
        font-size: 13px;
        font-weight: 750;
    }

    .rc-notice-warning {
        border-color: #f0e4c8;
        background: #fcf6e5;
        color: #94651a;
    }

    .rc-notice-danger {
        border-color: #f2d5d5;
        background: #fff1f2;
        color: #b91c1c;
    }

    .rc-notice-success {
        border-color: #c7e8d6;
        background: #e7f8f0;
        color: #15803d;
    }

    .rc-notice ul {
        margin: 4px 0 0;
        padding-left: 17px;
    }

    .rc-filter {
        display: grid;
        grid-template-columns: minmax(190px, 1.8fr) minmax(140px, 1fr) minmax(140px, 1fr) 115px 45px;
        align-items: center;
        gap: 10px;
        padding: 17px;
        margin-bottom: 25px;
        border: 1px solid var(--rc-border);
        border-radius: 13px;
        background: #f4f8fa;
    }

    .rc-input,
    .rc-select,
    .rc-textarea {
        display: block;
        width: 100%;
        min-width: 0;
        height: 45px;
        padding: 0 12px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        outline: none;
        background: #fff;
        color: var(--rc-text);
        font: inherit;
        font-size: 13px;
        transition: border-color .2s, box-shadow .2s;
    }

    .rc-textarea {
        height: auto;
        min-height: 110px;
        padding: 12px;
        line-height: 1.7;
        resize: vertical;
    }

    .rc-input:focus,
    .rc-select:focus,
    .rc-textarea:focus {
        border-color: var(--rc-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .09);
    }

    .rc-search {
        position: relative;
        min-width: 0;
    }

    .rc-search > i {
        position: absolute;
        top: 50%;
        left: 13px;
        color: #94a3b8;
        font-size: 13px;
        transform: translateY(-50%);
        pointer-events: none;
    }

    .rc-search .rc-input {
        padding-left: 36px;
        padding-right: 34px;
    }

    .rc-search .rc-input::-webkit-search-cancel-button {
        display: none;
    }

    .rc-search-clear {
        position: absolute;
        top: 50%;
        right: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 27px;
        height: 27px;
        padding: 0;
        border: 0;
        border-radius: 7px;
        background: transparent;
        color: #94a3b8;
        cursor: pointer;
        transform: translateY(-50%);
    }

    .rc-search-clear:hover {
        background: #edf1f5;
        color: #475569;
    }

    .rc-reset {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 45px;
        height: 45px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        background: #fff;
        color: #64748b;
        text-decoration: none;
        cursor: pointer;
    }

    .rc-reset:hover {
        border-color: #b6d9e9;
        color: var(--rc-primary);
    }

    .rc-results {
        min-width: 0;
        transition: opacity .2s;
    }

    .rc-results.is-loading {
        opacity: .45;
        pointer-events: none;
    }

    .rc-table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 17px;
    }

    .rc-table-heading h3 {
        margin: 0;
        color: var(--rc-text);
        font-size: 20px;
        font-weight: 750;
    }

    .rc-table-heading p {
        margin: 5px 0 0;
        color: var(--rc-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .rc-count {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 11px;
        border: 1px solid #e2e8ed;
        border-radius: 8px;
        background: #f4f7f9;
        color: #64748b;
        font-size: 11px;
        font-weight: 650;
    }

    .rc-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid var(--rc-border);
        border-radius: 13px;
    }

    .rc-table {
        width: 100%;
        min-width: 900px;
        border-collapse: collapse;
        text-align: left;
    }

    .rc-table th {
        padding: 15px 13px;
        border-bottom: 1px solid var(--rc-border);
        background: #f6f8fa;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .rc-table td {
        padding: 19px 13px;
        border-bottom: 1px solid #edf1f5;
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
        vertical-align: middle;
    }

    .rc-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .rc-table tbody tr:hover {
        background: #fafcfd;
    }

    .rc-table th:first-child,
    .rc-table td:first-child {
        width: 48px;
        text-align: center;
    }

    .rc-employee {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 145px;
    }

    .rc-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #e8f5fa;
        color: var(--rc-primary);
        font-size: 12px;
        font-weight: 750;
    }

    .rc-name {
        color: var(--rc-text);
        font-size: 12px;
        font-weight: 700;
        line-height: 1.6;
    }

    .rc-subtext {
        display: block;
        margin-top: 3px;
        color: var(--rc-muted);
        font-size: 10px;
        line-height: 1.6;
    }

    .rc-period {
        display: grid;
        gap: 4px;
        min-width: 110px;
        white-space: nowrap;
    }

    .rc-period-start {
        color: #334155;
        font-weight: 650;
    }

    .rc-period-end {
        color: var(--rc-muted);
        font-size: 11px;
    }

    .rc-duration {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 7px;
        background: #e8f5fa;
        color: var(--rc-primary);
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .rc-document {
        display: flex;
        align-items: flex-start;
        gap: 7px;
        min-width: 100px;
        color: #475569;
        font-size: 11px;
        overflow-wrap: anywhere;
    }

    .rc-document i {
        flex-shrink: 0;
        margin-top: 4px;
        color: #94a3b8;
    }

    .rc-description {
        display: -webkit-box;
        min-width: 100px;
        max-width: 220px;
        overflow: hidden;
        overflow-wrap: anywhere;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }

    .rc-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .rc-icon-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 1px solid #e0eaf0;
        border-radius: 9px;
        background: #edf5f9;
        color: var(--rc-primary);
        font-size: 12px;
        cursor: pointer;
        transition: background .2s;
    }

    .rc-icon-button:hover {
        background: #dceef6;
    }

    .rc-icon-button.is-danger {
        border-color: #f4dddd;
        background: #fdf0f0;
        color: #dc2626;
    }

    .rc-icon-button.is-danger:hover {
        background: #fce1e1;
    }

    .rc-icon-button:disabled {
        border-color: #e2e8ed;
        background: #f4f7f9;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .rc-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 235px;
        padding: 25px;
        text-align: center;
    }

    .rc-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 58px;
        height: 58px;
        margin-bottom: 14px;
        border-radius: 15px;
        background: #edf5f9;
        color: #8ab5c8;
        font-size: 24px;
    }

    .rc-empty h4 {
        margin: 0;
        color: var(--rc-text);
        font-size: 15px;
        font-weight: 750;
    }

    .rc-empty p {
        margin: 7px 0 0;
        color: var(--rc-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .rc-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: 20px;
    }

    .rc-pagination-info {
        color: var(--rc-muted);
        font-size: 12px;
    }

    .rc-pagination-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
    }

    .rc-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 34px;
        padding: 0 9px;
        border: 1px solid var(--rc-border);
        border-radius: 8px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
    }

    .rc-page-link:hover {
        border-color: #b6d9e9;
        color: var(--rc-primary);
    }

    .rc-page-link.is-current {
        border-color: var(--rc-primary);
        background: var(--rc-primary);
        color: #fff;
    }

    .rc-page-link.is-disabled {
        opacity: .45;
        pointer-events: none;
    }

    .rc-page-ellipsis {
        padding: 0 5px;
        color: var(--rc-muted);
        font-size: 12px;
    }

    .rc-loading {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 13px;
        margin-bottom: 15px;
        border-radius: 9px;
        background: #edf7fb;
        color: var(--rc-primary);
        font-size: 12px;
        font-weight: 650;
    }

    .rc-mobile-label {
        display: none;
    }

    .rc-dialog {
        position: fixed;
        inset: 0;
        width: min(560px, calc(100% - 32px));
        max-width: none;
        max-height: calc(100dvh - 40px);
        padding: 0;
        margin: auto;
        overflow-y: auto;
        border: 1px solid var(--rc-border);
        border-radius: 16px;
        background: #fff;
        color: var(--rc-text);
        box-shadow: 0 24px 70px rgba(15, 23, 42, .18);
    }

    .rc-dialog::backdrop {
        background: rgba(15, 23, 42, .48);
        backdrop-filter: blur(2px);
    }

    .rc-dialog-heading {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        padding: 22px;
        border-bottom: 1px solid #edf1f5;
    }

    .rc-dialog-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--rc-primary);
        font-size: 18px;
    }

    .rc-dialog-icon.is-danger {
        background: #fce8e8;
        color: #dc2626;
    }

    .rc-dialog-title {
        flex: 1;
        min-width: 0;
    }

    .rc-dialog-title h3 {
        margin: 0;
        color: var(--rc-text);
        font-size: 18px;
        font-weight: 750;
        line-height: 1.4;
    }

    .rc-dialog-title p {
        margin: 5px 0 0;
        color: var(--rc-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .rc-dialog-close {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 30px;
        width: 30px;
        height: 30px;
        padding: 0;
        border: 0;
        border-radius: 8px;
        background: #f4f7f9;
        color: #64748b;
        cursor: pointer;
    }

    .rc-dialog-body {
        display: grid;
        gap: 17px;
        padding: 22px;
    }

    .rc-dialog-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 9px;
        padding: 17px 22px;
        border-top: 1px solid #edf1f5;
        background: #fafcfd;
    }

    .rc-dialog-body .rc-notice {
        margin-bottom: 0;
    }

    .rc-field label {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 12px;
        font-weight: 650;
    }

    .rc-required {
        color: #dc2626;
    }

    .rc-field-help {
        display: block;
        margin-top: 7px;
        color: var(--rc-muted);
        font-size: 11px;
        line-height: 1.6;
    }

    .rc-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    .rc-form-full {
        grid-column: 1 / -1;
    }

    .rc-duration-preview {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px;
        border: 1px solid #d6eaf3;
        border-radius: 10px;
        background: #edf7fb;
        color: #35627a;
        font-size: 12px;
    }

    .rc-duration-preview strong {
        color: var(--rc-primary);
        font-size: 17px;
        font-weight: 750;
    }

    .rc-detail-summary {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 15px;
        border: 1px solid #d6eaf3;
        border-radius: 11px;
        background: #e8f5fa;
    }

    .rc-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    .rc-detail-label {
        display: block;
        margin-bottom: 6px;
        color: var(--rc-muted);
        font-size: 11px;
        font-weight: 650;
    }

    .rc-detail-value {
        color: var(--rc-text);
        font-size: 13px;
        font-weight: 650;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .rc-detail-description {
        padding: 14px;
        border: 1px solid var(--rc-border);
        border-radius: 10px;
        background: #f6f8fa;
        color: #475569;
        font-size: 12px;
        line-height: 1.8;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    @media (max-width: 1399.98px) {
        .rc-filter {
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) 45px;
        }

        .rc-search {
            grid-column: 1 / -1;
        }

        .rc-filter-year {
            grid-column: 1 / 3;
        }
    }

    @media (max-width: 991.98px) {
        .rc-page {
            padding: 20px;
        }

        .rc-panel {
            padding: 20px;
        }

        .rc-stat {
            gap: 10px;
            padding: 13px;
        }

        .rc-stat-icon {
            flex-basis: 38px;
            width: 38px;
            height: 38px;
            font-size: 16px;
        }
    }

    @media (max-width: 767.98px) {
        .rc-page {
            padding: 16px 16px 28px;
        }

        .rc-header {
            gap: 15px;
            margin-bottom: 18px;
        }

        .rc-header h1 {
            font-size: 24px;
        }

        .rc-header p {
            font-size: 12px;
        }

        .rc-header > .rc-button {
            width: 100%;
        }

        .rc-panel {
            padding: 16px;
            border-radius: 12px;
        }

        .rc-panel-heading h2 {
            font-size: 19px;
        }

        .rc-panel-heading p {
            font-size: 12px;
        }

        .rc-stats {
            gap: 7px;
            margin-bottom: 18px;
        }

        .rc-stat {
            flex-direction: column;
            align-items: flex-start;
            gap: 9px;
            min-height: 135px;
            padding: 11px 9px;
            border-left-width: 3px;
            border-radius: 10px;
        }

        .rc-stat-icon {
            flex-basis: 32px;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 13px;
        }

        .rc-stat-label {
            font-size: 10px;
        }

        .rc-stat-value {
            font-size: 25px;
        }

        .rc-stat-description {
            font-size: 9px;
        }

        .rc-filter {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
            padding: 12px;
            margin-bottom: 20px;
        }

        .rc-filter-year {
            grid-column: auto;
        }

        .rc-reset {
            justify-self: end;
        }

        .rc-input,
        .rc-select {
            font-size: 12px;
        }

        .rc-table-heading h3 {
            font-size: 18px;
        }

        .rc-table-heading p {
            font-size: 11px;
        }

        .rc-table-wrap {
            overflow: visible;
            border: 0;
            border-radius: 0;
        }

        .rc-table {
            display: block;
            min-width: 0;
        }

        .rc-table thead {
            display: none;
        }

        .rc-table tbody {
            display: grid;
            gap: 12px;
        }

        .rc-table tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 12px;
            padding: 14px;
            border: 1px solid var(--rc-border);
            border-radius: 11px;
            background: #fff;
        }

        .rc-table tbody tr:hover {
            background: #fff;
        }

        .rc-table td {
            display: block;
            min-width: 0;
            padding: 0;
            border: 0;
        }

        .rc-table td.rc-number-cell {
            display: none;
        }

        .rc-table td.rc-employee-cell {
            grid-column: 1 / -1;
            padding-bottom: 12px;
            border-bottom: 1px solid #edf1f5;
        }

        .rc-mobile-label {
            display: block;
            margin-bottom: 6px;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 650;
        }

        .rc-table td.rc-description-cell {
            grid-column: 1 / -1;
        }

        .rc-description {
            max-width: none;
        }

        .rc-table td.rc-actions-cell {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid #edf1f5;
        }

        .rc-actions-cell .rc-mobile-label {
            margin: 0;
        }

        .rc-table tbody tr.rc-empty-row {
            display: block;
            padding: 0;
            border-style: dashed;
        }

        .rc-table .rc-empty-row td {
            width: 100%;
        }

        .rc-pagination {
            justify-content: center;
        }

        .rc-pagination-info {
            width: 100%;
            font-size: 11px;
            text-align: center;
        }

        .rc-dialog-heading,
        .rc-dialog-body {
            padding: 17px;
        }

        .rc-dialog-footer {
            padding: 15px 17px;
        }

        .rc-dialog-footer .rc-button {
            flex: 1;
            padding: 10px 8px;
        }

        .rc-form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
@php
    $number = fn ($value) => number_format((int) $value, 0, ',', '.');

    $hasFilter = request()->filled('search')
        || request()->filled('pegawai_id')
        || request()->filled('jenis_cuti_id')
        || request()->filled('tahun');

    $pageUrl = function ($page) {
        return route('master.riwayat-cuti.index', [], false)
            . '?'
            . http_build_query(array_merge(
                request()->only([
                    'search',
                    'pegawai_id',
                    'jenis_cuti_id',
                    'tahun',
                ]),
                ['page' => $page]
            ));
    };

    $paginationPages = collect([
        1,
        $items->currentPage() - 2,
        $items->currentPage() - 1,
        $items->currentPage(),
        $items->currentPage() + 1,
        $items->currentPage() + 2,
        $items->lastPage(),
    ])->filter(
        fn ($page) => $page >= 1 && $page <= $items->lastPage()
    )->unique()->sort()->values();
@endphp

<div class="rc-page" id="riwayatCutiPage">
    <header class="rc-header">
        <div>
            <div class="rc-eyebrow">
                <span class="rc-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Master Riwayat Cuti</h1>

            <p>
                Kelola riwayat cuti pegawai sebelum penerapan sistem.
            </p>
        </div>

        <button
            type="button"
            class="rc-button rc-button-primary"
            id="rcAddButton"
            data-open-create
            @disabled($isLocked)
        >
            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-plus' }}"></i>
            Tambah Riwayat
        </button>
    </header>

    @if(session('success'))
        <div class="rc-notice rc-notice-success" role="alert">
            <i class="fa-solid fa-circle-check"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="rc-notice rc-notice-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="rc-notice rc-notice-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Periksa kembali data yang dimasukkan.</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <section class="rc-panel">
        <div class="rc-panel-heading">
            <div class="rc-section-label">
                <i class="fa-solid fa-clock-rotate-left"></i>
                Pengelolaan Riwayat
            </div>

            <h2>Riwayat Cuti Pegawai</h2>

            <p>
                Informasi riwayat cuti yang tercatat sebelum penggunaan sistem.
            </p>
        </div>

        <div class="rc-stats" id="rcStats">
            <div class="rc-stat rc-stat-blue">
                <div class="rc-stat-icon">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>

                <div class="rc-stat-content">
                    <div class="rc-stat-label">Total Riwayat</div>

                    <div class="rc-stat-value">
                        {{ $number($statistik['total']) }}
                    </div>

                    <div class="rc-stat-description">
                        Data hasil filter
                    </div>
                </div>
            </div>

            <div class="rc-stat rc-stat-green">
                <div class="rc-stat-icon">
                    <i class="fa-solid fa-users"></i>
                </div>

                <div class="rc-stat-content">
                    <div class="rc-stat-label">Pegawai</div>

                    <div class="rc-stat-value">
                        {{ $number($statistik['pegawai']) }}
                    </div>

                    <div class="rc-stat-description">
                        Memiliki riwayat
                    </div>
                </div>
            </div>

            <div class="rc-stat rc-stat-yellow">
                <div class="rc-stat-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>

                <div class="rc-stat-content">
                    <div class="rc-stat-label">Jenis Cuti</div>

                    <div class="rc-stat-value">
                        {{ $number($statistik['jenis_cuti']) }}
                    </div>

                    <div class="rc-stat-description">
                        Jenis tercatat
                    </div>
                </div>
            </div>
        </div>

        <div id="rcLockNotice" data-locked="{{ $isLocked ? 1 : 0 }}">
            @if($isLocked)
                <div class="rc-notice rc-notice-warning">
                    <i class="fa-solid fa-lock"></i>

                    <div>
                        <strong>Perubahan Riwayat Dikunci</strong>

                        Data kuota atau pengajuan cuti telah tercatat.
                        Penambahan, perubahan, dan penghapusan riwayat
                        memerlukan rekonsiliasi terlebih dahulu.
                    </div>
                </div>
            @else
                <div class="rc-notice">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        <strong>Pencatatan Riwayat Cuti</strong>

                        Masukkan riwayat cuti terdahulu sebelum
                        penerbitan kuota dan pengajuan cuti dilakukan.
                    </div>
                </div>
            @endif
        </div>

        <form
            method="GET"
            action="{{ route('master.riwayat-cuti.index', [], false) }}"
            class="rc-filter"
            id="rcFilterForm"
        >
            <div class="rc-search">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="search"
                    id="rcSearchInput"
                    class="rc-input"
                    value="{{ request('search') }}"
                    maxlength="150"
                    placeholder="Cari pegawai atau dokumen"
                    aria-label="Cari riwayat cuti"
                    autocomplete="off"
                >

                <button
                    type="button"
                    class="rc-search-clear"
                    id="rcClearSearch"
                    aria-label="Hapus pencarian"
                    @if(!request()->filled('search')) hidden @endif
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <select
                name="pegawai_id"
                class="rc-select"
                aria-label="Filter pegawai"
            >
                <option value="">Semua pegawai</option>

                @foreach($pegawai as $option)
                    <option
                        value="{{ $option->id }}"
                        @selected(request('pegawai_id') == $option->id)
                    >
                        {{ $option->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="jenis_cuti_id"
                class="rc-select"
                aria-label="Filter jenis cuti"
            >
                <option value="">Semua jenis cuti</option>

                @foreach($jenis as $option)
                    <option
                        value="{{ $option->id }}"
                        @selected(request('jenis_cuti_id') == $option->id)
                    >
                        {{ $option->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="tahun"
                class="rc-select rc-filter-year"
                aria-label="Filter tahun"
            >
                <option value="">Semua tahun</option>

                @foreach($daftarTahun as $tahun)
                    <option
                        value="{{ $tahun }}"
                        @selected(request('tahun') == $tahun)
                    >
                        {{ $tahun }}
                    </option>
                @endforeach

                @if(request()->filled('tahun') && !in_array((int) request('tahun'), $daftarTahun))
                    <option value="{{ request('tahun') }}" selected>
                        {{ request('tahun') }}
                    </option>
                @endif
            </select>

            <a
                href="{{ route('master.riwayat-cuti.index', [], false) }}"
                class="rc-reset"
                id="rcResetFilter"
                title="Reset filter"
                aria-label="Reset filter"
            >
                <i class="fa-solid fa-rotate-left"></i>
            </a>

            <button type="submit" hidden>
                Terapkan Filter
            </button>
        </form>

        <div class="rc-loading" id="rcLoading" role="status" hidden>
            <i class="fa-solid fa-spinner fa-spin"></i>
            Memuat riwayat cuti...
        </div>

        <div class="rc-notice rc-notice-danger" id="rcAjaxError" role="alert" hidden>
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Gagal memuat riwayat cuti.</strong>

                <button
                    type="button"
                    class="rc-button rc-button-secondary"
                    id="rcRetryButton"
                >
                    Coba Lagi
                </button>
            </div>
        </div>

        <div class="rc-results" id="rcResults" aria-busy="false">
            <div class="rc-table-heading">
                <div>
                    <h3>Daftar Riwayat Cuti</h3>

                    <p>
                        Riwayat cuti pegawai yang telah didokumentasikan.
                    </p>
                </div>

                <span class="rc-count">
                    <i class="fa-solid fa-database"></i>
                    {{ $number($items->total()) }} data
                </span>
            </div>

            <div class="rc-table-wrap">
                <table class="rc-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Pegawai</th>
                            <th>Jenis Cuti</th>
                            <th>Periode Cuti</th>
                            <th>Durasi</th>
                            <th>Nomor Dokumen</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($items as $item)
                            @php
                                $employeeName = $item->pegawai?->nama ?? '-';

                                $initials = collect(
                                    preg_split('/\s+/', trim($employeeName))
                                )->filter()->take(2)->map(
                                    fn ($part) => mb_strtoupper(mb_substr($part, 0, 1))
                                )->implode('');

                                $duration = $item->tanggal_mulai
                                    && $item->tanggal_selesai
                                    && $item->tanggal_selesai->greaterThanOrEqualTo($item->tanggal_mulai)
                                    ? (int) $item->tanggal_mulai->diffInDays($item->tanggal_selesai) + 1
                                    : null;

                                $historyData = [
                                    'id' => $item->id,
                                    'pegawai_id' => $item->pegawai_id,
                                    'jenis_cuti_id' => $item->jenis_cuti_id,
                                    'pegawai' => $employeeName,
                                    'nip' => $item->pegawai?->nip ?? '-',
                                    'jenis' => $item->jenisCuti?->nama ?? '-',
                                    'kode' => $item->jenisCuti?->kode ?? '-',
                                    'initials' => $initials ?: '?',
                                    'tanggal_mulai' => $item->tanggal_mulai?->format('Y-m-d'),
                                    'tanggal_selesai' => $item->tanggal_selesai?->format('Y-m-d'),
                                    'mulai_label' => $item->tanggal_mulai?->format('d/m/Y') ?? '-',
                                    'selesai_label' => $item->tanggal_selesai?->format('d/m/Y') ?? '-',
                                    'durasi' => $duration,
                                    'nomor_dokumen' => $item->nomor_dokumen ?? '',
                                    'keterangan' => $item->keterangan ?? '',
                                    'update_url' => route('master.riwayat-cuti.update', $item, false),
                                    'delete_url' => route('master.riwayat-cuti.destroy', $item, false),
                                ];
                            @endphp

                            <tr data-history="{{ json_encode($historyData, JSON_INVALID_UTF8_SUBSTITUTE) }}">
                                <td class="rc-number-cell">
                                    {{ $items->firstItem() + $loop->index }}
                                </td>

                                <td class="rc-employee-cell">
                                    <div class="rc-employee">
                                        <div class="rc-avatar">
                                            {{ $initials ?: '?' }}
                                        </div>

                                        <div>
                                            <div class="rc-name">
                                                {{ $employeeName }}
                                            </div>

                                            <span class="rc-subtext">
                                                NIP: {{ $item->pegawai?->nip ?? '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="rc-mobile-label">Jenis Cuti</span>

                                    <div class="rc-name">
                                        {{ $item->jenisCuti?->nama ?? '-' }}
                                    </div>

                                    <span class="rc-subtext">
                                        {{ $item->jenisCuti?->kode ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="rc-mobile-label">Periode Cuti</span>

                                    <div class="rc-period">
                                        <span class="rc-period-start">
                                            {{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                                        </span>

                                        <span class="rc-period-end">
                                            s.d. {{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <span class="rc-mobile-label">Durasi Kalender</span>

                                    @if($duration !== null)
                                        <span class="rc-duration">
                                            <i class="fa-regular fa-calendar"></i>
                                            {{ $number($duration) }} hari
                                        </span>

                                        <span class="rc-subtext">
                                            Hari kalender
                                        </span>
                                    @else
                                        <span class="rc-subtext">—</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="rc-mobile-label">Nomor Dokumen</span>

                                    @if($item->nomor_dokumen)
                                        <div class="rc-document">
                                            <i class="fa-regular fa-file-lines"></i>
                                            <span>{{ $item->nomor_dokumen }}</span>
                                        </div>
                                    @else
                                        <span class="rc-subtext">—</span>
                                    @endif
                                </td>

                                <td class="rc-description-cell">
                                    <span class="rc-mobile-label">Keterangan</span>

                                    <div class="rc-description">
                                        {{ $item->keterangan ?: '—' }}
                                    </div>
                                </td>

                                <td class="rc-actions-cell">
                                    <span class="rc-mobile-label">Aksi</span>

                                    <div class="rc-actions">
                                        <button
                                            type="button"
                                            class="rc-icon-button"
                                            data-history-action="detail"
                                            title="Lihat detail"
                                            aria-label="Lihat detail riwayat"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </button>

                                        @if($isLocked)
                                            <button
                                                type="button"
                                                class="rc-icon-button"
                                                title="Perubahan riwayat dikunci"
                                                aria-label="Perubahan riwayat dikunci"
                                                disabled
                                            >
                                                <i class="fa-solid fa-lock"></i>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                class="rc-icon-button"
                                                data-history-action="edit"
                                                title="Ubah riwayat"
                                                aria-label="Ubah riwayat"
                                            >
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>

                                            <button
                                                type="button"
                                                class="rc-icon-button is-danger"
                                                data-history-action="delete"
                                                title="Hapus riwayat"
                                                aria-label="Hapus riwayat"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="rc-empty-row">
                                <td colspan="8">
                                    <div class="rc-empty">
                                        <div class="rc-empty-icon">
                                            <i class="fa-solid {{ $hasFilter ? 'fa-magnifying-glass' : 'fa-clock-rotate-left' }}"></i>
                                        </div>

                                        <h4>
                                            {{ $hasFilter ? 'Riwayat tidak ditemukan' : 'Belum ada riwayat cuti' }}
                                        </h4>

                                        <p>
                                            @if($hasFilter)
                                                Coba gunakan kata kunci atau filter yang berbeda.
                                            @else
                                                Belum terdapat riwayat cuti pegawai yang tercatat.
                                            @endif
                                        </p>

                                        @if($hasFilter)
                                            <button
                                                type="button"
                                                class="rc-button rc-button-secondary"
                                                data-reset-filter
                                                style="margin-top: 15px"
                                            >
                                                <i class="fa-solid fa-rotate-left"></i>
                                                Reset Filter
                                            </button>
                                        @elseif(!$isLocked)
                                            <button
                                                type="button"
                                                class="rc-button rc-button-primary"
                                                data-open-create
                                                style="margin-top: 15px"
                                            >
                                                <i class="fa-solid fa-plus"></i>
                                                Tambah Riwayat
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rc-pagination">
                <div class="rc-pagination-info">
                    @if($items->count() > 0)
                        Menampilkan
                        {{ $number($items->firstItem()) }}
                        –
                        {{ $number($items->lastItem()) }}
                        dari
                        {{ $number($items->total()) }}
                        data
                    @else
                        Menampilkan 0 data
                    @endif
                </div>

                @if($items->hasPages())
                    <nav class="rc-pagination-links" aria-label="Pagination riwayat cuti">
                        @if($items->onFirstPage())
                            <span class="rc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-left"></i>
                            </span>
                        @else
                            <a
                                href="{{ $pageUrl($items->currentPage() - 1) }}"
                                class="rc-page-link"
                                data-page="{{ $items->currentPage() - 1 }}"
                                aria-label="Halaman sebelumnya"
                            >
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        @endif

                        @php
                            $previousPage = null;
                        @endphp

                        @foreach($paginationPages as $page)
                            @if($previousPage !== null && $page > $previousPage + 1)
                                <span class="rc-page-ellipsis">…</span>
                            @endif

                            @if($page === $items->currentPage())
                                <span class="rc-page-link is-current" aria-current="page">
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $pageUrl($page) }}"
                                    class="rc-page-link"
                                    data-page="{{ $page }}"
                                >
                                    {{ $page }}
                                </a>
                            @endif

                            @php
                                $previousPage = $page;
                            @endphp
                        @endforeach

                        @if($items->hasMorePages())
                            <a
                                href="{{ $pageUrl($items->currentPage() + 1) }}"
                                class="rc-page-link"
                                data-page="{{ $items->currentPage() + 1 }}"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <span class="rc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>

    <dialog
        class="rc-dialog"
        id="rcFormDialog"
        aria-labelledby="rcFormTitle"
    >
        <form
            method="POST"
            action="{{ route('master.riwayat-cuti.store', [], false) }}"
            id="rcHistoryForm"
            data-mutation-form
        >
            @csrf

            <input
                type="hidden"
                name="_method"
                id="rcFormMethod"
                value="PUT"
                disabled
            >

            <input
                type="hidden"
                name="_form_mode"
                id="rcFormMode"
                value="create"
            >

            <input
                type="hidden"
                name="_history_id"
                id="rcHistoryId"
                value=""
            >

            <div class="rc-dialog-heading">
                <div class="rc-dialog-icon">
                    <i class="fa-solid fa-calendar-plus" id="rcFormIcon"></i>
                </div>

                <div class="rc-dialog-title">
                    <h3 id="rcFormTitle">Tambah Riwayat Cuti</h3>

                    <p id="rcFormSubtitle">
                        Catat riwayat cuti terdahulu milik pegawai.
                    </p>
                </div>

                <button
                    type="button"
                    class="rc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="rc-dialog-body">
                <div class="rc-notice rc-notice-danger" id="rcFormErrors" hidden>
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div data-form-error-text></div>
                </div>

                @include('master.riwayat-cuti._form', ['item' => null])
            </div>

            <div class="rc-dialog-footer">
                <button
                    type="button"
                    class="rc-button rc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="rc-button rc-button-primary"
                    id="rcFormSubmit"
                >
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Riwayat</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog
        class="rc-dialog"
        id="rcDetailDialog"
        aria-labelledby="rcDetailTitle"
    >
        <div class="rc-dialog-heading">
            <div class="rc-dialog-icon">
                <i class="fa-solid fa-file-lines"></i>
            </div>

            <div class="rc-dialog-title">
                <h3 id="rcDetailTitle">Detail Riwayat Cuti</h3>

                <p>
                    Informasi lengkap riwayat cuti pegawai.
                </p>
            </div>

            <button
                type="button"
                class="rc-dialog-close"
                data-close-dialog
                aria-label="Tutup"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="rc-dialog-body">
            <div class="rc-detail-summary">
                <div class="rc-avatar" data-detail="initials"></div>

                <div>
                    <div class="rc-name" data-detail="pegawai"></div>

                    <span class="rc-subtext" data-detail="nip"></span>
                </div>
            </div>

            <div class="rc-detail-grid">
                <div class="rc-form-full">
                    <span class="rc-detail-label">Jenis Cuti</span>

                    <div class="rc-detail-value" data-detail="jenis"></div>
                </div>

                <div>
                    <span class="rc-detail-label">Tanggal Mulai</span>

                    <div class="rc-detail-value" data-detail="mulai_label"></div>
                </div>

                <div>
                    <span class="rc-detail-label">Tanggal Selesai</span>

                    <div class="rc-detail-value" data-detail="selesai_label"></div>
                </div>

                <div>
                    <span class="rc-detail-label">Durasi Kalender</span>

                    <div class="rc-detail-value" data-detail="durasi"></div>
                </div>

                <div>
                    <span class="rc-detail-label">Nomor Dokumen</span>

                    <div class="rc-detail-value" data-detail="nomor_dokumen"></div>
                </div>
            </div>

            <div>
                <span class="rc-detail-label">Keterangan</span>

                <div
                    class="rc-detail-description"
                    data-detail="keterangan"
                ></div>
            </div>
        </div>

        <div class="rc-dialog-footer">
            <button
                type="button"
                class="rc-button rc-button-secondary"
                data-close-dialog
            >
                Tutup
            </button>
        </div>
    </dialog>

    <dialog
        class="rc-dialog"
        id="rcDeleteDialog"
        aria-labelledby="rcDeleteTitle"
    >
        <form method="POST" id="rcDeleteForm" data-mutation-form>
            @csrf
            @method('DELETE')

            <div class="rc-dialog-heading">
                <div class="rc-dialog-icon is-danger">
                    <i class="fa-solid fa-trash-can"></i>
                </div>

                <div class="rc-dialog-title">
                    <h3 id="rcDeleteTitle">Hapus Riwayat Cuti</h3>

                    <p>
                        Konfirmasi penghapusan data riwayat pegawai.
                    </p>
                </div>

                <button
                    type="button"
                    class="rc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="rc-dialog-body">
                <div class="rc-detail-summary">
                    <div class="rc-avatar" data-delete="initials"></div>

                    <div>
                        <div class="rc-name" data-delete="pegawai"></div>

                        <span class="rc-subtext" data-delete="jenis"></span>

                        <span class="rc-subtext" data-delete="periode"></span>
                    </div>
                </div>

                <div class="rc-notice rc-notice-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i>

                    <div>
                        Riwayat cuti yang dihapus tidak dapat dikembalikan.
                        Pastikan data yang dipilih sudah benar.
                    </div>
                </div>
            </div>

            <div class="rc-dialog-footer">
                <button
                    type="button"
                    class="rc-button rc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="rc-button rc-button-danger"
                >
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Hapus Riwayat</span>
                </button>
            </div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('riwayatCutiPage');

        if (!root) {
            return;
        }

        const filterForm = document.getElementById('rcFilterForm');
        const searchInput = document.getElementById('rcSearchInput');
        const clearSearch = document.getElementById('rcClearSearch');
        const resetFilter = document.getElementById('rcResetFilter');
        const loading = document.getElementById('rcLoading');
        const ajaxError = document.getElementById('rcAjaxError');
        const retryButton = document.getElementById('rcRetryButton');

        const formDialog = document.getElementById('rcFormDialog');
        const historyForm = document.getElementById('rcHistoryForm');
        const formMethod = document.getElementById('rcFormMethod');
        const formMode = document.getElementById('rcFormMode');
        const historyId = document.getElementById('rcHistoryId');
        const formTitle = document.getElementById('rcFormTitle');
        const formSubtitle = document.getElementById('rcFormSubtitle');
        const formIcon = document.getElementById('rcFormIcon');
        const formErrors = document.getElementById('rcFormErrors');
        const formSubmit = document.getElementById('rcFormSubmit');

        const detailDialog = document.getElementById('rcDetailDialog');
        const deleteDialog = document.getElementById('rcDeleteDialog');
        const deleteForm = document.getElementById('rcDeleteForm');

        const storeUrl = {{ \Illuminate\Support\Js::from(route('master.riwayat-cuti.store', [], false)) }};

        const oldInput = {{ \Illuminate\Support\Js::from(session()->getOldInput()) }};

        const validationErrors = {{ \Illuminate\Support\Js::from($errors->all()) }};

        const today = {{ \Illuminate\Support\Js::from(now()->format('Y-m-d')) }};

        const numberFormat = new Intl.NumberFormat('id-ID');

        let isLocked = {{ \Illuminate\Support\Js::from($isLocked) }};
        let debounceTimer = null;
        let requestController = null;
        let requestSequence = 0;
        let lastRequestedUrl = null;
        let lastHistoryMode = 'replace';

        function normalizeUrl(value) {
            const source = new URL(
                value,
                window.location.origin
            );

            return new URL(
                source.pathname + source.search,
                window.location.origin
            );
        }

        function buildUrl(page = 1) {
            const url = new URL(
                window.location.pathname,
                window.location.origin
            );

            const data = new FormData(filterForm);

            for (const [name, value] of data.entries()) {
                const normalized = String(value).trim();

                if (normalized !== '') {
                    url.searchParams.set(name, normalized);
                }
            }

            if (page > 1) {
                url.searchParams.set('page', page);
            }

            return url;
        }

        function syncFilterFromUrl() {
            const params = new URLSearchParams(
                window.location.search
            );

            filterForm.querySelectorAll(
                'input[name], select[name]'
            ).forEach(function (input) {
                input.value = params.get(input.name) || '';
            });

            clearSearch.hidden = searchInput.value === '';
        }

        function setLoading(active) {
            const results = document.getElementById('rcResults');

            loading.hidden = !active;

            results.classList.toggle('is-loading', active);

            results.setAttribute(
                'aria-busy',
                active ? 'true' : 'false'
            );
        }

        async function loadResults(value, historyMode = 'replace') {
            const url = normalizeUrl(value);

            lastRequestedUrl = url;
            lastHistoryMode = historyMode;

            if (requestController) {
                requestController.abort();
            }

            const sequence = ++requestSequence;

            requestController = new AbortController();

            ajaxError.hidden = true;

            setLoading(true);

            try {
                const response = await fetch(url.toString(), {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'text/html'
                    },
                    signal: requestController.signal
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const html = await response.text();

                const parsed = new DOMParser().parseFromString(
                    html,
                    'text/html'
                );

                const requiredIds = [
                    'rcStats',
                    'rcResults',
                    'rcLockNotice',
                    'rcAddButton'
                ];

                if (requiredIds.some(id => !parsed.getElementById(id))) {
                    throw new Error('Respons halaman riwayat tidak valid.');
                }

                if (sequence !== requestSequence) {
                    return;
                }

                requiredIds.forEach(function (id) {
                    document.getElementById(id).replaceWith(
                        document.importNode(
                            parsed.getElementById(id),
                            true
                        )
                    );
                });

                isLocked = document.getElementById(
                    'rcLockNotice'
                ).dataset.locked === '1';

                if (historyMode === 'push') {
                    window.history.pushState(
                        {},
                        '',
                        url.pathname + url.search
                    );
                } else if (historyMode === 'replace') {
                    window.history.replaceState(
                        {},
                        '',
                        url.pathname + url.search
                    );
                }
            } catch (error) {
                if (
                    error.name === 'AbortError'
                    || sequence !== requestSequence
                ) {
                    return;
                }

                console.error(
                    'Gagal memuat riwayat cuti:',
                    error
                );

                ajaxError.hidden = false;
            } finally {
                if (sequence === requestSequence) {
                    setLoading(false);
                }
            }
        }

        function applyFilters() {
            window.clearTimeout(debounceTimer);

            if (!filterForm.checkValidity()) {
                return;
            }

            loadResults(buildUrl(), 'replace');
        }

        function resetFilters() {
            filterForm.querySelectorAll(
                'input[name], select[name]'
            ).forEach(function (input) {
                input.value = '';
            });

            clearSearch.hidden = true;

            applyFilters();
        }

        searchInput.addEventListener('input', function () {
            clearSearch.hidden = searchInput.value === '';

            window.clearTimeout(debounceTimer);

            debounceTimer = window.setTimeout(
                applyFilters,
                350
            );
        });

        filterForm.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', applyFilters);
        });

        filterForm.addEventListener('submit', function (event) {
            event.preventDefault();

            applyFilters();
        });

        clearSearch.addEventListener('click', function () {
            searchInput.value = '';
            clearSearch.hidden = true;

            searchInput.focus();

            applyFilters();
        });

        resetFilter.addEventListener('click', function (event) {
            event.preventDefault();

            resetFilters();
        });

        retryButton.addEventListener('click', function () {
            if (lastRequestedUrl) {
                loadResults(
                    lastRequestedUrl,
                    lastHistoryMode
                );
            }
        });

        window.addEventListener('popstate', function () {
            window.clearTimeout(debounceTimer);

            syncFilterFromUrl();

            loadResults(
                window.location.href,
                'none'
            );
        });

        function openDialog(dialog) {
            if (dialog && !dialog.open) {
                dialog.showModal();
            }
        }

        function getHistory(button) {
            const row = button.closest('[data-history]');

            if (!row) {
                return null;
            }

            try {
                return JSON.parse(row.dataset.history);
            } catch (error) {
                console.error('Data riwayat tidak valid:', error);

                return null;
            }
        }

        function setField(name, value) {
            const field = historyForm.elements.namedItem(name);

            if (field) {
                field.value = value ?? '';
            }
        }

        function updateDuration() {
            const startInput = historyForm.elements.namedItem(
                'tanggal_mulai'
            );

            const endInput = historyForm.elements.namedItem(
                'tanggal_selesai'
            );

            const preview = document.getElementById(
                'rcDurationValue'
            );

            if (!startInput || !endInput) {
                return;
            }

            startInput.max = today;
            endInput.max = today;
            endInput.min = startInput.value || '';

            endInput.setCustomValidity('');

            if (preview) {
                preview.textContent = '—';
            }

            if (!startInput.value || !endInput.value) {
                return;
            }

            if (endInput.value < startInput.value) {
                endInput.setCustomValidity(
                    'Tanggal selesai tidak boleh sebelum tanggal mulai.'
                );

                return;
            }

            const start = Date.parse(
                startInput.value + 'T00:00:00Z'
            );

            const end = Date.parse(
                endInput.value + 'T00:00:00Z'
            );

            const duration = Math.round(
                (end - start) / 86400000
            ) + 1;

            if (preview && Number.isFinite(duration)) {
                preview.textContent =
                    numberFormat.format(duration) + ' hari kalender';
            }
        }

        function openHistoryForm(mode, data = null, restored = null) {
            if (isLocked) {
                return;
            }

            const editing = mode === 'edit';

            if (editing && !data) {
                return;
            }

            historyForm.reset();

            formErrors.hidden = true;

            formMode.value = mode;

            historyId.value = editing ? data.id : '';

            formMethod.disabled = !editing;

            historyForm.action = normalizeUrl(
                editing ? data.update_url : storeUrl
            ).toString();

            formTitle.textContent = editing
                ? 'Ubah Riwayat Cuti'
                : 'Tambah Riwayat Cuti';

            formSubtitle.textContent = editing
                ? 'Perbarui informasi riwayat cuti pegawai.'
                : 'Catat riwayat cuti terdahulu milik pegawai.';

            formIcon.className = editing
                ? 'fa-solid fa-pen-to-square'
                : 'fa-solid fa-calendar-plus';

            formSubmit.querySelector('span').textContent = editing
                ? 'Simpan Perubahan'
                : 'Simpan Riwayat';

            const values = restored || data || {};

            [
                'pegawai_id',
                'jenis_cuti_id',
                'tanggal_mulai',
                'tanggal_selesai',
                'nomor_dokumen',
                'keterangan'
            ].forEach(function (name) {
                setField(name, values[name]);
            });

            if (restored && validationErrors.length > 0) {
                formErrors.querySelector(
                    '[data-form-error-text]'
                ).textContent = validationErrors.join(' ');

                formErrors.hidden = false;
            }

            updateDuration();

            openDialog(formDialog);
        }

        function openDetail(data) {
            detailDialog.querySelectorAll(
                '[data-detail]'
            ).forEach(function (element) {
                const key = element.dataset.detail;

                let value = data[key];

                if (key === 'durasi') {
                    value = data.durasi !== null
                        ? numberFormat.format(data.durasi) + ' hari kalender'
                        : '—';
                }

                if (key === 'nip') {
                    value = 'NIP: ' + (data.nip || '-');
                }

                element.textContent = value || '—';
            });

            openDialog(detailDialog);
        }

        function openDelete(data) {
            if (isLocked) {
                return;
            }

            deleteForm.action = normalizeUrl(
                data.delete_url
            ).toString();

            deleteDialog.querySelector(
                '[data-delete="initials"]'
            ).textContent = data.initials;

            deleteDialog.querySelector(
                '[data-delete="pegawai"]'
            ).textContent = data.pegawai;

            deleteDialog.querySelector(
                '[data-delete="jenis"]'
            ).textContent = data.jenis;

            deleteDialog.querySelector(
                '[data-delete="periode"]'
            ).textContent =
                data.mulai_label + ' s.d. ' + data.selesai_label;

            openDialog(deleteDialog);
        }

        root.addEventListener('click', function (event) {
            const pageLink = event.target.closest('a[data-page]');

            if (
                pageLink
                && !event.ctrlKey
                && !event.metaKey
                && !event.shiftKey
                && !event.altKey
            ) {
                event.preventDefault();

                window.clearTimeout(debounceTimer);

                loadResults(pageLink.href, 'push');

                return;
            }

            if (event.target.closest('[data-reset-filter]')) {
                resetFilters();

                return;
            }

            if (event.target.closest('[data-open-create]')) {
                openHistoryForm('create');

                return;
            }

            const closeButton = event.target.closest(
                '[data-close-dialog]'
            );

            if (closeButton) {
                closeButton.closest('dialog')?.close();

                return;
            }

            const actionButton = event.target.closest(
                '[data-history-action]'
            );

            if (!actionButton) {
                return;
            }

            const data = getHistory(actionButton);

            if (!data) {
                return;
            }

            switch (actionButton.dataset.historyAction) {
                case 'detail':
                    openDetail(data);
                    break;

                case 'edit':
                    openHistoryForm('edit', data);
                    break;

                case 'delete':
                    openDelete(data);
                    break;
            }
        });

        historyForm.querySelectorAll(
            '[name="tanggal_mulai"], [name="tanggal_selesai"]'
        ).forEach(function (input) {
            input.addEventListener('change', updateDuration);
            input.addEventListener('input', updateDuration);
        });

        root.querySelectorAll('dialog').forEach(function (dialog) {
            dialog.addEventListener('cancel', function (event) {
                if (
                    dialog.querySelector(
                        '[data-mutation-form][data-submitting="true"]'
                    )
                ) {
                    event.preventDefault();
                }
            });
        });

        root.querySelectorAll(
            '[data-mutation-form]'
        ).forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (
                    isLocked
                    || form.dataset.submitting === 'true'
                ) {
                    event.preventDefault();

                    return;
                }

                if (form === historyForm) {
                    updateDuration();

                    if (!form.reportValidity()) {
                        event.preventDefault();

                        return;
                    }
                }

                form.dataset.submitting = 'true';

                form.querySelectorAll(
                    'button[type="submit"]'
                ).forEach(function (button) {
                    button.dataset.originalHtml = button.innerHTML;

                    button.disabled = true;

                    button.innerHTML =
                        '<i class="fa-solid fa-spinner fa-spin"></i>'
                        + '<span>Memproses...</span>';
                });

                form.querySelectorAll(
                    '[data-close-dialog]'
                ).forEach(function (button) {
                    button.disabled = true;
                });
            });
        });

        function restoreMutationForms() {
            root.querySelectorAll(
                '[data-mutation-form][data-submitting="true"]'
            ).forEach(function (form) {
                delete form.dataset.submitting;

                form.querySelectorAll(
                    'button[type="submit"]'
                ).forEach(function (button) {
                    if (button.dataset.originalHtml) {
                        button.innerHTML = button.dataset.originalHtml;
                    }

                    button.disabled = false;
                });

                form.querySelectorAll(
                    '[data-close-dialog]'
                ).forEach(function (button) {
                    button.disabled = false;
                });
            });
        }

        window.addEventListener('pageshow', function (event) {
            restoreMutationForms();

            if (event.persisted) {
                root.querySelectorAll(
                    'dialog[open]'
                ).forEach(function (dialog) {
                    dialog.close();
                });

                syncFilterFromUrl();

                loadResults(
                    window.location.href,
                    'none'
                );
            }
        });

        if (
            !isLocked
            && validationErrors.length > 0
            && oldInput
            && oldInput._form_mode
        ) {
            if (oldInput._form_mode === 'create') {
                openHistoryForm(
                    'create',
                    null,
                    oldInput
                );
            } else if (oldInput._form_mode === 'edit') {
                const rows = Array.from(
                    root.querySelectorAll('[data-history]')
                );

                const row = rows.find(function (element) {
                    try {
                        const data = JSON.parse(
                            element.dataset.history
                        );

                        return String(data.id)
                            === String(oldInput._history_id);
                    } catch (error) {
                        return false;
                    }
                });

                if (row) {
                    openHistoryForm(
                        'edit',
                        JSON.parse(row.dataset.history),
                        oldInput
                    );
                }
            }
        }
    });
</script>
@endpush
