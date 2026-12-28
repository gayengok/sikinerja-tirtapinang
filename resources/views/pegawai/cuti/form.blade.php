@extends(auth()->user()->role === 'pegawai' ? 'layouts.apps' : 'layouts.app')

@section('title', $draft ? 'Ubah Draft Cuti' : 'Ajukan Cuti')

@push('styles')
<style>
    .leave-form-page {
        --leave-primary: #0875a5;
        --leave-primary-dark: #075d85;
        --leave-light: #e8f4fb;
        --leave-text: #1e293b;
        --leave-muted: #64748b;
        --leave-border: #e2e8f0;
        width: 100%;
        min-width: 0;
        max-width: 1440px;
        margin: 0 auto;
        padding: 16px 24px 32px;
    }

    .leave-form-page * {
        box-sizing: border-box;
    }

    .leave-form-page button,
    .leave-form-page input,
    .leave-form-page select,
    .leave-form-page textarea {
        font-family: inherit;
    }

    .leave-quota-banner {
        background: var(--leave-primary);
        border-radius: 16px;
        color: #fff;
        padding: 24px;
        margin-bottom: 18px;
    }

    .leave-quota-banner-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 22px;
    }

    .leave-quota-banner-heading {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

    .leave-quota-banner-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        flex-shrink: 0;
        background: rgba(255, 255, 255, .15);
        border-radius: 13px;
        font-size: 21px;
    }

    .leave-quota-banner-label {
        display: block;
        color: #dbeafe;
        font-size: 12px;
        margin-bottom: 5px;
    }

    .leave-quota-banner-title {
        color: #fff;
        font-size: 18px;
        font-weight: 700;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .leave-quota-banner-value {
        color: #fff;
        font-size: 38px;
        font-weight: 700;
        line-height: 1.2;
        text-align: right;
        white-space: nowrap;
    }

    .leave-quota-banner-value.is-text {
        font-size: 22px;
        white-space: normal;
    }

    .leave-quota-banner-value small {
        font-size: 13px;
        font-weight: 400;
        color: #dbeafe;
    }

    .leave-quota-banner-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        padding-top: 18px;
        border-top: 1px solid rgba(255, 255, 255, .2);
    }

    .leave-quota-banner-stat {
        min-width: 0;
    }

    .leave-quota-banner-stat span {
        display: block;
        color: #dbeafe;
        font-size: 11px;
        margin-bottom: 6px;
    }

    .leave-quota-banner-stat strong {
        display: block;
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .leave-form-panel {
        background: #fff;
        border: 1px solid var(--leave-border);
        border-radius: 16px;
        overflow: hidden;
    }

    .leave-form-panel-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 22px 24px;
        border-bottom: 1px solid #f1f5f9;
    }

    .leave-form-panel-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        background: var(--leave-light);
        color: var(--leave-primary);
        border-radius: 11px;
        font-size: 17px;
    }

    .leave-form-panel-header h2 {
        font-size: 16px;
        font-weight: 700;
        color: var(--leave-text);
        margin: 0;
    }

    .leave-form-panel-header p {
        font-size: 12px;
        color: var(--leave-muted);
        margin: 5px 0 0;
    }

    .leave-form-panel-body {
        padding: 24px;
        min-width: 0;
    }

    .leave-form-section {
        min-width: 0;
        padding-bottom: 24px;
        margin-bottom: 24px;
        border-bottom: 1px solid var(--leave-border);
    }

    .leave-form-section:last-child {
        border-bottom: 0;
        padding-bottom: 0;
        margin-bottom: 0;
    }

    .leave-section-label {
        display: flex;
        align-items: center;
        gap: 7px;
        color: var(--leave-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .6px;
        text-transform: uppercase;
        margin-bottom: 9px;
    }

    .leave-section-title {
        color: var(--leave-text);
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 6px;
    }

    .leave-section-description {
        color: var(--leave-muted);
        font-size: 12px;
        line-height: 1.6;
        margin: 0;
    }

    .leave-field-label {
        display: block;
        color: var(--leave-text);
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 9px;
    }

    .leave-required {
        color: #dc2626;
    }

    .leave-field-control {
        display: block;
        width: 100%;
        min-width: 0;
        min-height: 48px;
        padding: 12px 14px;
        background: #f8fafc;
        border: 1px solid #dbe3eb;
        border-radius: 10px;
        color: var(--leave-text);
        font-size: 14px;
        outline: none;
        transition: background .2s ease,
            border-color .2s ease,
            box-shadow .2s ease;
    }

    .leave-field-control:focus {
        background: #fff;
        border-color: var(--leave-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .1);
    }

    .leave-field-control.is-invalid {
        border-color: #dc2626;
    }

    .leave-field-control::placeholder {
        color: #94a3b8;
    }

    .leave-select-wrapper {
        position: relative;
    }

    .leave-select-wrapper select {
        appearance: none;
        padding-right: 42px;
        cursor: pointer;
    }

    .leave-select-wrapper > i {
        position: absolute;
        top: 50%;
        right: 16px;
        transform: translateY(-50%);
        color: var(--leave-muted);
        pointer-events: none;
        font-size: 12px;
    }

    .leave-policy-details {
        background: #f5faff;
        border: 1px solid #dbeaf4;
        border-radius: 11px;
        margin-top: 14px;
    }

    .leave-policy-details[hidden] {
        display: none;
    }

    .leave-policy-details summary {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 13px 15px;
        color: var(--leave-primary);
        font-size: 12px;
        font-weight: 600;
        list-style: none;
        cursor: pointer;
    }

    .leave-policy-details summary::-webkit-details-marker {
        display: none;
    }

    .leave-policy-chevron {
        margin-left: auto;
        transition: transform .2s ease;
    }

    .leave-policy-details[open] .leave-policy-chevron {
        transform: rotate(180deg);
    }

    .leave-policy-body {
        padding: 0 15px 15px;
    }

    .leave-policy-description {
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
        white-space: pre-line;
        overflow-wrap: anywhere;
        margin-bottom: 12px;
    }

    .leave-policy-description:empty {
        display: none;
    }

    .leave-policy-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    .leave-policy-item {
        padding: 12px;
        border: 1px solid #e0edf5;
        border-radius: 9px;
        background: #fff;
        min-width: 0;
    }

    .leave-policy-item span {
        display: block;
        color: var(--leave-muted);
        font-size: 11px;
        margin-bottom: 6px;
    }

    .leave-policy-item strong {
        display: block;
        color: var(--leave-text);
        font-size: 12px;
        line-height: 1.5;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .leave-policy-reference {
        font-size: 11px;
        color: var(--leave-muted);
        line-height: 1.7;
        margin-top: 12px;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .leave-policy-reference:empty {
        display: none;
    }

    .leave-calendar-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 20px;
    }

    .leave-calendar-navigation {
        display: flex;
        align-items: center;
        gap: 9px;
        flex-shrink: 0;
    }

    .leave-calendar-arrow {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        padding: 0;
        border: 1px solid var(--leave-border);
        border-radius: 10px;
        background: #fff;
        color: var(--leave-primary);
        font-size: 15px;
        cursor: pointer;
        transition: background .2s ease;
    }

    .leave-calendar-arrow:hover {
        background: var(--leave-light);
    }

    .leave-calendar-arrow:disabled {
        opacity: .35;
        cursor: not-allowed;
    }

    .leave-calendar-month {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 160px;
        min-height: 40px;
        padding: 9px 14px;
        background: var(--leave-light);
        border-radius: 10px;
        color: var(--leave-primary-dark);
        font-size: 13px;
        font-weight: 700;
        text-align: center;
    }

    .leave-calendar-track {
        display: flex;
        align-items: stretch;
        gap: 10px;
        width: 100%;
        min-width: 0;
        overflow-x: auto;
        padding: 3px 2px 13px;
        scrollbar-width: thin;
        scrollbar-color: #c5d7e4 transparent;
        scroll-behavior: smooth;
        overscroll-behavior-x: contain;
        touch-action: pan-x pan-y;
    }

    .leave-calendar-track::-webkit-scrollbar {
        height: 6px;
    }

    .leave-calendar-track::-webkit-scrollbar-track {
        background: transparent;
    }

    .leave-calendar-track::-webkit-scrollbar-thumb {
        background: #c5d7e4;
        border-radius: 20px;
    }

    .leave-calendar-day {
        flex: 0 0 82px;
        min-width: 82px;
        min-height: 104px;
        padding: 13px 8px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border: 1px solid #e5ebf0;
        border-radius: 12px;
        background: #f8fafc;
        color: #475569;
        cursor: pointer;
        transition: background .18s ease,
            color .18s ease,
            border-color .18s ease,
            box-shadow .18s ease;
    }

    .leave-calendar-day:hover:not(:disabled) {
        border-color: #9acde7;
        background: #edf7fc;
    }

    .leave-calendar-day-name {
        font-size: 12px;
        font-weight: 600;
    }

    .leave-calendar-day-number {
        font-size: 25px;
        font-weight: 700;
        line-height: 1.1;
    }

    .leave-calendar-day-month {
        font-size: 11px;
        font-weight: 500;
        min-height: 16px;
    }

    .leave-calendar-day.is-weekend {
        background: #fff7f7;
        border-color: #fee2e2;
        color: #b91c1c;
    }

    .leave-calendar-day.is-today {
        border-color: #7bbbdc;
    }

    .leave-calendar-day.is-range {
        background: #e0f0fa;
        border-color: #b6dced;
        color: var(--leave-primary-dark);
    }

    .leave-calendar-day.is-start,
    .leave-calendar-day.is-end {
        background: var(--leave-primary);
        border-color: var(--leave-primary);
        color: #fff;
        box-shadow: 0 4px 10px rgba(8, 117, 165, .18);
    }

    .leave-calendar-day.is-start:hover,
    .leave-calendar-day.is-end:hover {
        background: var(--leave-primary-dark);
        border-color: var(--leave-primary-dark);
        color: #fff;
    }

    .leave-calendar-day:disabled {
        background: #f8fafc;
        border-color: #f1f5f9;
        color: #cbd5e1;
        cursor: not-allowed;
        box-shadow: none;
    }

    .leave-calendar-tools {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 12px;
    }

    .leave-calendar-legend {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px 16px;
    }

    .leave-calendar-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        color: var(--leave-muted);
    }

    .leave-calendar-legend-dot {
        width: 10px;
        height: 10px;
        border-radius: 3px;
        flex-shrink: 0;
    }

    .leave-calendar-legend-dot.selected {
        background: var(--leave-primary);
    }

    .leave-calendar-legend-dot.range {
        background: #dbeef9;
        border: 1px solid #b6dced;
    }

    .leave-calendar-legend-dot.weekend {
        background: #fee2e2;
        border: 1px solid #fca5a5;
    }

    .leave-calendar-today {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 34px;
        padding: 8px 12px;
        border: 1px solid #dbeaf4;
        border-radius: 8px;
        background: var(--leave-light);
        color: var(--leave-primary);
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
    }

    .leave-calendar-selection {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 34px minmax(0, 1fr);
        align-items: center;
        gap: 12px;
        margin-top: 22px;
    }

    .leave-selected-date {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        min-width: 0;
        min-height: 82px;
        padding: 15px;
        border: 1px solid var(--leave-border);
        border-radius: 12px;
        background: #f8fafc;
        text-align: left;
        cursor: pointer;
    }

    .leave-selected-date.is-active {
        background: #f0f8fc;
        border-color: #8fc6e3;
        box-shadow: 0 0 0 2px rgba(8, 117, 165, .06);
    }

    .leave-selected-date-icon {
        width: 38px;
        height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: var(--leave-light);
        color: var(--leave-primary);
        border-radius: 10px;
        font-size: 15px;
    }

    .leave-selected-date-content {
        min-width: 0;
    }

    .leave-selected-date-label {
        display: block;
        font-size: 11px;
        color: var(--leave-muted);
        margin-bottom: 6px;
    }

    .leave-selected-date-value {
        display: block;
        color: var(--leave-primary-dark);
        font-size: 14px;
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .leave-selected-date-separator {
        color: #94a3b8;
        text-align: center;
        font-size: 14px;
    }

    .leave-calendar-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #f0f8fc;
        border: 1px solid #dbeaf4;
        border-radius: 10px;
        padding: 13px 15px;
        margin-top: 12px;
    }

    .leave-calendar-summary-content {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        min-width: 0;
    }

    .leave-calendar-summary-content > i {
        color: var(--leave-primary);
        margin-top: 3px;
        flex-shrink: 0;
    }

    .leave-calendar-summary-content strong {
        display: block;
        color: var(--leave-primary-dark);
        font-size: 12px;
        font-weight: 600;
        line-height: 1.5;
    }

    .leave-calendar-summary-content p {
        color: var(--leave-muted);
        font-size: 11px;
        line-height: 1.6;
        margin: 4px 0 0;
    }

    .leave-calendar-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border: 0;
        border-radius: 7px;
        background: transparent;
        color: var(--leave-primary);
        padding: 7px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        flex-shrink: 0;
    }

    .leave-calendar-reset:hover {
        background: #dbeef9;
    }

    .leave-calendar-error {
        color: #dc2626;
        font-size: 12px;
        margin-top: 9px;
        line-height: 1.6;
    }

    .leave-calendar-error:empty {
        display: none;
    }

    .leave-reason-wrapper {
        position: relative;
        margin-top: 16px;
    }

    .leave-reason-wrapper textarea {
        min-height: 150px;
        resize: vertical;
        line-height: 1.8;
        padding-bottom: 34px;
    }

    .leave-character-count {
        display: block;
        color: var(--leave-muted);
        font-size: 11px;
        text-align: right;
        margin-top: 7px;
    }

    .leave-attachment-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 16px;
    }

    .leave-attachment-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        background: #f1f5f9;
        color: var(--leave-muted);
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .leave-attachment-status.is-required {
        background: #fff1f2;
        color: #be123c;
    }

    .leave-upload-area {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 9px;
        width: 100%;
        min-height: 180px;
        padding: 25px 18px;
        background: #f5faff;
        border: 1.5px dashed #b6d3e4;
        border-radius: 12px;
        cursor: pointer;
        text-align: center;
        transition: background .2s ease,
            border-color .2s ease;
    }

    .leave-upload-area:hover,
    .leave-upload-area:focus-within,
    .leave-upload-area.is-dragging {
        background: #eaf5fc;
        border-color: var(--leave-primary);
    }

    .leave-upload-area.has-file {
        background: #f0fdf4;
        border-color: #86efac;
    }

    .leave-upload-area.is-invalid {
        background: #fff7f7;
        border-color: #dc2626;
    }

    .leave-upload-input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }

    .leave-upload-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 56px;
        height: 56px;
        background: #e1f0fa;
        color: var(--leave-primary);
        border-radius: 15px;
        font-size: 23px;
        margin-bottom: 3px;
    }

    .leave-upload-area.has-file .leave-upload-icon {
        background: #dcfce7;
        color: #15803d;
    }

    .leave-upload-title {
        display: block;
        color: var(--leave-primary);
        font-size: 14px;
        font-weight: 700;
        max-width: 100%;
        overflow-wrap: anywhere;
    }

    .leave-upload-description {
        color: var(--leave-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .leave-upload-format {
        color: #94a3b8;
        font-size: 11px;
    }

    .leave-upload-help {
        color: var(--leave-muted);
        font-size: 11px;
        line-height: 1.7;
        margin-top: 9px;
    }

    .leave-existing-file {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #f0fdf4;
        border: 1px solid #dcfce7;
        border-radius: 10px;
        padding: 13px;
        margin-bottom: 14px;
    }

    .leave-existing-file > i {
        color: #16a34a;
        font-size: 20px;
        flex-shrink: 0;
    }

    .leave-existing-file strong {
        display: block;
        color: #166534;
        font-size: 12px;
        font-weight: 600;
    }

    .leave-existing-file p {
        color: var(--leave-muted);
        font-size: 11px;
        line-height: 1.6;
        margin: 4px 0 0;
    }

    .leave-remove-file {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 11px;
        border: 0;
        border-radius: 7px;
        background: #fee2e2;
        color: #b91c1c;
        font-size: 11px;
        font-weight: 600;
        margin-top: 10px;
        cursor: pointer;
    }

    .leave-remove-file[hidden] {
        display: none;
    }

    .leave-field-error {
        display: block;
        color: #dc2626;
        font-size: 12px;
        line-height: 1.6;
        margin-top: 7px;
    }

    .leave-field-error:empty {
        display: none;
    }

    .leave-draft-notice {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 16px 18px;
        background: #fff;
        border: 1px solid var(--leave-border);
        border-radius: 12px;
        margin-top: 16px;
    }

    .leave-draft-notice-icon {
        width: 34px;
        height: 34px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--leave-light);
        color: var(--leave-primary);
        border-radius: 9px;
        flex-shrink: 0;
    }

    .leave-draft-notice strong {
        display: block;
        color: var(--leave-text);
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .leave-draft-notice p {
        color: var(--leave-muted);
        font-size: 12px;
        line-height: 1.7;
        margin: 0;
    }

    .leave-form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 18px;
    }

    .leave-form-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 46px;
        min-width: 140px;
        padding: 12px 22px;
        border: 1px solid transparent;
        border-radius: 10px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background .2s ease;
    }

    .leave-form-button-secondary {
        background: #fff;
        border-color: var(--leave-border);
        color: #64748b;
    }

    .leave-form-button-secondary:hover {
        background: #f8fafc;
        color: #334155;
    }

    .leave-form-button-primary {
        min-width: 200px;
        background: var(--leave-primary);
        color: #fff;
    }

    .leave-form-button-primary:hover {
        background: var(--leave-primary-dark);
        color: #fff;
    }

    .leave-form-button-primary:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    .leave-form-alert {
        padding: 15px 18px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 12px;
        color: #b91c1c;
        font-size: 12px;
        line-height: 1.7;
        margin-bottom: 16px;
    }

    .leave-form-alert ul {
        margin: 7px 0 0;
        padding-left: 18px;
    }

    @media (min-width: 1200px) {
        .leave-calendar-day {
            flex-basis: 86px;
            min-width: 86px;
            min-height: 110px;
        }

        .leave-quota-banner {
            padding: 26px 28px;
        }
    }

    @media (max-width: 991.98px) {
        .leave-calendar-header {
            flex-wrap: wrap;
        }

        .leave-calendar-navigation {
            width: 100%;
        }

        .leave-calendar-month {
            flex: 1;
            min-width: 0;
        }

        .leave-policy-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .leave-form-page {
            padding: 72px 16px 100px;
        }

        .leave-quota-banner {
            padding: 18px;
            border-radius: 13px;
            margin-bottom: 14px;
        }

        .leave-quota-banner-top {
            gap: 10px;
            margin-bottom: 16px;
        }

        .leave-quota-banner-heading {
            gap: 10px;
        }

        .leave-quota-banner-icon {
            width: 38px;
            height: 38px;
            font-size: 17px;
            border-radius: 10px;
        }

        .leave-quota-banner-label {
            font-size: 10px;
        }

        .leave-quota-banner-title {
            font-size: 14px;
        }

        .leave-quota-banner-value {
            font-size: 29px;
        }

        .leave-quota-banner-value.is-text {
            font-size: 17px;
        }

        .leave-quota-banner-value small {
            font-size: 11px;
        }

        .leave-quota-banner-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            padding-top: 14px;
            gap: 14px 10px;
        }

        .leave-quota-banner-stat span {
            font-size: 10px;
        }

        .leave-quota-banner-stat strong {
            font-size: 12px;
        }

        .leave-form-panel {
            border-radius: 13px;
        }

        .leave-form-panel-header {
            padding: 16px;
            gap: 10px;
        }

        .leave-form-panel-icon {
            width: 36px;
            height: 36px;
            font-size: 15px;
        }

        .leave-form-panel-header h2 {
            font-size: 14px;
        }

        .leave-form-panel-header p {
            font-size: 11px;
        }

        .leave-form-panel-body {
            padding: 16px;
        }

        .leave-form-section {
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .leave-section-title {
            font-size: 15px;
        }

        .leave-section-description {
            font-size: 11px;
        }

        .leave-field-control {
            font-size: 16px;
        }

        .leave-policy-item {
            padding: 10px;
        }

        .leave-policy-item span {
            font-size: 10px;
        }

        .leave-policy-item strong {
            font-size: 11px;
        }

        .leave-calendar-header {
            gap: 13px;
            margin-bottom: 14px;
        }

        .leave-calendar-arrow {
            width: 36px;
            height: 36px;
            border-radius: 9px;
        }

        .leave-calendar-month {
            min-height: 36px;
            font-size: 12px;
        }

        .leave-calendar-track {
            gap: 8px;
            padding-bottom: 11px;
        }

        .leave-calendar-day {
            flex-basis: 62px;
            min-width: 62px;
            min-height: 87px;
            border-radius: 10px;
            padding: 10px 5px;
            gap: 6px;
        }

        .leave-calendar-day-name {
            font-size: 11px;
        }

        .leave-calendar-day-number {
            font-size: 22px;
        }

        .leave-calendar-day-month {
            font-size: 10px;
        }

        .leave-calendar-tools {
            align-items: flex-start;
            gap: 8px;
        }

        .leave-calendar-legend {
            gap: 7px 10px;
        }

        .leave-calendar-legend-item {
            font-size: 10px;
        }

        .leave-calendar-today {
            font-size: 10px;
            padding: 7px 9px;
            min-height: 30px;
        }

        .leave-calendar-selection {
            grid-template-columns: minmax(0, 1fr) 12px minmax(0, 1fr);
            gap: 7px;
            margin-top: 17px;
        }

        .leave-selected-date {
            flex-direction: column;
            align-items: flex-start;
            gap: 9px;
            padding: 11px;
            min-height: 100px;
        }

        .leave-selected-date-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            font-size: 13px;
        }

        .leave-selected-date-label {
            font-size: 10px;
        }

        .leave-selected-date-value {
            font-size: 12px;
        }

        .leave-selected-date-separator {
            font-size: 10px;
        }

        .leave-calendar-summary {
            padding: 11px;
        }

        .leave-calendar-summary-content strong {
            font-size: 11px;
        }

        .leave-calendar-summary-content p {
            font-size: 10px;
        }

        .leave-upload-area {
            min-height: 165px;
        }

        .leave-attachment-status {
            font-size: 10px;
        }

        .leave-draft-notice {
            padding: 13px;
        }

        .leave-draft-notice p {
            font-size: 11px;
        }

        .leave-form-actions {
            display: grid;
            grid-template-columns: 1fr 1.8fr;
            gap: 9px;
        }

        .leave-form-button {
            width: 100%;
            min-width: 0;
            padding: 12px 10px;
        }
    }

    @media (max-width: 360px) {
        .leave-form-page {
            padding-left: 12px;
            padding-right: 12px;
        }

        .leave-form-panel-body {
            padding: 13px;
        }

        .leave-quota-banner {
            padding: 15px;
        }

        .leave-quota-banner-icon {
            display: none;
        }

        .leave-policy-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .leave-calendar-track {
            scroll-behavior: auto;
        }

        .leave-form-page * {
            transition: none !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $prefix = auth()->user()->role . '.cuti.';

    $jenisTersedia = $jenis->pluck('id')
        ->map(fn ($id) => (string) $id)
        ->all();

    $jenisDariCarousel = request()->query('jenis_cuti_id');

    if (
        !is_scalar($jenisDariCarousel) ||
        !in_array((string) $jenisDariCarousel, $jenisTersedia, true)
    ) {
        $jenisDariCarousel = '';
    }

    $jenisTerpilih = old(
        'jenis_cuti_id',
        $draft ? $draft->jenis_cuti_id : $jenisDariCarousel
    );

    $jenisTerpilih = is_scalar($jenisTerpilih)
        ? (string) $jenisTerpilih
        : '';

    $tanggalMulai = old(
        'tanggal_mulai',
        $draft?->tanggal_mulai?->format('Y-m-d')
    );

    $tanggalSelesai = old(
        'tanggal_selesai',
        $draft?->tanggal_selesai?->format('Y-m-d')
    );

    $kebijakanJenis = $jenis->mapWithKeys(function ($item) use ($pegawaiKalender) {
        $kebijakan = app(\App\Services\Cuti\KebijakanCutiService::class)->ambilKebijakan($item);
        $batas = app(\App\Services\Cuti\PengajuanCutiService::class)->batasAwalPengajuan($pegawaiKalender, $item, \Carbon\CarbonImmutable::today('Asia/Jakarta'));
        return [
            (string) $item->id => [
                'nama' => $item->nama,
                'deskripsi' => $item->deskripsi,
                'dasar_peraturan' => $item->dasar_peraturan,
                'kuota_hari' => $item->kuota_hari,
                'periode_kuota' => $item->periode_kuota,
                'minimal_hari_pengajuan' => $item->minimal_hari_pengajuan,
                'maksimal_hari_pengajuan' => $item->maksimal_hari_pengajuan,
                'boleh_hari_h' => $item->boleh_hari_h,
                'batas_awal' => $batas->toDateString(),
                'boleh_mundur' => $kebijakan['boleh_pengajuan_mundur'],
                'boleh_terlambat' => $kebijakan['boleh_pengajuan_terlambat'],
                'satuan_batas' => $kebijakan['satuan_batas_pengajuan'],
                'metode_hitung_hari' => $item->metode_hitung_hari,
                'minimal_masa_kerja_bulan' => $item->minimal_masa_kerja_bulan,
                'wajib_lampiran' => $item->wajib_lampiran,
            ],
        ];
    });

    $kembali = $draft
        ? route($prefix . 'show', $draft->id)
        : route($prefix . 'index');
@endphp

<div class="leave-form-page">

    @if($errors->any())
        <div class="leave-form-alert" role="alert">
            <strong>
                <i class="fa-solid fa-circle-exclamation"></i>
                Pengajuan belum dapat disimpan.
            </strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="leave-quota-banner">
        <div class="leave-quota-banner-top">
            <div class="leave-quota-banner-heading">
                <span class="leave-quota-banner-icon">
                    <i class="fa-solid fa-calendar-check"></i>
                </span>

                <div>
                    <span class="leave-quota-banner-label">
                        Kuota Dasar Kebijakan
                    </span>

                    <h2
                        class="leave-quota-banner-title"
                        id="leaveBannerTitle"
                    >
                        Pilih Jenis Cuti
                    </h2>
                </div>
            </div>

            <div
                class="leave-quota-banner-value"
                id="leaveBannerQuota"
            >
                -
            </div>
        </div>

        <div class="leave-quota-banner-stats">
            <div class="leave-quota-banner-stat">
                <span>Perhitungan Cuti</span>

                <strong id="leaveBannerMethod">
                    -
                </strong>
            </div>

            <div class="leave-quota-banner-stat">
                <span>Minimal Pengajuan</span>

                <strong id="leaveBannerSubmission">
                    -
                </strong>
            </div>

            <div class="leave-quota-banner-stat">
                <span>Lampiran Pendukung</span>

                <strong id="leaveBannerAttachment">
                    -
                </strong>
            </div>
        </div>
    </section>

    <form
        id="leaveApplicationForm"
        method="POST"
        action="{{ $draft
            ? route($prefix . 'update', $draft->id)
            : route($prefix . 'store') }}"
        enctype="multipart/form-data"
    >
        @csrf

        @if($draft)
            @method('PUT')
        @endif

        <section class="leave-form-panel">
            <div class="leave-form-panel-header">
                <span class="leave-form-panel-icon">
                    <i class="fa-solid fa-file-pen"></i>
                </span>

                <div>
                    <h2>
                        {{ $draft
                            ? 'Ubah Informasi Pengajuan'
                            : 'Informasi Pengajuan' }}
                    </h2>

                    <p>
                        Jenis, periode, dan keperluan cuti
                    </p>
                </div>
            </div>

            <div class="leave-form-panel-body">

                <div class="leave-form-section">
                    <label
                        for="jenis_cuti_id"
                        class="leave-field-label"
                    >
                        Jenis Cuti
                        <span class="leave-required">*</span>
                    </label>

                    <div class="leave-select-wrapper">
                        <select
                            name="jenis_cuti_id"
                            id="jenis_cuti_id"
                            class="leave-field-control @error('jenis_cuti_id') is-invalid @enderror"
                            required
                        >
                            <option value="">
                                Pilih jenis cuti
                            </option>

                            @foreach($jenis as $item)
                                <option
                                    value="{{ $item->id }}"
                                    @selected($jenisTerpilih === (string) $item->id)
                                >
                                    {{ $item->nama }}
                                </option>
                            @endforeach
                        </select>

                        <i class="fa-solid fa-chevron-down"></i>
                    </div>

                    @error('jenis_cuti_id')
                        <span class="leave-field-error">
                            {{ $message }}
                        </span>
                    @enderror

                    <details
                        class="leave-policy-details"
                        id="leavePolicy"
                        hidden
                    >
                        <summary>
                            <i class="fa-solid fa-circle-info"></i>

                            Lihat Ketentuan Jenis Cuti

                            <i class="fa-solid fa-chevron-down leave-policy-chevron"></i>
                        </summary>

                        <div class="leave-policy-body">
                            <div
                                class="leave-policy-description"
                                id="policyDescription"
                            ></div>

                            <div class="leave-policy-grid">
                                <div class="leave-policy-item">
                                    <span>Kuota Dasar</span>
                                    <strong id="policyQuota">-</strong>
                                </div>

                                <div class="leave-policy-item">
                                    <span>Perhitungan Hari</span>
                                    <strong id="policyCalculation">-</strong>
                                </div>

                                <div class="leave-policy-item">
                                    <span>Minimal Pengajuan</span>
                                    <strong id="policySubmission">-</strong>
                                </div>

                                <div class="leave-policy-item">
                                    <span>Maksimal Durasi</span>
                                    <strong id="policyMaximum">-</strong>
                                </div>

                                <div class="leave-policy-item">
                                    <span>Minimal Masa Kerja</span>
                                    <strong id="policyEmployment">-</strong>
                                </div>

                                <div class="leave-policy-item">
                                    <span>Lampiran</span>
                                    <strong id="policyAttachment">-</strong>
                                </div>
                            </div>

                            <div
                                class="leave-policy-reference"
                                id="policyReference"
                            ></div>
                        </div>
                    </details>
                </div>

                <div
                    class="leave-form-section"
                    id="leaveCalendarSection"
                >
                    <div class="leave-calendar-header">
                        <div>
                            <div class="leave-section-label">
                                <i class="fa-solid fa-calendar-days"></i>
                                Periode Cuti
                            </div>

                            <h3 class="leave-section-title">
                                Pilih Tanggal Cuti
                            </h3>

                            <p
                                class="leave-section-description"
                                id="leaveCalendarInstruction"
                            >
                                Pilih tanggal mulai dan tanggal selesai.
                            </p>
                        </div>

                        <div class="leave-calendar-navigation">
                            <button
                                type="button"
                                class="leave-calendar-arrow"
                                id="leavePreviousMonth"
                                aria-label="Bulan sebelumnya"
                            >
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>

                            <div
                                class="leave-calendar-month"
                                id="leaveCalendarMonth"
                                aria-live="polite"
                            >
                                -
                            </div>

                            <button
                                type="button"
                                class="leave-calendar-arrow"
                                id="leaveNextMonth"
                                aria-label="Bulan berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>

                    <div
                        class="leave-calendar-track"
                        id="leaveCalendarTrack"
                        aria-label="Pilihan tanggal cuti"
                    ></div>

                    <div class="leave-calendar-tools">
                        <div class="leave-calendar-legend">
                            <span class="leave-calendar-legend-item">
                                <span class="leave-calendar-legend-dot selected"></span>
                                Mulai / Selesai
                            </span>

                            <span class="leave-calendar-legend-item">
                                <span class="leave-calendar-legend-dot range"></span>
                                Rentang Cuti
                            </span>

                            <span class="leave-calendar-legend-item">
                                <span class="leave-calendar-legend-dot weekend"></span>
                                Akhir Pekan
                            </span>
                        </div>

                        <button
                            type="button"
                            class="leave-calendar-today"
                            id="leaveCalendarToday"
                        >
                            <i class="fa-solid fa-calendar-day"></i>
                            Hari Ini
                        </button>
                    </div>

                    <input
                        type="hidden"
                        name="tanggal_mulai"
                        id="tanggal_mulai"
                        value="{{ $tanggalMulai }}"
                    >

                    <input
                        type="hidden"
                        name="tanggal_selesai"
                        id="tanggal_selesai"
                        value="{{ $tanggalSelesai }}"
                    >

                    <div class="leave-calendar-selection">
                        <button
                            type="button"
                            class="leave-selected-date"
                            id="leaveSelectStart"
                        >
                            <span class="leave-selected-date-icon">
                                <i class="fa-solid fa-calendar-day"></i>
                            </span>

                            <span class="leave-selected-date-content">
                                <span class="leave-selected-date-label">
                                    Tanggal Mulai
                                </span>

                                <strong
                                    class="leave-selected-date-value"
                                    id="leaveSelectedStart"
                                >
                                    Belum dipilih
                                </strong>
                            </span>
                        </button>

                        <span class="leave-selected-date-separator">
                            <i class="fa-solid fa-arrow-right"></i>
                        </span>

                        <button
                            type="button"
                            class="leave-selected-date"
                            id="leaveSelectEnd"
                        >
                            <span class="leave-selected-date-icon">
                                <i class="fa-solid fa-calendar-check"></i>
                            </span>

                            <span class="leave-selected-date-content">
                                <span class="leave-selected-date-label">
                                    Tanggal Selesai
                                </span>

                                <strong
                                    class="leave-selected-date-value"
                                    id="leaveSelectedEnd"
                                >
                                    Belum dipilih
                                </strong>
                            </span>
                        </button>
                    </div>

                    <div class="leave-calendar-summary">
                        <div class="leave-calendar-summary-content">
                            <i class="fa-solid fa-circle-info"></i>

                            <div aria-live="polite">
                                <strong id="leaveDuration">
                                    Belum ada tanggal dipilih
                                </strong>

                                <p id="leaveDurationDescription">
                                    Pilih rentang tanggal pelaksanaan cuti.
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="leave-calendar-reset"
                            id="leaveCalendarReset"
                        >
                            <i class="fa-solid fa-rotate-left"></i>
                            Reset
                        </button>
                    </div>

                    <div
                        class="leave-calendar-error"
                        id="leaveCalendarError"
                        role="alert"
                    ></div>

                    @error('tanggal_mulai')
                        <span class="leave-field-error">
                            {{ $message }}
                        </span>
                    @enderror

                    @error('tanggal_selesai')
                        <span class="leave-field-error">
                            {{ $message }}
                        </span>
                    @enderror
                </div>

                <div class="leave-form-section">
                    <div class="leave-section-label">
                        <i class="fa-solid fa-file-lines"></i>
                        Keperluan Cuti
                    </div>

                    <h3 class="leave-section-title">
                        Alasan Pengajuan
                        <span class="leave-required">*</span>
                    </h3>

                    <p class="leave-section-description">
                        Jelaskan alasan dan keperluan cuti Anda.
                    </p>

                    <div class="leave-reason-wrapper">
                        <textarea
                            name="alasan"
                            id="alasan"
                            class="leave-field-control @error('alasan') is-invalid @enderror"
                            placeholder="Tuliskan alasan pengajuan cuti Anda..."
                            rows="5"
                            maxlength="10000"
                            aria-label="Alasan pengajuan cuti"
                            required
                        >{{ old('alasan', $draft?->alasan) }}</textarea>
                    </div>

                    <span
                        class="leave-character-count"
                        id="leaveCharacterCount"
                    >
                        0 / 10.000 karakter
                    </span>

                    @error('alasan')
                        <span class="leave-field-error">
                            {{ $message }}
                        </span>
                    @enderror
                </div>

                <div class="leave-form-section">
                    <div class="leave-attachment-heading">
                        <div>
                            <div class="leave-section-label">
                                <i class="fa-solid fa-paperclip"></i>
                                Dokumen Pendukung
                            </div>

                            <h3 class="leave-section-title">
                                Lampiran
                            </h3>

                            <p class="leave-section-description">
                                Tambahkan dokumen pendukung cuti.
                            </p>
                        </div>

                        <span
                            class="leave-attachment-status"
                            id="leaveAttachmentStatus"
                        >
                            Opsional
                        </span>
                    </div>

                    @if($draft?->lampiran)
                        <div class="leave-existing-file">
                            <i class="fa-solid fa-file-circle-check"></i>

                            <div>
                                <strong>
                                    Lampiran sudah tersimpan
                                </strong>

                                <p>
                                    Unggah file baru untuk mengganti
                                    lampiran sebelumnya.
                                </p>
                            </div>
                        </div>
                    @endif

                    <label
                        for="lampiran"
                        class="leave-upload-area @error('lampiran') is-invalid @enderror"
                        id="leaveUploadArea"
                    >
                        <input
                            type="file"
                            name="lampiran"
                            id="lampiran"
                            class="leave-upload-input"
                            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                            aria-label="Unggah lampiran cuti"
                        >

                        <span class="leave-upload-icon">
                            <i
                                class="fa-solid fa-cloud-arrow-up"
                                id="leaveUploadIcon"
                            ></i>
                        </span>

                        <span
                            class="leave-upload-title"
                            id="leaveUploadTitle"
                        >
                            Pilih Dokumen
                        </span>

                        <span
                            class="leave-upload-description"
                            id="leaveUploadDescription"
                        >
                            Klik atau seret file ke area ini
                        </span>

                        <span class="leave-upload-format">
                            PDF, JPG, JPEG, PNG · Maksimal 10 MB
                        </span>
                    </label>

                    <button
                        type="button"
                        class="leave-remove-file"
                        id="leaveRemoveFile"
                        hidden
                    >
                        <i class="fa-solid fa-xmark"></i>
                        Hapus pilihan file
                    </button>

                    <div
                        class="leave-upload-help"
                        id="leaveAttachmentHelp"
                    >
                        Lampiran mengikuti ketentuan jenis cuti.
                    </div>

                    <span
                        class="leave-field-error"
                        id="leaveUploadError"
                        role="alert"
                    ></span>

                    @error('lampiran')
                        <span class="leave-field-error">
                            {{ $message }}
                        </span>
                    @enderror
                </div>

            </div>
        </section>

        <div class="leave-draft-notice">
            <span class="leave-draft-notice-icon">
                <i class="fa-solid fa-circle-info"></i>
            </span>

            <div>
                <strong>Simpan sebagai draft</strong>

                <p>
                    Pengajuan belum dikirim untuk persetujuan.
                    Anda masih dapat mengubah informasi pengajuan
                    dan kuota belum direservasi selama berstatus draft.
                </p>
            </div>
        </div>

        <div class="leave-form-actions">
            <a
                href="{{ $kembali }}"
                class="leave-form-button leave-form-button-secondary"
            >
                <i class="fa-solid fa-arrow-left"></i>
                Kembali
            </a>

            <button
                type="submit"
                class="leave-form-button leave-form-button-primary"
                id="leaveSaveButton"
            >
                <i class="fa-solid fa-floppy-disk"></i>

                {{ $draft ? 'Simpan Perubahan' : 'Simpan Draft' }}
            </button>
        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const policies = {{ \Illuminate\Support\Js::from($kebijakanJenis) }};
        const today = @json(now('Asia/Jakarta')->toDateString());

        const form = document.getElementById('leaveApplicationForm');
        const jenis = document.getElementById('jenis_cuti_id');
        const policy = document.getElementById('leavePolicy');

        const bannerQuota = document.getElementById('leaveBannerQuota');
        const attachmentStatus = document.getElementById('leaveAttachmentStatus');
        const attachmentHelp = document.getElementById('leaveAttachmentHelp');

        const calendarSection = document.getElementById('leaveCalendarSection');
        const calendarTrack = document.getElementById('leaveCalendarTrack');
        const calendarMonth = document.getElementById('leaveCalendarMonth');
        const calendarInstruction = document.getElementById('leaveCalendarInstruction');

        const previousMonth = document.getElementById('leavePreviousMonth');
        const nextMonth = document.getElementById('leaveNextMonth');
        const todayButton = document.getElementById('leaveCalendarToday');
        const resetButton = document.getElementById('leaveCalendarReset');

        const startInput = document.getElementById('tanggal_mulai');
        const endInput = document.getElementById('tanggal_selesai');

        const startButton = document.getElementById('leaveSelectStart');
        const endButton = document.getElementById('leaveSelectEnd');

        const startLabel = document.getElementById('leaveSelectedStart');
        const endLabel = document.getElementById('leaveSelectedEnd');

        const durationLabel = document.getElementById('leaveDuration');
        const durationDescription = document.getElementById('leaveDurationDescription');
        const calendarError = document.getElementById('leaveCalendarError');

        const alasan = document.getElementById('alasan');
        const characterCount = document.getElementById('leaveCharacterCount');

        const lampiran = document.getElementById('lampiran');
        const uploadArea = document.getElementById('leaveUploadArea');
        const uploadTitle = document.getElementById('leaveUploadTitle');
        const uploadDescription = document.getElementById('leaveUploadDescription');
        const uploadIcon = document.getElementById('leaveUploadIcon');
        const uploadError = document.getElementById('leaveUploadError');
        const removeFile = document.getElementById('leaveRemoveFile');

        const saveButton = document.getElementById('leaveSaveButton');
        const originalSaveButton = saveButton.innerHTML;

        const monthNames = [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
        ];

        const shortMonths = [
            'Jan',
            'Feb',
            'Mar',
            'Apr',
            'Mei',
            'Jun',
            'Jul',
            'Agu',
            'Sep',
            'Okt',
            'Nov',
            'Des',
        ];

        const dayNames = [
            'Min',
            'Sen',
            'Sel',
            'Rab',
            'Kam',
            'Jum',
            'Sab',
        ];

        const fullDayNames = [
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
        ];

        const numberFormatter = new Intl.NumberFormat('id-ID');

        const reducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        );

        function setText(id, value) {
            const element = document.getElementById(id);

            if (element) {
                element.textContent = value;
            }
        }

        function parseDate(value) {
            if (
                typeof value !== 'string' ||
                !/^\d{4}-\d{2}-\d{2}$/.test(value)
            ) {
                return null;
            }

            const [year, month, day] = value
                .split('-')
                .map(Number);

            const date = new Date(
                year,
                month - 1,
                day,
                12,
                0,
                0
            );

            if (
                date.getFullYear() !== year ||
                date.getMonth() !== month - 1 ||
                date.getDate() !== day
            ) {
                return null;
            }

            return date;
        }

        function formatDateValue(date) {
            const year = date.getFullYear();

            const month = String(
                date.getMonth() + 1
            ).padStart(2, '0');

            const day = String(
                date.getDate()
            ).padStart(2, '0');

            return `${year}-${month}-${day}`;
        }

        function formatDateLabel(value) {
            const date = parseDate(value);

            if (!date) {
                return 'Belum dipilih';
            }

            return `${date.getDate()} ${monthNames[date.getMonth()]} ${date.getFullYear()}`;
        }

        function formatFullDate(value) {
            const date = parseDate(value);

            if (!date) {
                return '';
            }

            return `${fullDayNames[date.getDay()]}, ${formatDateLabel(value)}`;
        }

        function calendarDays(start, end) {
            const first = parseDate(start);
            const last = parseDate(end);

            if (!first || !last || end < start) {
                return 0;
            }

            const firstUtc = Date.UTC(
                first.getFullYear(),
                first.getMonth(),
                first.getDate()
            );

            const lastUtc = Date.UTC(
                last.getFullYear(),
                last.getMonth(),
                last.getDate()
            );

            return Math.round(
                (lastUtc - firstUtc) / 86400000
            ) + 1;
        }

        function formatQuota(data) {
            if (data.periode_kuota === 'tanpa_batas') {
                return 'Tanpa Batas';
            }

            if (data.kuota_hari === null) {
                return 'Sesuai Ketentuan';
            }

            return `${data.kuota_hari} hari`;
        }

        function formatCalculation(method) {
            const labels = {
                hari_kerja: 'Hari Kerja',
                hari_kalender: 'Hari Kalender',
            };

            return labels[method] || 'Sesuai Ketentuan';
        }

        function formatSubmission(data) {
            const minimum = Number(
                data.minimal_hari_pengajuan || 0
            );

            if (minimum > 0 && !data.boleh_terlambat) {
                return `Minimal H-${minimum} ${data.satuan_batas === 'hari_kerja' ? 'hari kerja' : 'hari kalender'}`;
            }

            if (data.boleh_hari_h) {
                return 'Boleh Hari H';
            }

            return 'Tidak boleh Hari H';
        }

        function formatEmployment(months) {
            const total = Number(months || 0);

            if (total <= 0) {
                return 'Tidak ada minimum';
            }

            const years = Math.floor(total / 12);
            const remaining = total % 12;
            const parts = [];

            if (years > 0) {
                parts.push(`${years} tahun`);
            }

            if (remaining > 0) {
                parts.push(`${remaining} bulan`);
            }

            return parts.join(' ');
        }

        function updatePolicy() {
            const data = policies[jenis.value];

            bannerQuota.classList.remove('is-text');

            if (!data) {
                policy.hidden = true;

                setText(
                    'leaveBannerTitle',
                    'Pilih Jenis Cuti'
                );

                bannerQuota.textContent = '-';

                setText('leaveBannerMethod', '-');
                setText('leaveBannerSubmission', '-');
                setText('leaveBannerAttachment', '-');

                attachmentStatus.textContent = 'Opsional';

                attachmentStatus.classList.remove(
                    'is-required'
                );

                attachmentHelp.textContent =
                    'Lampiran mengikuti ketentuan jenis cuti.';

                updateSelection();

                return;
            }

            policy.hidden = false;

            setText(
                'leaveBannerTitle',
                data.nama
            );

            if (
                data.periode_kuota === 'tanpa_batas' ||
                data.kuota_hari === null
            ) {
                bannerQuota.classList.add('is-text');

                bannerQuota.textContent =
                    formatQuota(data);
            } else {
                bannerQuota.replaceChildren();

                const value = document.createTextNode(
                    String(data.kuota_hari) + ' '
                );

                const unit = document.createElement('small');

                unit.textContent = 'hari';

                bannerQuota.append(value, unit);
            }

            setText(
                'leaveBannerMethod',
                formatCalculation(data.metode_hitung_hari)
            );

            setText(
                'leaveBannerSubmission',
                formatSubmission(data)
            );

            setText(
                'leaveBannerAttachment',
                data.wajib_lampiran ? 'Wajib' : 'Opsional'
            );

            setText(
                'policyDescription',
                data.deskripsi || ''
            );

            setText(
                'policyQuota',
                formatQuota(data)
            );

            setText(
                'policyCalculation',
                formatCalculation(data.metode_hitung_hari)
            );

            setText(
                'policySubmission',
                formatSubmission(data)
            );

            setText(
                'policyMaximum',
                data.maksimal_hari_pengajuan === null
                    ? 'Sesuai ketentuan'
                    : `${data.maksimal_hari_pengajuan} hari`
            );

            setText(
                'policyEmployment',
                formatEmployment(data.minimal_masa_kerja_bulan)
            );

            setText(
                'policyAttachment',
                data.wajib_lampiran ? 'Wajib' : 'Opsional'
            );

            setText(
                'policyReference',
                data.dasar_peraturan
                    ? `Dasar peraturan: ${data.dasar_peraturan}`
                    : ''
            );

            attachmentStatus.textContent =
                data.wajib_lampiran ? 'Wajib' : 'Opsional';

            attachmentStatus.classList.toggle(
                'is-required',
                Boolean(data.wajib_lampiran)
            );

            attachmentHelp.textContent =
                data.wajib_lampiran
                    ? 'Lampiran wajib dilengkapi sebelum draft dikirim untuk persetujuan.'
                    : 'Lampiran dapat ditambahkan apabila diperlukan.';

            updateSelection();
        }

        let selectedStart = parseDate(startInput.value)
            ? startInput.value
            : '';

        let selectedEnd = parseDate(endInput.value)
            ? endInput.value
            : '';

        if (!selectedStart) {
            selectedEnd = '';
        }

        if (
            selectedStart &&
            selectedEnd &&
            selectedEnd < selectedStart
        ) {
            selectedEnd = '';
        }

        const todayDate = parseDate(today);

        const initialDate =
            parseDate(selectedStart) || todayDate;

        let currentYear = initialDate.getFullYear();
        let currentMonth = initialDate.getMonth();

        let selectionMode = selectedStart && !selectedEnd
            ? 'end'
            : 'start';

        function updateSelection() {
            startInput.value = selectedStart;
            endInput.value = selectedEnd;

            startLabel.textContent =
                formatDateLabel(selectedStart);

            endLabel.textContent =
                formatDateLabel(selectedEnd);

            startButton.classList.toggle(
                'is-active',
                selectionMode === 'start'
            );

            endButton.classList.toggle(
                'is-active',
                selectionMode === 'end'
            );

            startButton.setAttribute(
                'aria-pressed',
                selectionMode === 'start' ? 'true' : 'false'
            );

            endButton.setAttribute(
                'aria-pressed',
                selectionMode === 'end' ? 'true' : 'false'
            );

            if (selectionMode === 'end') {
                calendarInstruction.textContent =
                    'Sekarang pilih tanggal selesai cuti.';
            } else if (selectedStart && selectedEnd) {
                calendarInstruction.textContent =
                    'Pilih tanggal baru untuk mengubah rentang cuti.';
            } else {
                calendarInstruction.textContent =
                    'Pilih tanggal mulai cuti terlebih dahulu.';
            }

            if (!selectedStart) {
                durationLabel.textContent =
                    'Belum ada tanggal dipilih';

                durationDescription.textContent =
                    'Pilih rentang tanggal pelaksanaan cuti.';

                return;
            }

            if (!selectedEnd) {
                durationLabel.textContent =
                    'Tanggal mulai sudah dipilih';

                durationDescription.textContent =
                    'Pilih tanggal selesai. Untuk cuti satu hari, pilih tanggal yang sama.';

                return;
            }

            const duration = calendarDays(
                selectedStart,
                selectedEnd
            );

            durationLabel.textContent =
                `${duration} hari kalender dalam rentang pilihan`;

            const data = policies[jenis.value];

            if (
                data &&
                data.metode_hitung_hari === 'hari_kerja'
            ) {
                durationDescription.textContent =
                    'Jumlah hari cuti yang dibebankan ke kuota akan dihitung berdasarkan kalender kerja.';
            } else if (
                data &&
                data.metode_hitung_hari === 'hari_kalender'
            ) {
                durationDescription.textContent =
                    'Perhitungan cuti menggunakan hari kalender, termasuk akhir pekan dan hari libur.';
            } else {
                durationDescription.textContent =
                    'Jumlah hari cuti resmi dihitung saat draft disimpan.';
            }
        }

        function scrollToDate(value, smooth = true) {
            if (!value) {
                return;
            }

            const button = Array.from(
                calendarTrack.querySelectorAll('[data-date]')
            ).find(function (item) {
                return item.dataset.date === value;
            });

            if (!button) {
                return;
            }

            const trackRect =
                calendarTrack.getBoundingClientRect();

            const buttonRect =
                button.getBoundingClientRect();

            const target =
                calendarTrack.scrollLeft +
                buttonRect.left -
                trackRect.left -
                (calendarTrack.clientWidth - button.clientWidth) / 2;

            calendarTrack.scrollTo({
                left: Math.max(0, target),
                behavior: smooth && !reducedMotion.matches
                    ? 'smooth'
                    : 'auto',
            });
        }

        function validStart(value) {
            const data = policies[jenis.value];
            if (!data) return false;
            return value < today ? Boolean(data.boleh_mundur) : value >= data.batas_awal;
        }

        function validDate(value) {
            return selectionMode === 'end' && selectedStart
                ? value >= selectedStart
                : validStart(value);
        }

        function updateMonthNavigation() {
            const minimumMonth =
                todayDate.getFullYear() * 12 +
                todayDate.getMonth();

            const visibleMonth =
                currentYear * 12 + currentMonth;

            previousMonth.disabled =
                !(policies[jenis.value]?.boleh_mundur) && visibleMonth <= minimumMonth;
        }

        const leaveHolidayDates = @json(\App\Support\HariLibur::daftarUntukPegawai($pegawaiKalender));
        const leaveOperator = @json(($pegawaiKalender->jenis_pegawai ?? 'pegawai') === 'operator');

        function renderCalendar(focusDate = null) {
            const previousScroll =
                calendarTrack.scrollLeft;

            calendarMonth.textContent =
                `${monthNames[currentMonth]} ${currentYear}`;

            const totalDays = new Date(
                currentYear,
                currentMonth + 1,
                0
            ).getDate();

            const fragment =
                document.createDocumentFragment();

            for (let day = 1; day <= totalDays; day++) {
                const date = new Date(
                    currentYear,
                    currentMonth,
                    day,
                    12
                );

                const value = formatDateValue(date);
                const dayOfWeek = date.getDay();

                const isWeekend =
                    Boolean(leaveHolidayDates[value]) || (!leaveOperator && (dayOfWeek === 0 || dayOfWeek === 6));


                const isStart =
                    value === selectedStart;

                const isEnd =
                    value === selectedEnd;

                const isRange =
                    selectedStart &&
                    selectedEnd &&
                    value > selectedStart &&
                    value < selectedEnd;

                const button =
                    document.createElement('button');

                button.type = 'button';

                button.className =
                    'leave-calendar-day';

                button.dataset.date = value;

                button.disabled = !validDate(value);

                button.classList.toggle(
                    'is-weekend',
                    isWeekend
                );

                button.classList.toggle(
                    'is-today',
                    value === today
                );

                button.classList.toggle(
                    'is-start',
                    isStart
                );

                button.classList.toggle(
                    'is-end',
                    isEnd
                );

                button.classList.toggle(
                    'is-range',
                    Boolean(isRange)
                );

                button.setAttribute(
                    'aria-label',
                    formatFullDate(value)
                );

                button.setAttribute(
                    'aria-pressed',
                    isStart || isEnd || isRange
                        ? 'true'
                        : 'false'
                );

                const name =
                    document.createElement('span');

                name.className =
                    'leave-calendar-day-name';

                name.textContent =
                    dayNames[dayOfWeek];

                const number =
                    document.createElement('span');

                number.className =
                    'leave-calendar-day-number';

                number.textContent = day;

                const label =
                    document.createElement('span');

                label.className =
                    'leave-calendar-day-month';

                if (isStart && isEnd) {
                    label.textContent = '1 Hari';
                } else if (isStart) {
                    label.textContent = 'Mulai';
                } else if (isEnd) {
                    label.textContent = 'Selesai';
                } else if (value === today) {
                    label.textContent = 'Hari Ini';
                } else {
                    label.textContent =
                        shortMonths[currentMonth];
                }

                button.append(
                    name,
                    number,
                    label
                );

                fragment.appendChild(button);
            }

            calendarTrack.replaceChildren(fragment);

            calendarTrack.scrollLeft = previousScroll;

            updateMonthNavigation();

            if (focusDate) {
                requestAnimationFrame(function () {
                    scrollToDate(focusDate, false);
                });
            }
        }

        function refreshCalendarSelection() {
            const buttons =
                calendarTrack.querySelectorAll('[data-date]');

            buttons.forEach(function (button) {
                const value = button.dataset.date;
                button.disabled = !validDate(value);

                const isStart =
                    value === selectedStart;

                const isEnd =
                    value === selectedEnd;

                const isRange =
                    selectedStart &&
                    selectedEnd &&
                    value > selectedStart &&
                    value < selectedEnd;

                button.classList.toggle(
                    'is-start',
                    isStart
                );

                button.classList.toggle(
                    'is-end',
                    isEnd
                );

                button.classList.toggle(
                    'is-range',
                    Boolean(isRange)
                );

                button.setAttribute(
                    'aria-pressed',
                    isStart || isEnd || isRange
                        ? 'true'
                        : 'false'
                );

                const label = button.querySelector(
                    '.leave-calendar-day-month'
                );

                if (isStart && isEnd) {
                    label.textContent = '1 Hari';
                } else if (isStart) {
                    label.textContent = 'Mulai';
                } else if (isEnd) {
                    label.textContent = 'Selesai';
                } else if (value === today) {
                    label.textContent = 'Hari Ini';
                } else {
                    label.textContent =
                        shortMonths[currentMonth];
                }
            });
        }

        function selectDate(value) {
            if (!parseDate(value) || !validDate(value)) {
                return;
            }

            calendarError.textContent = '';

            if (selectionMode === 'start') {
                selectedStart = value;
                selectedEnd = '';
                selectionMode = 'end';
            } else {
                if (!selectedStart) {
                    selectedStart = value;
                    selectedEnd = '';
                    selectionMode = 'end';
                } else {
                    if (value < selectedStart) {
                        selectedEnd = selectedStart;
                        selectedStart = value;
                    } else {
                        selectedEnd = value;
                    }

                    selectionMode = 'start';
                }
            }

            updateSelection();
            refreshCalendarSelection();
        }

        function changeMonth(offset) {
            const target = new Date(
                currentYear,
                currentMonth + offset,
                1,
                12
            );

            const targetMonth =
                target.getFullYear() * 12 +
                target.getMonth();

            const minimumMonth =
                todayDate.getFullYear() * 12 +
                todayDate.getMonth();

            if (targetMonth < minimumMonth && !policies[jenis.value]?.boleh_mundur) {
                return;
            }

            currentYear = target.getFullYear();
            currentMonth = target.getMonth();

            calendarTrack.scrollLeft = 0;

            renderCalendar();
        }

        function navigateToDate(value) {
            const date = parseDate(value);

            if (!date) {
                return;
            }

            currentYear = date.getFullYear();
            currentMonth = date.getMonth();

            renderCalendar(value);
        }

        function resetCalendar() {
            selectedStart = '';
            selectedEnd = '';
            selectionMode = 'start';

            calendarError.textContent = '';

            currentYear = todayDate.getFullYear();
            currentMonth = todayDate.getMonth();

            updateSelection();
            renderCalendar(today);
        }

        calendarTrack.addEventListener(
            'click',
            function (event) {
                const button = event.target.closest(
                    '.leave-calendar-day'
                );

                if (!button || button.disabled) {
                    return;
                }

                selectDate(button.dataset.date);
            }
        );

        previousMonth.addEventListener(
            'click',
            function () {
                changeMonth(-1);
            }
        );

        nextMonth.addEventListener(
            'click',
            function () {
                changeMonth(1);
            }
        );

        todayButton.addEventListener(
            'click',
            function () {
                navigateToDate(today);
            }
        );

        resetButton.addEventListener(
            'click',
            resetCalendar
        );

        startButton.addEventListener(
            'click',
            function () {
                selectionMode = 'start';

                updateSelection();
                refreshCalendarSelection();

                if (selectedStart) {
                    navigateToDate(selectedStart);
                }
            }
        );

        endButton.addEventListener(
            'click',
            function () {
                selectionMode = selectedStart
                    ? 'end'
                    : 'start';

                updateSelection();
                refreshCalendarSelection();

                if (selectedEnd) {
                    navigateToDate(selectedEnd);
                } else if (selectedStart) {
                    navigateToDate(selectedStart);
                }
            }
        );

        calendarTrack.addEventListener(
            'wheel',
            function (event) {
                if (
                    event.shiftKey ||
                    Math.abs(event.deltaX) >
                    Math.abs(event.deltaY)
                ) {
                    return;
                }

                if (
                    calendarTrack.scrollWidth <=
                    calendarTrack.clientWidth
                ) {
                    return;
                }

                const maxScroll =
                    calendarTrack.scrollWidth -
                    calendarTrack.clientWidth;

                const canScroll =
                    event.deltaY > 0
                        ? calendarTrack.scrollLeft < maxScroll - 1
                        : calendarTrack.scrollLeft > 1;

                if (!canScroll) {
                    return;
                }

                event.preventDefault();

                calendarTrack.scrollLeft += event.deltaY;
            },
            { passive: false }
        );

        function updateCharacterCount() {
            characterCount.textContent =
                `${numberFormatter.format(alasan.value.length)} / 10.000 karakter`;
        }

        function formatFileSize(bytes) {
            if (bytes >= 1024 * 1024) {
                return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
            }

            return `${Math.max(1, Math.round(bytes / 1024))} KB`;
        }

        function resetUpload() {
            lampiran.value = '';

            uploadArea.classList.remove(
                'has-file',
                'is-invalid',
                'is-dragging'
            );

            uploadTitle.textContent =
                'Pilih Dokumen';

            uploadDescription.textContent =
                'Klik atau seret file ke area ini';

            uploadIcon.className =
                'fa-solid fa-cloud-arrow-up';

            uploadError.textContent = '';

            removeFile.hidden = true;

            lampiran.setCustomValidity('');
        }

        function rejectFile(message) {
            resetUpload();

            uploadArea.classList.add(
                'is-invalid'
            );

            uploadError.textContent = message;

            lampiran.setCustomValidity(message);

            removeFile.hidden = false;
        }

        function updateUpload() {
            const file = lampiran.files[0];

            if (!file) {
                resetUpload();
                return;
            }

            const extension = file.name
                .split('.')
                .pop()
                .toLowerCase();

            const allowedExtensions = [
                'pdf',
                'jpg',
                'jpeg',
                'png',
            ];

            if (!allowedExtensions.includes(extension)) {
                rejectFile(
                    'Format file harus PDF, JPG, JPEG, atau PNG.'
                );

                return;
            }

            if (file.size > 10 * 1024 * 1024) {
                rejectFile(
                    'Ukuran lampiran tidak boleh melebihi 10 MB.'
                );

                return;
            }

            if (file.size === 0) {
                rejectFile(
                    'File yang dipilih tidak memiliki isi.'
                );

                return;
            }

            lampiran.setCustomValidity('');

            uploadArea.classList.remove(
                'is-invalid',
                'is-dragging'
            );

            uploadArea.classList.add(
                'has-file'
            );

            uploadTitle.textContent =
                file.name;

            uploadDescription.textContent =
                `${formatFileSize(file.size)} · File siap diunggah`;

            uploadIcon.className =
                'fa-solid fa-file-circle-check';

            uploadError.textContent = '';

            removeFile.hidden = false;
        }

        uploadArea.addEventListener(
            'dragover',
            function (event) {
                event.preventDefault();

                uploadArea.classList.add(
                    'is-dragging'
                );
            }
        );

        uploadArea.addEventListener(
            'dragleave',
            function (event) {
                if (
                    !uploadArea.contains(
                        event.relatedTarget
                    )
                ) {
                    uploadArea.classList.remove(
                        'is-dragging'
                    );
                }
            }
        );

        uploadArea.addEventListener(
            'drop',
            function (event) {
                event.preventDefault();

                uploadArea.classList.remove(
                    'is-dragging'
                );

                const files =
                    event.dataTransfer?.files;

                if (!files || files.length === 0) {
                    return;
                }

                if (files.length > 1) {
                    rejectFile(
                        'Hanya satu lampiran yang dapat diunggah.'
                    );

                    return;
                }

                try {
                    lampiran.files = files;

                    updateUpload();
                } catch (error) {
                    uploadError.textContent =
                        'Silakan pilih file melalui tombol unggah.';
                }
            }
        );

        jenis.addEventListener(
            'change',
            function () {
                if (selectedStart && !validStart(selectedStart)) {
                    resetCalendar();
                }
                updatePolicy();
                renderCalendar(selectedStart || today);
            }
        );

        alasan.addEventListener(
            'input',
            updateCharacterCount
        );

        lampiran.addEventListener(
            'change',
            updateUpload
        );

        removeFile.addEventListener(
            'click',
            resetUpload
        );

        form.addEventListener(
            'submit',
            function (event) {
                calendarError.textContent = '';

                let error = '';

                if (!selectedStart) {
                    error =
                        'Silakan pilih tanggal mulai cuti.';
                } else if (!selectedEnd) {
                    error =
                        'Silakan pilih tanggal selesai cuti.';
                } else if (
                    !validStart(selectedStart)
                ) {
                    error =
                        'Tanggal mulai tidak memenuhi batas pengajuan jenis cuti.';
                } else if (
                    selectedEnd < selectedStart
                ) {
                    error =
                        'Tanggal selesai tidak boleh sebelum tanggal mulai.';
                } else if (
                    calendarDays(
                        selectedStart,
                        selectedEnd
                    ) > 366
                ) {
                    error =
                        'Rentang pengajuan tidak boleh melebihi 366 hari kalender.';
                }

                if (error) {
                    event.preventDefault();

                    calendarError.textContent = error;

                    calendarSection.scrollIntoView({
                        behavior: reducedMotion.matches
                            ? 'auto'
                            : 'smooth',
                        block: 'center',
                    });

                    return;
                }

                if (!form.checkValidity()) {
                    event.preventDefault();

                    form.reportValidity();

                    return;
                }

                saveButton.disabled = true;

                saveButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
            }
        );

        window.addEventListener(
            'pageshow',
            function () {
                saveButton.disabled = false;

                saveButton.innerHTML =
                    originalSaveButton;
            }
        );

        updatePolicy();
        updateSelection();
        updateCharacterCount();

        renderCalendar(
            selectedStart || today
        );
    });
</script>
@endpush
