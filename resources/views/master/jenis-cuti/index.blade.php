
@extends('layouts.app')

@section('title', 'Jenis Cuti')

@push('styles')
<style>
    .cuti-type {
        --ct-primary: #0875a5;
        --ct-dark: #075d85;
        --ct-text: #202b36;
        --ct-muted: #64748b;
        --ct-border: #e2e8ed;
        width: 100%;
        min-width: 0;
        padding: 24px 28px 32px;
        color: var(--ct-text);
    }

    .cuti-type *,
    .cuti-type *::before,
    .cuti-type *::after {
        box-sizing: border-box;
    }

    .cuti-type [hidden] {
        display: none !important;
    }

    .ct-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .ct-eyebrow {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--ct-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: 1px;
    }

    .ct-eyebrow-dot {
        width: 9px;
        height: 9px;
        background: #10b981;
        border-radius: 50%;
    }

    .ct-header h1 {
        margin: 7px 0 0;
        font-size: 30px;
        font-weight: 750;
        line-height: 1.3;
        letter-spacing: -.8px;
        color: var(--ct-text);
    }

    .ct-header p {
        margin: 7px 0 0;
        color: var(--ct-muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .ct-header-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 13px 16px;
        border: 1px solid #d6eaf3;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--ct-primary);
        font-size: 13px;
        font-weight: 650;
        white-space: nowrap;
    }

    .ct-panel {
        min-width: 0;
        padding: 24px;
        margin-bottom: 20px;
        border: 1px solid var(--ct-border);
        border-radius: 13px;
        background: #fff;
    }

    .ct-section-heading {
        margin-bottom: 20px;
    }

    .ct-section-label {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 7px;
        color: var(--ct-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .6px;
        text-transform: uppercase;
    }

    .ct-section-heading h2 {
        margin: 0;
        font-size: 21px;
        font-weight: 750;
        line-height: 1.4;
    }

    .ct-section-heading p {
        margin: 5px 0 0;
        color: var(--ct-muted);
        font-size: 13px;
        line-height: 1.7;
    }

    .ct-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .ct-stat {
        display: flex;
        align-items: center;
        gap: 15px;
        min-width: 0;
        min-height: 112px;
        padding: 18px;
        border-left: 4px solid #0891b2;
        border-radius: 13px;
        background: #e6f4fa;
    }

    .ct-stat.is-active {
        border-left-color: #10a578;
        background: #e7f8f0;
    }

    .ct-stat.is-inactive {
        border-left-color: #e5a529;
        background: #fcf6e5;
    }

    .ct-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .75);
        color: var(--ct-primary);
        font-size: 19px;
    }

    .ct-stat.is-active .ct-stat-icon {
        color: #10a578;
    }

    .ct-stat.is-inactive .ct-stat-icon {
        color: #c28a17;
    }

    .ct-stat-label {
        color: #475569;
        font-size: 13px;
        font-weight: 650;
    }

    .ct-stat-value {
        margin: 3px 0;
        color: var(--ct-text);
        font-size: 31px;
        font-weight: 750;
        line-height: 1.2;
    }

    .ct-stat-description {
        color: var(--ct-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .ct-toolbar {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) minmax(0, 1fr) auto;
        align-items: end;
        gap: 12px;
        padding: 17px;
        margin-bottom: 25px;
        border: 1px solid #e4ebf0;
        border-radius: 13px;
        background: #f4f8fa;
    }

    .ct-field {
        min-width: 0;
    }

    .ct-field label {
        display: block;
        margin-bottom: 7px;
        color: #475569;
        font-size: 12px;
        font-weight: 650;
    }

    .ct-search {
        position: relative;
    }

    .ct-search > i {
        position: absolute;
        top: 50%;
        left: 14px;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .ct-input,
    .ct-select {
        display: block;
        width: 100%;
        height: 45px;
        padding: 0 13px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        background: #fff;
        color: var(--ct-text);
        font: inherit;
        font-size: 13px;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }

    .ct-search .ct-input {
        padding-left: 39px;
        padding-right: 38px;
    }

    .ct-input:focus,
    .ct-select:focus {
        border-color: var(--ct-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .09);
    }

    .ct-clear {
        position: absolute;
        top: 50%;
        right: 9px;
        transform: translateY(-50%);
        display: flex;
        align-items: center;
        justify-content: center;
        width: 27px;
        height: 27px;
        padding: 0;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: var(--ct-muted);
        cursor: pointer;
    }

    .ct-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 45px;
        height: 45px;
        padding: 0;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        background: #fff;
        color: var(--ct-primary);
        cursor: pointer;
    }

    .ct-clear:hover,
    .ct-reset:hover {
        background: #e8f5fa;
    }

    .ct-table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 17px;
    }

    .ct-table-heading h3 {
        margin: 0;
        font-size: 20px;
        font-weight: 750;
        line-height: 1.4;
    }

    .ct-table-heading p {
        margin: 5px 0 0;
        color: var(--ct-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .ct-table-tools {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .ct-count {
        display: inline-flex;
        align-items: center;
        padding: 8px 11px;
        border: 1px solid #e2e8ed;
        border-radius: 8px;
        background: #f4f7f9;
        color: var(--ct-muted);
        font-size: 12px;
        font-weight: 650;
        white-space: nowrap;
    }

    .ct-button {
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
        transition: background .2s, color .2s;
    }

    .ct-button-primary {
        background: var(--ct-primary);
        color: #fff;
    }

    .ct-button-primary:hover {
        background: var(--ct-dark);
        color: #fff;
    }

    .ct-button-secondary {
        border-color: #dce5eb;
        background: #fff;
        color: #475569;
    }

    .ct-button-secondary:hover {
        background: #f4f7f9;
        color: var(--ct-primary);
    }

    .ct-button-danger {
        background: #dc2626;
        color: #fff;
    }

    .ct-button-danger:hover {
        background: #b91c1c;
    }

    .ct-button-warning {
        background: #d97706;
        color: #fff;
    }

    .ct-button-warning:hover {
        background: #b45309;
    }

    .ct-button-success {
        background: #059669;
        color: #fff;
    }

    .ct-button-success:hover {
        background: #047857;
    }

    .ct-table-wrap {
        overflow-x: auto;
        border: 1px solid var(--ct-border);
        border-radius: 13px;
    }

    .ct-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .ct-table thead {
        background: #f6f8fa;
    }

    .ct-table th {
        padding: 15px 13px;
        border-bottom: 1px solid var(--ct-border);
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .ct-table td {
        padding: 19px 13px;
        border-bottom: 1px solid #edf1f5;
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
        vertical-align: middle;
    }

    .ct-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .ct-table tbody tr:hover {
        background: #fafcfd;
    }

    .ct-table th:first-child,
    .ct-table td:first-child {
        width: 48px;
        text-align: center;
    }

    .ct-table th:last-child,
    .ct-table td:last-child {
        width: 145px;
        text-align: center;
    }

    .ct-type-identity {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 165px;
    }

    .ct-type-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 40px;
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #e8f5fa;
        color: var(--ct-primary);
        font-size: 16px;
    }

    .ct-type-name {
        color: var(--ct-text);
        font-size: 13px;
        font-weight: 700;
        line-height: 1.5;
    }

    .ct-type-code {
        margin-top: 3px;
        color: var(--ct-muted);
        font-size: 11px;
    }

    .ct-category-label {
        display: inline-flex;
        align-items: center;
        padding: 5px 9px;
        border-radius: 7px;
        background: #edf5f9;
        color: #0875a5;
        font-size: 11px;
        font-weight: 650;
        line-height: 1.5;
    }

    .ct-quota {
        color: var(--ct-text);
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
    }

    .ct-quota-description {
        margin-top: 3px;
        color: var(--ct-muted);
        font-size: 10px;
        line-height: 1.5;
    }

    .ct-unlimited {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #0875a5;
        font-size: 12px;
        font-weight: 650;
        white-space: nowrap;
    }

    .ct-status {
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

    .ct-status::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .ct-status.is-active {
        background: #e4f7ec;
        color: #15803d;
    }

    .ct-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
    }

    .ct-action {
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
        color: var(--ct-primary);
        font-size: 13px;
        text-decoration: none;
        cursor: pointer;
        transition: background .2s, color .2s;
    }

    .ct-action:hover {
        background: var(--ct-primary);
        color: #fff;
    }

    .ct-action.is-warning {
        border-color: #f0e4c8;
        background: #fcf6e5;
        color: #b7791f;
    }

    .ct-action.is-warning:hover {
        background: #d97706;
        color: #fff;
    }

    .ct-action.is-success {
        border-color: #d5ebdf;
        background: #e7f8f0;
        color: #059669;
    }

    .ct-action.is-success:hover {
        background: #059669;
        color: #fff;
    }

    .ct-action.is-danger {
        border-color: #f4dede;
        background: #fff1f2;
        color: #dc2626;
    }

    .ct-action.is-danger:hover {
        background: #dc2626;
        color: #fff;
    }

    .ct-action:disabled {
        border-color: #e2e8ed;
        background: #f4f6f8;
        color: #b6c1cc;
        cursor: not-allowed;
    }

    .ct-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 235px;
        padding: 25px;
        text-align: center;
    }

    .ct-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 58px;
        height: 58px;
        margin-bottom: 14px;
        border-radius: 15px;
        background: #edf5f9;
        color: var(--ct-primary);
        font-size: 23px;
    }

    .ct-empty h4 {
        margin: 0;
        color: var(--ct-text);
        font-size: 15px;
        font-weight: 700;
    }

    .ct-empty p {
        margin: 7px 0 0;
        color: var(--ct-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .ct-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 17px;
        color: var(--ct-muted);
        font-size: 12px;
    }

    .ct-pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
    }

    .ct-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 34px;
        padding: 0 8px;
        border: 1px solid #e2e8ed;
        border-radius: 8px;
        background: #fff;
        color: #475569;
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
    }

    .ct-page-link:hover {
        border-color: var(--ct-primary);
        color: var(--ct-primary);
    }

    .ct-page-link.is-current {
        border-color: var(--ct-primary);
        background: var(--ct-primary);
        color: #fff;
    }

    .ct-page-link.is-disabled {
        background: #f6f8fa;
        color: #cbd5e1;
        cursor: default;
    }

    .ct-alert {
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

    .ct-alert.is-error {
        border-color: #f4d5d5;
        background: #fff1f2;
        color: #b91c1c;
    }

    .ct-alert i {
        margin-top: 4px;
    }

    .ct-alert ul {
        margin: 0;
        padding-left: 17px;
    }

    .ct-loading {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: -10px 0 17px;
        color: var(--ct-primary);
        font-size: 12px;
    }

    .ct-results {
        transition: opacity .2s;
    }

    .ct-results.is-loading {
        opacity: .45;
        pointer-events: none;
    }

    .ct-mobile-label {
        display: none;
    }

    .ct-dialog {
        width: min(490px, calc(100% - 32px));
        max-height: calc(100dvh - 40px);
        padding: 0;
        margin: auto;
        overflow: auto;
        border: 1px solid var(--ct-border);
        border-radius: 15px;
        background: #fff;
        color: var(--ct-text);
        box-shadow: 0 20px 70px rgba(15, 23, 42, .18);
    }

    .ct-dialog::backdrop {
        background: rgba(15, 23, 42, .45);
        backdrop-filter: blur(2px);
    }

    .ct-dialog-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
        padding: 22px 24px;
        border-bottom: 1px solid #e8edf1;
    }

    .ct-dialog-heading {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .ct-dialog-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--ct-primary);
        font-size: 18px;
    }

    .ct-dialog-icon.is-danger {
        background: #fff1f2;
        color: #dc2626;
    }

    .ct-dialog-icon.is-warning {
        background: #fcf6e5;
        color: #d97706;
    }

    .ct-dialog-icon.is-success {
        background: #e7f8f0;
        color: #059669;
    }

    .ct-dialog-header h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 750;
    }

    .ct-dialog-header p {
        margin: 5px 0 0;
        color: var(--ct-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .ct-dialog-close {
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
        color: var(--ct-muted);
        cursor: pointer;
    }

    .ct-dialog-body {
        padding: 23px 24px;
    }

    .ct-dialog-message {
        margin: 0;
        color: #475569;
        font-size: 13px;
        line-height: 1.8;
    }

    .ct-dialog-name {
        color: var(--ct-text);
        font-weight: 750;
    }

    .ct-dialog-notice {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px;
        margin-top: 16px;
        border: 1px solid #e2e8ed;
        border-radius: 9px;
        background: #f4f8fa;
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
    }

    .ct-dialog-notice.is-danger {
        border-color: #f3d8d8;
        background: #fff5f5;
        color: #b91c1c;
    }

    .ct-dialog-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 9px;
        padding: 17px 24px;
        border-top: 1px solid #e8edf1;
        background: #fafcfd;
    }

    .ct-button:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    @media (max-width: 1100px) {
        .ct-toolbar {
            grid-template-columns: repeat(2, minmax(0, 1fr)) auto;
        }

        .ct-toolbar .ct-field:first-child {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 991.98px) {
        .cuti-type {
            padding: 20px;
        }

        .ct-stat {
            padding: 14px;
            gap: 10px;
        }

        .ct-stat-icon {
            flex-basis: 40px;
            width: 40px;
            height: 40px;
        }
    }

    @media (max-width: 767.98px) {
        .cuti-type {
            padding: 16px 16px 28px;
        }

        .ct-header {
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .ct-header h1 {
            font-size: 24px;
        }

        .ct-header p {
            font-size: 12px;
        }

        .ct-header-badge {
            padding: 9px 12px;
            font-size: 11px;
        }

        .ct-panel {
            padding: 16px;
            margin-bottom: 15px;
            border-radius: 12px;
        }

        .ct-section-heading h2 {
            font-size: 18px;
        }

        .ct-section-heading p {
            font-size: 12px;
        }

        .ct-stats {
            gap: 7px;
        }

        .ct-stat {
            flex-direction: column;
            align-items: flex-start;
            gap: 9px;
            min-height: 126px;
            padding: 11px 9px;
            border-left-width: 3px;
            border-radius: 10px;
        }

        .ct-stat-icon {
            flex: 0 0 32px;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 14px;
        }

        .ct-stat-label {
            font-size: 10px;
            line-height: 1.5;
        }

        .ct-stat-value {
            font-size: 25px;
        }

        .ct-stat-description {
            font-size: 9px;
        }

        .ct-toolbar {
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
            gap: 9px;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 11px;
        }

        .ct-toolbar .ct-field:first-child {
            grid-column: 1 / -1;
        }

        .ct-select {
            padding: 0 8px;
            font-size: 11px;
        }

        .ct-table-heading {
            flex-wrap: wrap;
            gap: 12px;
        }

        .ct-table-heading h3 {
            font-size: 18px;
        }

        .ct-table-tools {
            width: 100%;
        }

        .ct-table-tools .ct-count {
            margin-right: auto;
        }

        .ct-table-tools .ct-button {
            padding: 9px 11px;
            font-size: 11px;
        }

        .ct-table-wrap {
            overflow: visible;
            border: 0;
            border-radius: 0;
        }

        .ct-table,
        .ct-table tbody {
            display: block;
            width: 100%;
        }

        .ct-table thead {
            display: none;
        }

        .ct-table tbody tr.ct-data-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 14px;
            margin-bottom: 11px;
            border: 1px solid var(--ct-border);
            border-radius: 11px;
            background: #fff;
        }

        .ct-table tbody tr.ct-data-row td {
            display: block;
            width: auto;
            min-width: 0;
            padding: 0;
            border: 0;
            text-align: left;
        }

        .ct-table tbody tr.ct-data-row td:first-child {
            display: none;
        }

        .ct-table tbody tr.ct-data-row td.ct-identity-cell {
            grid-column: 1 / -1;
            padding-bottom: 12px;
            border-bottom: 1px solid #edf1f5;
        }

        .ct-table tbody tr.ct-data-row td.ct-action-cell {
            display: flex;
            grid-column: 1 / -1;
            align-items: center;
            justify-content: flex-end;
            padding-top: 12px;
            border-top: 1px solid #edf1f5;
        }

        .ct-type-identity {
            min-width: 0;
        }

        .ct-mobile-label {
            display: block;
            margin-bottom: 5px;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 650;
        }

        .ct-empty-row {
            display: block;
            border: 1px dashed #dce5eb;
            border-radius: 11px;
        }

        .ct-table tbody .ct-empty-row td {
            display: block;
            width: 100%;
            padding: 0;
            border: 0;
        }

        .ct-footer {
            font-size: 11px;
        }

        .ct-dialog-header,
        .ct-dialog-body,
        .ct-dialog-footer {
            padding: 17px;
        }
    }
</style>
@endpush

@section('content')
@php
    $daftarJenis = collect($jenisCutis->items());

    $totalJenis = \App\Models\JenisCuti::query()->count();

    $jenisAktif = \App\Models\JenisCuti::query()
        ->where('is_active', true)
        ->count();

    $jenisNonaktif = $totalJenis - $jenisAktif;

    $daftarKategori = \App\Models\KategoriCuti::query()
        ->orderBy('nama')
        ->get();

    $statistik = [
        [
            'label' => 'Total Jenis Cuti',
            'value' => $totalJenis,
            'description' => 'Jenis cuti terdaftar',
            'icon' => 'fa-calendar-days',
            'class' => '',
        ],
        [
            'label' => 'Jenis Cuti Aktif',
            'value' => $jenisAktif,
            'description' => 'Dapat digunakan',
            'icon' => 'fa-circle-check',
            'class' => 'is-active',
        ],
        [
            'label' => 'Jenis Cuti Nonaktif',
            'value' => $jenisNonaktif,
            'description' => 'Tidak digunakan',
            'icon' => 'fa-circle-pause',
            'class' => 'is-inactive',
        ],
    ];

    $labelPeriode = [
        'tahunan' => 'Tahunan',
        'per_kejadian' => 'Per Kejadian',
        'seumur_kerja' => 'Seumur Kerja',
        'tanpa_batas' => 'Tanpa Batas',
    ];

    $labelMetode = [
        'hari_kerja' => 'Hari kerja',
        'hari_kalender' => 'Hari kalender',
    ];
@endphp

<div class="cuti-type" id="cutiType">
    <header class="ct-header">
        <div>
            <div class="ct-eyebrow">
                <span class="ct-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Jenis Cuti</h1>

            <p>Kelola jenis cuti, kuota, dan kebijakan cuti pegawai.</p>
        </div>

        <div class="ct-header-badge" id="ctHeaderBadge">
            <i class="fa-solid fa-calendar-days"></i>

            <span>
                {{ number_format($totalJenis, 0, ',', '.') }} total jenis cuti
            </span>
        </div>
    </header>

    @foreach(['success', 'error'] as $type)
        @if(session($type))
            <div class="ct-alert {{ $type === 'error' ? 'is-error' : '' }}" role="alert">
                <i class="fa-solid {{ $type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' }}"></i>

                <span>{{ session($type) }}</span>
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div class="ct-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="ct-panel" id="ctSummary">
        <div class="ct-section-heading">
            <div class="ct-section-label">
                <i class="fa-solid fa-chart-pie"></i>
                Ringkasan
            </div>

            <h2>Ringkasan Jenis Cuti</h2>

            <p>Informasi jumlah dan status jenis cuti yang tersedia.</p>
        </div>

        <div class="ct-stats">
            @foreach($statistik as $stat)
                <div class="ct-stat {{ $stat['class'] }}">
                    <div class="ct-stat-icon">
                        <i class="fa-solid {{ $stat['icon'] }}"></i>
                    </div>

                    <div>
                        <div class="ct-stat-label">
                            {{ $stat['label'] }}
                        </div>

                        <div class="ct-stat-value">
                            {{ number_format($stat['value'], 0, ',', '.') }}
                        </div>

                        <div class="ct-stat-description">
                            {{ $stat['description'] }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="ct-panel">
        <div class="ct-section-heading">
            <div class="ct-section-label">
                <i class="fa-solid fa-list"></i>
                Data Master
            </div>

            <h2>Pengelolaan Jenis Cuti</h2>

            <p>Atur jenis cuti beserta ketentuan dan kebijakan penggunaannya.</p>
        </div>

        <form
            method="GET"
            action="{{ route('master.jenis-cuti.index') }}"
            class="ct-toolbar"
            id="ctFilterForm"
        >
            <div class="ct-field">
                <label for="ctSearch">Pencarian</label>

                <div class="ct-search">
                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="text"
                        class="ct-input"
                        name="search"
                        id="ctSearch"
                        value="{{ request('search') }}"
                        placeholder="Cari nama atau kode jenis cuti..."
                        autocomplete="off"
                    >

                    <button
                        type="button"
                        class="ct-clear"
                        id="ctClear"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian"
                        @if(!request('search')) hidden @endif
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="ct-field">
                <label for="ctCategoryFilter">Kategori</label>

                <select class="ct-select" id="ctCategoryFilter">
                    <option value="all">Semua Kategori</option>

                    @foreach($daftarKategori as $kategori)
                        <option value="{{ $kategori->id }}">
                            {{ $kategori->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="ct-field">
                <label for="ctStatusFilter">Status</label>

                <select class="ct-select" id="ctStatusFilter">
                    <option value="all">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>

            <button
                type="button"
                class="ct-reset"
                id="ctReset"
                title="Reset filter"
                aria-label="Reset filter"
            >
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </form>

        <div class="ct-loading" id="ctLoading" role="status" hidden>
            <i class="fa-solid fa-spinner fa-spin"></i>
            Memuat data jenis cuti...
        </div>

        <div class="ct-alert is-error" id="ctLoadError" role="alert" hidden>
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                Gagal memuat data jenis cuti.

                <button
                    type="button"
                    class="ct-button ct-button-secondary"
                    id="ctRetry"
                >
                    Coba Lagi
                </button>
            </div>
        </div>

        <div class="ct-table-heading">
            <div>
                <h3>Daftar Jenis Cuti</h3>

                <p>Daftar kebijakan cuti yang terdaftar dalam sistem.</p>
            </div>

            <div class="ct-table-tools">
                <span class="ct-count" id="ctResultCount" aria-live="polite">
                    {{ $jenisCutis->total() }} jenis cuti
                </span>

                <a
                    href="{{ route('master.kategori-cuti.index') }}"
                    class="ct-button ct-button-secondary"
                >
                    <i class="fa-solid fa-layer-group"></i>
                    Kategori Cuti
                </a>

                <a
                    href="{{ route('master.jenis-cuti.create') }}"
                    class="ct-button ct-button-primary"
                >
                    <i class="fa-solid fa-plus"></i>
                    Tambah Jenis Cuti
                </a>
            </div>
        </div>

        <div class="ct-results" id="ctResults">
            <div
                class="ct-table-wrap"
                id="ctTableWrap"
                data-total="{{ $jenisCutis->total() }}"
                data-first="{{ $jenisCutis->firstItem() ?? 0 }}"
                data-last="{{ $jenisCutis->lastItem() ?? 0 }}"
                data-current-page="{{ $jenisCutis->currentPage() }}"
                data-last-page="{{ $jenisCutis->lastPage() }}"
                data-per-page="{{ $jenisCutis->perPage() }}"
            >
                <table class="ct-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Jenis Cuti</th>
                            <th>Kategori</th>
                            <th>Periode</th>
                            <th>Kuota</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="ctTableBody">
                        @foreach($daftarJenis as $item)
                            @php
                                $tanpaBatas = $item->periode_kuota === 'tanpa_batas'
                                    || $item->kuota_hari === null;

                                $bisaDihapus = !$item->kuota_cutis_count
                                    && !$item->pengajuan_cutis_count
                                    && !$item->aturan_pemicu_count
                                    && !$item->aturan_target_count
                                    && !$item->riwayat_cuti_count;
                            @endphp

                            <tr
                                class="ct-data-row"
                                data-id="{{ $item->id }}"
                                data-category="{{ $item->kategori_cuti_id }}"
                                data-status="{{ $item->is_active ? 'active' : 'inactive' }}"
                            >
                                <td class="ct-row-number">
                                    {{ $jenisCutis->firstItem() + $loop->index }}
                                </td>

                                <td class="ct-identity-cell">
                                    <div class="ct-type-identity">
                                        <div class="ct-type-icon">
                                            <i class="fa-solid fa-calendar-check"></i>
                                        </div>

                                        <div>
                                            <div class="ct-type-name">
                                                {{ $item->nama }}
                                            </div>

                                            <div class="ct-type-code">
                                                {{ $item->kode }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="ct-mobile-label">
                                        Kategori
                                    </span>

                                    <span class="ct-category-label">
                                        {{ $item->kategoriCuti?->nama ?? '—' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="ct-mobile-label">
                                        Periode Kuota
                                    </span>

                                    {{ $labelPeriode[$item->periode_kuota] ?? ucfirst(str_replace('_', ' ', $item->periode_kuota)) }}
                                </td>

                                <td>
                                    <span class="ct-mobile-label">
                                        Kuota
                                    </span>

                                    @if($tanpaBatas)
                                        <span class="ct-unlimited">
                                            <i class="fa-solid fa-infinity"></i>
                                            Tanpa batas
                                        </span>
                                    @else
                                        <div class="ct-quota">
                                            {{ number_format($item->kuota_hari, 0, ',', '.') }} hari
                                        </div>
                                    @endif

                                    <div class="ct-quota-description">
                                        {{ $labelMetode[$item->metode_hitung_hari] ?? '—' }}
                                    </div>
                                </td>

                                <td>
                                    <span class="ct-mobile-label">
                                        Status
                                    </span>

                                    <span class="ct-status {{ $item->is_active ? 'is-active' : '' }}">
                                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>

                                <td class="ct-action-cell">
                                    <div class="ct-actions">
                                        <a
                                            href="{{ route('master.jenis-cuti.edit', $item) }}"
                                            class="ct-action"
                                            title="Ubah jenis cuti"
                                            aria-label="Ubah {{ $item->nama }}"
                                        >
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        <button
                                            type="button"
                                            class="ct-action {{ $item->is_active ? 'is-warning' : 'is-success' }}"
                                            data-confirm="status"
                                            data-url="{{ route('master.jenis-cuti.status', $item) }}"
                                            data-name="{{ $item->nama }}"
                                            data-active="{{ $item->is_active ? '0' : '1' }}"
                                            title="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                            aria-label="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $item->nama }}"
                                        >
                                            <i class="fa-solid {{ $item->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </button>

                                        @if($bisaDihapus)
                                            <button
                                                type="button"
                                                class="ct-action is-danger"
                                                data-confirm="delete"
                                                data-url="{{ route('master.jenis-cuti.destroy', $item) }}"
                                                data-name="{{ $item->nama }}"
                                                title="Hapus jenis cuti"
                                                aria-label="Hapus {{ $item->nama }}"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                class="ct-action"
                                                title="Jenis cuti sudah digunakan dan tidak dapat dihapus"
                                                aria-label="Jenis cuti tidak dapat dihapus"
                                                disabled
                                            >
                                                <i class="fa-solid fa-lock"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        <tr
                            class="ct-empty-row"
                            id="ctEmptyRow"
                            @if($daftarJenis->isNotEmpty()) hidden @endif
                        >
                            <td colspan="7">
                                <div class="ct-empty">
                                    <div class="ct-empty-icon">
                                        <i class="fa-regular fa-calendar-xmark"></i>
                                    </div>

                                    <h4>Jenis cuti tidak ditemukan</h4>

                                    <p>
                                        Belum ada jenis cuti yang sesuai dengan pencarian.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="ct-footer">
                <span id="ctResultInfo" aria-live="polite">
                    Menampilkan
                    {{ $jenisCutis->firstItem() ?? 0 }}–{{ $jenisCutis->lastItem() ?? 0 }}
                    dari {{ $jenisCutis->total() }} jenis cuti
                </span>

                <nav class="ct-pagination" id="ctPagination" aria-label="Navigasi halaman">
                    @if($jenisCutis->hasPages())
                        @if($jenisCutis->onFirstPage())
                            <span class="ct-page-link is-disabled">
                                <i class="fa-solid fa-chevron-left"></i>
                            </span>
                        @else
                            <a
                                href="{{ $jenisCutis->previousPageUrl() }}"
                                class="ct-page-link"
                                aria-label="Halaman sebelumnya"
                            >
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        @endif

                        @foreach($jenisCutis->getUrlRange(1, $jenisCutis->lastPage()) as $page => $url)
                            @if($page === $jenisCutis->currentPage())
                                <span class="ct-page-link is-current" aria-current="page">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="ct-page-link">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        @if($jenisCutis->hasMorePages())
                            <a
                                href="{{ $jenisCutis->nextPageUrl() }}"
                                class="ct-page-link"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <span class="ct-page-link is-disabled">
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        @endif
                    @endif
                </nav>
            </div>
        </div>
    </section>

    <dialog class="ct-dialog" id="ctConfirmDialog" aria-labelledby="ctConfirmTitle">
        <form method="POST" id="ctConfirmForm">
            @csrf

            <input type="hidden" name="_method" id="ctConfirmMethod" value="PATCH">

            <input type="hidden" name="is_active" id="ctConfirmActive" value="0">

            <div class="ct-dialog-header">
                <div class="ct-dialog-heading">
                    <div class="ct-dialog-icon" id="ctConfirmIcon">
                        <i class="fa-solid fa-circle-question"></i>
                    </div>

                    <div>
                        <h3 id="ctConfirmTitle">
                            Konfirmasi
                        </h3>

                        <p id="ctConfirmSubtitle">
                            Konfirmasi perubahan jenis cuti.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    class="ct-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ct-dialog-body">
                <p class="ct-dialog-message">
                    <span id="ctConfirmMessage"></span>

                    <span class="ct-dialog-name" id="ctConfirmName"></span>?
                </p>

                <div class="ct-dialog-notice" id="ctConfirmNotice">
                    <i class="fa-solid fa-circle-info"></i>

                    <span id="ctConfirmNoticeText"></span>
                </div>
            </div>

            <div class="ct-dialog-footer">
                <button
                    type="button"
                    class="ct-button ct-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="ct-button ct-button-primary"
                    id="ctConfirmSubmit"
                >
                    <i class="fa-solid fa-check"></i>

                    <span id="ctConfirmSubmitLabel">
                        Konfirmasi
                    </span>
                </button>
            </div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('cutiType');

        if (!root) {
            return;
        }

        const form = document.getElementById('ctFilterForm');
        const search = document.getElementById('ctSearch');
        const categoryFilter = document.getElementById('ctCategoryFilter');
        const statusFilter = document.getElementById('ctStatusFilter');
        const clearButton = document.getElementById('ctClear');
        const resetButton = document.getElementById('ctReset');
        const loading = document.getElementById('ctLoading');
        const loadError = document.getElementById('ctLoadError');
        const retryButton = document.getElementById('ctRetry');
        const resultCount = document.getElementById('ctResultCount');

        const numberFormat = new Intl.NumberFormat('id-ID');

        let debounceTimer = null;
        let activeRequest = null;
        let requestSequence = 0;
        let lastFailedRequest = null;
        let filteredRows = [];
        let localPage = 1;
        let localPerPage = 10;

        function hasLocalFilter() {
            return categoryFilter.value !== 'all'
                || statusFilter.value !== 'all';
        }

      function buildUrl(page = 1) {
    const url = new URL(window.location.pathname, window.location.origin);

    const keyword = search.value.trim();

    if (keyword) {
        url.searchParams.set('search', keyword);
    }

    if (page > 1) {
        url.searchParams.set('page', page);
    }

    return url;
}

        function setLoading(state) {
            loading.hidden = !state;

            const results = document.getElementById('ctResults');

            results.classList.toggle('is-loading', state);
            results.setAttribute('aria-busy', String(state));
        }

        async function fetchDocument(url, signal) {
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'text/html',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: signal
            });

            if (!response.ok) {
                throw new Error('Gagal memuat data.');
            }

            const html = await response.text();

            const doc = new DOMParser()
                .parseFromString(html, 'text/html');

            if (!doc.getElementById('ctResults')) {
                throw new Error('Respons halaman tidak valid.');
            }

            return doc;
        }

        function updateSummary(doc) {
            ['ctSummary', 'ctHeaderBadge'].forEach(function (id) {
                const current = document.getElementById(id);
                const next = doc.getElementById(id);

                if (current && next) {
                    current.innerHTML = next.innerHTML;
                }
            });
        }

        function createPageButton(label, page, options = {}) {
            const button = document.createElement(
                options.current || options.disabled ? 'span' : 'button'
            );

            button.className = 'ct-page-link';

            if (options.current) {
                button.classList.add('is-current');
                button.setAttribute('aria-current', 'page');
            } else if (options.disabled) {
                button.classList.add('is-disabled');
            } else {
                button.type = 'button';
                button.dataset.localPage = String(page);
            }

            if (options.icon) {
                const icon = document.createElement('i');

                icon.className = 'fa-solid ' + options.icon;

                button.appendChild(icon);
                button.setAttribute('aria-label', label);
            } else {
                button.textContent = label;
            }

            return button;
        }

        function renderLocalPage(page = 1) {
            const total = filteredRows.length;

            const lastPage = Math.max(
                1,
                Math.ceil(total / localPerPage)
            );

            localPage = Math.min(Math.max(page, 1), lastPage);

            const start = (localPage - 1) * localPerPage;
            const end = Math.min(start + localPerPage, total);

            const body = document.getElementById('ctTableBody');
            const emptyRow = document.getElementById('ctEmptyRow');

            body.querySelectorAll('.ct-data-row')
                .forEach(function (row) {
                    row.remove();
                });

            filteredRows.slice(start, end)
                .forEach(function (row, index) {
                    const clone = row.cloneNode(true);

                    clone.querySelector('.ct-row-number').textContent =
                        start + index + 1;

                    body.insertBefore(clone, emptyRow);
                });

            emptyRow.hidden = total > 0;

            resultCount.textContent =
                numberFormat.format(total) + ' jenis cuti';

            document.getElementById('ctResultInfo').textContent =
                'Menampilkan '
                + (total > 0 ? start + 1 : 0)
                + '–' + end
                + ' dari ' + numberFormat.format(total)
                + ' jenis cuti';

            const pagination = document.getElementById('ctPagination');

            pagination.replaceChildren();

            if (lastPage <= 1) {
                return;
            }

            pagination.appendChild(
                createPageButton('Halaman sebelumnya', localPage - 1, {
                    icon: 'fa-chevron-left',
                    disabled: localPage === 1
                })
            );

            for (let i = 1; i <= lastPage; i++) {
                pagination.appendChild(
                    createPageButton(String(i), i, {
                        current: i === localPage
                    })
                );
            }

            pagination.appendChild(
                createPageButton('Halaman berikutnya', localPage + 1, {
                    icon: 'fa-chevron-right',
                    disabled: localPage === lastPage
                })
            );
        }

        async function loadData(page = 1, historyMode = 'replace') {
            if (activeRequest) {
                activeRequest.abort();
            }

            const controller = new AbortController();

            activeRequest = controller;

            const sequence = ++requestSequence;
            const useLocalFilter = hasLocalFilter();

            const url = buildUrl(useLocalFilter ? 1 : page);

            loadError.hidden = true;

            clearButton.hidden = search.value.length === 0;

            setLoading(true);

            try {
                const doc = await fetchDocument(
                    url,
                    controller.signal
                );

                if (sequence !== requestSequence) {
                    return;
                }

                const nextResults = doc.getElementById('ctResults');
                const nextTable = doc.getElementById('ctTableWrap');

                let nextRows = [];

                if (useLocalFilter) {
                    const totalPages = Number(
                        nextTable.dataset.lastPage || 1
                    );

                    localPerPage = Number(
                        nextTable.dataset.perPage || 10
                    );

                    nextRows = Array.from(
                        doc.querySelectorAll('.ct-data-row')
                    );

                    for (let i = 2; i <= totalPages; i++) {
                        const pageUrl = new URL(url);

                        pageUrl.searchParams.set('page', i);

                        const pageDoc = await fetchDocument(
                            pageUrl,
                            controller.signal
                        );

                        if (sequence !== requestSequence) {
                            return;
                        }

                        nextRows.push(
                            ...pageDoc.querySelectorAll('.ct-data-row')
                        );
                    }

                    const seen = new Set();

                    filteredRows = nextRows.filter(function (row) {
                        if (seen.has(row.dataset.id)) {
                            return false;
                        }

                        seen.add(row.dataset.id);

                        const categoryMatches =
                            categoryFilter.value === 'all'
                            || row.dataset.category === categoryFilter.value;

                        const statusMatches =
                            statusFilter.value === 'all'
                            || row.dataset.status === statusFilter.value;

                        return categoryMatches && statusMatches;
                    });
                }

                if (sequence !== requestSequence) {
                    return;
                }

                document.getElementById('ctResults').innerHTML =
                    nextResults.innerHTML;

                updateSummary(doc);

                if (useLocalFilter) {
                    renderLocalPage(page);
                } else {
                    filteredRows = [];

                    resultCount.textContent =
                        numberFormat.format(
                            Number(nextTable.dataset.total || 0)
                        ) + ' jenis cuti';
                }

                const historyUrl = new URL(url);

                if (categoryFilter.value !== 'all') {
                    historyUrl.searchParams.set(
                        'filter_category',
                        categoryFilter.value
                    );
                }

                if (statusFilter.value !== 'all') {
                    historyUrl.searchParams.set(
                        'filter_status',
                        statusFilter.value
                    );
                }

                if (useLocalFilter && localPage > 1) {
                    historyUrl.searchParams.set(
                        'filter_page',
                        localPage
                    );
                }

                if (historyMode === 'push') {
                    window.history.pushState({}, '', historyUrl);
                } else if (historyMode === 'replace') {
                    window.history.replaceState({}, '', historyUrl);
                }

                lastFailedRequest = null;
            } catch (error) {
                if (
                    error.name === 'AbortError'
                    || sequence !== requestSequence
                ) {
                    return;
                }

                lastFailedRequest = {
                    page: page,
                    historyMode: historyMode
                };

                loadError.hidden = false;
            } finally {
                if (sequence === requestSequence) {
                    setLoading(false);
                }
            }
        }

        function scheduleSearch() {
            clearTimeout(debounceTimer);

            if (activeRequest) {
                activeRequest.abort();
            }

            requestSequence++;

            setLoading(false);

            clearButton.hidden = search.value.length === 0;

            debounceTimer = setTimeout(function () {
                loadData(1);
            }, 350);
        }

        search.addEventListener('input', scheduleSearch);

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            clearTimeout(debounceTimer);

            loadData(1);
        });

        categoryFilter.addEventListener('change', function () {
            clearTimeout(debounceTimer);

            loadData(1);
        });

        statusFilter.addEventListener('change', function () {
            clearTimeout(debounceTimer);

            loadData(1);
        });

        clearButton.addEventListener('click', function () {
            clearTimeout(debounceTimer);

            search.value = '';

            loadData(1);

            search.focus();
        });

        resetButton.addEventListener('click', function () {
            clearTimeout(debounceTimer);

            search.value = '';
            categoryFilter.value = 'all';
            statusFilter.value = 'all';

            loadData(1);
        });

        retryButton.addEventListener('click', function () {
            if (lastFailedRequest) {
                loadData(
                    lastFailedRequest.page,
                    lastFailedRequest.historyMode
                );
            }
        });

        const dialog = document.getElementById('ctConfirmDialog');
        const confirmForm = document.getElementById('ctConfirmForm');
        const confirmMethod = document.getElementById('ctConfirmMethod');
        const confirmActive = document.getElementById('ctConfirmActive');
        const confirmTitle = document.getElementById('ctConfirmTitle');
        const confirmSubtitle = document.getElementById('ctConfirmSubtitle');
        const confirmIcon = document.getElementById('ctConfirmIcon');
        const confirmMessage = document.getElementById('ctConfirmMessage');
        const confirmName = document.getElementById('ctConfirmName');
        const confirmNotice = document.getElementById('ctConfirmNotice');
        const confirmNoticeText = document.getElementById('ctConfirmNoticeText');
        const confirmSubmit = document.getElementById('ctConfirmSubmit');
        const confirmSubmitLabel = document.getElementById('ctConfirmSubmitLabel');

        function openConfirmation(button) {
            const isDelete = button.dataset.confirm === 'delete';
            const isActivate = button.dataset.active === '1';

            confirmForm.action = button.dataset.url;

            confirmName.textContent = button.dataset.name;

            confirmMethod.value = isDelete ? 'DELETE' : 'PATCH';

            confirmActive.disabled = isDelete;

            confirmActive.value = isActivate ? '1' : '0';

            confirmSubmit.disabled = false;

            confirmIcon.className = 'ct-dialog-icon';

            confirmNotice.className = 'ct-dialog-notice';

            confirmSubmit.className = 'ct-button';

            if (isDelete) {
                confirmTitle.textContent = 'Hapus Jenis Cuti';

                confirmSubtitle.textContent =
                    'Konfirmasi penghapusan jenis cuti.';

                confirmMessage.textContent =
                    'Apakah kamu yakin ingin menghapus';

                confirmNoticeText.textContent =
                    'Jenis cuti yang dihapus tidak dapat dikembalikan. Sistem akan menolak penghapusan apabila jenis cuti masih digunakan.';

                confirmSubmitLabel.textContent = 'Hapus Jenis Cuti';

                confirmIcon.classList.add('is-danger');

                confirmIcon.innerHTML =
                    '<i class="fa-solid fa-trash-can"></i>';

                confirmNotice.classList.add('is-danger');

                confirmSubmit.classList.add('ct-button-danger');
            } else if (isActivate) {
                confirmTitle.textContent = 'Aktifkan Jenis Cuti';

                confirmSubtitle.textContent =
                    'Konfirmasi perubahan status jenis cuti.';

                confirmMessage.textContent =
                    'Apakah kamu ingin mengaktifkan';

                confirmNoticeText.textContent =
                    'Jenis cuti dapat digunakan oleh pegawai yang memenuhi ketentuan dan kebijakan yang berlaku.';

                confirmSubmitLabel.textContent = 'Aktifkan';

                confirmIcon.classList.add('is-success');

                confirmIcon.innerHTML =
                    '<i class="fa-solid fa-toggle-on"></i>';

                confirmSubmit.classList.add('ct-button-success');
            } else {
                confirmTitle.textContent = 'Nonaktifkan Jenis Cuti';

                confirmSubtitle.textContent =
                    'Konfirmasi perubahan status jenis cuti.';

                confirmMessage.textContent =
                    'Apakah kamu ingin menonaktifkan';

                confirmNoticeText.textContent =
                    'Jenis cuti nonaktif tidak tersedia untuk pengajuan baru. Data pengajuan dan riwayat sebelumnya tetap tersimpan.';

                confirmSubmitLabel.textContent = 'Nonaktifkan';

                confirmIcon.classList.add('is-warning');

                confirmIcon.innerHTML =
                    '<i class="fa-solid fa-toggle-off"></i>';

                confirmSubmit.classList.add('ct-button-warning');
            }

            if (!dialog.open) {
                dialog.showModal();
            }
        }

        root.addEventListener('click', function (event) {
            const action = event.target.closest('[data-confirm]');

            if (action) {
                openConfirmation(action);

                return;
            }

            const close = event.target.closest('[data-close-dialog]');

            if (close) {
                dialog.close();

                return;
            }

            const localPageButton = event.target.closest(
                '[data-local-page]'
            );

            if (localPageButton) {
                renderLocalPage(
                    Number(localPageButton.dataset.localPage)
                );

                const url = new URL(window.location.href);

                if (localPage > 1) {
                    url.searchParams.set('filter_page', localPage);
                } else {
                    url.searchParams.delete('filter_page');
                }

                window.history.pushState({}, '', url);

                return;
            }

            const pageLink = event.target.closest(
                '#ctPagination a'
            );

            if (
                pageLink
                && !event.ctrlKey
                && !event.metaKey
                && !event.shiftKey
                && !event.altKey
            ) {
                event.preventDefault();

                clearTimeout(debounceTimer);

                const url = new URL(pageLink.href);

                const page = Number(
                    url.searchParams.get('page') || 1
                );

                loadData(page, 'push');
            }
        });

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

        confirmForm.addEventListener('submit', function () {
            confirmSubmit.disabled = true;

            confirmSubmitLabel.textContent = 'Memproses...';
        });

        function restoreFilters() {
            const url = new URL(window.location.href);

            search.value = url.searchParams.get('search') || '';

            const category = url.searchParams.get(
                'filter_category'
            ) || 'all';

            const status = url.searchParams.get(
                'filter_status'
            ) || 'all';

            categoryFilter.value = Array.from(
                categoryFilter.options
            ).some(function (option) {
                return option.value === category;
            }) ? category : 'all';

            statusFilter.value = ['all', 'active', 'inactive']
                .includes(status) ? status : 'all';

            clearButton.hidden = search.value.length === 0;

            return Number(
                url.searchParams.get(
                    hasLocalFilter() ? 'filter_page' : 'page'
                ) || 1
            );
        }

        window.addEventListener('popstate', function () {
            clearTimeout(debounceTimer);

            loadData(restoreFilters(), 'none');
        });

        window.addEventListener('pageshow', function (event) {
            confirmSubmit.disabled = false;

            if (event.persisted) {
                loadData(restoreFilters(), 'none');
            }
        });

        const initialPage = restoreFilters();

        if (hasLocalFilter()) {
            loadData(initialPage, 'none');
        }
    });
</script>
@endpush
