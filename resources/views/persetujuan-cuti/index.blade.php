@extends('layouts.app')

@section('title', 'Persetujuan Cuti')

@push('styles')
<style>
    .cuti-approval {
        --ca-primary: #0875a5;
        --ca-dark: #075d85;
        --ca-text: #202b36;
        --ca-muted: #64748b;
        --ca-border: #e2e8ed;
        width: 100%;
        min-width: 0;
        padding: 24px 28px 32px;
        color: var(--ca-text);
    }

    .cuti-approval * {
        box-sizing: border-box;
    }

    .cuti-approval a {
        text-decoration: none;
    }

    .ca-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .ca-header-content {
        flex: 1;
        min-width: 0;
    }

    .ca-eyebrow {
        display: flex;
        align-items: center;
        gap: 9px;
        color: var(--ca-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: 1px;
        line-height: 1.5;
        margin-bottom: 10px;
    }

    .ca-eyebrow-dot {
        width: 9px;
        height: 9px;
        flex-shrink: 0;
        border-radius: 50%;
        background: #10b981;
    }

    .ca-header h1 {
        color: var(--ca-text);
        font-size: 30px;
        font-weight: 750;
        line-height: 1.3;
        letter-spacing: -.8px;
        margin: 0;
    }

    .ca-header p {
        color: var(--ca-muted);
        font-size: 14px;
        line-height: 1.7;
        margin: 7px 0 0;
    }

    .ca-header-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 13px 16px;
        background: #e8f5fa;
        border: 1px solid #d6eaf3;
        border-radius: 11px;
        color: var(--ca-primary);
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .ca-panel {
        background: #fff;
        border: 1px solid var(--ca-border);
        border-radius: 13px;
        padding: 24px;
        margin-bottom: 20px;
        min-width: 0;
    }

    .ca-panel-heading {
        margin-bottom: 22px;
    }

    .ca-section-label {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--ca-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .9px;
        line-height: 1.5;
        margin-bottom: 8px;
    }

    .ca-panel-heading h2 {
        color: var(--ca-text);
        font-size: 21px;
        font-weight: 750;
        letter-spacing: -.5px;
        line-height: 1.4;
        margin: 0;
    }

    .ca-panel-heading p {
        color: var(--ca-muted);
        font-size: 13px;
        line-height: 1.7;
        margin: 7px 0 0;
    }

    .ca-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .ca-stat {
        --stat-color: #0891b2;
        --stat-bg: #e6f4fa;
        display: flex;
        align-items: center;
        gap: 15px;
        min-width: 0;
        min-height: 112px;
        padding: 18px;
        background: var(--stat-bg);
        border: 1px solid var(--ca-border);
        border-left: 4px solid var(--stat-color);
        border-radius: 13px;
        color: var(--ca-text);
        transition: transform .2s ease,
            box-shadow .2s ease;
    }

    .ca-stat:hover {
        color: var(--ca-text);
        transform: translateY(-2px);
        box-shadow: 0 5px 14px rgba(15, 23, 42, .06);
    }

    .ca-stat.is-pending {
        --stat-color: #e5a529;
        --stat-bg: #fcf6e5;
    }

    .ca-stat.is-processed {
        --stat-color: #10a578;
        --stat-bg: #e7f8f0;
    }

    .ca-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        flex-shrink: 0;
        border-radius: 12px;
        background: rgba(255, 255, 255, .85);
        color: var(--stat-color);
        font-size: 19px;
    }

    .ca-stat-content {
        flex: 1;
        min-width: 0;
    }

    .ca-stat-label {
        display: block;
        color: #475569;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.5;
    }

    .ca-stat-value {
        display: block;
        color: #182c3c;
        font-size: 31px;
        font-weight: 750;
        line-height: 1.25;
        margin-top: 2px;
        overflow-wrap: anywhere;
    }

    .ca-stat-description {
        display: block;
        color: var(--ca-muted);
        font-size: 11px;
        line-height: 1.6;
        margin-top: 4px;
    }

    .ca-filter-panel {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(180px, 1fr) auto;
        align-items: end;
        gap: 12px;
        padding: 17px;
        background: #f4f8fa;
        border: 1px solid var(--ca-border);
        border-radius: 13px;
        margin-bottom: 25px;
    }

    .ca-field {
        min-width: 0;
    }

    .ca-field label {
        display: block;
        color: #475569;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.5;
        margin-bottom: 8px;
    }

    .ca-search-field {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 45px;
        padding: 0 13px;
        background: #fff;
        border: 1px solid #dce3e9;
        border-radius: 10px;
        transition: border-color .2s ease,
            box-shadow .2s ease;
    }

    .ca-search-field:focus-within {
        border-color: var(--ca-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .08);
    }

    .ca-search-field > i {
        color: #94a3b8;
        font-size: 14px;
        flex-shrink: 0;
    }

    .ca-search-input {
        width: 100%;
        min-width: 0;
        flex: 1;
        height: 43px;
        padding: 0;
        background: transparent;
        border: 0;
        outline: none;
        color: var(--ca-text);
        font-family: inherit;
        font-size: 13px;
    }

    .ca-search-input::placeholder {
        color: #94a3b8;
    }

    .ca-clear-search {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 25px;
        height: 25px;
        flex-shrink: 0;
        padding: 0;
        background: transparent;
        border: 0;
        border-radius: 6px;
        color: var(--ca-muted);
        cursor: pointer;
    }

    .ca-clear-search:hover {
        background: #f1f5f9;
        color: var(--ca-text);
    }

    .ca-select {
        display: block;
        width: 100%;
        height: 45px;
        padding: 0 35px 0 13px;
        background: #fff;
        border: 1px solid #dce3e9;
        border-radius: 10px;
        outline: none;
        color: #334155;
        font-family: inherit;
        font-size: 13px;
        cursor: pointer;
    }

    .ca-select:focus {
        border-color: var(--ca-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .08);
    }

    .ca-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 45px;
        height: 45px;
        padding: 0;
        background: #fff;
        border: 1px solid #dce3e9;
        border-radius: 10px;
        color: var(--ca-muted);
        font-size: 15px;
        cursor: pointer;
        transition: background .2s ease,
            color .2s ease;
    }

    .ca-reset:hover {
        background: #e8f4fb;
        color: var(--ca-primary);
    }

    .ca-table-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 18px;
    }

    .ca-table-heading h3 {
        color: var(--ca-text);
        font-size: 20px;
        font-weight: 750;
        letter-spacing: -.4px;
        line-height: 1.4;
        margin: 0;
    }

    .ca-table-heading p {
        color: var(--ca-muted);
        font-size: 12px;
        line-height: 1.7;
        margin: 5px 0 0;
    }

    .ca-table-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 13px;
        background: #f0f5f8;
        border-radius: 9px;
        color: var(--ca-muted);
        font-size: 12px;
        font-weight: 650;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .ca-table-wrap {
        width: 100%;
        min-width: 0;
        border: 1px solid var(--ca-border);
        border-radius: 13px;
        overflow-x: auto;
    }

    .ca-table {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        text-align: left;
    }

    .ca-table thead {
        background: #f6f8fa;
    }

    .ca-table th {
        padding: 15px 13px;
        border-bottom: 1px solid var(--ca-border);
        color: var(--ca-muted);
        font-size: 12px;
        font-weight: 700;
        line-height: 1.5;
        white-space: nowrap;
    }

    .ca-table td {
        padding: 19px 13px;
        border-bottom: 1px solid #edf1f5;
        color: #334155;
        font-size: 12px;
        line-height: 1.7;
        vertical-align: middle;
    }

    .ca-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .ca-table tbody tr {
        transition: background .2s ease;
    }

    .ca-table tbody tr:hover {
        background: #fafcfd;
    }

    .ca-table th:first-child,
    .ca-table td:first-child {
        width: 48px;
        text-align: center;
    }

    .ca-table th:last-child,
    .ca-table td:last-child {
        width: 65px;
        text-align: center;
    }

    .ca-table-number {
        color: #94a3b8;
        font-size: 12px;
        font-variant-numeric: tabular-nums;
    }

    .ca-person {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 175px;
    }

    .ca-avatar {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 43px;
        height: 43px;
        flex-shrink: 0;
        overflow: hidden;
        background: linear-gradient(145deg, #0875a5, #0891b2);
        border-radius: 12px;
        color: #fff;
        font-size: 14px;
        font-weight: 750;
    }

    .ca-avatar img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .ca-person-info {
        flex: 1;
        min-width: 0;
    }

    .ca-person-name {
        display: block;
        color: #263548;
        font-size: 13px;
        font-weight: 750;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .ca-person-position {
        display: block;
        color: var(--ca-muted);
        font-size: 11px;
        line-height: 1.6;
        margin-top: 3px;
        overflow-wrap: anywhere;
    }

    .ca-person-nip {
        display: block;
        color: #8793a2;
        font-size: 11px;
        line-height: 1.6;
        margin-top: 3px;
        overflow-wrap: anywhere;
    }

    .ca-leave-name {
        display: block;
        color: #334155;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.6;
    }

    .ca-leave-number {
        display: block;
        color: #8793a2;
        font-size: 10px;
        line-height: 1.6;
        margin-top: 4px;
        overflow-wrap: anywhere;
    }

    .ca-date {
        display: block;
        color: #334155;
        font-size: 12px;
        line-height: 1.6;
    }

    .ca-date-separator {
        display: block;
        color: #94a3b8;
        font-size: 10px;
        line-height: 1.6;
    }

    .ca-days {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        min-width: 54px;
        padding: 7px 10px;
        background: #f1f5f9;
        border-radius: 7px;
        color: #475569;
        font-size: 11px;
        font-weight: 650;
        white-space: nowrap;
    }

    .ca-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 7px;
        font-size: 10px;
        font-weight: 650;
        line-height: 1.5;
    }

    .ca-status-dot {
        width: 6px;
        height: 6px;
        flex-shrink: 0;
        border-radius: 50%;
        background: currentColor;
    }

    .ca-status.is-warning {
        background: #fef3c7;
        color: #a16207;
    }

    .ca-status.is-success {
        background: #e4f7ec;
        color: #15803d;
    }

    .ca-status.is-danger {
        background: #fee9ed;
        color: #be123c;
    }

    .ca-status.is-info {
        background: #e5f3fa;
        color: var(--ca-primary);
    }

    .ca-status.is-neutral {
        background: #f0f4f7;
        color: #64748b;
    }

    .ca-status-description {
        display: block;
        color: #8793a2;
        font-size: 10px;
        line-height: 1.6;
        margin-top: 5px;
    }

    .ca-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        background: #edf5f9;
        border: 1px solid #e0eaf0;
        border-radius: 9px;
        color: var(--ca-primary);
        font-size: 14px;
        transition: background .2s ease,
            color .2s ease;
    }

    .ca-detail:hover {
        background: var(--ca-primary);
        border-color: var(--ca-primary);
        color: #fff;
    }

    .ca-detail.is-pending {
        background: #e5f3fa;
        border-color: #cde5f0;
    }

    .ca-detail.is-pending:hover {
        background: var(--ca-primary);
        color: #fff;
    }

    .ca-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 235px;
        padding: 30px 20px;
        text-align: center;
    }

    .ca-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 58px;
        height: 58px;
        margin-bottom: 14px;
        background: #edf5f9;
        border-radius: 16px;
        color: var(--ca-primary);
        font-size: 24px;
    }

    .ca-empty h4 {
        color: var(--ca-text);
        font-size: 15px;
        font-weight: 700;
        margin: 0 0 7px;
    }

    .ca-empty p {
        max-width: 380px;
        color: var(--ca-muted);
        font-size: 12px;
        line-height: 1.8;
        margin: 0;
    }

    .ca-empty-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 9px 13px;
        margin-top: 15px;
        background: #e8f4fb;
        border: 1px solid #d5e8f2;
        border-radius: 8px;
        color: var(--ca-primary);
        font-size: 12px;
        font-weight: 650;
    }

    .ca-empty-reset:hover {
        background: #d9edf7;
        color: var(--ca-dark);
    }

    .ca-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding-top: 19px;
    }

    .ca-pagination-info {
        color: var(--ca-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .ca-pagination-buttons {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .ca-pagination-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 34px;
        padding: 0 9px;
        background: #fff;
        border: 1px solid var(--ca-border);
        border-radius: 8px;
        color: var(--ca-muted);
        font-size: 12px;
        font-weight: 650;
    }

    a.ca-pagination-button:hover {
        background: #e8f4fb;
        border-color: #d1e6f1;
        color: var(--ca-primary);
    }

    .ca-pagination-button.is-active {
        background: var(--ca-primary);
        border-color: var(--ca-primary);
        color: #fff;
    }

    .ca-pagination-button.is-disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    .ca-results {
        position: relative;
        min-width: 0;
        transition: opacity .2s ease;
    }

    .ca-results.is-loading {
        opacity: .5;
        pointer-events: none;
    }

    .ca-loading {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        flex-shrink: 0;
        color: var(--ca-primary);
        font-size: 13px;
    }

    .ca-loading[hidden],
    .ca-clear-search[hidden],
    .ca-request-error[hidden] {
        display: none !important;
    }

    .ca-request-error {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 13px 15px;
        margin-bottom: 15px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 9px;
        color: #b91c1c;
        font-size: 12px;
        line-height: 1.7;
    }

    .ca-retry {
        padding: 7px 12px;
        background: #fff;
        border: 1px solid #fecaca;
        border-radius: 7px;
        color: #b91c1c;
        font-family: inherit;
        font-size: 11px;
        font-weight: 650;
        cursor: pointer;
    }

    .ca-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 14px 16px;
        margin-bottom: 18px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.7;
    }

    .ca-alert i {
        margin-top: 4px;
        flex-shrink: 0;
    }

    .ca-alert.is-success {
        background: #ecfdf5;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .ca-alert.is-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    .ca-sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .ca-mobile-label {
        display: none;
    }

    @media (max-width: 1199.98px) {
        .ca-panel {
            padding: 20px;
        }

        .ca-stat {
            padding: 15px;
            gap: 12px;
        }

        .ca-stat-icon {
            width: 40px;
            height: 40px;
            font-size: 17px;
        }

        .ca-table th,
        .ca-table td {
            padding-left: 10px;
            padding-right: 10px;
        }

        .ca-person {
            gap: 9px;
            min-width: 155px;
        }

        .ca-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
        }
    }

    @media (max-width: 991.98px) {
        .cuti-approval {
            padding: 20px;
        }

        .ca-header h1 {
            font-size: 27px;
        }

        .ca-stat {
            gap: 10px;
        }

        .ca-stat-icon {
            width: 35px;
            height: 35px;
            font-size: 15px;
        }

        .ca-stat-label {
            font-size: 12px;
        }

        .ca-stat-value {
            font-size: 27px;
        }

        .ca-stat-description {
            font-size: 10px;
        }
    }

    @media (max-width: 767.98px) {
        .cuti-approval {
            padding: 16px 16px 28px;
        }

        .ca-header {
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .ca-header-content {
            flex-basis: 100%;
        }

        .ca-eyebrow {
            font-size: 10px;
            letter-spacing: .8px;
            margin-bottom: 7px;
        }

        .ca-eyebrow-dot {
            width: 7px;
            height: 7px;
        }

        .ca-header h1 {
            font-size: 24px;
        }

        .ca-header p {
            font-size: 12px;
            margin-top: 5px;
        }

        .ca-header-badge {
            padding: 8px 11px;
            border-radius: 8px;
            font-size: 11px;
        }

        .ca-panel {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 15px;
        }

        .ca-panel-heading {
            margin-bottom: 16px;
        }

        .ca-section-label {
            font-size: 10px;
            letter-spacing: .7px;
            margin-bottom: 6px;
        }

        .ca-panel-heading h2 {
            font-size: 17px;
        }

        .ca-panel-heading p {
            font-size: 11px;
            margin-top: 5px;
        }

        .ca-stats {
            gap: 7px;
        }

        .ca-stat {
            flex-direction: column;
            align-items: flex-start;
            gap: 9px;
            min-height: 0;
            padding: 11px 8px;
            border-left-width: 3px;
            border-radius: 9px;
        }

        .ca-stat-icon {
            width: 29px;
            height: 29px;
            border-radius: 8px;
            font-size: 12px;
        }

        .ca-stat-label {
            font-size: 10px;
        }

        .ca-stat-value {
            font-size: 24px;
        }

        .ca-stat-description {
            font-size: 9px;
        }

        .ca-filter-panel {
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 10px;
        }

        .ca-field-search {
            grid-column: 1 / -1;
        }

        .ca-field label {
            font-size: 11px;
            margin-bottom: 6px;
        }

        .ca-search-field {
            padding: 0 11px;
        }

        .ca-search-input {
            font-size: 16px;
        }

        .ca-search-input::placeholder {
            font-size: 11px;
        }

        .ca-select {
            font-size: 16px;
        }

        .ca-table-heading {
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }

        .ca-table-heading h3 {
            font-size: 17px;
        }

        .ca-table-heading p {
            font-size: 11px;
        }

        .ca-table-count {
            padding: 7px 10px;
            font-size: 10px;
        }

        .ca-table-wrap {
            overflow: visible;
            border: 0;
            border-radius: 0;
        }

        .ca-table {
            display: block;
        }

        .ca-table thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
        }

        .ca-table tbody {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .ca-table tbody tr {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            align-items: start;
            gap: 12px;
            padding: 14px;
            background: #fff;
            border: 1px solid var(--ca-border);
            border-radius: 11px;
        }

        .ca-table tbody td {
            display: block;
            width: auto;
            min-width: 0;
            padding: 0;
            border: 0;
            font-size: 11px;
        }

        .ca-table tbody td.ca-cell-number {
            display: none;
        }

        .ca-table tbody td.ca-cell-person {
            grid-column: 1 / -1;
            padding-bottom: 12px;
            border-bottom: 1px solid #edf1f5;
        }

        .ca-table tbody td.ca-cell-action {
            width: auto;
            text-align: right;
            align-self: end;
        }

        .ca-person {
            min-width: 0;
            gap: 10px;
        }

        .ca-avatar {
            width: 40px;
            height: 40px;
            font-size: 13px;
        }

        .ca-person-name {
            font-size: 12px;
        }

        .ca-person-position,
        .ca-person-nip {
            font-size: 10px;
        }

        .ca-mobile-label {
            display: block;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .ca-leave-name,
        .ca-date {
            font-size: 11px;
        }

        .ca-leave-number {
            font-size: 9px;
        }

        .ca-detail {
            width: 35px;
            height: 35px;
            font-size: 13px;
        }

        .ca-table tbody tr.ca-empty-row {
            display: block;
            padding: 0;
            background: #f8fafc;
            border: 1px dashed var(--ca-border);
        }

        .ca-table tbody tr.ca-empty-row td {
            display: block;
            width: 100%;
            text-align: center;
        }

        .ca-empty {
            min-height: 200px;
            padding: 25px 15px;
        }

        .ca-pagination {
            justify-content: center;
            padding-top: 16px;
        }

        .ca-pagination-info {
            width: 100%;
            text-align: center;
            font-size: 11px;
        }

        .ca-pagination-button {
            min-width: 31px;
            height: 31px;
            font-size: 11px;
        }
    }

    @media (max-width: 360px) {
        .cuti-approval {
            padding-left: 12px;
            padding-right: 12px;
        }

        .ca-panel {
            padding: 12px;
        }

        .ca-stat {
            padding: 10px 7px;
        }

        .ca-stat-label {
            font-size: 9px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .cuti-approval * {
            transition: none !important;
        }

        .ca-stat:hover {
            transform: none;
        }
    }
</style>
@endpush

@section('content')
@php
    $roleDescription = [
        'atasan' => 'Pantau pengajuan cuti pegawai dan tindak lanjuti pengajuan yang membutuhkan persetujuan.',
        'kepala_bagian' => 'Pantau pengajuan cuti pegawai dan tindak lanjuti persetujuan pada tahapan kepala bagian.',
        'direktur' => 'Pantau pengajuan cuti pegawai, kelola persetujuan akhir dan penerbitan SK cuti.',
    ][$role] ?? 'Kelola pengajuan cuti pegawai.';

    $statistik = [
        [
            'key' => 'semua',
            'label' => 'Total Pengajuan',
            'description' => 'Pengajuan diterima',
            'icon' => 'fa-folder-open',
            'class' => '',
        ],
        [
            'key' => 'menunggu',
            'label' => 'Menunggu',
            'description' => 'Perlu keputusan',
            'icon' => 'fa-clock',
            'class' => 'is-pending',
        ],
        [
            'key' => 'diproses',
            'label' => 'Diproses',
            'description' => 'Tidak perlu keputusan',
            'icon' => 'fa-circle-check',
            'class' => 'is-processed',
        ],
    ];

    $statusKeseluruhan = [
        'pending_atasan' => 'Menunggu Atasan',
        'pending_kepala_bagian' => 'Menunggu Kepala Bagian',
        'pending_direktur' => 'Menunggu Direktur',
        'pending_konfirmasi_pemohon' => 'Menunggu Konfirmasi Pemohon',
        'pending_penerbitan_sk' => 'Menunggu Penerbitan SK',
        'approved' => 'Disetujui',
        'partially_approved' => 'Disetujui Sebagian',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];
@endphp

<div
    class="cuti-approval"
    id="cutiApproval"
    data-index-url="{{ route($prefix . 'index') }}"
>
    <header class="ca-header">
        <div class="ca-header-content">
            <div class="ca-eyebrow">
                <span class="ca-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Persetujuan Cuti</h1>

            <p>{{ $roleDescription }}</p>
        </div>

        <div
            class="ca-header-badge"
            id="caHeaderTotal"
        >
            <i class="fa-regular fa-file-lines"></i>

            <span>
                {{ number_format($ringkasan['semua'], 0, ',', '.') }}
                total pengajuan
            </span>
        </div>
    </header>

    @if(session('success'))
        <div class="ca-alert is-success" role="status">
            <i class="fa-solid fa-circle-check"></i>

            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="ca-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="ca-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        </div>
    @endif

    <section class="ca-panel">
        <div class="ca-panel-heading">
            <div class="ca-section-label">
                <i class="fa-solid fa-chart-simple"></i>
                RINGKASAN PENGAJUAN
            </div>

            <h2>Statistik Persetujuan Cuti</h2>

            <p>
                Ringkasan pengajuan cuti pada tahapan
                persetujuan Anda.
            </p>
        </div>

        <div class="ca-stats" id="caStats">
            @foreach($statistik as $stat)
                <a
                    href="{{ route($prefix . 'index', ['filter' => $stat['key']]) }}"
                    class="ca-stat {{ $stat['class'] }}"
                    data-ca-navigation
                    aria-label="{{ $stat['label'] }}: {{ $ringkasan[$stat['key']] }}"
                >
                    <span class="ca-stat-icon">
                        <i class="fa-solid {{ $stat['icon'] }}"></i>
                    </span>

                    <div class="ca-stat-content">
                        <span class="ca-stat-label">
                            {{ $stat['label'] }}
                        </span>

                        <strong class="ca-stat-value">
                            {{ number_format($ringkasan[$stat['key']], 0, ',', '.') }}
                        </strong>

                        <span class="ca-stat-description">
                            {{ $stat['description'] }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="ca-panel">
        <div class="ca-panel-heading">
            <div class="ca-section-label">
                <i class="fa-solid fa-users"></i>
                DATA PENGAJUAN CUTI
            </div>

            <h2>Pantau Pengajuan Cuti Pegawai</h2>

            <p>
                Cari dan periksa pengajuan cuti yang telah
                diteruskan kepada Anda.
            </p>
        </div>

        <form
            method="GET"
            action="{{ route($prefix . 'index') }}"
            class="ca-filter-panel"
            id="caFilterForm"
        >
            <div class="ca-field ca-field-search">
                <label for="caSearch">
                    Cari Pengajuan
                </label>

                <div class="ca-search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="text"
                        name="search"
                        id="caSearch"
                        class="ca-search-input"
                        value="{{ $search }}"
                        placeholder="Nama, NIP, jabatan, jenis cuti..."
                        maxlength="150"
                        autocomplete="off"
                    >

                    <span
                        class="ca-loading"
                        id="caLoading"
                        aria-hidden="true"
                        hidden
                    >
                        <i class="fa-solid fa-spinner fa-spin"></i>
                    </span>

                    <button
                        type="button"
                        class="ca-clear-search"
                        id="caClearSearch"
                        aria-label="Hapus pencarian"
                        title="Hapus pencarian"
                        @if($search === '') hidden @endif
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="ca-field">
                <label for="caFilter">
                    Status
                </label>

                <select
                    name="filter"
                    id="caFilter"
                    class="ca-select"
                >
                    @foreach($daftarFilter as $key => $label)
                        <option
                            value="{{ $key }}"
                            @selected($filter === $key)
                        >
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <a
                href="{{ route($prefix . 'index') }}"
                class="ca-reset"
                data-ca-navigation
                aria-label="Reset filter dan pencarian"
                title="Reset filter dan pencarian"
            >
                <i class="fa-solid fa-rotate-left"></i>
            </a>

            <noscript>
                <button type="submit" class="btn btn-primary">
                    Terapkan
                </button>
            </noscript>
        </form>

        <div
            class="ca-request-error"
            id="caRequestError"
            role="alert"
            hidden
        >
            <span>
                Gagal memuat pengajuan. Periksa koneksi
                atau muat ulang halaman.
            </span>

            <button
                type="button"
                class="ca-retry"
                id="caRetry"
            >
                Coba Lagi
            </button>
        </div>

        <div
            class="ca-sr-only"
            id="caAnnouncement"
            role="status"
            aria-live="polite"
        ></div>

        <div
            class="ca-results"
            id="caResults"
            aria-busy="false"
        >
            <div class="ca-table-heading">
                <div>
                    <h3>Daftar Pengajuan Cuti</h3>

                    <p>
                        Daftar pengajuan yang diterima
                        pada tahapan Anda.
                    </p>
                </div>

                <span class="ca-table-count" id="caTableCount">
                    @if($items->isNotEmpty())
                        {{ $items->firstItem() }}&ndash;{{ $items->lastItem() }}
                        dari
                        {{ number_format($items->total(), 0, ',', '.') }}
                        pengajuan
                    @else
                        0 dari
                        {{ number_format($items->total(), 0, ',', '.') }}
                        pengajuan
                    @endif
                </span>
            </div>

            <div class="ca-table-wrap">
                <table class="ca-table">
                    <thead>
                        <tr>
                            <th scope="col">No.</th>
                            <th scope="col">Pegawai</th>
                            <th scope="col">Jenis Cuti</th>
                            <th scope="col">Periode</th>
                            <th scope="col">Hari</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($items as $item)
                            @php
                                $nama = $item->pegawai?->nama
                                    ?? 'Pegawai';

                                $jabatan = $item->pegawai?->jabatan?->nama
                                    ?? 'Jabatan belum tersedia';

                                $nip = $item->pegawai?->nip
                                    ?: 'NIP belum tersedia';

                                $inisial = collect(
                                    preg_split(
                                        '/\s+/u',
                                        trim($nama),
                                        -1,
                                        PREG_SPLIT_NO_EMPTY
                                    ) ?: []
                                )
                                    ->take(2)
                                    ->map(
                                        fn ($kata) => mb_strtoupper(
                                            mb_substr($kata, 0, 1)
                                        )
                                    )
                                    ->implode('');

                                $foto = $item->pegawai?->foto_profil;

                                $fotoUrl = null;

                                if (
                                    is_string($foto) &&
                                    trim($foto) !== ''
                                ) {
                                    $foto = ltrim(trim($foto), '/');

                                    $fotoUrl = str_starts_with(
                                        $foto,
                                        'storage/'
                                    )
                                        ? asset($foto)
                                        : asset('storage/' . $foto);
                                }

                                $mulai = $item->tanggal_mulai
                                    ->copy()
                                    ->locale('id');

                                $selesai = $item->tanggal_selesai
                                    ->copy()
                                    ->locale('id');

                                $menunggu = (bool)
                                    $item->menunggu_keputusan_saya;

                                $statusSaya =
                                    $item->status_persetujuan_saya;

                                $statusLabel =
                                    $item->label_persetujuan_saya
                                    ?? $item->status_label;

                                $statusTone = 'is-neutral';

                                if ($menunggu) {
                                    $statusLabel = $item->status === 'pending_penerbitan_sk' ? 'Terbitkan SK' : 'Menunggu Anda';
                                    $statusTone = 'is-warning';
                                } elseif (
                                    $item->status === 'cancelled'
                                ) {
                                    $statusLabel = 'Dibatalkan';
                                } elseif (
                                    $statusSaya === 'rejected'
                                ) {
                                    $statusLabel = 'Ditolak';
                                    $statusTone = 'is-danger';
                                } elseif (
                                    in_array(
                                        $item->status,
                                        [
                                            'approved',
                                            'partially_approved',
                                        ],
                                        true
                                    )
                                ) {
                                    $statusLabel = 'Selesai';
                                    $statusTone = 'is-success';
                                } elseif (
                                    $statusSaya === 'approved'
                                ) {
                                    $statusLabel =
                                        $item->status === 'rejected'
                                            ? 'Disetujui Anda'
                                            : 'Diteruskan';

                                    $statusTone = 'is-info';
                                } elseif (
                                    $statusSaya === 'partially_approved'
                                ) {
                                    $statusLabel =
                                        $item->status === 'rejected'
                                            ? 'Disetujui Sebagian'
                                            : 'Diteruskan Sebagian';

                                    $statusTone = 'is-info';
                                } elseif (
                                    $statusSaya === 'cancelled'
                                ) {
                                    $statusLabel = 'Dibatalkan';
                                }

                                $statusAkhir =
                                    $statusKeseluruhan[$item->status]
                                    ?? $item->status_label;
                            @endphp

                            <tr>
                                <td class="ca-cell-number">
                                    <span class="ca-table-number">
                                        {{ $items->firstItem() + $loop->index }}
                                    </span>
                                </td>

                                <td class="ca-cell-person">
                                    <div class="ca-person">
                                        <span class="ca-avatar">
                                            {{ $inisial ?: 'P' }}

                                            @if($fotoUrl)
                                                <img
                                                    src="{{ $fotoUrl }}"
                                                    alt=""
                                                    loading="lazy"
                                                    data-ca-avatar
                                                >
                                            @endif
                                        </span>

                                        <div class="ca-person-info">
                                            <strong class="ca-person-name">
                                                {{ $nama }}
                                            </strong>

                                            <span class="ca-person-position">
                                                {{ $jabatan }}
                                            </span>

                                            <span class="ca-person-nip">
                                                {{ $nip }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="ca-mobile-label">
                                        Jenis Cuti
                                    </span>

                                    <strong class="ca-leave-name">
                                        {{ $item->jenisCuti?->nama ?? 'Pengajuan Cuti' }}
                                    </strong>

                                    <span class="ca-leave-number">
                                        {{ $item->nomor_pengajuan ?? 'Tanpa nomor pengajuan' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="ca-mobile-label">
                                        Periode
                                    </span>

                                    @if($mulai->isSameDay($selesai))
                                        <span class="ca-date">
                                            {{ $mulai->translatedFormat('d M Y') }}
                                        </span>
                                    @else
                                        <span class="ca-date">
                                            {{ $mulai->translatedFormat('d M Y') }}
                                        </span>

                                        <span class="ca-date-separator">
                                            sampai
                                        </span>

                                        <span class="ca-date">
                                            {{ $selesai->translatedFormat('d M Y') }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <span class="ca-mobile-label">
                                        Jumlah Hari
                                    </span>

                                    <span class="ca-days">
                                        {{ (int) $item->jumlah_hari_diajukan }}
                                        hari
                                    </span>
                                </td>

                                <td>
                                    <span class="ca-mobile-label">
                                        Status
                                    </span>

                                    <span class="ca-status {{ $statusTone }}">
                                        <span class="ca-status-dot"></span>

                                        {{ $statusLabel }}
                                    </span>

                                    @if(
                                        !$menunggu &&
                                        $statusAkhir !== $statusLabel
                                    )
                                        <span class="ca-status-description">
                                            {{ $statusAkhir }}
                                        </span>
                                    @endif
                                </td>

                                <td class="ca-cell-action">
                                    <a
                                        href="{{ route($prefix . 'show', $item->id) }}"
                                        class="ca-detail {{ $menunggu ? 'is-pending' : '' }}"
                                        aria-label="{{ $menunggu ? 'Periksa' : 'Lihat detail' }} pengajuan {{ $nama }}"
                                        title="{{ $menunggu ? 'Periksa Pengajuan' : 'Lihat Detail' }}"
                                    >
                                        <i class="fa-regular fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr class="ca-empty-row">
                                <td colspan="7">
                                    <div class="ca-empty">
                                        <span class="ca-empty-icon">
                                            <i class="fa-solid {{ $search !== '' ? 'fa-magnifying-glass' : 'fa-inbox' }}"></i>
                                        </span>

                                        @if($search !== '')
                                            <h4>
                                                Pengajuan tidak ditemukan
                                            </h4>

                                            <p>
                                                Tidak ada pengajuan yang
                                                sesuai dengan kata kunci
                                                pencarian Anda.
                                            </p>

                                            <a
                                                href="{{ route($prefix . 'index', ['filter' => $filter]) }}"
                                                class="ca-empty-reset"
                                                data-ca-navigation
                                            >
                                                <i class="fa-solid fa-rotate-left"></i>

                                                Hapus Pencarian
                                            </a>
                                        @elseif($filter === 'menunggu')
                                            <h4>
                                                Tidak ada pengajuan menunggu
                                            </h4>

                                            <p>
                                                Saat ini tidak ada pengajuan
                                                cuti yang membutuhkan
                                                keputusan Anda.
                                            </p>

                                            <a
                                                href="{{ route($prefix . 'index') }}"
                                                class="ca-empty-reset"
                                                data-ca-navigation
                                            >
                                                Lihat Semua Pengajuan
                                            </a>
                                        @elseif($filter === 'diproses')
                                            <h4>
                                                Belum ada pengajuan diproses
                                            </h4>

                                            <p>
                                                Pengajuan yang tidak lagi
                                                membutuhkan keputusan Anda
                                                akan ditampilkan di sini.
                                            </p>

                                            <a
                                                href="{{ route($prefix . 'index') }}"
                                                class="ca-empty-reset"
                                                data-ca-navigation
                                            >
                                                Lihat Semua Pengajuan
                                            </a>
                                        @elseif($items->total() > 0)
                                            <h4>
                                                Halaman tidak tersedia
                                            </h4>

                                            <p>
                                                Kembali ke halaman pertama
                                                untuk melihat pengajuan.
                                            </p>

                                            <a
                                                href="{{ route($prefix . 'index', ['filter' => $filter, 'search' => $search]) }}"
                                                class="ca-empty-reset"
                                                data-ca-navigation
                                            >
                                                Halaman Pertama
                                            </a>
                                        @else
                                            <h4>
                                                Belum ada pengajuan cuti
                                            </h4>

                                            <p>
                                                Pengajuan cuti pegawai akan
                                                muncul setelah diteruskan
                                                kepada Anda melalui tahapan
                                                persetujuan.
                                            </p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                @php
                    $halamanAktif = $items->currentPage();

                    $halamanTerakhir = $items->lastPage();

                    $halamanMulai = max(
                        1,
                        min(
                            $halamanAktif - 2,
                            $halamanTerakhir - 4
                        )
                    );

                    $halamanSelesai = min(
                        $halamanTerakhir,
                        $halamanMulai + 4
                    );
                @endphp

                <nav
                    class="ca-pagination"
                    aria-label="Navigasi halaman pengajuan"
                >
                    <span class="ca-pagination-info">
                        Halaman {{ $halamanAktif }}
                        dari {{ $halamanTerakhir }}
                    </span>

                    <div class="ca-pagination-buttons">
                        @if($items->onFirstPage())
                            <span
                                class="ca-pagination-button is-disabled"
                                aria-disabled="true"
                            >
                                <i class="fa-solid fa-chevron-left"></i>
                            </span>
                        @else
                            <a
                                href="{{ $items->previousPageUrl() }}"
                                class="ca-pagination-button"
                                data-ca-navigation
                                aria-label="Halaman sebelumnya"
                                rel="prev"
                            >
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        @endif

                        @for($halaman = $halamanMulai; $halaman <= $halamanSelesai; $halaman++)
                            @if($halaman === $halamanAktif)
                                <span
                                    class="ca-pagination-button is-active"
                                    aria-current="page"
                                >
                                    {{ $halaman }}
                                </span>
                            @else
                                <a
                                    href="{{ $items->url($halaman) }}"
                                    class="ca-pagination-button"
                                    data-ca-navigation
                                    aria-label="Halaman {{ $halaman }}"
                                >
                                    {{ $halaman }}
                                </a>
                            @endif
                        @endfor

                        @if($items->hasMorePages())
                            <a
                                href="{{ $items->nextPageUrl() }}"
                                class="ca-pagination-button"
                                data-ca-navigation
                                aria-label="Halaman berikutnya"
                                rel="next"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <span
                                class="ca-pagination-button is-disabled"
                                aria-disabled="true"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        @endif
                    </div>
                </nav>
            @endif
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const page = document.getElementById('cutiApproval');

        if (!page) {
            return;
        }

        const form = document.getElementById('caFilterForm');
        const search = document.getElementById('caSearch');
        const filter = document.getElementById('caFilter');
        const clearSearch = document.getElementById('caClearSearch');
        const loading = document.getElementById('caLoading');
        const results = document.getElementById('caResults');
        const requestError = document.getElementById('caRequestError');
        const retry = document.getElementById('caRetry');
        const announcement = document.getElementById('caAnnouncement');
        const indexUrl = new URL(
            page.dataset.indexUrl,
            window.location.origin
        );

        let debounceTimer = null;
        let activeRequest = null;
        let requestSequence = 0;
        let lastFailedUrl = null;
        let lastFailedHistoryMode = 'replace';

        function initializeAvatars(container) {
            container.querySelectorAll('[data-ca-avatar]')
                .forEach(function (image) {
                    function showFallback() {
                        image.remove();
                    }

                    image.addEventListener(
                        'error',
                        showFallback,
                        { once: true }
                    );

                    if (
                        image.complete &&
                        image.naturalWidth === 0
                    ) {
                        showFallback();
                    }
                });
        }

        function updateClearButton() {
            clearSearch.hidden = search.value.length === 0;
        }

        function setLoading(value) {
            loading.hidden = !value;

            results.classList.toggle(
                'is-loading',
                value
            );

            results.setAttribute(
                'aria-busy',
                value ? 'true' : 'false'
            );
        }

        function buildUrl() {
            const url = new URL(indexUrl.href);

            const keyword = search.value.trim();

            if (keyword !== '') {
                url.searchParams.set(
                    'search',
                    keyword
                );
            }

            if (filter.value !== 'semua') {
                url.searchParams.set(
                    'filter',
                    filter.value
                );
            }

            return url;
        }

        function synchronizeControls(url) {
            const target = new URL(
                url,
                window.location.origin
            );

            search.value =
                target.searchParams.get('search') || '';

            const selectedFilter =
                target.searchParams.get('filter') || 'semua';

            const availableFilters = Array.from(
                filter.options
            ).map(function (option) {
                return option.value;
            });

            filter.value = availableFilters.includes(
                selectedFilter
            )
                ? selectedFilter
                : 'semua';

            updateClearButton();
        }

        function cancelPendingRequest() {
            clearTimeout(debounceTimer);

            debounceTimer = null;

            requestSequence++;

            if (activeRequest) {
                activeRequest.abort();
                activeRequest = null;
            }
        }

        function updateHistory(url, mode) {
            if (mode === 'none') {
                return;
            }

            const target = new URL(
                url,
                window.location.origin
            );

            if (target.href === window.location.href) {
                return;
            }

            if (mode === 'push') {
                window.history.pushState(
                    null,
                    '',
                    target.href
                );
            } else {
                window.history.replaceState(
                    null,
                    '',
                    target.href
                );
            }
        }

        async function loadResults(
            url,
            historyMode = 'replace',
            syncControls = false
        ) {
            cancelPendingRequest();

            const target = new URL(
                url,
                window.location.origin
            );

            if (
                target.origin !== window.location.origin ||
                target.pathname !== indexUrl.pathname
            ) {
                window.location.assign(target.href);
                return;
            }

            if (syncControls) {
                synchronizeControls(target.href);
            }

            const sequence = requestSequence;

            const controller = new AbortController();

            activeRequest = controller;

            lastFailedUrl = null;

            requestError.hidden = true;

            setLoading(true);

            try {
                const response = await fetch(
                    target.href,
                    {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        signal: controller.signal,
                        headers: {
                            'Accept': 'text/html',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (sequence !== requestSequence) {
                    return;
                }

                if (
                    response.status === 401 ||
                    response.status === 419
                ) {
                    window.location.assign(target.href);
                    return;
                }

                if (response.redirected) {
                    const redirectedUrl = new URL(
                        response.url
                    );

                    if (
                        redirectedUrl.origin !== target.origin ||
                        redirectedUrl.pathname !== indexUrl.pathname
                    ) {
                        window.location.assign(target.href);
                        return;
                    }
                }

                if (!response.ok) {
                    throw new Error(
                        'Gagal memuat pengajuan.'
                    );
                }

                const html = await response.text();

                if (sequence !== requestSequence) {
                    return;
                }

                const documentResponse = new DOMParser()
                    .parseFromString(
                        html,
                        'text/html'
                    );

                const nextResults =
                    documentResponse.getElementById('caResults');

                const nextStats =
                    documentResponse.getElementById('caStats');

                const nextHeaderTotal =
                    documentResponse.getElementById('caHeaderTotal');

                const nextSearch =
                    documentResponse.getElementById('caSearch');

                const nextFilter =
                    documentResponse.getElementById('caFilter');

                if (
                    !nextResults ||
                    !nextStats ||
                    !nextHeaderTotal ||
                    !nextSearch ||
                    !nextFilter
                ) {
                    throw new Error(
                        'Respons halaman tidak valid.'
                    );
                }

                results.innerHTML =
                    nextResults.innerHTML;

                document.getElementById('caStats')
                    .innerHTML = nextStats.innerHTML;

                document.getElementById('caHeaderTotal')
                    .innerHTML = nextHeaderTotal.innerHTML;

                if (
                    search.value.trim() !==
                    nextSearch.value.trim()
                ) {
                    search.value = nextSearch.value;
                }

                filter.value = nextFilter.value;

                updateClearButton();

                initializeAvatars(results);

                updateHistory(
                    response.url || target.href,
                    historyMode
                );

                const tableCount =
                    results.querySelector('#caTableCount');

                announcement.textContent = tableCount
                    ? tableCount.textContent
                        .replace(/\s+/g, ' ')
                        .trim()
                    : 'Daftar pengajuan diperbarui.';

            } catch (error) {
                if (
                    error.name === 'AbortError' ||
                    sequence !== requestSequence
                ) {
                    return;
                }

                lastFailedUrl = target.href;

                lastFailedHistoryMode = historyMode;

                requestError.hidden = false;

                announcement.textContent =
                    'Gagal memperbarui daftar pengajuan.';

            } finally {
                if (sequence === requestSequence) {
                    activeRequest = null;

                    setLoading(false);
                }
            }
        }

        function scheduleSearch() {
            cancelPendingRequest();

            updateClearButton();

            requestError.hidden = true;

            setLoading(true);

            debounceTimer = setTimeout(
                function () {
                    loadResults(
                        buildUrl(),
                        'replace'
                    );
                },
                350
            );
        }

        search.addEventListener(
            'input',
            scheduleSearch
        );

        filter.addEventListener(
            'change',
            function () {
                loadResults(
                    buildUrl(),
                    'push'
                );
            }
        );

        clearSearch.addEventListener(
            'click',
            function () {
                search.value = '';

                updateClearButton();

                search.focus();

                loadResults(
                    buildUrl(),
                    'replace'
                );
            }
        );

        form.addEventListener(
            'submit',
            function (event) {
                event.preventDefault();

                loadResults(
                    buildUrl(),
                    'replace'
                );
            }
        );

        page.addEventListener(
            'click',
            function (event) {
                const link = event.target.closest(
                    'a[data-ca-navigation]'
                );

                if (
                    !link ||
                    event.defaultPrevented ||
                    event.button !== 0 ||
                    event.ctrlKey ||
                    event.metaKey ||
                    event.shiftKey ||
                    event.altKey
                ) {
                    return;
                }

                const target = new URL(
                    link.href,
                    window.location.origin
                );

                if (
                    target.origin !== window.location.origin ||
                    target.pathname !== indexUrl.pathname
                ) {
                    return;
                }

                event.preventDefault();

                loadResults(
                    target,
                    'push',
                    true
                );
            }
        );

        retry.addEventListener(
            'click',
            function () {
                loadResults(
                    lastFailedUrl || buildUrl(),
                    lastFailedHistoryMode
                );
            }
        );

        window.addEventListener(
            'popstate',
            function () {
                synchronizeControls(
                    window.location.href
                );

                loadResults(
                    window.location.href,
                    'none'
                );
            }
        );

        window.addEventListener(
            'pageshow',
            function (event) {
                if (event.persisted) {
                    loadResults(
                        window.location.href,
                        'none',
                        true
                    );
                }
            }
        );

        initializeAvatars(page);

        updateClearButton();
    });
</script>
@endpush
