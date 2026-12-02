
@extends('layouts.app')

@section('title', 'Master Aturan Pembatasan Cuti')

@push('styles')
<style>
    .pc-page {
        --pc-primary: #0875a5;
        --pc-dark: #075d85;
        --pc-text: #202b36;
        --pc-muted: #64748b;
        --pc-border: #e2e8ed;
        width: 100%;
        min-width: 0;
        padding: 24px 28px 32px;
        color: var(--pc-text);
    }

    .pc-page *,
    .pc-page *::before,
    .pc-page *::after {
        box-sizing: border-box;
    }

    .pc-page [hidden] {
        display: none !important;
    }

    .pc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 24px;
    }

    .pc-eyebrow {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--pc-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: 1px;
    }

    .pc-eyebrow-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #10b981;
    }

    .pc-header h1 {
        margin: 7px 0 0;
        color: var(--pc-text);
        font-size: 30px;
        font-weight: 750;
        line-height: 1.3;
        letter-spacing: -.8px;
    }

    .pc-header p {
        margin: 7px 0 0;
        color: var(--pc-muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .pc-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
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

    .pc-button-primary {
        background: var(--pc-primary);
        color: #fff;
    }

    .pc-button-primary:hover {
        background: var(--pc-dark);
        color: #fff;
    }

    .pc-button-secondary {
        border-color: #dce5eb;
        background: #fff;
        color: #475569;
    }

    .pc-button-secondary:hover {
        border-color: #b6d9e9;
        background: #edf7fb;
        color: var(--pc-primary);
    }

    .pc-button-danger {
        background: #dc2626;
        color: #fff;
    }

    .pc-button-danger:hover {
        background: #b91c1c;
    }

    .pc-button:disabled {
        border-color: #e2e8ed;
        background: #e9eef2;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .pc-panel {
        min-width: 0;
        padding: 24px;
        margin-bottom: 20px;
        border: 1px solid var(--pc-border);
        border-radius: 13px;
        background: #fff;
    }

    .pc-panel-heading {
        margin-bottom: 22px;
    }

    .pc-section-label {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 7px;
        color: var(--pc-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .6px;
        text-transform: uppercase;
    }

    .pc-panel-heading h2 {
        margin: 0;
        color: var(--pc-text);
        font-size: 21px;
        font-weight: 750;
    }

    .pc-panel-heading p {
        margin: 6px 0 0;
        color: var(--pc-muted);
        font-size: 13px;
        line-height: 1.7;
    }

    .pc-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 24px;
    }

    .pc-stat {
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

    .pc-stat-blue {
        --stat-color: #0891b2;
        --stat-background: #e6f4fa;
    }

    .pc-stat-green {
        --stat-color: #10a578;
        --stat-background: #e7f8f0;
    }

    .pc-stat-yellow {
        --stat-color: #e5a529;
        --stat-background: #fcf6e5;
    }

    .pc-stat-icon {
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

    .pc-stat-content {
        min-width: 0;
    }

    .pc-stat-label {
        color: #475569;
        font-size: 13px;
        font-weight: 650;
    }

    .pc-stat-value {
        margin: 5px 0;
        color: var(--stat-color);
        font-size: 31px;
        font-weight: 750;
        line-height: 1.15;
    }

    .pc-stat-description {
        color: var(--pc-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .pc-notice {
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

    .pc-notice > i {
        flex-shrink: 0;
        margin-top: 4px;
        font-size: 15px;
    }

    .pc-notice strong {
        display: block;
        margin-bottom: 3px;
        font-size: 13px;
        font-weight: 750;
    }

    .pc-notice-warning {
        border-color: #f0e4c8;
        background: #fcf6e5;
        color: #94651a;
    }

    .pc-notice-danger {
        border-color: #f2d5d5;
        background: #fff1f2;
        color: #b91c1c;
    }

    .pc-notice-success {
        border-color: #c7e8d6;
        background: #e7f8f0;
        color: #15803d;
    }

    .pc-notice ul {
        margin: 4px 0 0;
        padding-left: 17px;
    }

    .pc-filter {
        display: grid;
        grid-template-columns: minmax(180px, 1.6fr) minmax(140px, 1fr) minmax(140px, 1fr) 125px 45px;
        align-items: center;
        gap: 10px;
        padding: 17px;
        margin-bottom: 25px;
        border: 1px solid var(--pc-border);
        border-radius: 13px;
        background: #f4f8fa;
    }

    .pc-input,
    .pc-select {
        display: block;
        width: 100%;
        min-width: 0;
        height: 45px;
        padding: 0 12px;
        border: 1px solid #dce5eb;
        border-radius: 10px;
        outline: none;
        background: #fff;
        color: var(--pc-text);
        font: inherit;
        font-size: 13px;
        transition: border-color .2s, box-shadow .2s;
    }

    .pc-input:focus,
    .pc-select:focus {
        border-color: var(--pc-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .09);
    }

    .pc-search {
        position: relative;
        min-width: 0;
    }

    .pc-search > i {
        position: absolute;
        top: 50%;
        left: 13px;
        color: #94a3b8;
        font-size: 13px;
        transform: translateY(-50%);
        pointer-events: none;
    }

    .pc-search .pc-input {
        padding-left: 36px;
        padding-right: 34px;
    }

    .pc-search .pc-input::-webkit-search-cancel-button {
        display: none;
    }

    .pc-search-clear {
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

    .pc-search-clear:hover {
        background: #edf1f5;
        color: #475569;
    }

    .pc-reset {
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

    .pc-reset:hover {
        border-color: #b6d9e9;
        color: var(--pc-primary);
    }

    .pc-results {
        min-width: 0;
        transition: opacity .2s;
    }

    .pc-results.is-loading {
        opacity: .45;
        pointer-events: none;
    }

    .pc-table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 17px;
    }

    .pc-table-heading h3 {
        margin: 0;
        color: var(--pc-text);
        font-size: 20px;
        font-weight: 750;
    }

    .pc-table-heading p {
        margin: 5px 0 0;
        color: var(--pc-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .pc-count {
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

    .pc-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid var(--pc-border);
        border-radius: 13px;
    }

    .pc-table {
        width: 100%;
        min-width: 780px;
        border-collapse: collapse;
        text-align: left;
    }

    .pc-table th {
        padding: 15px 13px;
        border-bottom: 1px solid var(--pc-border);
        background: #f6f8fa;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .pc-table td {
        padding: 19px 13px;
        border-bottom: 1px solid #edf1f5;
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
        vertical-align: middle;
    }

    .pc-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .pc-table tbody tr:hover {
        background: #fafcfd;
    }

    .pc-table th:first-child,
    .pc-table td:first-child {
        width: 48px;
        text-align: center;
    }

    .pc-type {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 130px;
    }

    .pc-type-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #e8f5fa;
        color: var(--pc-primary);
        font-size: 13px;
    }

    .pc-type-icon.is-target {
        background: #fcecec;
        color: #dc2626;
    }

    .pc-type-name {
        color: var(--pc-text);
        font-size: 12px;
        font-weight: 700;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .pc-subtext {
        display: block;
        margin-top: 3px;
        color: var(--pc-muted);
        font-size: 10px;
        line-height: 1.6;
    }

    .pc-direction {
        color: #94a3b8;
        font-size: 13px;
        text-align: center;
    }

    .pc-rule-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 7px;
        background: #fff3df;
        color: #b45309;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .pc-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 7px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .pc-status::before {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        content: '';
    }

    .pc-status-active {
        background: #e4f7ec;
        color: #15803d;
    }

    .pc-status-inactive {
        background: #f0f4f7;
        color: #64748b;
    }

    .pc-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .pc-icon-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 35px;
        height: 35px;
        padding: 0;
        border: 1px solid #e0eaf0;
        border-radius: 9px;
        background: #edf5f9;
        color: var(--pc-primary);
        font-size: 12px;
        cursor: pointer;
        transition: background .2s;
    }

    .pc-icon-button:hover {
        background: #dceef6;
    }

    .pc-icon-button.is-danger {
        border-color: #f4dddd;
        background: #fdf0f0;
        color: #dc2626;
    }

    .pc-icon-button.is-danger:hover {
        background: #fce1e1;
    }

    .pc-icon-button:disabled {
        border-color: #e2e8ed;
        background: #f4f7f9;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .pc-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 235px;
        padding: 25px;
        text-align: center;
    }

    .pc-empty-icon {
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

    .pc-empty h4 {
        margin: 0;
        color: var(--pc-text);
        font-size: 15px;
        font-weight: 750;
    }

    .pc-empty p {
        margin: 7px 0 0;
        color: var(--pc-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .pc-empty .pc-button {
        margin-top: 15px;
    }

    .pc-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: 20px;
    }

    .pc-pagination-info {
        color: var(--pc-muted);
        font-size: 12px;
    }

    .pc-pagination-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
    }

    .pc-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 34px;
        padding: 0 9px;
        border: 1px solid var(--pc-border);
        border-radius: 8px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
    }

    .pc-page-link:hover {
        border-color: #b6d9e9;
        color: var(--pc-primary);
    }

    .pc-page-link.is-current {
        border-color: var(--pc-primary);
        background: var(--pc-primary);
        color: #fff;
    }

    .pc-page-link.is-disabled {
        opacity: .45;
        pointer-events: none;
    }

    .pc-page-ellipsis {
        padding: 0 5px;
        color: var(--pc-muted);
        font-size: 12px;
    }

    .pc-loading {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 13px;
        margin-bottom: 15px;
        border-radius: 9px;
        background: #edf7fb;
        color: var(--pc-primary);
        font-size: 12px;
        font-weight: 650;
    }

    .pc-mobile-label {
        display: none;
    }

    .pc-dialog {
        position: fixed;
        inset: 0;
        width: min(560px, calc(100% - 32px));
        max-width: none;
        max-height: calc(100dvh - 40px);
        padding: 0;
        margin: auto;
        overflow-y: auto;
        border: 1px solid var(--pc-border);
        border-radius: 16px;
        background: #fff;
        color: var(--pc-text);
        box-shadow: 0 24px 70px rgba(15, 23, 42, .18);
    }

    .pc-dialog::backdrop {
        background: rgba(15, 23, 42, .48);
        backdrop-filter: blur(2px);
    }

    .pc-dialog-heading {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        padding: 22px;
        border-bottom: 1px solid #edf1f5;
    }

    .pc-dialog-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        border-radius: 11px;
        background: #e8f5fa;
        color: var(--pc-primary);
        font-size: 18px;
    }

    .pc-dialog-icon.is-danger {
        background: #fce8e8;
        color: #dc2626;
    }

    .pc-dialog-title {
        flex: 1;
        min-width: 0;
    }

    .pc-dialog-title h3 {
        margin: 0;
        color: var(--pc-text);
        font-size: 18px;
        font-weight: 750;
        line-height: 1.4;
    }

    .pc-dialog-title p {
        margin: 5px 0 0;
        color: var(--pc-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .pc-dialog-close {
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

    .pc-dialog-close:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .pc-dialog-body {
        display: grid;
        gap: 17px;
        padding: 22px;
    }

    .pc-dialog-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 9px;
        padding: 17px 22px;
        border-top: 1px solid #edf1f5;
        background: #fafcfd;
    }

    .pc-dialog-body .pc-notice {
        margin-bottom: 0;
    }

    .pc-field label {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 12px;
        font-weight: 650;
    }

    .pc-required {
        color: #dc2626;
    }

    .pc-field-help {
        display: block;
        margin-top: 7px;
        color: var(--pc-muted);
        font-size: 11px;
        line-height: 1.6;
    }

    .pc-form-grid {
        display: grid;
        gap: 17px;
    }

    .pc-relation {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 32px minmax(0, 1fr);
        align-items: center;
        gap: 10px;
    }

    .pc-relation-card {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
        padding: 14px;
        border: 1px solid #d6eaf3;
        border-radius: 11px;
        background: #edf7fb;
    }

    .pc-relation-card.is-target {
        border-color: #f3d9d9;
        background: #fff3f3;
    }

    .pc-relation-label {
        color: #64748b;
        font-size: 10px;
        font-weight: 650;
        text-transform: uppercase;
        letter-spacing: .4px;
    }

    .pc-relation-name {
        color: var(--pc-text);
        font-size: 13px;
        font-weight: 750;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .pc-relation-arrow {
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--pc-primary);
        font-size: 16px;
    }

    .pc-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    .pc-detail-item {
        min-width: 0;
        padding: 14px;
        border: 1px solid var(--pc-border);
        border-radius: 10px;
        background: #f6f8fa;
    }

    .pc-detail-label {
        display: block;
        margin-bottom: 6px;
        color: var(--pc-muted);
        font-size: 11px;
        font-weight: 650;
    }

    .pc-detail-value {
        color: var(--pc-text);
        font-size: 13px;
        font-weight: 650;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .pc-status-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .pc-status-option {
        position: relative;
        min-width: 0;
    }

    .pc-status-option input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
    }

    .pc-status-option label {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 65px;
        padding: 13px;
        margin: 0;
        border: 1px solid var(--pc-border);
        border-radius: 10px;
        background: #fff;
        cursor: pointer;
    }

    .pc-status-option input:checked + label {
        border-color: var(--pc-primary);
        background: #edf7fb;
    }

    .pc-status-option input:focus-visible + label {
        outline: 2px solid var(--pc-primary);
        outline-offset: 2px;
    }

    .pc-status-option label > i {
        color: var(--pc-muted);
        font-size: 18px;
    }

    .pc-status-option input:checked + label > i {
        color: var(--pc-primary);
    }

    .pc-status-option strong {
        display: block;
        color: var(--pc-text);
        font-size: 12px;
    }

    .pc-status-option small {
        display: block;
        margin-top: 4px;
        color: var(--pc-muted);
        font-size: 10px;
        line-height: 1.5;
    }

    @media (max-width: 1399.98px) {
        .pc-filter {
            grid-template-columns: repeat(2, minmax(0, 1fr)) 45px;
        }

        .pc-search {
            grid-column: 1 / -1;
        }

        .pc-filter-status {
            grid-column: 1 / 3;
        }
    }

    @media (max-width: 991.98px) {
        .pc-page {
            padding: 20px;
        }

        .pc-panel {
            padding: 20px;
        }

        .pc-stat {
            gap: 10px;
            padding: 13px;
        }

        .pc-stat-icon {
            flex-basis: 38px;
            width: 38px;
            height: 38px;
            font-size: 16px;
        }
    }

    @media (max-width: 767.98px) {
        .pc-page {
            padding: 16px 16px 28px;
        }

        .pc-header {
            gap: 15px;
            margin-bottom: 18px;
        }

        .pc-header h1 {
            font-size: 24px;
        }

        .pc-header p {
            font-size: 12px;
        }

        .pc-header > .pc-button {
            width: 100%;
        }

        .pc-panel {
            padding: 16px;
            border-radius: 12px;
        }

        .pc-panel-heading h2 {
            font-size: 19px;
        }

        .pc-panel-heading p {
            font-size: 12px;
        }

        .pc-stats {
            gap: 7px;
            margin-bottom: 18px;
        }

        .pc-stat {
            flex-direction: column;
            align-items: flex-start;
            gap: 9px;
            min-height: 135px;
            padding: 11px 9px;
            border-left-width: 3px;
            border-radius: 10px;
        }

        .pc-stat-icon {
            flex-basis: 32px;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 13px;
        }

        .pc-stat-label {
            font-size: 10px;
        }

        .pc-stat-value {
            font-size: 25px;
        }

        .pc-stat-description {
            font-size: 9px;
        }

        .pc-filter {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
            padding: 12px;
            margin-bottom: 20px;
        }

        .pc-filter-status {
            grid-column: auto;
        }

        .pc-reset {
            justify-self: end;
        }

        .pc-input,
        .pc-select {
            font-size: 12px;
        }

        .pc-table-heading h3 {
            font-size: 18px;
        }

        .pc-table-heading p {
            font-size: 11px;
        }

        .pc-table-wrap {
            overflow: visible;
            border: 0;
            border-radius: 0;
        }

        .pc-table {
            display: block;
            min-width: 0;
        }

        .pc-table thead {
            display: none;
        }

        .pc-table tbody {
            display: grid;
            gap: 12px;
        }

        .pc-table tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 12px;
            padding: 14px;
            border: 1px solid var(--pc-border);
            border-radius: 11px;
            background: #fff;
        }

        .pc-table tbody tr:hover {
            background: #fff;
        }

        .pc-table td {
            display: block;
            min-width: 0;
            padding: 0;
            border: 0;
        }

        .pc-table td.pc-number-cell,
        .pc-table td.pc-direction-cell {
            display: none;
        }

        .pc-table td.pc-trigger-cell,
        .pc-table td.pc-target-cell {
            grid-column: 1 / -1;
        }

        .pc-table td.pc-target-cell {
            padding-bottom: 12px;
            border-bottom: 1px solid #edf1f5;
        }

        .pc-mobile-label {
            display: block;
            margin-bottom: 6px;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 650;
        }

        .pc-table td.pc-actions-cell {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid #edf1f5;
        }

        .pc-actions-cell .pc-mobile-label {
            margin: 0;
        }

        .pc-table tbody tr.pc-empty-row {
            display: block;
            padding: 0;
            border-style: dashed;
        }

        .pc-table .pc-empty-row td {
            width: 100%;
        }

        .pc-pagination {
            justify-content: center;
        }

        .pc-pagination-info {
            width: 100%;
            font-size: 11px;
            text-align: center;
        }

        .pc-dialog-heading,
        .pc-dialog-body {
            padding: 17px;
        }

        .pc-dialog-footer {
            padding: 15px 17px;
        }

        .pc-dialog-footer .pc-button {
            flex: 1;
            padding: 10px 8px;
        }

        .pc-relation {
            grid-template-columns: 1fr;
            gap: 8px;
        }

        .pc-relation-arrow {
            transform: rotate(90deg);
        }
    }
</style>
@endpush

@section('content')
@php
    $number = fn ($value) => number_format((int) $value, 0, ',', '.');

    $hasFilter = request()->filled('search')
        || request()->filled('jenis_cuti_pemicu_id')
        || request()->filled('jenis_cuti_target_id')
        || request()->filled('status');

    $pageUrl = function ($page) {
        return route('master.pembatasan-cuti.index', [], false)
            . '?'
            . http_build_query(array_merge(
                request()->only([
                    'search',
                    'jenis_cuti_pemicu_id',
                    'jenis_cuti_target_id',
                    'status',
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

    $periodLabels = [
        'tahun_berjalan' => 'Tahun Berjalan',
    ];

    $actionLabels = [
        'hilangkan_hak' => 'Hilangkan Hak',
    ];
@endphp

<div class="pc-page" id="pembatasanCutiPage">
    <header class="pc-header">
        <div>
            <div class="pc-eyebrow">
                <span class="pc-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Master Aturan Pembatasan Cuti</h1>

            <p>
                Kelola aturan pembatasan hak cuti antarjenis cuti pegawai.
            </p>
        </div>

        <button
            type="button"
            class="pc-button pc-button-primary"
            id="pcAddButton"
            data-open-create
            @disabled($isLocked)
        >
            <i class="fa-solid {{ $isLocked ? 'fa-lock' : 'fa-plus' }}"></i>
            Tambah Aturan
        </button>
    </header>

    @if(session('success'))
        <div class="pc-notice pc-notice-success" role="alert">
            <i class="fa-solid fa-circle-check"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="pc-notice pc-notice-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="pc-notice pc-notice-danger" role="alert">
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

    <section class="pc-panel">
        <div class="pc-panel-heading">
            <div class="pc-section-label">
                <i class="fa-solid fa-shield-halved"></i>
                Pengelolaan Pembatasan
            </div>

            <h2>Aturan Pembatasan Hak Cuti</h2>

            <p>
                Pengaturan hubungan antara jenis cuti pemicu
                dan jenis cuti terdampak.
            </p>
        </div>

        <div class="pc-stats" id="pcStats">
            <div class="pc-stat pc-stat-blue">
                <div class="pc-stat-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>

                <div class="pc-stat-content">
                    <div class="pc-stat-label">Total Aturan</div>

                    <div class="pc-stat-value">
                        {{ $number($statistik['total']) }}
                    </div>

                    <div class="pc-stat-description">
                        Aturan terdaftar
                    </div>
                </div>
            </div>

            <div class="pc-stat pc-stat-green">
                <div class="pc-stat-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>

                <div class="pc-stat-content">
                    <div class="pc-stat-label">Aturan Aktif</div>

                    <div class="pc-stat-value">
                        {{ $number($statistik['aktif']) }}
                    </div>

                    <div class="pc-stat-description">
                        Pembatasan berlaku
                    </div>
                </div>
            </div>

            <div class="pc-stat pc-stat-yellow">
                <div class="pc-stat-icon">
                    <i class="fa-solid fa-circle-minus"></i>
                </div>

                <div class="pc-stat-content">
                    <div class="pc-stat-label">Nonaktif</div>

                    <div class="pc-stat-value">
                        {{ $number($statistik['nonaktif']) }}
                    </div>

                    <div class="pc-stat-description">
                        Tidak diberlakukan
                    </div>
                </div>
            </div>
        </div>

        <div id="pcLockNotice" data-locked="{{ $isLocked ? 1 : 0 }}">
            @if($isLocked)
                <div class="pc-notice pc-notice-warning">
                    <i class="fa-solid fa-lock"></i>

                    <div>
                        <strong>Perubahan Aturan Dikunci</strong>

                        Data kuota atau pengajuan cuti telah tercatat.
                        Penambahan, perubahan, dan penghapusan aturan
                        memerlukan rekonsiliasi terlebih dahulu.
                    </div>
                </div>
            @else
                <div class="pc-notice">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        <strong>Ketentuan Pembatasan Hak Cuti</strong>

                        Aturan aktif digunakan untuk membatasi hak cuti
                        yang menjadi target berdasarkan jenis cuti pemicu
                        pada tahun berjalan.
                    </div>
                </div>
            @endif
        </div>

        <form
            method="GET"
            action="{{ route('master.pembatasan-cuti.index', [], false) }}"
            class="pc-filter"
            id="pcFilterForm"
        >
            <div class="pc-search">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="search"
                    id="pcSearchInput"
                    class="pc-input"
                    value="{{ request('search') }}"
                    maxlength="150"
                    placeholder="Cari nama atau kode cuti"
                    aria-label="Cari aturan pembatasan"
                    autocomplete="off"
                >

                <button
                    type="button"
                    class="pc-search-clear"
                    id="pcClearSearch"
                    aria-label="Hapus pencarian"
                    @if(!request()->filled('search')) hidden @endif
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <select
                name="jenis_cuti_pemicu_id"
                class="pc-select"
                aria-label="Filter jenis cuti pemicu"
            >
                <option value="">Semua pemicu</option>

                @foreach($jenis as $option)
                    <option
                        value="{{ $option->id }}"
                        @selected(request('jenis_cuti_pemicu_id') == $option->id)
                    >
                        {{ $option->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="jenis_cuti_target_id"
                class="pc-select"
                aria-label="Filter jenis cuti target"
            >
                <option value="">Semua target</option>

                @foreach($jenis as $option)
                    <option
                        value="{{ $option->id }}"
                        @selected(request('jenis_cuti_target_id') == $option->id)
                    >
                        {{ $option->nama }}
                    </option>
                @endforeach
            </select>

            <select
                name="status"
                class="pc-select pc-filter-status"
                aria-label="Filter status aturan"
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
                href="{{ route('master.pembatasan-cuti.index', [], false) }}"
                class="pc-reset"
                id="pcResetFilter"
                title="Reset filter"
                aria-label="Reset filter"
            >
                <i class="fa-solid fa-rotate-left"></i>
            </a>

            <button type="submit" hidden>
                Terapkan Filter
            </button>
        </form>

        <div class="pc-loading" id="pcLoading" role="status" hidden>
            <i class="fa-solid fa-spinner fa-spin"></i>
            Memuat aturan pembatasan...
        </div>

        <div class="pc-notice pc-notice-danger" id="pcAjaxError" role="alert" hidden>
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Gagal memuat aturan pembatasan cuti.</strong>

                <button
                    type="button"
                    class="pc-button pc-button-secondary"
                    id="pcRetryButton"
                >
                    Coba Lagi
                </button>
            </div>
        </div>

        <div class="pc-results" id="pcResults" aria-busy="false">
            <div class="pc-table-heading">
                <div>
                    <h3>Daftar Aturan Pembatasan</h3>

                    <p>
                        Hubungan pembatasan hak cuti yang terdaftar.
                    </p>
                </div>

                <span class="pc-count">
                    <i class="fa-solid fa-database"></i>
                    {{ $number($items->total()) }} data
                </span>
            </div>

            <div class="pc-table-wrap">
                <table class="pc-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Jenis Cuti Pemicu</th>
                            <th></th>
                            <th>Jenis Cuti Target</th>
                            <th>Pembatasan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($items as $item)
                            @php
                                $periodLabel = $periodLabels[$item->periode]
                                    ?? ($item->periode ?: '-');

                                $actionLabel = $actionLabels[$item->tindakan]
                                    ?? ($item->tindakan ?: '-');

                                $ruleData = [
                                    'id' => $item->id,
                                    'jenis_cuti_pemicu_id' => $item->jenis_cuti_pemicu_id,
                                    'jenis_cuti_target_id' => $item->jenis_cuti_target_id,
                                    'pemicu' => $item->pemicu?->nama ?? '-',
                                    'kode_pemicu' => $item->pemicu?->kode ?? '-',
                                    'target' => $item->target?->nama ?? '-',
                                    'kode_target' => $item->target?->kode ?? '-',
                                    'periode' => $periodLabel,
                                    'tindakan' => $actionLabel,
                                    'periode_raw' => $item->periode,
                                    'tindakan_raw' => $item->tindakan,
                                    'is_active' => (bool) $item->is_active,
                                    'update_url' => route('master.pembatasan-cuti.update', $item, false),
                                    'delete_url' => route('master.pembatasan-cuti.destroy', $item, false),
                                ];
                            @endphp

                            <tr data-rule="{{ json_encode($ruleData, JSON_INVALID_UTF8_SUBSTITUTE) }}">
                                <td class="pc-number-cell">
                                    {{ $items->firstItem() + $loop->index }}
                                </td>

                                <td class="pc-trigger-cell">
                                    <span class="pc-mobile-label">
                                        Jenis Cuti Pemicu
                                    </span>

                                    <div class="pc-type">
                                        <div class="pc-type-icon">
                                            <i class="fa-solid fa-calendar-check"></i>
                                        </div>

                                        <div>
                                            <div class="pc-type-name">
                                                {{ $item->pemicu?->nama ?? '-' }}
                                            </div>

                                            <span class="pc-subtext">
                                                {{ $item->pemicu?->kode ?? '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="pc-direction-cell">
                                    <div class="pc-direction">
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </div>
                                </td>

                                <td class="pc-target-cell">
                                    <span class="pc-mobile-label">
                                        Jenis Cuti Terdampak
                                    </span>

                                    <div class="pc-type">
                                        <div class="pc-type-icon is-target">
                                            <i class="fa-solid fa-calendar-xmark"></i>
                                        </div>

                                        <div>
                                            <div class="pc-type-name">
                                                {{ $item->target?->nama ?? '-' }}
                                            </div>

                                            <span class="pc-subtext">
                                                {{ $item->target?->kode ?? '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="pc-mobile-label">
                                        Pembatasan
                                    </span>

                                    <span class="pc-rule-badge">
                                        <i class="fa-solid fa-ban"></i>
                                        {{ $actionLabel }}
                                    </span>

                                    <span class="pc-subtext">
                                        {{ $periodLabel }}
                                    </span>
                                </td>

                                <td>
                                    <span class="pc-mobile-label">
                                        Status Aturan
                                    </span>

                                    <span class="pc-status {{ $item->is_active ? 'pc-status-active' : 'pc-status-inactive' }}">
                                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>

                                <td class="pc-actions-cell">
                                    <span class="pc-mobile-label">Aksi</span>

                                    <div class="pc-actions">
                                        <button
                                            type="button"
                                            class="pc-icon-button"
                                            data-rule-action="detail"
                                            title="Lihat detail"
                                            aria-label="Lihat detail aturan"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </button>

                                        @if($isLocked)
                                            <button
                                                type="button"
                                                class="pc-icon-button"
                                                title="Perubahan aturan dikunci"
                                                aria-label="Perubahan aturan dikunci"
                                                disabled
                                            >
                                                <i class="fa-solid fa-lock"></i>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                class="pc-icon-button"
                                                data-rule-action="edit"
                                                title="Ubah aturan"
                                                aria-label="Ubah aturan"
                                            >
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>

                                            <button
                                                type="button"
                                                class="pc-icon-button is-danger"
                                                data-rule-action="delete"
                                                title="Hapus aturan"
                                                aria-label="Hapus aturan"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="pc-empty-row">
                                <td colspan="7">
                                    <div class="pc-empty">
                                        <div class="pc-empty-icon">
                                            <i class="fa-solid {{ $hasFilter ? 'fa-magnifying-glass' : 'fa-shield-halved' }}"></i>
                                        </div>

                                        <h4>
                                            {{ $hasFilter ? 'Aturan tidak ditemukan' : 'Belum ada aturan pembatasan' }}
                                        </h4>

                                        <p>
                                            @if($hasFilter)
                                                Coba gunakan kata kunci atau filter yang berbeda.
                                            @else
                                                Belum terdapat aturan pembatasan hak cuti yang terdaftar.
                                            @endif
                                        </p>

                                        @if($hasFilter)
                                            <button
                                                type="button"
                                                class="pc-button pc-button-secondary"
                                                data-reset-filter
                                            >
                                                <i class="fa-solid fa-rotate-left"></i>
                                                Reset Filter
                                            </button>
                                        @elseif(!$isLocked)
                                            <button
                                                type="button"
                                                class="pc-button pc-button-primary"
                                                data-open-create
                                            >
                                                <i class="fa-solid fa-plus"></i>
                                                Tambah Aturan
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pc-pagination">
                <div class="pc-pagination-info">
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
                    <nav
                        class="pc-pagination-links"
                        aria-label="Pagination aturan pembatasan"
                    >
                        @if($items->onFirstPage())
                            <span class="pc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-left"></i>
                            </span>
                        @else
                            <a
                                href="{{ $pageUrl($items->currentPage() - 1) }}"
                                class="pc-page-link"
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
                                <span class="pc-page-ellipsis">…</span>
                            @endif

                            @if($page === $items->currentPage())
                                <span
                                    class="pc-page-link is-current"
                                    aria-current="page"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $pageUrl($page) }}"
                                    class="pc-page-link"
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
                                class="pc-page-link"
                                data-page="{{ $items->currentPage() + 1 }}"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <span class="pc-page-link is-disabled">
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>

    <dialog
        class="pc-dialog"
        id="pcFormDialog"
        aria-labelledby="pcFormTitle"
    >
        <form
            method="POST"
            action="{{ route('master.pembatasan-cuti.store', [], false) }}"
            id="pcRuleForm"
            data-mutation-form
        >
            @csrf

            <input
                type="hidden"
                name="_method"
                id="pcFormMethod"
                value="PUT"
                disabled
            >

            <input
                type="hidden"
                name="_form_mode"
                id="pcFormMode"
                value="create"
            >

            <input
                type="hidden"
                name="_rule_id"
                id="pcRuleId"
                value=""
            >

            <div class="pc-dialog-heading">
                <div class="pc-dialog-icon">
                    <i class="fa-solid fa-shield-halved" id="pcFormIcon"></i>
                </div>

                <div class="pc-dialog-title">
                    <h3 id="pcFormTitle">
                        Tambah Aturan Pembatasan
                    </h3>

                    <p id="pcFormSubtitle">
                        Tentukan hubungan pembatasan antarjenis cuti.
                    </p>
                </div>

                <button
                    type="button"
                    class="pc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="pc-dialog-body">
                <div
                    class="pc-notice pc-notice-danger"
                    id="pcFormErrors"
                    hidden
                >
                    <i class="fa-solid fa-circle-exclamation"></i>

                    <div data-form-error-text></div>
                </div>

                @include('master.pembatasan-cuti._form', ['item' => null])
            </div>

            <div class="pc-dialog-footer">
                <button
                    type="button"
                    class="pc-button pc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="pc-button pc-button-primary"
                    id="pcFormSubmit"
                >
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Aturan</span>
                </button>
            </div>
        </form>
    </dialog>

    <dialog
        class="pc-dialog"
        id="pcDetailDialog"
        aria-labelledby="pcDetailTitle"
    >
        <div class="pc-dialog-heading">
            <div class="pc-dialog-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>

            <div class="pc-dialog-title">
                <h3 id="pcDetailTitle">
                    Detail Aturan Pembatasan
                </h3>

                <p>
                    Informasi hubungan pembatasan hak cuti.
                </p>
            </div>

            <button
                type="button"
                class="pc-dialog-close"
                data-close-dialog
                aria-label="Tutup"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="pc-dialog-body">
            <div class="pc-relation">
                <div class="pc-relation-card">
                    <div class="pc-type-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>

                    <span class="pc-relation-label">
                        Jenis Cuti Pemicu
                    </span>

                    <div class="pc-relation-name" data-detail="pemicu"></div>

                    <span class="pc-subtext" data-detail="kode_pemicu"></span>
                </div>

                <div class="pc-relation-arrow">
                    <i class="fa-solid fa-arrow-right"></i>
                </div>

                <div class="pc-relation-card is-target">
                    <div class="pc-type-icon is-target">
                        <i class="fa-solid fa-calendar-xmark"></i>
                    </div>

                    <span class="pc-relation-label">
                        Jenis Cuti Terdampak
                    </span>

                    <div class="pc-relation-name" data-detail="target"></div>

                    <span class="pc-subtext" data-detail="kode_target"></span>
                </div>
            </div>

            <div class="pc-detail-grid">
                <div class="pc-detail-item">
                    <span class="pc-detail-label">
                        Periode Pembatasan
                    </span>

                    <div class="pc-detail-value" data-detail="periode"></div>
                </div>

                <div class="pc-detail-item">
                    <span class="pc-detail-label">
                        Tindakan Pembatasan
                    </span>

                    <div class="pc-detail-value" data-detail="tindakan"></div>
                </div>
            </div>

            <div class="pc-detail-item">
                <span class="pc-detail-label">
                    Status Aturan
                </span>

                <span class="pc-status" id="pcDetailStatus"></span>
            </div>

            <div class="pc-notice" id="pcDetailNotice">
                <i class="fa-solid fa-circle-info"></i>

                <div>
                    <strong>Ketentuan Aturan</strong>

                    <span id="pcDetailExplanation"></span>
                </div>
            </div>
        </div>

        <div class="pc-dialog-footer">
            <button
                type="button"
                class="pc-button pc-button-secondary"
                data-close-dialog
            >
                Tutup
            </button>
        </div>
    </dialog>

    <dialog
        class="pc-dialog"
        id="pcDeleteDialog"
        aria-labelledby="pcDeleteTitle"
    >
        <form
            method="POST"
            id="pcDeleteForm"
            data-mutation-form
        >
            @csrf
            @method('DELETE')

            <div class="pc-dialog-heading">
                <div class="pc-dialog-icon is-danger">
                    <i class="fa-solid fa-trash-can"></i>
                </div>

                <div class="pc-dialog-title">
                    <h3 id="pcDeleteTitle">
                        Hapus Aturan Pembatasan
                    </h3>

                    <p>
                        Konfirmasi penghapusan aturan pembatasan cuti.
                    </p>
                </div>

                <button
                    type="button"
                    class="pc-dialog-close"
                    data-close-dialog
                    aria-label="Tutup"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="pc-dialog-body">
                <div class="pc-relation">
                    <div class="pc-relation-card">
                        <span class="pc-relation-label">
                            Jenis Cuti Pemicu
                        </span>

                        <div
                            class="pc-relation-name"
                            data-delete="pemicu"
                        ></div>
                    </div>

                    <div class="pc-relation-arrow">
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <div class="pc-relation-card is-target">
                        <span class="pc-relation-label">
                            Jenis Cuti Terdampak
                        </span>

                        <div
                            class="pc-relation-name"
                            data-delete="target"
                        ></div>
                    </div>
                </div>

                <div class="pc-notice pc-notice-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i>

                    <div>
                        Aturan pembatasan yang dihapus tidak dapat
                        dikembalikan. Pastikan aturan yang dipilih
                        sudah benar.
                    </div>
                </div>
            </div>

            <div class="pc-dialog-footer">
                <button
                    type="button"
                    class="pc-button pc-button-secondary"
                    data-close-dialog
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="pc-button pc-button-danger"
                >
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Hapus Aturan</span>
                </button>
            </div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('pembatasanCutiPage');

        if (!root) {
            return;
        }

        const filterForm = document.getElementById('pcFilterForm');
        const searchInput = document.getElementById('pcSearchInput');
        const clearSearch = document.getElementById('pcClearSearch');
        const resetFilter = document.getElementById('pcResetFilter');
        const loading = document.getElementById('pcLoading');
        const ajaxError = document.getElementById('pcAjaxError');
        const retryButton = document.getElementById('pcRetryButton');

        const formDialog = document.getElementById('pcFormDialog');
        const ruleForm = document.getElementById('pcRuleForm');
        const formMethod = document.getElementById('pcFormMethod');
        const formMode = document.getElementById('pcFormMode');
        const ruleId = document.getElementById('pcRuleId');
        const formTitle = document.getElementById('pcFormTitle');
        const formSubtitle = document.getElementById('pcFormSubtitle');
        const formIcon = document.getElementById('pcFormIcon');
        const formErrors = document.getElementById('pcFormErrors');
        const formSubmit = document.getElementById('pcFormSubmit');

        const detailDialog = document.getElementById('pcDetailDialog');
        const detailStatus = document.getElementById('pcDetailStatus');
        const detailExplanation = document.getElementById('pcDetailExplanation');

        const deleteDialog = document.getElementById('pcDeleteDialog');
        const deleteForm = document.getElementById('pcDeleteForm');

        const storeUrl = {{ \Illuminate\Support\Js::from(route('master.pembatasan-cuti.store', [], false)) }};

        const oldInput = {{ \Illuminate\Support\Js::from(session()->getOldInput()) }};

        const validationErrors = {{ \Illuminate\Support\Js::from($errors->all()) }};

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
            const results = document.getElementById('pcResults');

            loading.hidden = !active;

            results.classList.toggle(
                'is-loading',
                active
            );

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
                    'pcStats',
                    'pcResults',
                    'pcLockNotice',
                    'pcAddButton'
                ];

                if (
                    requiredIds.some(
                        id => !parsed.getElementById(id)
                    )
                ) {
                    throw new Error(
                        'Respons halaman pembatasan tidak valid.'
                    );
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
                    'pcLockNotice'
                ).dataset.locked === '1';

                if (isLocked) {
                    if (
                        formDialog.open
                        && ruleForm.dataset.submitting !== 'true'
                    ) {
                        formDialog.close();
                    }

                    if (
                        deleteDialog.open
                        && deleteForm.dataset.submitting !== 'true'
                    ) {
                        deleteDialog.close();
                    }
                }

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
                    'Gagal memuat aturan pembatasan:',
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

        function getRule(button) {
            const row = button.closest('[data-rule]');

            if (!row) {
                return null;
            }

            try {
                return JSON.parse(row.dataset.rule);
            } catch (error) {
                console.error(
                    'Data aturan tidak valid:',
                    error
                );

                return null;
            }
        }

        function setField(name, value) {
            const field = ruleForm.elements.namedItem(name);

            if (field) {
                field.value = value ?? '';
            }
        }

        function updateRulePreview() {
            const trigger = ruleForm.elements.namedItem(
                'jenis_cuti_pemicu_id'
            );

            const target = ruleForm.elements.namedItem(
                'jenis_cuti_target_id'
            );

            if (!trigger || !target) {
                return;
            }

            const triggerPreview = document.getElementById(
                'pcTriggerPreview'
            );

            const targetPreview = document.getElementById(
                'pcTargetPreview'
            );

            const explanation = document.getElementById(
                'pcRulePreviewText'
            );

            const triggerName = trigger.value
                ? trigger.options[trigger.selectedIndex]?.textContent.trim()
                : '';

            const targetName = target.value
                ? target.options[target.selectedIndex]?.textContent.trim()
                : '';

            const sameType = trigger.value
                && target.value
                && trigger.value === target.value;

            target.setCustomValidity(
                sameType
                    ? 'Jenis cuti target harus berbeda dari jenis cuti pemicu.'
                    : ''
            );

            if (triggerPreview) {
                triggerPreview.textContent =
                    triggerName || 'Pilih jenis cuti pemicu';
            }

            if (targetPreview) {
                targetPreview.textContent =
                    targetName || 'Pilih jenis cuti target';
            }

            if (!explanation) {
                return;
            }

            if (sameType) {
                explanation.textContent =
                    'Jenis cuti pemicu dan target tidak boleh sama.';

                return;
            }

            if (triggerName && targetName) {
                explanation.textContent =
                    'Jika aturan ini aktif, pengambilan '
                    + triggerName
                    + ' dapat menghilangkan hak '
                    + targetName
                    + ' pada tahun berjalan sesuai ketentuan sistem.';
            } else {
                explanation.textContent =
                    'Pilih jenis cuti pemicu dan target untuk melihat hubungan pembatasan.';
            }
        }

        function openRuleForm(mode, data = null, restored = null) {
            if (isLocked) {
                return;
            }

            const editing = mode === 'edit';

            if (editing && !data) {
                return;
            }

            ruleForm.reset();

            formErrors.hidden = true;

            formMode.value = mode;

            ruleId.value = editing ? data.id : '';

            formMethod.disabled = !editing;

            ruleForm.action = normalizeUrl(
                editing ? data.update_url : storeUrl
            ).toString();

            formTitle.textContent = editing
                ? 'Ubah Aturan Pembatasan'
                : 'Tambah Aturan Pembatasan';

            formSubtitle.textContent = editing
                ? 'Perbarui hubungan pembatasan antarjenis cuti.'
                : 'Tentukan hubungan pembatasan antarjenis cuti.';

            formIcon.className = editing
                ? 'fa-solid fa-pen-to-square'
                : 'fa-solid fa-shield-halved';

            formSubmit.querySelector('span').textContent = editing
                ? 'Simpan Perubahan'
                : 'Simpan Aturan';

            const values = restored || data || {};

            setField(
                'jenis_cuti_pemicu_id',
                values.jenis_cuti_pemicu_id
            );

            setField(
                'jenis_cuti_target_id',
                values.jenis_cuti_target_id
            );

            const active = values.is_active === true
                || values.is_active === 1
                || values.is_active === '1';

            setField(
                'is_active',
                active ? '1' : '0'
            );

            if (restored && validationErrors.length > 0) {
                formErrors.querySelector(
                    '[data-form-error-text]'
                ).textContent = validationErrors.join(' ');

                formErrors.hidden = false;
            }

            updateRulePreview();

            openDialog(formDialog);
        }

        function openDetail(data) {
            detailDialog.querySelectorAll(
                '[data-detail]'
            ).forEach(function (element) {
                element.textContent =
                    data[element.dataset.detail] || '—';
            });

            detailStatus.className = data.is_active
                ? 'pc-status pc-status-active'
                : 'pc-status pc-status-inactive';

            detailStatus.textContent = data.is_active
                ? 'Aktif'
                : 'Nonaktif';

            if (!data.is_active) {
                detailExplanation.textContent =
                    'Aturan ini tidak aktif sehingga tidak diberlakukan sebagai pembatasan hak cuti.';
            } else if (
                data.periode_raw === 'tahun_berjalan'
                && data.tindakan_raw === 'hilangkan_hak'
            ) {
                detailExplanation.textContent =
                    'Pengambilan '
                    + data.pemicu
                    + ' dapat menghilangkan hak '
                    + data.target
                    + ' pada tahun berjalan sesuai ketentuan dan validasi sistem.';
            } else {
                detailExplanation.textContent =
                    'Aturan ini aktif dengan periode '
                    + data.periode
                    + ' dan tindakan '
                    + data.tindakan
                    + '.';
            }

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
                '[data-delete="pemicu"]'
            ).textContent = data.pemicu;

            deleteDialog.querySelector(
                '[data-delete="target"]'
            ).textContent = data.target;

            openDialog(deleteDialog);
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

            if (event.target.closest('[data-reset-filter]')) {
                resetFilters();

                return;
            }

            if (event.target.closest('[data-open-create]')) {
                openRuleForm('create');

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
                '[data-rule-action]'
            );

            if (!actionButton) {
                return;
            }

            const data = getRule(actionButton);

            if (!data) {
                return;
            }

            switch (actionButton.dataset.ruleAction) {
                case 'detail':
                    openDetail(data);
                    break;

                case 'edit':
                    openRuleForm('edit', data);
                    break;

                case 'delete':
                    openDelete(data);
                    break;
            }
        });

        ruleForm.querySelectorAll(
            '[name="jenis_cuti_pemicu_id"], [name="jenis_cuti_target_id"]'
        ).forEach(function (input) {
            input.addEventListener(
                'change',
                updateRulePreview
            );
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

                if (form === ruleForm) {
                    updateRulePreview();

                    if (!form.reportValidity()) {
                        event.preventDefault();

                        return;
                    }
                }

                form.dataset.submitting = 'true';

                form.querySelectorAll(
                    'button[type="submit"]'
                ).forEach(function (button) {
                    button.dataset.originalHtml =
                        button.innerHTML;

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
                        button.innerHTML =
                            button.dataset.originalHtml;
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
                openRuleForm(
                    'create',
                    null,
                    oldInput
                );
            } else if (oldInput._form_mode === 'edit') {
                const rows = Array.from(
                    root.querySelectorAll('[data-rule]')
                );

                const row = rows.find(function (element) {
                    try {
                        const data = JSON.parse(
                            element.dataset.rule
                        );

                        return String(data.id)
                            === String(oldInput._rule_id);
                    } catch (error) {
                        return false;
                    }
                });

                if (row) {
                    openRuleForm(
                        'edit',
                        JSON.parse(row.dataset.rule),
                        oldInput
                    );
                }
            }
        }
    });
</script>
@endpush
