
@extends('layouts.app')

@section('title', 'Master Kuota Cuti')

@push('styles')
<style>
    .kc-page {
        --kc-primary: #0875a5;
        --kc-dark: #075d85;
        --kc-text: #202b36;
        --kc-muted: #64748b;
        --kc-border: #e2e8ed;
        width: 100%;
        min-width: 0;
        padding: 24px 28px 32px;
        color: var(--kc-text);
    }

    .kc-page *,
    .kc-page *::before,
    .kc-page *::after {
        box-sizing: border-box;
    }

    .kc-page [hidden] {
        display: none !important;
    }

    .kc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 24px;
    }

    .kc-eyebrow {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--kc-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: 1px;
    }

    .kc-eyebrow-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #10b981;
    }

    .kc-header h1 {
        margin: 7px 0 0;
        color: var(--kc-text);
        font-size: 30px;
        font-weight: 750;
        line-height: 1.3;
        letter-spacing: -.8px;
    }

    .kc-header p {
        margin: 7px 0 0;
        color: var(--kc-muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .kc-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 9px;
    }

    .kc-button {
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

    .kc-button-primary {
        background: var(--kc-primary);
        color: #fff;
    }

    .kc-button-primary:hover {
        background: var(--kc-dark);
        color: #fff;
    }

    .kc-button-secondary {
        border-color: #dce5eb;
        background: #fff;
        color: #475569;
    }

    .kc-button-secondary:hover {
        border-color: #b6d9e9;
        background: #edf7fb;
        color: var(--kc-primary);
    }

    .kc-button-danger {
        background: #dc2626;
        color: #fff;
    }

    .kc-button-danger:hover {
        background: #b91c1c;
    }

    .kc-button-warning {
        background: #b7791f;
        color: #fff;
    }

    .kc-button-warning:hover {
        background: #94651a;
    }

    .kc-button:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    .kc-panel {
        min-width: 0;
        padding: 24px;
        margin-bottom: 20px;
        border: 1px solid var(--kc-border);
        border-radius: 13px;
        background: #fff;
    }

    .kc-panel-heading {
        margin-bottom: 22px;
    }

    .kc-section-label {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 7px;
        color: var(--kc-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .6px;
        text-transform: uppercase;
    }

    .kc-panel-heading h2 {
        margin: 0;
        color: var(--kc-text);
        font-size: 21px;
        font-weight: 750;
    }

    .kc-panel-heading p {
        margin: 6px 0 0;
        color: var(--kc-muted);
        font-size: 13px;
        line-height: 1.7;
    }

    .kc-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 24px;
    }

    .kc-stat {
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

    .kc-stat-blue {
        --stat-color: #0891b2;
        --stat-background: #e6f4fa;
    }

    .kc-stat-green {
        --stat-color: #10a578;
        --stat-background: #e7f8f0;
    }

    .kc-stat-yellow {
        --stat-color: #e5a529;
        --stat-background: #fcf6e5;
    }

    .kc-stat-icon {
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

    .kc-stat-content {
        min-width: 0;
    }

    .kc-stat-label {
        color: #475569;
        font-size: 13px;
        font-weight: 650;
    }

    .kc-stat-value {
        margin: 5px 0;
        color: var(--stat-color);
        font-size: 31px;
        font-weight: 750;
        line-height: 1.15;
    }

    .kc-stat-description {
        color: var(--kc-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .kc-filter {
        display: grid;
        grid-template-columns: minmax(180px, 1.6fr) minmax(140px, 1fr) minmax(140px, 1fr) 100px 125px 45px;
        align-items: center;
        gap: 10px;
        padding: 17px;
        margin-bottom: 25px;
        border: 1px solid var(--kc-border);
        border-radius: 13px;
        background: #f4f8fa;
    }

    .kc-input,
    .kc-select,
    .kc-textarea {
        display: block;
        width: 100%;
        min-width: 0;
        height: 45px;
        padding: 0 12px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        outline: none;
        background: #fff;
        color: var(--kc-text);
        font: inherit;
        font-size: 13px;
        transition: border-color .2s, box-shadow .2s;
    }

    .kc-textarea {
        height: auto;
        min-height: 105px;
        padding: 12px;
        line-height: 1.7;
        resize: vertical;
    }

    .kc-input:focus,
    .kc-select:focus,
    .kc-textarea:focus {
        border-color: var(--kc-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .09);
    }

    .kc-input[readonly] {
        background: #f4f7f9;
        color: var(--kc-muted);
    }

    .kc-search {
        position: relative;
        min-width: 0;
    }

    .kc-search > i {
        position: absolute;
        top: 50%;
        left: 13px;
        color: #94a3b8;
        font-size: 13px;
        transform: translateY(-50%);
        pointer-events: none;
    }

    .kc-search .kc-input {
        padding-left: 36px;
        padding-right: 34px;
    }

    .kc-search .kc-input::-webkit-search-cancel-button {
        display: none;
    }

    .kc-search-clear {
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

    .kc-search-clear:hover {
        background: #edf1f5;
        color: #475569;
    }

    .kc-reset {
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

    .kc-reset:hover {
        color: var(--kc-primary);
        border-color: #b6d9e9;
    }

    .kc-results {
        position: relative;
        min-width: 0;
        transition: opacity .2s;
    }

    .kc-results.is-loading {
        opacity: .45;
        pointer-events: none;
    }

    .kc-table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 17px;
    }

    .kc-table-heading h3 {
        margin: 0;
        color: var(--kc-text);
        font-size: 20px;
        font-weight: 750;
    }

    .kc-table-heading p {
        margin: 5px 0 0;
        color: var(--kc-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .kc-count {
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

    .kc-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid var(--kc-border);
        border-radius: 13px;
    }

    .kc-table {
        width: 100%;
        min-width: 960px;
        border-collapse: collapse;
        text-align: left;
    }

    .kc-table th {
        padding: 15px 13px;
        border-bottom: 1px solid var(--kc-border);
        background: #f6f8fa;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .kc-table td {
        padding: 18px 13px;
        border-bottom: 1px solid #edf1f5;
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
        vertical-align: middle;
    }

    .kc-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .kc-table tbody tr:hover {
        background: #fafcfd;
    }

    .kc-table th:first-child,
    .kc-table td:first-child {
        width: 48px;
        text-align: center;
    }

    .kc-employee {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 145px;
    }

    .kc-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #e8f5fa;
        color: var(--kc-primary);
        font-size: 12px;
        font-weight: 750;
    }

    .kc-name {
        color: var(--kc-text);
        font-size: 12px;
        font-weight: 700;
        line-height: 1.6;
    }

    .kc-subtext {
        display: block;
        margin-top: 3px;
        color: var(--kc-muted);
        font-size: 10px;
        line-height: 1.6;
    }

    .kc-period {
        font-size: 11px;
        font-weight: 650;
        white-space: nowrap;
    }

    .kc-quota-breakdown {
        display: grid;
        gap: 4px;
        min-width: 108px;
    }

    .kc-breakdown-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        color: var(--kc-muted);
        font-size: 10px;
    }

    .kc-breakdown-row strong {
        color: #334155;
        font-size: 11px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .kc-breakdown-row.is-total {
        padding-top: 5px;
        margin-top: 3px;
        border-top: 1px solid #e2e8ed;
    }

    .kc-breakdown-row.is-total strong {
        color: var(--kc-primary);
        font-size: 13px;
    }

    .kc-text-green {
        color: #15803d !important;
    }

    .kc-text-red {
        color: #dc2626 !important;
    }

    .kc-text-yellow {
        color: #b7791f !important;
    }

    .kc-balance {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        min-width: 74px;
    }

    .kc-balance-value {
        color: var(--kc-primary);
        font-size: 22px;
        font-weight: 750;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }

    .kc-balance-value.is-empty {
        color: #dc2626;
    }

    .kc-balance-unit {
        margin-top: 3px;
        color: var(--kc-muted);
        font-size: 10px;
    }

    .kc-progress {
        width: 74px;
        height: 5px;
        margin-top: 8px;
        overflow: hidden;
        border-radius: 10px;
        background: #e7edf2;
    }

    .kc-progress-fill {
        height: 100%;
        border-radius: inherit;
        background: #10a578;
    }

    .kc-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 8px;
        border-radius: 7px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .kc-status::before {
        content: '';
        flex: 0 0 6px;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .kc-status-active {
        background: #e4f7ec;
        color: #15803d;
    }

    .kc-status-inactive {
        background: #f0f4f7;
        color: #64748b;
    }

    .kc-status-deleted {
        background: #fce8e8;
        color: #b91c1c;
    }

    .kc-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        min-width: 36px;
    }

    .kc-icon-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 1px solid #e0eaf0;
        border-radius: 9px;
        background: #edf5f9;
        color: var(--kc-primary);
        font-size: 12px;
        cursor: pointer;
        transition: background .2s;
    }

    .kc-icon-button:hover {
        background: #dceef6;
    }

    .kc-icon-button.is-danger {
        border-color: #f4dddd;
        background: #fdf0f0;
        color: #dc2626;
    }

    .kc-icon-button.is-danger:hover {
        background: #fce1e1;
    }

    .kc-icon-button.is-warning {
        border-color: #f0e4c8;
        background: #fcf6e5;
        color: #b7791f;
    }

    .kc-icon-button.is-warning:hover {
        background: #f8edcf;
    }

    .kc-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 235px;
        padding: 25px;
        text-align: center;
    }

    .kc-empty-icon {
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

    .kc-empty h4 {
        margin: 0;
        color: var(--kc-text);
        font-size: 15px;
        font-weight: 750;
    }

    .kc-empty p {
        margin: 7px 0 0;
        color: var(--kc-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .kc-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: 20px;
    }

    .kc-pagination-info {
        color: var(--kc-muted);
        font-size: 12px;
    }

    .kc-pagination-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
    }

    .kc-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 34px;
        padding: 0 9px;
        border: 1px solid var(--kc-border);
        border-radius: 8px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
    }

    .kc-page-link:hover {
        border-color: #b6d9e9;
        color: var(--kc-primary);
    }

    .kc-page-link.is-current {
        border-color: var(--kc-primary);
        background: var(--kc-primary);
        color: #fff;
    }

    .kc-page-link.is-disabled {
        opacity: .45;
        pointer-events: none;
    }

    .kc-page-ellipsis {
        padding: 0 5px;
        color: var(--kc-muted);
        font-size: 12px;
    }

    .kc-alert {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 15px 17px;
        margin-bottom: 18px;
        border: 1px solid #f2d5d5;
        border-radius: 11px;
        background: #fff1f2;
        color: #b91c1c;
        font-size: 12px;
        line-height: 1.8;
    }

    .kc-alert > i {
        flex-shrink: 0;
        margin-top: 4px;
    }

    .kc-alert-success {
        border-color: #c7e8d6;
        background: #e7f8f0;
        color: #15803d;
    }

    .kc-alert ul {
        margin: 0;
        padding-left: 17px;
    }

    .kc-loading {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 13px;
        margin-bottom: 15px;
        border-radius: 9px;
        background: #edf7fb;
        color: var(--kc-primary);
        font-size: 12px;
        font-weight: 650;
    }

    .kc-mobile-label {
        display: none;
    }

    .kc-dialog {
        position: fixed;
        inset: 0;
        width: min(510px, calc(100% - 32px));
        max-width: none;
        max-height: calc(100dvh - 40px);
        padding: 0;
        margin: auto;
        overflow-y: auto;
        border: 1px solid var(--kc-border);
        border-radius: 16px;
        background: #fff;
        color: var(--kc-text);
        box-shadow: 0 24px 70px rgba(15, 23, 42, .18);
    }

    .kc-dialog::backdrop {
        background: rgba(15, 23, 42, .48);
        backdrop-filter: blur(2px);
    }

    .kc-dialog-heading {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        padding: 22px;
        border-bottom: 1px solid #edf1f5;
    }

    .kc-dialog-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--kc-primary);
        font-size: 18px;
    }

    .kc-dialog-icon.is-danger {
        background: #fce8e8;
        color: #dc2626;
    }

    .kc-dialog-icon.is-warning {
        background: #fcf6e5;
        color: #b7791f;
    }

    .kc-dialog-title {
        flex: 1;
        min-width: 0;
    }

    .kc-dialog-title h3 {
        margin: 0;
        color: var(--kc-text);
        font-size: 18px;
        font-weight: 750;
        line-height: 1.4;
    }

    .kc-dialog-title p {
        margin: 5px 0 0;
        color: var(--kc-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .kc-dialog-close {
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

    .kc-dialog-body {
        display: grid;
        gap: 17px;
        padding: 22px;
    }

    .kc-dialog-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 9px;
        padding: 17px 22px;
        border-top: 1px solid #edf1f5;
        background: #fafcfd;
    }

    .kc-field label {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 12px;
        font-weight: 650;
    }

    .kc-required {
        color: #dc2626;
    }

    .kc-field-help {
        display: block;
        margin-top: 7px;
        color: var(--kc-muted);
        font-size: 11px;
        line-height: 1.6;
    }

    .kc-notice {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px;
        border: 1px solid #d6eaf3;
        border-radius: 10px;
        background: #edf7fb;
        color: #35627a;
        font-size: 12px;
        line-height: 1.7;
    }

    .kc-notice > i {
        flex-shrink: 0;
        margin-top: 4px;
    }

    .kc-notice-warning {
        border-color: #f0e4c8;
        background: #fcf6e5;
        color: #94651a;
    }

    .kc-notice-danger {
        border-color: #f4dddd;
        background: #fdf0f0;
        color: #b91c1c;
    }

    .kc-dialog-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 15px;
        border: 1px solid #d6eaf3;
        border-radius: 11px;
        background: #e8f5fa;
    }

    .kc-dialog-summary-label {
        color: #35627a;
        font-size: 11px;
        font-weight: 650;
    }

    .kc-dialog-summary-name {
        margin: 4px 0;
        color: var(--kc-text);
        font-size: 13px;
        font-weight: 750;
    }

    .kc-dialog-summary-type {
        color: var(--kc-muted);
        font-size: 11px;
        line-height: 1.6;
    }

    .kc-dialog-summary-balance {
        flex-shrink: 0;
        color: var(--kc-primary);
        font-size: 25px;
        font-weight: 750;
        text-align: right;
    }

    .kc-adjustment-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .kc-adjustment-option {
        position: relative;
        margin: 0 !important;
        cursor: pointer;
    }

    .kc-adjustment-option input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
    }

    .kc-adjustment-option span {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 45px;
        padding: 10px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
        font-weight: 650;
    }

    .kc-adjustment-option input:checked + span {
        border-color: #b4dfc8;
        background: #e7f8f0;
        color: #15803d;
    }

    .kc-adjustment-option.is-minus input:checked + span {
        border-color: #f0d3d3;
        background: #fdf0f0;
        color: #dc2626;
    }

    .kc-adjustment-option input:focus-visible + span {
        outline: 3px solid rgba(8, 117, 165, .2);
        outline-offset: 2px;
    }

    .kc-preview {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 13px;
        border: 1px solid #e2e8ed;
        border-radius: 10px;
        background: #f6f8fa;
        color: #64748b;
        font-size: 12px;
    }

    .kc-preview strong {
        color: var(--kc-primary);
        font-size: 17px;
        font-weight: 750;
    }

    .kc-preview.is-invalid {
        border-color: #f0d3d3;
        background: #fdf0f0;
        color: #b91c1c;
    }

    .kc-preview.is-invalid strong {
        color: #dc2626;
    }

    @media (max-width: 1399.98px) {
        .kc-filter {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .kc-reset {
            justify-self: end;
        }
    }

    @media (max-width: 991.98px) {
        .kc-page {
            padding: 20px;
        }

        .kc-panel {
            padding: 20px;
        }

        .kc-stat {
            gap: 10px;
            padding: 13px;
        }

        .kc-stat-icon {
            flex-basis: 38px;
            width: 38px;
            height: 38px;
            font-size: 16px;
        }
    }

    @media (max-width: 767.98px) {
        .kc-page {
            padding: 16px 16px 28px;
        }

        .kc-header {
            gap: 15px;
            margin-bottom: 18px;
        }

        .kc-header h1 {
            font-size: 24px;
        }

        .kc-header p {
            font-size: 12px;
        }

        .kc-header-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
        }

        .kc-header-actions .kc-button {
            padding: 10px 8px;
            font-size: 11px;
        }

        .kc-panel {
            padding: 16px;
            border-radius: 12px;
        }

        .kc-panel-heading h2 {
            font-size: 19px;
        }

        .kc-panel-heading p {
            font-size: 12px;
        }

        .kc-stats {
            gap: 7px;
            margin-bottom: 18px;
        }

        .kc-stat {
            flex-direction: column;
            align-items: flex-start;
            gap: 9px;
            min-height: 135px;
            padding: 11px 9px;
            border-left-width: 3px;
            border-radius: 10px;
        }

        .kc-stat-icon {
            flex-basis: 32px;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 13px;
        }

        .kc-stat-label {
            font-size: 10px;
        }

        .kc-stat-value {
            font-size: 25px;
        }

        .kc-stat-description {
            font-size: 9px;
        }

        .kc-filter {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
            padding: 12px;
            margin-bottom: 20px;
        }

        .kc-search {
            grid-column: 1 / -1;
        }

        .kc-input,
        .kc-select {
            font-size: 12px;
        }

        .kc-table-heading h3 {
            font-size: 18px;
        }

        .kc-table-heading p {
            font-size: 11px;
        }

        .kc-table-wrap {
            overflow: visible;
            border: 0;
            border-radius: 0;
        }

        .kc-table {
            display: block;
            min-width: 0;
        }

        .kc-table thead {
            display: none;
        }

        .kc-table tbody {
            display: grid;
            gap: 12px;
        }

        .kc-table tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 12px;
            padding: 14px;
            border: 1px solid var(--kc-border);
            border-radius: 11px;
            background: #fff;
        }

        .kc-table tbody tr:hover {
            background: #fff;
        }

        .kc-table td {
            display: block;
            min-width: 0;
            padding: 0;
            border: 0;
            font-size: 12px;
        }

        .kc-table td.kc-number-cell {
            display: none;
        }

        .kc-table td.kc-employee-cell {
            grid-column: 1 / -1;
            padding-bottom: 12px;
            border-bottom: 1px solid #edf1f5;
        }

        .kc-mobile-label {
            display: block;
            margin-bottom: 6px;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 650;
        }

        .kc-table td.kc-actions-cell {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: flex-start;
        }

        .kc-actions {
            justify-content: flex-end;
        }

        .kc-quota-breakdown {
            min-width: 0;
            padding: 10px;
            border-radius: 8px;
            background: #f6f8fa;
        }

        .kc-table tbody tr.kc-empty-row {
            display: block;
            padding: 0;
            border-style: dashed;
        }

        .kc-table .kc-empty-row td {
            width: 100%;
        }

        .kc-pagination {
            justify-content: center;
        }

        .kc-pagination-info {
            width: 100%;
            font-size: 11px;
            text-align: center;
        }

        .kc-dialog-heading,
        .kc-dialog-body {
            padding: 17px;
        }

        .kc-dialog-footer {
            padding: 15px 17px;
        }

        .kc-dialog-footer .kc-button {
            flex: 1;
            padding: 10px 8px;
        }
    }
</style>
@endpush

@section('content')
@php
    $pageItems = $kuotaCutis->getCollection();

    $activeOnPage = $pageItems
        ->filter(fn ($item) => $item->is_active && !$item->dihapus_manual_pada)
        ->count();

    $inactiveOnPage = $pageItems->count() - $activeOnPage;

    $manualJenisCutis = $jenisCutis
        ->where('periode_kuota', 'tahunan')
        ->where('is_active', true)
        ->values();

    $number = fn ($value) => number_format((int) $value, 0, ',', '.');

    $pageUrl = function ($page) {
        return route('master.kuota-cuti.index', [], false)
            . '?'
            . http_build_query(array_merge(
                request()->except('page'),
                ['page' => $page]
            ));
    };

    $paginationPages = collect([
        1,
        $kuotaCutis->currentPage() - 2,
        $kuotaCutis->currentPage() - 1,
        $kuotaCutis->currentPage(),
        $kuotaCutis->currentPage() + 1,
        $kuotaCutis->currentPage() + 2,
        $kuotaCutis->lastPage(),
    ])->filter(
        fn ($page) => $page >= 1 && $page <= $kuotaCutis->lastPage()
    )->unique()->sort()->values();
@endphp

<div class="kc-page" id="kuotaCutiPage">
    <header class="kc-header">
        <div>
            <div class="kc-eyebrow">
                <span class="kc-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Master Kuota Cuti</h1>

            <p>
                Kelola hak cuti, saldo kuota, dan penyesuaian cuti pegawai.
            </p>
        </div>

        <div class="kc-header-actions">
            <button
                type="button"
                class="kc-button kc-button-secondary"
                data-open-dialog="kcSyncDialog"
            >
                <i class="fa-solid fa-rotate"></i>
                Sinkronisasi
            </button>

            <button
                type="button"
                class="kc-button kc-button-primary"
                data-open-dialog="kcManualDialog"
            >
                <i class="fa-solid fa-plus"></i>
                Tambah Kuota
            </button>
        </div>
    </header>

    @foreach(['success', 'error'] as $type)
        @if(session($type))
            <div
                class="kc-alert {{ $type === 'success' ? 'kc-alert-success' : '' }}"
                role="alert"
            >
                <i class="fa-solid {{ $type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' }}"></i>

                <div>{{ session($type) }}</div>
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div class="kc-alert" role="alert">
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

    <section class="kc-panel">
        <div class="kc-panel-heading">
            <div class="kc-section-label">
                <i class="fa-solid fa-wallet"></i>
                Pengelolaan Kuota
            </div>

            <h2>Kuota Cuti Pegawai</h2>

            <p>
                Pantau ketersediaan dan penggunaan hak cuti pada setiap periode.
            </p>
        </div>

        <div class="kc-stats" id="kcStats">
            <div class="kc-stat kc-stat-blue">
                <div class="kc-stat-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>

                <div class="kc-stat-content">
                    <div class="kc-stat-label">Total Kuota</div>

                    <div class="kc-stat-value">
                        {{ $number($kuotaCutis->total()) }}
                    </div>

                    <div class="kc-stat-description">
                        Seluruh hasil filter
                    </div>
                </div>
            </div>

            <div class="kc-stat kc-stat-green">
                <div class="kc-stat-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <div class="kc-stat-content">
                    <div class="kc-stat-label">Kuota Aktif</div>

                    <div class="kc-stat-value">
                        {{ $number($activeOnPage) }}
                    </div>

                    <div class="kc-stat-description">
                        Pada halaman ini
                    </div>
                </div>
            </div>

            <div class="kc-stat kc-stat-yellow">
                <div class="kc-stat-icon">
                    <i class="fa-solid fa-circle-pause"></i>
                </div>

                <div class="kc-stat-content">
                    <div class="kc-stat-label">Nonaktif</div>

                    <div class="kc-stat-value">
                        {{ $number($inactiveOnPage) }}
                    </div>

                    <div class="kc-stat-description">
                        Pada halaman ini
                    </div>
                </div>
            </div>
        </div>

        <form
            method="GET"
            action="{{ route('master.kuota-cuti.index', [], false) }}"
            class="kc-filter"
            id="kcFilterForm"
        >
            <div class="kc-search">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="search"
                    id="kcSearchInput"
                    class="kc-input"
                    value="{{ request('search') }}"
                    maxlength="150"
                    placeholder="Cari nama, NIP, atau jenis cuti"
                    aria-label="Cari kuota cuti"
                    autocomplete="off"
                >

                <button
                    type="button"
                    class="kc-search-clear"
                    id="kcClearSearch"
                    aria-label="Hapus pencarian"
                    @if(!request('search')) hidden @endif
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <select
                name="pegawai_id"
                class="kc-select"
                aria-label="Filter pegawai"
            >
                <option value="">Semua pegawai</option>

                @foreach($pegawais as $pegawai)
                    <option
                        value="{{ $pegawai->id }}"
                        @selected(request('pegawai_id') == $pegawai->id)
                    >
                        {{ $pegawai->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="jenis_cuti_id"
                class="kc-select"
                aria-label="Filter jenis cuti"
            >
                <option value="">Semua jenis cuti</option>

                @foreach($jenisCutis as $jenis)
                    <option
                        value="{{ $jenis->id }}"
                        @selected(request('jenis_cuti_id') == $jenis->id)
                    >
                        {{ $jenis->nama }}
                    </option>
                @endforeach
            </select>

            <input
                type="number"
                name="tahun"
                class="kc-input"
                value="{{ request('tahun') }}"
                placeholder="Tahun"
                min="1900"
                max="9999"
                step="1"
                aria-label="Filter tahun"
            >

            <select
                name="status"
                class="kc-select"
                aria-label="Filter status"
            >
                <option value="">Semua status</option>

                <option
                    value="aktif"
                    @selected(request('status') === 'aktif')
                >
                    Aktif
                </option>

                <option
                    value="nonaktif"
                    @selected(request('status') === 'nonaktif')
                >
                    Nonaktif
                </option>
            </select>

            <a
                href="{{ route('master.kuota-cuti.index', [], false) }}"
                class="kc-reset"
                id="kcResetFilter"
                title="Reset filter"
                aria-label="Reset filter"
            >
                <i class="fa-solid fa-rotate-left"></i>
            </a>

            <button type="submit" hidden>
                Terapkan Filter
            </button>
        </form>

        <div class="kc-loading" id="kcLoading" role="status" hidden>
            <i class="fa-solid fa-spinner fa-spin"></i>
            Memuat data kuota cuti...
        </div>

        <div class="kc-alert" id="kcAjaxError" role="alert" hidden>
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                Gagal memuat data kuota cuti.

                <button
                    type="button"
                    class="kc-button kc-button-secondary"
                    id="kcRetryButton"
                >
                    Coba Lagi
                </button>
            </div>
        </div>

        <div class="kc-results" id="kcResults" aria-busy="false">
            <div class="kc-table-heading">
                <div>
                    <h3>Daftar Kuota Cuti</h3>

                    <p>
                        Informasi saldo dan penggunaan kuota setiap pegawai.
                    </p>
                </div>

                <span class="kc-count">
                    <i class="fa-solid fa-database"></i>

                    {{ $number($kuotaCutis->total()) }} data
                </span>
            </div>

            <div class="kc-table-wrap">
                <table class="kc-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Pegawai</th>
                            <th>Jenis Cuti</th>
                            <th>Periode</th>
                            <th>Rincian Kuota</th>
                            <th>Penggunaan</th>
                            <th>Sisa Kuota</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($kuotaCutis as $kuota)
                            @php
                                $unlimited = $kuota->tanpa_batas;

                                $total = $kuota->total_kuota;

                                $remaining = $kuota->sisa_kuota;

                                $adjustment = (int) $kuota->kuota_penyesuaian;

                                $percentage = !$unlimited && $total > 0
                                    ? min(100, max(0, ($remaining / $total) * 100))
                                    : 0;

                                $employeeName = $kuota->pegawai?->nama ?? '-';

                                $initials = collect(
                                    preg_split('/\s+/', trim($employeeName))
                                )->filter()->take(2)->map(
                                    fn ($part) => mb_strtoupper(mb_substr($part, 0, 1))
                                )->implode('');

                                $isDeleted = (bool) $kuota->dihapus_manual_pada;

                                $canAdjust = $kuota->is_active && !$isDeleted;

                                $canDelete = $canAdjust
                                    && !$unlimited
                                    && !$kuota->kuota_terpakai
                                    && !$kuota->kuota_direservasi;

                                $canClose = $canAdjust
                                    && $kuota->kuota_direservasi == 0
                                    && $kuota->tanggal_akhir_periode?->lessThan(today());
                            @endphp

                            <tr>
                                <td class="kc-number-cell">
                                    {{ $kuotaCutis->firstItem() + $loop->index }}
                                </td>

                                <td class="kc-employee-cell">
                                    <div class="kc-employee">
                                        <div class="kc-avatar">
                                            {{ $initials ?: '?' }}
                                        </div>

                                        <div>
                                            <div class="kc-name">
                                                {{ $employeeName }}
                                            </div>

                                            <span class="kc-subtext">
                                                NIP: {{ $kuota->pegawai?->nip ?? '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="kc-mobile-label">
                                        Jenis Cuti
                                    </span>

                                    <div class="kc-name">
                                        {{ $kuota->jenisCuti?->nama ?? '-' }}
                                    </div>

                                    <span class="kc-subtext">
                                        {{ $kuota->jenisCuti?->kode ?? '-' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="kc-mobile-label">
                                        Periode
                                    </span>

                                    <div class="kc-period">
                                        {{ $kuota->kode_periode }}
                                    </div>

                                    <span class="kc-subtext">
                                        {{ $kuota->tanggal_mulai_periode?->format('d/m/Y') ?? '-' }}
                                    </span>

                                    <span class="kc-subtext">
                                        {{ $kuota->tanggal_akhir_periode
                                            ? 's.d. ' . $kuota->tanggal_akhir_periode->format('d/m/Y')
                                            : 'Tanpa tanggal akhir' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="kc-mobile-label">
                                        Rincian Kuota
                                    </span>

                                    <div class="kc-quota-breakdown">
                                        <div class="kc-breakdown-row">
                                            <span>Dasar</span>

                                            <strong>
                                                {{ $unlimited ? '∞' : $number($kuota->kuota_dasar) }}
                                            </strong>
                                        </div>

                                        <div class="kc-breakdown-row">
                                            <span>Akumulasi</span>

                                            <strong>
                                                {{ $number($kuota->kuota_akumulasi) }}
                                            </strong>
                                        </div>

                                        <div class="kc-breakdown-row">
                                            <span>Penyesuaian</span>

                                            <strong class="{{ $adjustment > 0 ? 'kc-text-green' : ($adjustment < 0 ? 'kc-text-red' : '') }}">
                                                {{ $adjustment > 0 ? '+' : '' }}{{ $number($adjustment) }}
                                            </strong>
                                        </div>

                                        <div class="kc-breakdown-row is-total">
                                            <span>Total</span>

                                            <strong>
                                                {{ $unlimited ? '∞' : $number($total) }}
                                            </strong>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="kc-mobile-label">
                                        Penggunaan
                                    </span>

                                    <div class="kc-quota-breakdown">
                                        <div class="kc-breakdown-row">
                                            <span>Terpakai</span>

                                            <strong>
                                                {{ $number($kuota->kuota_terpakai) }}
                                            </strong>
                                        </div>

                                        <div class="kc-breakdown-row">
                                            <span>Reservasi</span>

                                            <strong class="{{ $kuota->kuota_direservasi > 0 ? 'kc-text-yellow' : '' }}">
                                                {{ $number($kuota->kuota_direservasi) }}
                                            </strong>
                                        </div>

                                        <div class="kc-breakdown-row">
                                            <span>Hangus</span>

                                            <strong class="{{ $kuota->kuota_hangus > 0 ? 'kc-text-red' : '' }}">
                                                {{ $number($kuota->kuota_hangus) }}
                                            </strong>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="kc-mobile-label">
                                        Sisa Kuota
                                    </span>

                                    <div class="kc-balance">
                                        <div class="kc-balance-value {{ !$unlimited && $remaining <= 0 ? 'is-empty' : '' }}">
                                            {{ $unlimited ? '∞' : $number($remaining) }}
                                        </div>

                                        <span class="kc-balance-unit">
                                            {{ $unlimited ? 'Tanpa batas' : 'Hari tersisa' }}
                                        </span>

                                        @unless($unlimited)
                                            <div
                                                class="kc-progress"
                                                role="progressbar"
                                                aria-label="Persentase sisa kuota"
                                                aria-valuemin="0"
                                                aria-valuemax="100"
                                                aria-valuenow="{{ round($percentage) }}"
                                            >
                                                <div
                                                    class="kc-progress-fill"
                                                    style="width: {{ $percentage }}%"
                                                ></div>
                                            </div>
                                        @endunless
                                    </div>
                                </td>

                                <td>
                                    <span class="kc-mobile-label">
                                        Status
                                    </span>

                                    @if($isDeleted)
                                        <span class="kc-status kc-status-deleted">
                                            Dihapus
                                        </span>
                                    @elseif($kuota->is_active)
                                        <span class="kc-status kc-status-active">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="kc-status kc-status-inactive">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                <td class="kc-actions-cell">
                                    <span class="kc-mobile-label">
                                        Aksi
                                    </span>

                                    <div class="kc-actions">
                                        @if($canAdjust)
                                            <button
                                                type="button"
                                                class="kc-icon-button"
                                                title="Penyesuaian kuota"
                                                aria-label="Penyesuaian kuota {{ $employeeName }}"
                                                data-quota-action="adjust"
                                                data-id="{{ $kuota->id }}"
                                                data-url="{{ route('master.kuota-cuti.penyesuaian', $kuota, false) }}"
                                                data-employee="{{ $employeeName }}"
                                                data-type="{{ $kuota->jenisCuti?->nama ?? '-' }}"
                                                data-period="{{ $kuota->kode_periode }}"
                                                data-remaining="{{ $remaining }}"
                                                data-unlimited="{{ $unlimited ? 1 : 0 }}"
                                                data-reference="{{ (string) \Illuminate\Support\Str::uuid() }}"
                                            >
                                                <i class="fa-solid fa-sliders"></i>
                                            </button>
                                        @endif

                                        @if($canDelete)
                                            <button
                                                type="button"
                                                class="kc-icon-button is-danger"
                                                title="Hapus kuota"
                                                aria-label="Hapus kuota {{ $employeeName }}"
                                                data-quota-action="delete"
                                                data-id="{{ $kuota->id }}"
                                                data-url="{{ route('master.kuota-cuti.destroy', $kuota, false) }}"
                                                data-employee="{{ $employeeName }}"
                                                data-type="{{ $kuota->jenisCuti?->nama ?? '-' }}"
                                                data-period="{{ $kuota->kode_periode }}"
                                                data-remaining="{{ $remaining }}"
                                                data-unlimited="{{ $unlimited ? 1 : 0 }}"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif

                                        @if($canClose)
                                            <button
                                                type="button"
                                                class="kc-icon-button is-warning"
                                                title="Tutup periode kuota"
                                                aria-label="Tutup periode kuota {{ $employeeName }}"
                                                data-quota-action="close"
                                                data-id="{{ $kuota->id }}"
                                                data-url="{{ route('master.kuota-cuti.tutup', $kuota, false) }}"
                                                data-employee="{{ $employeeName }}"
                                                data-type="{{ $kuota->jenisCuti?->nama ?? '-' }}"
                                                data-period="{{ $kuota->kode_periode }}"
                                                data-remaining="{{ $remaining }}"
                                                data-unlimited="{{ $unlimited ? 1 : 0 }}"
                                            >
                                                <i class="fa-solid fa-lock"></i>
                                            </button>
                                        @endif

                                        @unless($canAdjust || $canDelete || $canClose)
                                            <span class="kc-subtext">—</span>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="kc-empty-row">
                                <td colspan="9">
                                    <div class="kc-empty">
                                        <div class="kc-empty-icon">
                                            <i class="fa-solid fa-wallet"></i>
                                        </div>

                                        <h4>Belum ada data kuota cuti</h4>

                                        <p>
                                            Coba sesuaikan filter atau lakukan sinkronisasi kuota.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="kc-pagination">
                <div class="kc-pagination-info">
                    @if($kuotaCutis->total() > 0)
                        Menampilkan
                        {{ $number($kuotaCutis->firstItem() ?? 0) }}
                        –
                        {{ $number($kuotaCutis->lastItem() ?? 0) }}
                        dari
                        {{ $number($kuotaCutis->total()) }}
                        data
                    @else
                        Menampilkan 0 data
                    @endif
                </div>

                @if($kuotaCutis->hasPages())
                    <nav
                        class="kc-pagination-links"
                        aria-label="Pagination kuota cuti"
                    >
                        @if($kuotaCutis->onFirstPage())
                            <span class="kc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-left"></i>
                            </span>
                        @else
                            <a
                                href="{{ $pageUrl($kuotaCutis->currentPage() - 1) }}"
                                class="kc-page-link"
                                data-page="{{ $kuotaCutis->currentPage() - 1 }}"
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
                                <span class="kc-page-ellipsis">…</span>
                            @endif

                            @if($page === $kuotaCutis->currentPage())
                                <span
                                    class="kc-page-link is-current"
                                    aria-current="page"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $pageUrl($page) }}"
                                    class="kc-page-link"
                                    data-page="{{ $page }}"
                                >
                                    {{ $page }}
                                </a>
                            @endif

                            @php
                                $previousPage = $page;
                            @endphp
                        @endforeach

                        @if($kuotaCutis->hasMorePages())
                            <a
                                href="{{ $pageUrl($kuotaCutis->currentPage() + 1) }}"
                                class="kc-page-link"
                                data-page="{{ $kuotaCutis->currentPage() + 1 }}"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <span class="kc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>

    <dialog
        class="kc-dialog"
        id="kcSyncDialog"
        aria-labelledby="kcSyncTitle"
    >
        <form
            method="POST"
            action="{{ route('master.kuota-cuti.store', [], false) }}"
            data-mutation-form
        >
            @csrf

            <div class="kc-dialog-heading">
                <div class="kc-dialog-icon">
                    <i class="fa-solid fa-rotate"></i>
                </div>

                <div class="kc-dialog-title">
                    <h3 id="kcSyncTitle">Sinkronisasi Kuota</h3>

                    <p>
                        Sinkronkan hak cuti pegawai berdasarkan kebijakan yang berlaku.
                    </p>
                </div>

                <button
                    type="button"
                    class="kc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="kc-dialog-body">
                <div class="kc-notice">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        Sinkronisasi akan memproses pemberian kuota bagi pegawai yang memenuhi persyaratan serta penutupan periode sesuai kebijakan cuti.
                    </div>
                </div>

                <div class="kc-field-help">
                    Kuota yang sudah tersedia tidak akan ditimpa.
                    Proses tetap mengikuti ketentuan pada layanan kuota cuti.
                </div>
            </div>

            <div class="kc-dialog-footer">
                <button
                    type="button"
                    class="kc-button kc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="kc-button kc-button-primary"
                >
                    <i class="fa-solid fa-rotate"></i>

                    <span>Sinkronisasi Sekarang</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog
        class="kc-dialog"
        id="kcManualDialog"
        aria-labelledby="kcManualTitle"
    >
        <form
            method="POST"
            action="{{ route('master.kuota-cuti.manual', [], false) }}"
            data-mutation-form
        >
            @csrf

            <div class="kc-dialog-heading">
                <div class="kc-dialog-icon">
                    <i class="fa-solid fa-calendar-plus"></i>
                </div>

                <div class="kc-dialog-title">
                    <h3 id="kcManualTitle">Tambah Kuota Manual</h3>

                    <p>
                        Terbitkan kuota tahunan untuk pegawai tertentu.
                    </p>
                </div>

                <button
                    type="button"
                    class="kc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="kc-dialog-body">
                <div class="kc-field">
                    <label for="kcManualEmployee">
                        Pegawai <span class="kc-required">*</span>
                    </label>

                    <select
                        name="pegawai_id"
                        id="kcManualEmployee"
                        class="kc-select"
                        required
                    >
                        <option value="">Pilih pegawai</option>

                        @foreach($pegawais as $pegawai)
                            <option
                                value="{{ $pegawai->id }}"
                                @selected(old('pegawai_id') == $pegawai->id)
                            >
                                {{ $pegawai->nama }}{{ $pegawai->nip ? ' — ' . $pegawai->nip : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="kc-field">
                    <label for="kcManualType">
                        Jenis cuti tahunan <span class="kc-required">*</span>
                    </label>

                    <select
                        name="jenis_cuti_id"
                        id="kcManualType"
                        class="kc-select"
                        required
                    >
                        <option value="">Pilih jenis cuti</option>

                        @foreach($manualJenisCutis as $jenis)
                            <option
                                value="{{ $jenis->id }}"
                                @selected(old('jenis_cuti_id') == $jenis->id)
                            >
                                {{ $jenis->nama }}
                            </option>
                        @endforeach
                    </select>

                    <span class="kc-field-help">
                        Hanya jenis cuti tahunan yang berstatus aktif.
                    </span>
                </div>

                <div class="kc-field">
                    <label for="kcManualYear">
                        Tahun periode <span class="kc-required">*</span>
                    </label>

                    <input
                        type="number"
                        name="tahun"
                        id="kcManualYear"
                        class="kc-input"
                        value="{{ now()->year }}"
                        readonly
                        required
                    >

                    <span class="kc-field-help">
                        Pemberian manual hanya tersedia untuk tahun berjalan.
                    </span>
                </div>

                <div class="kc-notice">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        Jumlah kuota mengikuti kebijakan jenis cuti.
                        Gunakan penyesuaian kuota apabila ingin mengubah saldo yang tersedia.
                    </div>
                </div>

                @if($manualJenisCutis->isEmpty() || $pegawais->isEmpty())
                    <div class="kc-notice kc-notice-warning">
                        <i class="fa-solid fa-triangle-exclamation"></i>

                        <div>
                            Belum tersedia pegawai aktif atau jenis cuti tahunan aktif.
                        </div>
                    </div>
                @endif
            </div>

            <div class="kc-dialog-footer">
                <button
                    type="button"
                    class="kc-button kc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="kc-button kc-button-primary"
                    @disabled($manualJenisCutis->isEmpty() || $pegawais->isEmpty())
                >
                    <i class="fa-solid fa-floppy-disk"></i>

                    <span>Terbitkan Kuota</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog
        class="kc-dialog"
        id="kcAdjustDialog"
        aria-labelledby="kcAdjustTitle"
    >
        <form method="POST" id="kcAdjustForm" data-mutation-form>
            @csrf

            <input
                type="hidden"
                name="referensi"
                id="kcAdjustReference"
            >

            <div class="kc-dialog-heading">
                <div class="kc-dialog-icon">
                    <i class="fa-solid fa-sliders"></i>
                </div>

                <div class="kc-dialog-title">
                    <h3 id="kcAdjustTitle">Penyesuaian Kuota</h3>

                    <p>
                        Tambahkan atau kurangi saldo kuota cuti pegawai.
                    </p>
                </div>

                <button
                    type="button"
                    class="kc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="kc-dialog-body">
                <div class="kc-dialog-summary">
                    <div>
                        <div class="kc-dialog-summary-label">
                            Kuota Pegawai
                        </div>

                        <div
                            class="kc-dialog-summary-name"
                            data-summary-employee
                        ></div>

                        <div
                            class="kc-dialog-summary-type"
                            data-summary-type
                        ></div>
                    </div>

                    <div>
                        <div class="kc-dialog-summary-label">
                            Sisa kuota
                        </div>

                        <div
                            class="kc-dialog-summary-balance"
                            data-summary-balance
                        ></div>
                    </div>
                </div>

                <div class="kc-field">
                    <label id="kcAdjustTypeLabel">
                        Jenis penyesuaian
                        <span class="kc-required">*</span>
                    </label>

                    <div
                        class="kc-adjustment-options"
                        role="group"
                        aria-labelledby="kcAdjustTypeLabel"
                    >
                        <label class="kc-adjustment-option">
                            <input
                                type="radio"
                                name="jenis_penyesuaian"
                                value="tambah"
                                checked
                                required
                            >

                            <span>
                                <i class="fa-solid fa-plus"></i>
                                Tambah Kuota
                            </span>
                        </label>

                        <label class="kc-adjustment-option is-minus">
                            <input
                                type="radio"
                                name="jenis_penyesuaian"
                                value="kurang"
                                required
                            >

                            <span>
                                <i class="fa-solid fa-minus"></i>
                                Kurangi Kuota
                            </span>
                        </label>
                    </div>
                </div>

                <div class="kc-field">
                    <label for="kcAdjustAmount">
                        Jumlah hari <span class="kc-required">*</span>
                    </label>

                    <input
                        type="number"
                        name="jumlah_hari"
                        id="kcAdjustAmount"
                        class="kc-input"
                        min="1"
                        max="2147483647"
                        step="1"
                        placeholder="Masukkan jumlah hari"
                        required
                    >
                </div>

                <div class="kc-preview" id="kcAdjustPreview">
                    <span>Perkiraan sisa kuota</span>

                    <strong id="kcAdjustPreviewValue">—</strong>
                </div>

                <div class="kc-field">
                    <label for="kcAdjustReason">
                        Alasan penyesuaian
                        <span class="kc-required">*</span>
                    </label>

                    <textarea
                        name="alasan"
                        id="kcAdjustReason"
                        class="kc-textarea"
                        maxlength="1000"
                        placeholder="Tuliskan alasan penyesuaian kuota..."
                        required
                    ></textarea>

                    <span class="kc-field-help">
                        Alasan akan dicatat sebagai bagian dari riwayat mutasi kuota.
                    </span>
                </div>

                <div class="kc-notice kc-notice-warning">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        Penyesuaian akan mengubah saldo kuota pegawai.
                        Pastikan jumlah dan alasan yang dimasukkan sudah benar.
                    </div>
                </div>
            </div>

            <div class="kc-dialog-footer">
                <button
                    type="button"
                    class="kc-button kc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="kc-button kc-button-primary"
                    id="kcAdjustSubmit"
                >
                    <i class="fa-solid fa-floppy-disk"></i>

                    <span>Simpan Penyesuaian</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog
        class="kc-dialog"
        id="kcDeleteDialog"
        aria-labelledby="kcDeleteTitle"
    >
        <form method="POST" id="kcDeleteForm" data-mutation-form>
            @csrf
            @method('DELETE')

            <div class="kc-dialog-heading">
                <div class="kc-dialog-icon is-danger">
                    <i class="fa-solid fa-trash-can"></i>
                </div>

                <div class="kc-dialog-title">
                    <h3 id="kcDeleteTitle">Hapus Kuota Cuti</h3>

                    <p>
                        Hapus hak kuota aktif secara administratif.
                    </p>
                </div>

                <button
                    type="button"
                    class="kc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="kc-dialog-body">
                <div class="kc-dialog-summary">
                    <div>
                        <div class="kc-dialog-summary-label">
                            Kuota yang akan dihapus
                        </div>

                        <div
                            class="kc-dialog-summary-name"
                            data-summary-employee
                        ></div>

                        <div
                            class="kc-dialog-summary-type"
                            data-summary-type
                        ></div>
                    </div>

                    <div>
                        <div class="kc-dialog-summary-label">
                            Sisa kuota
                        </div>

                        <div
                            class="kc-dialog-summary-balance"
                            data-summary-balance
                        ></div>
                    </div>
                </div>

                <div class="kc-notice kc-notice-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i>

                    <div>
                        Kuota yang dihapus tidak lagi tersedia sebagai hak aktif pegawai.
                        Penghapusan administratif akan tetap tercatat pada sistem.
                    </div>
                </div>

                <div class="kc-field">
                    <label for="kcDeleteReason">
                        Alasan penghapusan
                        <span class="kc-required">*</span>
                    </label>

                    <textarea
                        name="alasan"
                        id="kcDeleteReason"
                        class="kc-textarea"
                        maxlength="1000"
                        placeholder="Tuliskan alasan penghapusan kuota..."
                        required
                    ></textarea>
                </div>
            </div>

            <div class="kc-dialog-footer">
                <button
                    type="button"
                    class="kc-button kc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="kc-button kc-button-danger"
                >
                    <i class="fa-solid fa-trash-can"></i>

                    <span>Hapus Kuota</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog
        class="kc-dialog"
        id="kcCloseDialog"
        aria-labelledby="kcCloseTitle"
    >
        <form method="POST" id="kcCloseForm" data-mutation-form>
            @csrf
            @method('PATCH')

            <div class="kc-dialog-heading">
                <div class="kc-dialog-icon is-warning">
                    <i class="fa-solid fa-lock"></i>
                </div>

                <div class="kc-dialog-title">
                    <h3 id="kcCloseTitle">Tutup Periode Kuota</h3>

                    <p>
                        Selesaikan periode kuota cuti yang telah berakhir.
                    </p>
                </div>

                <button
                    type="button"
                    class="kc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="kc-dialog-body">
                <div class="kc-dialog-summary">
                    <div>
                        <div class="kc-dialog-summary-label">
                            Periode kuota
                        </div>

                        <div
                            class="kc-dialog-summary-name"
                            data-summary-employee
                        ></div>

                        <div
                            class="kc-dialog-summary-type"
                            data-summary-type
                        ></div>
                    </div>

                    <div>
                        <div class="kc-dialog-summary-label">
                            Sisa kuota
                        </div>

                        <div
                            class="kc-dialog-summary-balance"
                            data-summary-balance
                        ></div>
                    </div>
                </div>

                <div class="kc-notice kc-notice-warning">
                    <i class="fa-solid fa-triangle-exclamation"></i>

                    <div>
                        Penutupan akan diproses sesuai kebijakan periode kuota.
                        Pastikan periode sudah berakhir dan tidak memiliki reservasi aktif.
                    </div>
                </div>
            </div>

            <div class="kc-dialog-footer">
                <button
                    type="button"
                    class="kc-button kc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="kc-button kc-button-warning"
                >
                    <i class="fa-solid fa-lock"></i>

                    <span>Tutup Periode</span>
                </button>
            </div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('kuotaCutiPage');

        if (!root) {
            return;
        }

        const filterForm = document.getElementById('kcFilterForm');
        const searchInput = document.getElementById('kcSearchInput');
        const clearSearch = document.getElementById('kcClearSearch');
        const resetFilter = document.getElementById('kcResetFilter');
        const loading = document.getElementById('kcLoading');
        const ajaxError = document.getElementById('kcAjaxError');
        const retryButton = document.getElementById('kcRetryButton');

        const adjustDialog = document.getElementById('kcAdjustDialog');
        const adjustForm = document.getElementById('kcAdjustForm');
        const adjustReference = document.getElementById('kcAdjustReference');
        const adjustAmount = document.getElementById('kcAdjustAmount');
        const adjustReason = document.getElementById('kcAdjustReason');
        const adjustPreview = document.getElementById('kcAdjustPreview');
        const adjustPreviewValue = document.getElementById('kcAdjustPreviewValue');
        const adjustSubmit = document.getElementById('kcAdjustSubmit');

        const numberFormat = new Intl.NumberFormat('id-ID');

        const oldInput = {{ \Illuminate\Support\Js::from(session()->getOldInput()) }};

        const hasFormError = {{ \Illuminate\Support\Js::from($errors->any() || session()->has('error')) }};

        const adjustmentDrafts = new Map();

        let debounceTimer = null;
        let requestController = null;
        let requestSequence = 0;
        let lastRequestedUrl = null;
        let lastHistoryMode = 'replace';
        let selectedQuota = null;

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
            const results = document.getElementById('kcResults');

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
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    },
                    signal: requestController.signal
                });

                if (!response.ok) {
                    throw new Error(
                        'HTTP ' + response.status
                    );
                }

                const html = await response.text();

                const parsed = new DOMParser().parseFromString(
                    html,
                    'text/html'
                );

                const nextStats = parsed.getElementById('kcStats');
                const nextResults = parsed.getElementById('kcResults');

                if (!nextStats || !nextResults) {
                    throw new Error(
                        'Respons halaman kuota tidak valid.'
                    );
                }

                if (sequence !== requestSequence) {
                    return;
                }

                document.getElementById('kcStats').replaceWith(
                    document.importNode(nextStats, true)
                );

                document.getElementById('kcResults').replaceWith(
                    document.importNode(nextResults, true)
                );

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
                    'Gagal memuat kuota cuti:',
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

        function scheduleFilters() {
            window.clearTimeout(debounceTimer);

            debounceTimer = window.setTimeout(
                applyFilters,
                350
            );
        }

        searchInput.addEventListener('input', function () {
            clearSearch.hidden = searchInput.value === '';

            scheduleFilters();
        });

        filterForm.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', applyFilters);
        });

        filterForm.querySelector('[name="tahun"]')
            .addEventListener('input', scheduleFilters);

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

            filterForm.querySelectorAll(
                'input[name], select[name]'
            ).forEach(function (input) {
                input.value = '';
            });

            clearSearch.hidden = true;

            applyFilters();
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
            if (!dialog || dialog.open) {
                return;
            }

            dialog.showModal();
        }

        function fillSummary(dialog, quota) {
            dialog.querySelector(
                '[data-summary-employee]'
            ).textContent = quota.employee;

            dialog.querySelector(
                '[data-summary-type]'
            ).textContent = quota.type + ' · ' + quota.period;

            dialog.querySelector(
                '[data-summary-balance]'
            ).textContent = quota.unlimited
                ? '∞'
                : numberFormat.format(quota.remaining);
        }

        function getQuota(button) {
            return {
                id: button.dataset.id,
                url: normalizeUrl(button.dataset.url).toString(),
                employee: button.dataset.employee,
                type: button.dataset.type,
                period: button.dataset.period,
                remaining: Number(button.dataset.remaining || 0),
                unlimited: button.dataset.unlimited === '1',
                reference: button.dataset.reference || ''
            };
        }

        function updateAdjustmentPreview() {
            if (!selectedQuota) {
                return;
            }

            const type = adjustForm.querySelector(
                '[name="jenis_penyesuaian"]:checked'
            )?.value || 'tambah';

            const amount = Number(adjustAmount.value || 0);

            adjustAmount.setCustomValidity('');

            adjustPreview.classList.remove('is-invalid');

            adjustSubmit.disabled = false;

            if (selectedQuota.unlimited) {
                adjustPreviewValue.textContent = 'Tanpa batas';

                return;
            }

            const result = selectedQuota.remaining
                + (type === 'tambah' ? amount : -amount);

            if (
                type === 'kurang'
                && amount > selectedQuota.remaining
            ) {
                adjustPreview.classList.add('is-invalid');

                adjustPreviewValue.textContent = 'Melebihi sisa';

                adjustAmount.setCustomValidity(
                    'Jumlah pengurangan melebihi sisa kuota.'
                );

                adjustSubmit.disabled = true;

                return;
            }

            adjustPreviewValue.textContent =
                numberFormat.format(result) + ' hari';
        }

        function saveAdjustmentDraft() {
            if (!selectedQuota) {
                return;
            }

            adjustmentDrafts.set(selectedQuota.id, {
                reference: adjustReference.value,
                type: adjustForm.querySelector(
                    '[name="jenis_penyesuaian"]:checked'
                )?.value || 'tambah',
                amount: adjustAmount.value,
                reason: adjustReason.value
            });
        }

        function openAdjustment(button, restored = null) {
            selectedQuota = getQuota(button);

            const draft = restored
                || adjustmentDrafts.get(selectedQuota.id)
                || null;

            adjustForm.reset();

            adjustForm.action = selectedQuota.url;

            adjustReference.value = draft?.reference
                || selectedQuota.reference;

            adjustAmount.value = draft?.amount || '';

            adjustReason.value = draft?.reason || '';

            adjustForm.querySelectorAll(
                '[name="jenis_penyesuaian"]'
            ).forEach(function (input) {
                input.checked = input.value
                    === (draft?.type || 'tambah');
            });

            fillSummary(adjustDialog, selectedQuota);

            updateAdjustmentPreview();

            openDialog(adjustDialog);
        }

        function openDelete(button) {
            const quota = getQuota(button);

            const dialog = document.getElementById('kcDeleteDialog');

            const form = document.getElementById('kcDeleteForm');

            form.reset();

            form.action = quota.url;

            fillSummary(dialog, quota);

            openDialog(dialog);
        }

        function openClose(button) {
            const quota = getQuota(button);

            const dialog = document.getElementById('kcCloseDialog');

            const form = document.getElementById('kcCloseForm');

            form.action = quota.url;

            fillSummary(dialog, quota);

            openDialog(dialog);
        }

        root.addEventListener('click', function (event) {
            const pageLink = event.target.closest(
                'a[data-page]'
            );

            if (
                pageLink
                && !event.ctrlKey
                && !event.metaKey
                && !event.shiftKey
                && !event.altKey
            ) {
                event.preventDefault();

                window.clearTimeout(debounceTimer);

                loadResults(
                    pageLink.href,
                    'push'
                );

                return;
            }

            const openButton = event.target.closest(
                '[data-open-dialog]'
            );

            if (openButton) {
                openDialog(
                    document.getElementById(
                        openButton.dataset.openDialog
                    )
                );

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
                '[data-quota-action]'
            );

            if (!actionButton) {
                return;
            }

            if (actionButton.dataset.quotaAction === 'adjust') {
                openAdjustment(actionButton);
            }

            if (actionButton.dataset.quotaAction === 'delete') {
                openDelete(actionButton);
            }

            if (actionButton.dataset.quotaAction === 'close') {
                openClose(actionButton);
            }
        });

        adjustAmount.addEventListener(
            'input',
            updateAdjustmentPreview
        );

        adjustForm.querySelectorAll(
            '[name="jenis_penyesuaian"]'
        ).forEach(function (input) {
            input.addEventListener(
                'change',
                updateAdjustmentPreview
            );
        });

        adjustDialog.addEventListener(
            'close',
            saveAdjustmentDraft
        );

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
                if (form.dataset.submitting === 'true') {
                    event.preventDefault();

                    return;
                }

                if (form === adjustForm) {
                    updateAdjustmentPreview();

                    if (!form.reportValidity()) {
                        event.preventDefault();

                        return;
                    }

                    saveAdjustmentDraft();
                }

                form.dataset.submitting = 'true';

                const submit = form.querySelector(
                    'button[type="submit"]'
                );

                if (submit) {
                    submit.dataset.originalHtml = submit.innerHTML;

                    submit.disabled = true;

                    submit.innerHTML =
                        '<i class="fa-solid fa-spinner fa-spin"></i>'
                        + '<span>Memproses...</span>';
                }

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

                const submit = form.querySelector(
                    'button[type="submit"]'
                );

                if (submit && submit.dataset.originalHtml) {
                    submit.innerHTML = submit.dataset.originalHtml;

                    submit.disabled = false;
                }

                form.querySelectorAll(
                    '[data-close-dialog]'
                ).forEach(function (button) {
                    button.disabled = false;
                });
            });

            if (selectedQuota) {
                updateAdjustmentPreview();
            }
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
            hasFormError
            && oldInput
            && oldInput.pegawai_id
            && oldInput.jenis_cuti_id
            && oldInput.tahun
            && !oldInput.referensi
        ) {
            openDialog(
                document.getElementById('kcManualDialog')
            );
        }
    });
</script>
@endpush
