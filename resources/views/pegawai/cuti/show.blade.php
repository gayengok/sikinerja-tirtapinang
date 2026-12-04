@extends(auth()->user()->role === 'pegawai' ? 'layouts.apps' : 'layouts.app')

@section('title', 'Detail Pengajuan Cuti')

@push('styles')
<style>
    .leave-detail-page {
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

    .leave-detail-page * {
        box-sizing: border-box;
    }

    .leave-detail-page button,
    .leave-detail-page textarea {
        font-family: inherit;
    }

    .leave-detail-banner {
        background: var(--leave-primary);
        color: #fff;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 16px;
    }

    .leave-detail-banner-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .leave-detail-banner-heading {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

    .leave-detail-banner-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 50px;
        height: 50px;
        flex-shrink: 0;
        background: rgba(255, 255, 255, .15);
        border-radius: 13px;
        font-size: 22px;
    }

    .leave-detail-number {
        display: block;
        font-size: 12px;
        color: #dbeafe;
        margin-bottom: 6px;
        overflow-wrap: anywhere;
    }

    .leave-detail-banner-title {
        color: #fff;
        font-size: 21px;
        font-weight: 700;
        line-height: 1.4;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .leave-detail-banner-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 13px;
        border: 1px solid rgba(255, 255, 255, .2);
        background: rgba(255, 255, 255, .15);
        color: #fff;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 600;
        text-align: center;
    }

    .leave-detail-banner-body {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr);
        align-items: center;
        gap: 24px;
        padding-top: 20px;
        margin-top: 20px;
        border-top: 1px solid rgba(255, 255, 255, .2);
    }

    .leave-detail-period-label {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #dbeafe;
        font-size: 12px;
        margin-bottom: 9px;
    }

    .leave-detail-period-value {
        display: block;
        font-size: 21px;
        line-height: 1.5;
        font-weight: 700;
        color: #fff;
    }

    .leave-detail-period-caption {
        display: block;
        color: #dbeafe;
        font-size: 11px;
        line-height: 1.6;
        margin-top: 7px;
    }

    .leave-detail-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    .leave-detail-stat {
        min-width: 0;
        padding: 16px 10px;
        background: rgba(255, 255, 255, .12);
        border: 1px solid rgba(255, 255, 255, .12);
        border-radius: 11px;
        text-align: center;
    }

    .leave-detail-stat-label {
        display: block;
        color: #dbeafe;
        font-size: 11px;
        margin-bottom: 8px;
    }

    .leave-detail-stat-value {
        display: block;
        color: #fff;
        font-size: 29px;
        font-weight: 700;
        line-height: 1.2;
    }

    .leave-detail-stat-unit {
        display: block;
        color: #dbeafe;
        font-size: 10px;
        margin-top: 5px;
    }

    .leave-detail-stat-approved .leave-detail-stat-value {
        color: #bbf7d0;
    }

    .leave-detail-stat-rejected .leave-detail-stat-value {
        color: #fecaca;
    }

    .leave-detail-panel {
        background: #fff;
        border: 1px solid var(--leave-border);
        border-radius: 14px;
        margin-bottom: 16px;
        min-width: 0;
        overflow: hidden;
    }

    .leave-detail-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 20px;
    }

    .leave-detail-panel-heading {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }

    .leave-detail-panel-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 39px;
        height: 39px;
        flex-shrink: 0;
        background: var(--leave-light);
        color: var(--leave-primary);
        border-radius: 10px;
        font-size: 16px;
    }

    .leave-detail-panel-header h2 {
        color: var(--leave-text);
        font-size: 15px;
        font-weight: 700;
        margin: 0;
    }

    .leave-detail-panel-header p {
        color: var(--leave-muted);
        font-size: 11px;
        line-height: 1.6;
        margin: 4px 0 0;
    }

    .leave-detail-panel-body {
        min-width: 0;
        padding: 0 20px 20px;
    }

    .leave-detail-information-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .leave-detail-information-item {
        min-width: 0;
        background: #f8fafc;
        border: 1px solid #edf2f7;
        border-radius: 10px;
        padding: 14px;
    }

    .leave-detail-information-item span {
        display: block;
        color: var(--leave-muted);
        font-size: 11px;
        margin-bottom: 7px;
    }

    .leave-detail-information-item strong {
        display: block;
        color: var(--leave-text);
        font-size: 13px;
        line-height: 1.6;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .leave-detail-field-label {
        display: block;
        color: var(--leave-text);
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 9px;
    }

    .leave-detail-reason {
        background: #f8fafc;
        border: 1px solid #edf2f7;
        border-radius: 10px;
        padding: 15px;
        color: #475569;
        font-size: 13px;
        line-height: 1.8;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        margin-bottom: 18px;
    }

    .leave-detail-attachment {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 13px;
        border: 1px solid var(--leave-border);
        border-radius: 10px;
    }

    .leave-detail-attachment-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        background: #f1f5f9;
        color: var(--leave-muted);
        border-radius: 9px;
        flex-shrink: 0;
    }

    .leave-detail-attachment.has-file {
        background: #f0fdf4;
        border-color: #dcfce7;
    }

    .leave-detail-attachment.has-file .leave-detail-attachment-icon {
        background: #dcfce7;
        color: #15803d;
    }

    .leave-detail-attachment strong {
        display: block;
        color: var(--leave-text);
        font-size: 12px;
        font-weight: 600;
    }

    .leave-detail-attachment p {
        color: var(--leave-muted);
        font-size: 11px;
        line-height: 1.6;
        margin: 4px 0 0;
    }

    .leave-detail-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 6px 9px;
        border-radius: 7px;
        font-size: 10px;
        font-weight: 600;
        line-height: 1.5;
        text-align: center;
    }

    .leave-tone-success {
        background: #dcfce7;
        color: #15803d;
    }

    .leave-tone-warning {
        background: #fef3c7;
        color: #a16207;
    }

    .leave-tone-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .leave-tone-info {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .leave-tone-neutral {
        background: #f1f5f9;
        color: #64748b;
    }

    .leave-detail-timeline {
        position: relative;
        display: flex;
        flex-direction: column;
        padding-top: 3px;
    }

    .leave-timeline-item {
        position: relative;
        display: grid;
        grid-template-columns: 34px minmax(0, 1fr);
        align-items: start;
        gap: 14px;
        padding-bottom: 24px;
    }

    .leave-timeline-item:not(:last-child)::before {
        content: '';
        position: absolute;
        top: 34px;
        bottom: 0;
        left: 16px;
        width: 2px;
        background: #e2e8f0;
    }

    .leave-timeline-item:last-child {
        padding-bottom: 0;
    }

    .leave-timeline-marker {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        font-size: 13px;
    }

    .leave-timeline-marker.is-current {
        box-shadow: 0 0 0 4px #fffbeb;
    }

    .leave-timeline-content {
        min-width: 0;
        padding-top: 2px;
    }

    .leave-timeline-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 5px;
    }

    .leave-timeline-heading h3 {
        color: var(--leave-text);
        font-size: 13px;
        line-height: 1.6;
        font-weight: 700;
        margin: 0;
    }

    .leave-timeline-description {
        color: var(--leave-muted);
        font-size: 12px;
        line-height: 1.7;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .leave-timeline-approver {
        color: #475569;
        font-size: 12px;
        line-height: 1.6;
        margin: 3px 0 0;
        overflow-wrap: anywhere;
    }

    .leave-timeline-counts {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 14px;
        margin-top: 10px;
    }

    .leave-timeline-count {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 500;
    }

    .leave-timeline-count.approved {
        color: #15803d;
    }

    .leave-timeline-count.rejected {
        color: #b91c1c;
    }

    .leave-timeline-note {
        background: #f8fafc;
        border: 1px solid #edf2f7;
        border-radius: 9px;
        padding: 11px 13px;
        margin-top: 11px;
    }

    .leave-timeline-note span {
        display: block;
        color: var(--leave-muted);
        font-size: 10px;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .leave-timeline-note p {
        color: #475569;
        font-size: 12px;
        line-height: 1.7;
        margin: 0;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .leave-detail-date-count {
        background: #f1f5f9;
        color: #64748b;
        border-radius: 7px;
        padding: 7px 10px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .leave-date-navigation {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .leave-date-arrow {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0;
        border: 1px solid var(--leave-border);
        border-radius: 8px;
        background: #fff;
        color: var(--leave-primary);
        font-size: 12px;
        cursor: pointer;
    }

    .leave-date-arrow:hover:not(:disabled) {
        background: var(--leave-light);
    }

    .leave-date-arrow:disabled {
        opacity: .35;
        cursor: not-allowed;
    }

    .leave-detail-date-track {
        display: flex;
        align-items: stretch;
        gap: 10px;
        width: 100%;
        min-width: 0;
        overflow-x: auto;
        padding: 2px 1px 12px;
        scrollbar-width: thin;
        scrollbar-color: #c5d7e4 transparent;
        scroll-behavior: smooth;
        overscroll-behavior-x: contain;
        touch-action: pan-x pan-y;
    }

    .leave-detail-date-track::-webkit-scrollbar {
        height: 6px;
    }

    .leave-detail-date-track::-webkit-scrollbar-thumb {
        background: #c5d7e4;
        border-radius: 20px;
    }

    .leave-detail-date {
        display: flex;
        flex: 0 0 108px;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-width: 108px;
        min-height: 145px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 13px 8px;
        text-align: center;
    }

    .leave-detail-date.leave-tone-success {
        background: #f0fdf4;
        border-color: #bbf7d0;
    }

    .leave-detail-date.leave-tone-warning {
        background: #fffbeb;
        border-color: #fde68a;
    }

    .leave-detail-date.leave-tone-danger {
        background: #fef2f2;
        border-color: #fecaca;
    }

    .leave-detail-date.leave-tone-info {
        background: #eff6ff;
        border-color: #bfdbfe;
    }

    .leave-detail-date.leave-tone-neutral {
        background: #f8fafc;
        border-color: #e2e8f0;
    }

    .leave-detail-date-day {
        font-size: 11px;
        font-weight: 600;
    }

    .leave-detail-date-number {
        font-size: 29px;
        line-height: 1.1;
        font-weight: 700;
    }

    .leave-detail-date-month {
        font-size: 11px;
    }

    .leave-detail-date-icon {
        font-size: 16px;
        margin-top: 4px;
    }

    .leave-detail-date-label {
        font-size: 10px;
        line-height: 1.5;
        font-weight: 600;
    }

    .leave-detail-date-legend {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 9px 17px;
        margin-top: 12px;
    }

    .leave-detail-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        color: var(--leave-muted);
    }

    .leave-detail-legend-dot {
        width: 9px;
        height: 9px;
        flex-shrink: 0;
        border-radius: 3px;
    }

    .leave-detail-date-note {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        background: #f8fafc;
        border: 1px solid #edf2f7;
        border-radius: 9px;
        padding: 11px 13px;
        color: var(--leave-muted);
        font-size: 11px;
        line-height: 1.7;
        margin-top: 14px;
    }

    .leave-detail-date-note i {
        color: var(--leave-primary);
        margin-top: 3px;
        flex-shrink: 0;
    }

    .leave-detail-documents {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .leave-detail-document {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        padding: 14px;
        border: 1px solid var(--leave-border);
        border-radius: 11px;
    }

    .leave-detail-document-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 43px;
        height: 43px;
        flex-shrink: 0;
        background: #fef2f2;
        color: #dc2626;
        border-radius: 10px;
        font-size: 20px;
    }

    .leave-detail-document-content {
        flex: 1;
        min-width: 0;
    }

    .leave-detail-document-content strong {
        display: block;
        color: var(--leave-text);
        font-size: 12px;
        line-height: 1.6;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .leave-detail-document-content p {
        color: var(--leave-muted);
        font-size: 11px;
        line-height: 1.6;
        margin: 4px 0 0;
        overflow-wrap: anywhere;
    }

    .leave-detail-document-download {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        flex-shrink: 0;
        background: var(--leave-light);
        color: var(--leave-primary);
        border-radius: 9px;
        text-decoration: none;
        font-size: 14px;
        transition: background .2s ease;
    }

    .leave-detail-document-download:hover {
        background: var(--leave-primary);
        color: #fff;
    }

    .leave-detail-document.is-unavailable {
        background: #f8fafc;
    }

    .leave-detail-document.is-unavailable .leave-detail-document-icon {
        background: #f1f5f9;
        color: #94a3b8;
    }

    .leave-detail-document-unavailable {
        color: #94a3b8;
        font-size: 15px;
        flex-shrink: 0;
    }

    .leave-detail-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 120px;
        padding: 20px;
        background: #f8fafc;
        border: 1px dashed #dbe3eb;
        border-radius: 11px;
        text-align: center;
    }

    .leave-detail-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        background: var(--leave-light);
        color: var(--leave-primary);
        border-radius: 11px;
        font-size: 18px;
    }

    .leave-detail-empty strong {
        color: var(--leave-text);
        font-size: 12px;
        font-weight: 600;
    }

    .leave-detail-empty p {
        color: var(--leave-muted);
        font-size: 11px;
        line-height: 1.7;
        margin: 0;
        max-width: 420px;
    }

    .leave-detail-action-notice {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 15px;
    }

    .leave-detail-action-notice i {
        margin-top: 3px;
        font-size: 16px;
        flex-shrink: 0;
    }

    .leave-detail-action-notice strong {
        display: block;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.6;
    }

    .leave-detail-action-notice p {
        font-size: 12px;
        line-height: 1.7;
        margin: 4px 0 0;
    }

    .leave-detail-action-buttons {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
    }

    .leave-detail-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 43px;
        padding: 11px 18px;
        border: 1px solid transparent;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.5;
        text-decoration: none;
        cursor: pointer;
        transition: background .2s ease,
            border-color .2s ease;
    }

    .leave-detail-button-primary {
        background: var(--leave-primary);
        color: #fff;
    }

    .leave-detail-button-primary:hover {
        background: var(--leave-primary-dark);
        color: #fff;
    }

    .leave-detail-button-outline {
        background: #fff;
        border-color: #c9dfea;
        color: var(--leave-primary);
    }

    .leave-detail-button-outline:hover {
        background: var(--leave-light);
        color: var(--leave-primary-dark);
    }

    .leave-detail-button-secondary {
        background: #fff;
        border-color: var(--leave-border);
        color: #64748b;
    }

    .leave-detail-button-secondary:hover {
        background: #f8fafc;
        color: #334155;
    }

    .leave-detail-button-danger {
        background: #dc2626;
        color: #fff;
    }

    .leave-detail-button-danger:hover {
        background: #b91c1c;
        color: #fff;
    }

    .leave-detail-button-danger-outline {
        background: #fff;
        border-color: #fecaca;
        color: #dc2626;
    }

    .leave-detail-button-danger-outline:hover {
        background: #fef2f2;
        color: #b91c1c;
    }

    .leave-detail-button:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    .leave-detail-back {
        display: flex;
        justify-content: flex-end;
        margin-top: 16px;
    }

    .leave-detail-back .leave-detail-button {
        min-width: 140px;
    }

    .leave-detail-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 14px 16px;
        border: 1px solid transparent;
        border-radius: 11px;
        font-size: 12px;
        line-height: 1.7;
        margin-bottom: 16px;
    }

    .leave-detail-alert > i {
        margin-top: 3px;
        flex-shrink: 0;
    }

    .leave-detail-alert-success {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #166534;
    }

    .leave-detail-alert-error {
        background: #fef2f2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    .leave-detail-alert ul {
        margin: 6px 0 0;
        padding-left: 17px;
    }

    .leave-detail-dialog {
        width: min(460px, calc(100% - 32px));
        max-height: calc(100dvh - 40px);
        padding: 0;
        border: 1px solid var(--leave-border);
        border-radius: 16px;
        background: #fff;
        color: var(--leave-text);
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(15, 23, 42, .2);
    }

    .leave-detail-dialog::backdrop {
        background: rgba(15, 23, 42, .55);
        backdrop-filter: blur(2px);
    }

    .leave-detail-dialog-content {
        padding: 24px;
    }

    .leave-detail-dialog-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .leave-detail-dialog-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 13px;
        font-size: 21px;
    }

    .leave-detail-dialog-close {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border: 0;
        border-radius: 8px;
        background: #f1f5f9;
        color: #64748b;
        cursor: pointer;
    }

    .leave-detail-dialog h3 {
        color: var(--leave-text);
        font-size: 18px;
        font-weight: 700;
        margin: 0 0 9px;
    }

    .leave-detail-dialog-description {
        color: var(--leave-muted);
        font-size: 13px;
        line-height: 1.8;
        margin: 0 0 17px;
    }

    .leave-detail-dialog-summary {
        background: #f8fafc;
        border: 1px solid var(--leave-border);
        border-radius: 10px;
        padding: 13px;
        margin-bottom: 17px;
    }

    .leave-detail-dialog-summary strong {
        display: block;
        color: var(--leave-text);
        font-size: 13px;
        font-weight: 600;
    }

    .leave-detail-dialog-summary p {
        color: var(--leave-muted);
        font-size: 12px;
        line-height: 1.6;
        margin: 5px 0 0;
    }

    .leave-detail-dialog-textarea {
        width: 100%;
        min-height: 115px;
        resize: vertical;
        padding: 12px;
        background: #f8fafc;
        border: 1px solid #dbe3eb;
        border-radius: 9px;
        color: var(--leave-text);
        font-size: 13px;
        line-height: 1.7;
        outline: none;
    }

    .leave-detail-dialog-textarea:focus {
        background: #fff;
        border-color: var(--leave-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .1);
    }

    .leave-detail-dialog-counter {
        display: block;
        text-align: right;
        color: var(--leave-muted);
        font-size: 10px;
        margin-top: 5px;
    }

    .leave-detail-dialog-actions {
        display: grid;
        grid-template-columns: 1fr 1.5fr;
        gap: 9px;
        margin-top: 20px;
    }

    .leave-detail-dialog-actions .leave-detail-button {
        width: 100%;
        padding-left: 10px;
        padding-right: 10px;
    }

    .leave-detail-dialog-error {
        color: #b91c1c;
        font-size: 12px;
        line-height: 1.7;
        margin-top: 8px;
    }

    .leave-detail-dialog-error:empty {
        display: none;
    }

    @media (min-width: 1200px) {
        .leave-detail-banner {
            padding: 26px 28px;
        }

        .leave-detail-date {
            flex-basis: 115px;
            min-width: 115px;
        }
    }

    @media (max-width: 991.98px) {
        .leave-detail-banner-body {
            grid-template-columns: 1fr;
            gap: 17px;
        }

        .leave-detail-documents {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767.98px) {
        .leave-detail-page {
            padding: 72px 16px 100px;
        }

        .leave-detail-banner {
            padding: 18px;
            border-radius: 13px;
            margin-bottom: 13px;
        }

        .leave-detail-banner-top {
            flex-wrap: wrap;
            gap: 12px;
        }

        .leave-detail-banner-heading {
            gap: 10px;
            width: 100%;
        }

        .leave-detail-banner-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            font-size: 18px;
        }

        .leave-detail-number {
            font-size: 10px;
        }

        .leave-detail-banner-title {
            font-size: 17px;
        }

        .leave-detail-banner-status {
            font-size: 10px;
            padding: 7px 10px;
        }

        .leave-detail-banner-body {
            margin-top: 15px;
            padding-top: 15px;
            gap: 15px;
        }

        .leave-detail-period-label {
            font-size: 11px;
        }

        .leave-detail-period-value {
            font-size: 17px;
        }

        .leave-detail-period-caption {
            font-size: 10px;
        }

        .leave-detail-stats {
            gap: 7px;
        }

        .leave-detail-stat {
            padding: 12px 6px;
            border-radius: 9px;
        }

        .leave-detail-stat-label {
            font-size: 10px;
            margin-bottom: 6px;
        }

        .leave-detail-stat-value {
            font-size: 24px;
        }

        .leave-detail-panel {
            border-radius: 12px;
            margin-bottom: 13px;
        }

        .leave-detail-panel-header {
            padding: 15px;
            gap: 9px;
        }

        .leave-detail-panel-heading {
            gap: 9px;
        }

        .leave-detail-panel-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            font-size: 14px;
        }

        .leave-detail-panel-header h2 {
            font-size: 14px;
        }

        .leave-detail-panel-header p {
            font-size: 10px;
        }

        .leave-detail-panel-body {
            padding: 0 15px 15px;
        }

        .leave-detail-information-grid {
            gap: 8px;
            margin-bottom: 15px;
        }

        .leave-detail-information-item {
            padding: 11px;
        }

        .leave-detail-information-item span {
            font-size: 10px;
        }

        .leave-detail-information-item strong {
            font-size: 11px;
        }

        .leave-detail-reason {
            font-size: 12px;
            padding: 12px;
        }

        .leave-timeline-item {
            grid-template-columns: 30px minmax(0, 1fr);
            gap: 10px;
            padding-bottom: 21px;
        }

        .leave-timeline-marker {
            width: 30px;
            height: 30px;
            font-size: 12px;
        }

        .leave-timeline-item:not(:last-child)::before {
            top: 30px;
            left: 14px;
        }

        .leave-timeline-heading {
            flex-wrap: wrap;
            gap: 5px;
        }

        .leave-timeline-heading h3 {
            font-size: 12px;
        }

        .leave-timeline-description,
        .leave-timeline-approver {
            font-size: 11px;
        }

        .leave-timeline-note {
            padding: 10px;
        }

        .leave-timeline-note p {
            font-size: 11px;
        }

        .leave-detail-date-count {
            display: none;
        }

        .leave-date-arrow {
            width: 28px;
            height: 28px;
            font-size: 11px;
        }

        .leave-detail-date-track {
            gap: 8px;
        }

        .leave-detail-date {
            flex-basis: 88px;
            min-width: 88px;
            min-height: 127px;
            padding: 10px 6px;
            gap: 6px;
            border-radius: 10px;
        }

        .leave-detail-date-number {
            font-size: 25px;
        }

        .leave-detail-date-label {
            font-size: 9px;
        }

        .leave-detail-date-legend {
            gap: 8px 12px;
        }

        .leave-detail-legend-item {
            font-size: 10px;
        }

        .leave-detail-document {
            padding: 12px;
            gap: 10px;
        }

        .leave-detail-document-icon {
            width: 37px;
            height: 37px;
            font-size: 17px;
        }

        .leave-detail-action-notice {
            padding: 12px;
        }

        .leave-detail-action-notice strong {
            font-size: 12px;
        }

        .leave-detail-action-notice p {
            font-size: 11px;
        }

        .leave-detail-action-buttons {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .leave-detail-action-buttons .leave-detail-button {
            width: 100%;
            padding-left: 9px;
            padding-right: 9px;
        }

        .leave-detail-action-buttons .leave-action-full {
            grid-column: 1 / -1;
        }

        .leave-detail-back .leave-detail-button {
            width: 100%;
        }

        .leave-detail-dialog-content {
            padding: 20px;
        }

        .leave-detail-dialog-textarea {
            font-size: 16px;
        }
    }

    @media (max-width: 360px) {
        .leave-detail-page {
            padding-left: 12px;
            padding-right: 12px;
        }

        .leave-detail-banner {
            padding: 15px;
        }

        .leave-detail-panel-header {
            padding: 13px;
        }

        .leave-detail-panel-body {
            padding: 0 13px 13px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .leave-detail-date-track {
            scroll-behavior: auto;
        }

        .leave-detail-page * {
            transition: none !important;
        }
    }

    .leave-detail-document-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex-shrink: 0;
        margin-left: auto;
    }

    .leave-detail-document-actions .leave-detail-document-download {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        width: auto;
        height: auto;
        min-height: 36px;
        padding: 8px 12px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        text-decoration: none;
    }

    @media (max-width: 767.98px) {
        .leave-detail-document, .leave-detail-attachment {
            flex-wrap: wrap;
        }

        .leave-detail-document-actions {
            flex-basis: 100%;
        }
    }

    .leave-detail-documents {
        grid-template-columns: 1fr;
    }
    .leave-confirm-body { display: grid; gap: 14px; }
    .leave-confirm-subtitle { margin: 0 0 5px; font-size: 13px; font-weight: 700; color: var(--leave-text); }
    .leave-confirm-note { margin: 0; font-size: 13px; line-height: 1.7; color: var(--leave-muted); }
    .leave-confirm-approved { color: #15803d; }
    .leave-confirm-rejected { color: #b91c1c; }
    .leave-confirm-dates { list-style: none; padding: 0; margin: 0; }
    .leave-confirm-dates li { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 0; border-bottom: 1px solid var(--leave-border); font-size: 13px; }
    .leave-confirm-dates li span:last-child { font-weight: 600; flex-shrink: 0; }
    .leave-confirm-actions { display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap; }
    .leave-confirm-actions .leave-detail-button { white-space: nowrap; }
    @media (max-width: 600px) { .leave-confirm-body { gap: 12px; } .leave-confirm-actions { display: grid; grid-template-columns: 1fr; } .leave-confirm-actions .leave-detail-button { width: 100%; justify-content: center; } }
</style>
@endpush

@section('content')
@php
    $statusPengajuan = [
        'draft' => [
            'tone' => 'neutral',
            'icon' => 'fa-file-pen',
            'title' => 'Pengajuan masih berupa draft',
            'description' => 'Periksa kembali informasi pengajuan sebelum mengirimkannya untuk persetujuan.',
        ],
        'pending_atasan' => [
            'tone' => 'warning',
            'icon' => 'fa-clock',
            'title' => 'Menunggu persetujuan atasan',
            'description' => 'Pengajuan sedang menunggu pemeriksaan dan keputusan dari atasan langsung.',
        ],
        'pending_kepala_bagian' => [
            'tone' => 'warning',
            'icon' => 'fa-clock',
            'title' => 'Menunggu persetujuan kepala bagian',
            'description' => 'Pengajuan sedang menunggu pemeriksaan dan keputusan dari kepala bagian.',
        ],
        'pending_direktur' => [
            'tone' => 'warning',
            'icon' => 'fa-clock',
            'title' => 'Menunggu persetujuan direktur',
            'description' => 'Pengajuan sedang menunggu keputusan akhir dari direktur.',
        ],
        'pending_konfirmasi_pemohon' => [
            'tone' => 'warning',
            'icon' => 'fa-user-check',
            'title' => 'Menunggu konfirmasi pemohon',
            'description' => 'Direktur telah memberikan keputusan. Terima atau batalkan hasil persetujuan.',
        ],
        'pending_penerbitan_sk' => [
            'tone' => 'warning',
            'icon' => 'fa-file-pdf',
            'title' => 'Menunggu penerbitan SK',
            'description' => 'Pemohon telah menerima keputusan. Cuti belum resmi sampai SK diterbitkan.',
        ],
        'approved' => [
            'tone' => 'success',
            'icon' => 'fa-circle-check',
            'title' => 'Pengajuan telah disetujui',
            'description' => 'Seluruh hari cuti yang diajukan telah mendapatkan persetujuan akhir.',
        ],
        'partially_approved' => [
            'tone' => 'info',
            'icon' => 'fa-circle-half-stroke',
            'title' => 'Pengajuan disetujui sebagian',
            'description' => 'Sebagian tanggal cuti mendapatkan persetujuan. Periksa rincian tanggal dan dokumen resmi.',
        ],
        'rejected' => [
            'tone' => 'danger',
            'icon' => 'fa-circle-xmark',
            'title' => 'Pengajuan telah ditolak',
            'description' => 'Pengajuan tidak mendapatkan persetujuan. Silakan periksa riwayat dan catatan persetujuan.',
        ],
        'cancelled' => [
            'tone' => 'neutral',
            'icon' => 'fa-ban',
            'title' => 'Pengajuan telah dibatalkan',
            'description' => 'Pengajuan tidak lagi diproses dan riwayatnya tetap tersimpan.',
        ],
    ];

    $statusAktif = $statusPengajuan[$item->status] ?? [
        'tone' => 'neutral',
        'icon' => 'fa-circle-info',
        'title' => $item->status_label,
        'description' => 'Informasi status pengajuan cuti.',
    ];

    $statusPersetujuan = [
        'waiting' => [
            'tone' => 'neutral',
            'icon' => 'fa-hourglass',
        ],
        'pending' => [
            'tone' => 'warning',
            'icon' => 'fa-clock',
        ],
        'approved' => [
            'tone' => 'success',
            'icon' => 'fa-check',
        ],
        'partially_approved' => [
            'tone' => 'info',
            'icon' => 'fa-circle-half-stroke',
        ],
        'rejected' => [
            'tone' => 'danger',
            'icon' => 'fa-xmark',
        ],
        'skipped' => [
            'tone' => 'neutral',
            'icon' => 'fa-forward-step',
        ],
        'cancelled' => [
            'tone' => 'neutral',
            'icon' => 'fa-ban',
        ],
    ];

    $statusTanggal = [
        'pending' => [
            'label' => 'Menunggu',
            'tone' => 'warning',
            'icon' => 'fa-clock',
            'color' => '#f59e0b',
        ],
        'approved' => [
            'label' => 'Disetujui',
            'tone' => 'success',
            'icon' => 'fa-circle-check',
            'color' => '#22c55e',
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'tone' => 'danger',
            'icon' => 'fa-circle-xmark',
            'color' => '#ef4444',
        ],
        'excluded' => [
            'label' => 'Tidak Dihitung',
            'tone' => 'neutral',
            'icon' => 'fa-minus-circle',
            'color' => '#94a3b8',
        ],
        'cancelled' => [
            'label' => 'Dibatalkan',
            'tone' => 'neutral',
            'icon' => 'fa-ban',
            'color' => '#64748b',
        ],
    ];

    $isDraft = $item->status === 'draft';

    $isPending = in_array($item->status, [
        'pending_atasan',
        'pending_kepala_bagian',
        'pending_direktur',
        'pending_konfirmasi_pemohon',
        'pending_penerbitan_sk',
    ], true);

    $isFinal = in_array($item->status, [
        'approved',
        'partially_approved',
        'rejected',
    ], true);

    $details = $item->details
        ->sortBy('tanggal')
        ->values();

    $persetujuans = $item->persetujuans->values();

    $jumlahDiajukan = (int) $item->jumlah_hari_diajukan;

    $jumlahDisetujui = (int) $item->jumlah_hari_disetujui;

    $jumlahDitolak = $details
        ->where('status', 'rejected')
        ->count();

    $jumlahPerStatus = $details
        ->countBy('status');

    $mulai = $item->tanggal_mulai
        ->copy()
        ->locale('id');

    $selesai = $item->tanggal_selesai
        ->copy()
        ->locale('id');

    if ($mulai->isSameDay($selesai)) {
        $periode = $mulai->translatedFormat('j F Y');
    } elseif (
        $mulai->year === $selesai->year &&
        $mulai->month === $selesai->month
    ) {
        $periode = $mulai->format('j')
            . ' - '
            . $selesai->translatedFormat('j F Y');
    } else {
        $periode = $mulai->translatedFormat('j F Y')
            . ' - '
            . $selesai->translatedFormat('j F Y');
    }

    $tanggalPengajuan = $item->tanggal_pengajuan
        ? \Illuminate\Support\Carbon::parse($item->tanggal_pengajuan)
            ->locale('id')
            ->translatedFormat('j F Y')
        : 'Belum dikirim';

    $namaCuti = $item->jenisCuti?->nama
        ?? 'Pengajuan Cuti';

    $bolehUbah = $isDraft &&
        \Illuminate\Support\Facades\Route::has($prefix . 'edit');

    $bolehHapus = $isDraft &&
        \Illuminate\Support\Facades\Route::has($prefix . 'destroy');

    $bolehAjukan = $isDraft &&
        \Illuminate\Support\Facades\Route::has($prefix . 'ajukan');

    $bolehBatal = $isPending &&
        !in_array($item->status, ['pending_konfirmasi_pemohon', 'pending_penerbitan_sk'], true) &&
        !$item->skCutiTerbit &&
        \Illuminate\Support\Facades\Route::has($prefix . 'batal');
@endphp

<div class="leave-detail-page">

    @if($item->status === 'pending_konfirmasi_pemohon')
        <section class="leave-detail-panel">
            <div class="leave-detail-panel-header">
                <div class="leave-detail-panel-heading">
                    <span class="leave-detail-panel-icon">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </span>
                    <div>
                        <h2>Konfirmasi Hasil Persetujuan</h2>
                        <p>Periksa keputusan Direktur</p>
                    </div>
                </div>
            </div>
            <div class="leave-detail-panel-body leave-confirm-body">
                <p class="leave-confirm-note">Direktur menyetujui <strong>{{ $item->jumlah_hari_disetujui }} dari {{ $item->jumlah_hari_diajukan }} hari cuti.</strong></p>
                <div>
                    <h3 class="leave-confirm-subtitle">Rincian keputusan cuti</h3>
                    <ul class="leave-confirm-dates">
                        @foreach($details->whereIn('status', ['pending', 'rejected']) as $detail)
                            <li>
                                <span>{{ $detail->tanggal->copy()->locale('id')->translatedFormat('l, j F Y') }}</span>
                                @if($detail->status === 'pending')
                                    <span class="leave-confirm-approved"><i class="fa-solid fa-circle-check"></i> Disetujui</span>
                                @else
                                    <span class="leave-confirm-rejected"><i class="fa-solid fa-circle-xmark"></i> Ditolak</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
                <p class="leave-confirm-note"><i class="fa-solid fa-circle-info"></i> SK hanya akan diterbitkan untuk tanggal yang disetujui. Tanggal yang tidak dihitung sebagai cuti tidak ditampilkan di sini.</p>
                <div class="leave-confirm-actions">
                    <button type="button" class="leave-detail-button leave-detail-button-primary" data-leave-dialog="leaveAcceptDecisionDialog"><i class="fa-solid fa-check"></i> Terima Keputusan</button>
                    <button type="button" class="leave-detail-button leave-detail-button-danger-outline" data-leave-dialog="leaveRejectDecisionDialog"><i class="fa-solid fa-xmark"></i> Batalkan Pengajuan</button>
                </div>
            </div>
        </section>
        <dialog class="leave-detail-dialog" id="leaveAcceptDecisionDialog" aria-labelledby="leaveAcceptDecisionTitle">
            <div class="leave-detail-dialog-content">
                <div class="leave-detail-dialog-header">
                    <span class="leave-detail-dialog-icon leave-tone-info"><i class="fa-solid fa-check"></i></span>
                    <button type="button" class="leave-detail-dialog-close" data-leave-close aria-label="Tutup dialog"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <h3 id="leaveAcceptDecisionTitle">Terima hasil persetujuan?</h3>
                <p class="leave-detail-dialog-description">Pengajuan akan dilanjutkan ke penerbitan SK oleh Direktur.</p>
                <div class="leave-detail-dialog-summary"><strong>{{ $namaCuti }}</strong><p>{{ $item->jumlah_hari_disetujui }} dari {{ $item->jumlah_hari_diajukan }} hari disetujui</p><ul class="leave-confirm-dates">@foreach($details->where('status', 'pending') as $detail)<li><span>{{ $detail->tanggal->copy()->locale('id')->translatedFormat('l, j F Y') }}</span><span class="leave-confirm-approved"><i class="fa-solid fa-check"></i></span></li>@endforeach</ul></div>
                <form method="POST" action="{{ route($prefix . 'konfirmasi', $item->id) }}" data-leave-action-form>
                    @csrf
                    <input type="hidden" name="keputusan" value="terima">
                    <div class="leave-detail-dialog-actions">
                        <button type="button" class="leave-detail-button leave-detail-button-secondary" data-leave-close>Kembali</button>
                        <button type="submit" class="leave-detail-button leave-detail-button-primary" data-loading-text="Memproses...">Ya, Terima</button>
                    </div>
                </form>
            </div>
        </dialog>
        <dialog class="leave-detail-dialog" id="leaveRejectDecisionDialog" aria-labelledby="leaveRejectDecisionTitle">
            <div class="leave-detail-dialog-content">
                <div class="leave-detail-dialog-header">
                    <span class="leave-detail-dialog-icon leave-tone-danger"><i class="fa-solid fa-xmark"></i></span>
                    <button type="button" class="leave-detail-dialog-close" data-leave-close aria-label="Tutup dialog"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <h3 id="leaveRejectDecisionTitle">Batalkan pengajuan cuti?</h3>
                <p class="leave-detail-dialog-description">Pengajuan akan dibatalkan dan SK tidak akan diterbitkan. Tindakan ini tidak dapat dibatalkan.</p>
                <form method="POST" action="{{ route($prefix . 'konfirmasi', $item->id) }}" data-leave-action-form>
                    @csrf
                    <input type="hidden" name="keputusan" value="batal">
                    <label for="leaveConfirmationReason">Alasan pembatalan</label>
                    <textarea class="leave-detail-dialog-textarea" id="leaveConfirmationReason" name="alasan" required maxlength="10000" placeholder="Tuliskan alasan pembatalan">{{ old('alasan') }}</textarea>
                    @error('alasan')
                        <p class="leave-detail-dialog-error">{{ $message }}</p>
                    @enderror
                    <div class="leave-detail-dialog-actions">
                        <button type="button" class="leave-detail-button leave-detail-button-secondary" data-leave-close>Kembali</button>
                        <button type="submit" class="leave-detail-button leave-detail-button-danger-outline" data-loading-text="Memproses...">Ya, Batalkan</button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif
    @if(session('success'))
        <div
            class="leave-detail-alert leave-detail-alert-success"
            role="status"
        >
            <i class="fa-solid fa-circle-check"></i>

            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div
            class="leave-detail-alert leave-detail-alert-error"
            role="alert"
        >
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div
            class="leave-detail-alert leave-detail-alert-error"
            role="alert"
        >
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Pengajuan belum dapat diproses.</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <section class="leave-detail-banner">
        <div class="leave-detail-banner-top">
            <div class="leave-detail-banner-heading">
                <span class="leave-detail-banner-icon">
                    <i class="fa-solid fa-calendar-check"></i>
                </span>

                <div>
                    <span class="leave-detail-number">
                        {{ $item->nomor_pengajuan ?? 'Draft Pengajuan' }}
                    </span>

                    <h1 class="leave-detail-banner-title">
                        {{ $namaCuti }}
                    </h1>
                </div>
            </div>

            <span class="leave-detail-banner-status">
                <i class="fa-solid {{ $statusAktif['icon'] }}"></i>

                {{ $item->status_label }}
            </span>
        </div>

        <div class="leave-detail-banner-body">
            <div>
                <span class="leave-detail-period-label">
                    <i class="fa-solid fa-calendar-days"></i>
                    Periode Cuti
                </span>

                <strong class="leave-detail-period-value">
                    {{ $periode }}
                </strong>

                <span class="leave-detail-period-caption">
                    {{ $details->count() }} hari kalender dalam rentang pengajuan
                </span>
            </div>

            <div class="leave-detail-stats">
                <div class="leave-detail-stat">
                    <span class="leave-detail-stat-label">
                        Diajukan
                    </span>

                    <strong class="leave-detail-stat-value">
                        {{ $jumlahDiajukan }}
                    </strong>

                    <span class="leave-detail-stat-unit">
                        Hari
                    </span>
                </div>

                <div class="leave-detail-stat leave-detail-stat-approved">
                    <span class="leave-detail-stat-label">
                        Disetujui Akhir
                    </span>

                    <strong class="leave-detail-stat-value">
                        {{ $isFinal ? $jumlahDisetujui : '-' }}
                    </strong>

                    <span class="leave-detail-stat-unit">
                        {{ $isFinal ? 'Hari' : 'Belum final' }}
                    </span>
                </div>

                <div class="leave-detail-stat leave-detail-stat-rejected">
                    <span class="leave-detail-stat-label">
                        Ditolak
                    </span>

                    <strong class="leave-detail-stat-value">
                        {{ $isFinal ? $jumlahDitolak : '-' }}
                    </strong>

                    <span class="leave-detail-stat-unit">
                        {{ $isFinal ? 'Hari' : 'Belum final' }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    <section class="leave-detail-panel">
        <div class="leave-detail-panel-header">
            <div class="leave-detail-panel-heading">
                <span class="leave-detail-panel-icon">
                    <i class="fa-solid fa-file-lines"></i>
                </span>

                <div>
                    <h2>Informasi Pengajuan</h2>

                    <p>Detail keperluan cuti pegawai</p>
                </div>
            </div>
        </div>

        <div class="leave-detail-panel-body">
            <div class="leave-detail-information-grid">
                <div class="leave-detail-information-item">
                    <span>
                        <i class="fa-solid fa-calendar-day me-1"></i>
                        Tanggal Pengajuan
                    </span>

                    <strong>{{ $tanggalPengajuan }}</strong>
                </div>

                <div class="leave-detail-information-item">
                    <span>
                        <i class="fa-solid fa-hashtag me-1"></i>
                        Nomor Pengajuan
                    </span>

                    <strong>
                        {{ $item->nomor_pengajuan ?? 'Belum diterbitkan' }}
                    </strong>
                </div>
            </div>

            <span class="leave-detail-field-label">
                Alasan Pengajuan
            </span>

            <div class="leave-detail-reason">{{ $item->alasan ?: 'Tidak ada alasan pengajuan.' }}</div>

            <span class="leave-detail-field-label">
                Lampiran Pendukung
            </span>

            <div class="leave-detail-attachment {{ $item->lampiran ? 'has-file' : '' }}">
                <span class="leave-detail-attachment-icon">
                    <i class="fa-solid {{ $item->lampiran ? 'fa-file-circle-check' : 'fa-paperclip' }}"></i>
                </span>

                <div class="leave-detail-document-content">
                    @if($item->lampiran)
                        <strong>Lampiran tersedia</strong>

                        <p>
                            Dokumen pendukung telah tersimpan
                            pada pengajuan ini.
                        </p>

                    @else
                        <strong>Tidak ada lampiran</strong>

                        <p>
                            Tidak terdapat dokumen pendukung
                            pada pengajuan ini.
                        </p>
                    @endif
                </div>
                @if($item->lampiran)
                    <div class="leave-detail-document-actions">
                        <a href="{{ route($prefix . 'lampiran', ['id' => $item->id, 'mode' => 'lihat']) }}" target="_blank" rel="noopener noreferrer" class="leave-detail-document-download">
                            <i class="fa-solid fa-eye"></i>
                            Lihat
                        </a>
                        <a href="{{ route($prefix . 'lampiran', $item->id) }}" class="leave-detail-document-download">
                            <i class="fa-solid fa-download"></i>
                            Unduh
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="leave-detail-panel">
        <div class="leave-detail-panel-header">
            <div class="leave-detail-panel-heading">
                <span class="leave-detail-panel-icon">
                    <i class="fa-solid fa-code-branch"></i>
                </span>

                <div>
                    <h2>Proses Persetujuan</h2>

                    <p>Perjalanan pengajuan cuti Anda</p>
                </div>
            </div>
        </div>

        <div class="leave-detail-panel-body">
            @if($isDraft)
                <div class="leave-detail-empty">
                    <span class="leave-detail-empty-icon">
                        <i class="fa-solid fa-file-pen"></i>
                    </span>

                    <strong>Pengajuan belum dikirim</strong>

                    <p>
                        Tahapan persetujuan akan ditampilkan
                        setelah draft dikirim untuk persetujuan.
                    </p>
                </div>
            @else
                <div class="leave-detail-timeline">
                    @if($item->tanggal_pengajuan)
                        <div class="leave-timeline-item">
                            <span class="leave-timeline-marker leave-tone-success">
                                <i class="fa-solid fa-check"></i>
                            </span>

                            <div class="leave-timeline-content">
                                <div class="leave-timeline-heading">
                                    <h3>Pengajuan Dikirim</h3>

                                    <span class="leave-detail-status leave-tone-success">
                                        Selesai
                                    </span>
                                </div>

                                <p class="leave-timeline-description">
                                    {{ $tanggalPengajuan }}
                                </p>

                                <p class="leave-timeline-description">
                                    Pengajuan telah dikirim
                                    untuk proses persetujuan.
                                </p>
                            </div>
                        </div>
                    @endif

                    @foreach($persetujuans as $p)
                        @php
                            $tahap = $statusPersetujuan[$p->status] ?? [
                                'tone' => 'neutral',
                                'icon' => 'fa-circle-info',
                            ];

                            $sudahDiputuskan = in_array(
                                $p->status,
                                [
                                    'approved',
                                    'partially_approved',
                                    'rejected',
                                ],
                                true
                            );

                            $sedangDiproses = $isPending &&
                                $p->status === 'pending';
                        @endphp

                        <div class="leave-timeline-item">
                            <span class="leave-timeline-marker leave-tone-{{ $tahap['tone'] }} {{ $sedangDiproses ? 'is-current' : '' }}">
                                <i class="fa-solid {{ $tahap['icon'] }}"></i>
                            </span>

                            <div class="leave-timeline-content">
                                <div class="leave-timeline-heading">
                                    <h3>
                                        {{ $p->role_label }}
                                    </h3>

                                    <span class="leave-detail-status leave-tone-{{ $tahap['tone'] }}">
                                        {{ $p->status_label }}
                                    </span>
                                </div>

                                @if($p->approver?->nama)
                                    <p class="leave-timeline-approver">
                                        <i class="fa-solid fa-user me-1"></i>

                                        {{ $p->approver->nama }}
                                    </p>
                                @endif

                                @if($sedangDiproses)
                                    <p class="leave-timeline-description">
                                        Menunggu pemeriksaan
                                        dan keputusan.
                                    </p>
                                @elseif($p->status === 'waiting')
                                    <p class="leave-timeline-description">
                                        Menunggu tahapan
                                        sebelumnya selesai.
                                    </p>
                                @endif

                                @if($sudahDiputuskan)
                                    <div class="leave-timeline-counts">
                                        <span class="leave-timeline-count approved">
                                            <i class="fa-solid fa-circle-check"></i>

                                            {{ (int) $p->jumlah_hari_disetujui }}
                                            hari disetujui
                                        </span>

                                        <span class="leave-timeline-count rejected">
                                            <i class="fa-solid fa-circle-xmark"></i>

                                            {{ (int) $p->jumlah_hari_ditolak }}
                                            hari ditolak
                                        </span>
                                    </div>
                                @endif

                                @if($p->catatan)
                                    <div class="leave-timeline-note">
                                        <span>
                                            Catatan Persetujuan
                                        </span>

                                        <p>{{ $p->catatan }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if($item->skCutiTerbit)
                        <div class="leave-timeline-item">
                            <span class="leave-timeline-marker leave-tone-success">
                                <i class="fa-solid fa-file-circle-check"></i>
                            </span>

                            <div class="leave-timeline-content">
                                <div class="leave-timeline-heading">
                                    <h3>Surat Keputusan Terbit</h3>

                                    <span class="leave-detail-status leave-tone-success">
                                        Selesai
                                    </span>
                                </div>

                                <p class="leave-timeline-description">
                                    {{ $item->skCutiTerbit->nomor_sk }}
                                </p>

                                <p class="leave-timeline-description">
                                    Surat keputusan cuti telah diterbitkan.
                                </p>
                            </div>
                        </div>
                    @elseif($isPending)
                        <div class="leave-timeline-item">
                            <span class="leave-timeline-marker leave-tone-neutral">
                                <i class="fa-solid fa-file-pdf"></i>
                            </span>

                            <div class="leave-timeline-content">
                                <div class="leave-timeline-heading">
                                    <h3>Surat Keputusan Cuti</h3>

                                    <span class="leave-detail-status leave-tone-neutral">
                                        Belum Terbit
                                    </span>
                                </div>

                                <p class="leave-timeline-description">
                                    Diterbitkan apabila pengajuan
                                    mendapatkan persetujuan akhir.
                                </p>
                            </div>
                        </div>
                    @endif

                    @if($item->status === 'rejected')
                        <div class="leave-timeline-item">
                            <span class="leave-timeline-marker leave-tone-danger">
                                <i class="fa-solid fa-xmark"></i>
                            </span>

                            <div class="leave-timeline-content">
                                <div class="leave-timeline-heading">
                                    <h3>Pengajuan Ditolak</h3>
                                </div>

                                <p class="leave-timeline-description">
                                    Proses pengajuan telah berakhir
                                    tanpa persetujuan akhir.
                                </p>
                            </div>
                        </div>
                    @elseif($item->status === 'cancelled')
                        <div class="leave-timeline-item">
                            <span class="leave-timeline-marker leave-tone-neutral">
                                <i class="fa-solid fa-ban"></i>
                            </span>

                            <div class="leave-timeline-content">
                                <div class="leave-timeline-heading">
                                    <h3>Pengajuan Dibatalkan</h3>
                                </div>

                                <p class="leave-timeline-description">
                                    Proses persetujuan telah dihentikan.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>

                @if($persetujuans->isEmpty())
                    <div class="leave-detail-date-note">
                        <i class="fa-solid fa-circle-info"></i>

                        <span>
                            Belum ada tahapan persetujuan
                            yang tercatat.
                        </span>
                    </div>
                @endif
            @endif
        </div>
    </section>

    <section class="leave-detail-panel">
        <div class="leave-detail-panel-header">
            <div class="leave-detail-panel-heading">
                <span class="leave-detail-panel-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>

                <div>
                    <h2>Rincian Tanggal</h2>

                    <p>Status setiap tanggal cuti</p>
                </div>
            </div>

            @if($details->isNotEmpty())
                <div class="leave-date-navigation">
                    <span class="leave-detail-date-count">
                        {{ $details->count() }} tanggal
                    </span>

                    <button
                        type="button"
                        class="leave-date-arrow"
                        id="leaveDatePrevious"
                        aria-label="Geser tanggal ke kiri"
                        disabled
                    >
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>

                    <button
                        type="button"
                        class="leave-date-arrow"
                        id="leaveDateNext"
                        aria-label="Geser tanggal ke kanan"
                        disabled
                    >
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            @endif
        </div>

        <div class="leave-detail-panel-body">
            @if($details->isNotEmpty())
                <div
                    class="leave-detail-date-track"
                    id="leaveDetailDateTrack"
                    aria-label="Rincian tanggal pengajuan cuti"
                    tabindex="0"
                >
                    @foreach($details as $detail)
                        @php
                            $tanggal = $detail->tanggal
                                ->copy()
                                ->locale('id');

                            $tanggalStatus = $statusTanggal[$detail->status] ?? [
                                'label' => 'Tidak Diketahui',
                                'tone' => 'neutral',
                                'icon' => 'fa-circle-info',
                                'color' => '#94a3b8',
                            ];

                            if ($isDraft && $detail->status === 'pending') {
                                $tanggalStatus = [
                                    'label' => 'Diajukan',
                                    'tone' => 'info',
                                    'icon' => 'fa-calendar-check',
                                    'color' => '#3b82f6',
                                ];
                            }
                        @endphp

                        <div
                            class="leave-detail-date leave-tone-{{ $tanggalStatus['tone'] }}"
                            aria-label="{{ $tanggal->translatedFormat('l, j F Y') }}, {{ $tanggalStatus['label'] }}"
                        >
                            <span class="leave-detail-date-day">
                                {{ $tanggal->translatedFormat('D') }}
                            </span>

                            <strong class="leave-detail-date-number">
                                {{ $tanggal->format('j') }}
                            </strong>

                            <span class="leave-detail-date-month">
                                {{ $tanggal->translatedFormat('M Y') }}
                            </span>

                            <i class="fa-solid {{ $tanggalStatus['icon'] }} leave-detail-date-icon"></i>

                            <span class="leave-detail-date-label">
                                {{ $tanggalStatus['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="leave-detail-date-legend">
                    @foreach($statusTanggal as $key => $config)
                        @php
                            $jumlah = $jumlahPerStatus->get($key, 0);

                            $legendLabel = $config['label'];

                            $legendColor = $config['color'];

                            if ($isDraft && $key === 'pending') {
                                $legendLabel = 'Diajukan';
                                $legendColor = '#3b82f6';
                            }
                        @endphp

                        @if($jumlah > 0)
                            <span class="leave-detail-legend-item">
                                <span
                                    class="leave-detail-legend-dot"
                                    style="background: {{ $legendColor }}"
                                ></span>

                                {{ $jumlah }} {{ $legendLabel }}
                            </span>
                        @endif
                    @endforeach
                </div>

                @if($isDraft || $isPending || $jumlahPerStatus->get('excluded', 0) > 0)
                    <div class="leave-detail-date-note">
                        <i class="fa-solid fa-circle-info"></i>

                        <span>
                            @if($isDraft)
                                Tanggal yang diajukan masih berupa
                                draft dan belum mendapatkan persetujuan.
                            @elseif($isPending)
                                Status tanggal belum merupakan
                                keputusan akhir selama pengajuan
                                masih dalam proses persetujuan.
                            @else
                                Tanggal berstatus Tidak Dihitung
                                tidak termasuk dalam jumlah hari
                                cuti yang diajukan.
                            @endif
                        </span>
                    </div>
                @endif
            @else
                <div class="leave-detail-empty">
                    <span class="leave-detail-empty-icon">
                        <i class="fa-solid fa-calendar-xmark"></i>
                    </span>

                    <strong>Belum ada rincian tanggal</strong>

                    <p>
                        Rincian tanggal cuti belum tersedia.
                    </p>
                </div>
            @endif
        </div>
    </section>

    <section class="leave-detail-panel">
        <div class="leave-detail-panel-header">
            <div class="leave-detail-panel-heading">
                <span class="leave-detail-panel-icon">
                    <i class="fa-solid fa-folder-open"></i>
                </span>

                <div>
                    <h2>Dokumen Cuti</h2>

                    <p>Dokumen resmi pengajuan Anda</p>
                </div>
            </div>
        </div>

        <div class="leave-detail-panel-body">
            <div class="leave-detail-documents">
                @if($item->suratPermohonanFinal)
                    <div class="leave-detail-document">
                        <span class="leave-detail-document-icon">
                            <i class="fa-solid fa-file-pdf"></i>
                        </span>

                        <div class="leave-detail-document-content">
                            <strong>
                                Surat Permohonan Cuti
                            </strong>

                            <p>
                                Dokumen PDF | Tersedia
                            </p>
                        </div>

                        <div class="leave-detail-document-actions">
                            <a href="{{ route($prefix . 'surat', ['id' => $item->id, 'mode' => 'lihat']) }}" target="_blank" rel="noopener noreferrer" class="leave-detail-document-download">
                                <i class="fa-solid fa-eye"></i>
                                Lihat
                            </a>
                            <a href="{{ route($prefix . 'surat', $item->id) }}" class="leave-detail-document-download">
                                <i class="fa-solid fa-download"></i>
                                Unduh
                            </a>
                        </div>
                    </div>
                @else
                    <div class="leave-detail-document is-unavailable">
                        <span class="leave-detail-document-icon">
                            <i class="fa-solid fa-file-pdf"></i>
                        </span>

                        <div class="leave-detail-document-content">
                            <strong>
                                Surat Permohonan Cuti
                            </strong>

                            <p>Belum tersedia</p>
                        </div>

                        <span class="leave-detail-document-unavailable">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                    </div>
                @endif

                @if($item->skCutiTerbit)
                    <div class="leave-detail-document">
                        <span class="leave-detail-document-icon">
                            <i class="fa-solid fa-file-pdf"></i>
                        </span>

                        <div class="leave-detail-document-content">
                            <strong>
                                Surat Keputusan Cuti
                            </strong>

                            <p>
                                {{ $item->skCutiTerbit->nomor_sk }}
                                | PDF
                            </p>
                        </div>

                        <div class="leave-detail-document-actions">
                            <a href="{{ route($prefix . 'sk', ['id' => $item->id, 'mode' => 'lihat']) }}" target="_blank" rel="noopener noreferrer" class="leave-detail-document-download">
                                <i class="fa-solid fa-eye"></i>
                                Lihat
                            </a>
                            <a href="{{ route($prefix . 'sk', $item->id) }}" class="leave-detail-document-download">
                                <i class="fa-solid fa-download"></i>
                                Unduh
                            </a>
                        </div>
                    </div>
                @else
                    <div class="leave-detail-document is-unavailable">
                        <span class="leave-detail-document-icon">
                            <i class="fa-solid fa-file-pdf"></i>
                        </span>

                        <div class="leave-detail-document-content">
                            <strong>
                                Surat Keputusan Cuti
                            </strong>

                            <p>
                                {{ in_array($item->status, ['rejected', 'cancelled'], true)
                                    ? 'Tidak diterbitkan'
                                    : 'Belum tersedia' }}
                            </p>
                        </div>

                        <span class="leave-detail-document-unavailable">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="leave-detail-panel">
        <div class="leave-detail-panel-header">
            <div class="leave-detail-panel-heading">
                <span class="leave-detail-panel-icon">
                    <i class="fa-solid fa-list-check"></i>
                </span>

                <div>
                    <h2>Status dan Tindakan</h2>

                    <p>Kelola pengajuan cuti Anda</p>
                </div>
            </div>
        </div>

        <div class="leave-detail-panel-body">
            <div
                class="leave-detail-action-notice leave-tone-{{ $statusAktif['tone'] }}"
                @unless($bolehUbah || $bolehHapus || $bolehAjukan || $bolehBatal)
                    style="margin-bottom: 0"
                @endunless
            >
                <i class="fa-solid {{ $statusAktif['icon'] }}"></i>

                <div>
                    <strong>
                        {{ $statusAktif['title'] }}
                    </strong>

                    <p>
                        {{ $statusAktif['description'] }}
                    </p>
                </div>
            </div>

            @if($bolehUbah || $bolehHapus || $bolehAjukan || $bolehBatal)
                <div class="leave-detail-action-buttons">
                    @if($bolehHapus)
                        <button
                            type="button"
                            class="leave-detail-button leave-detail-button-danger-outline"
                            data-leave-dialog="leaveDeleteDialog"
                        >
                            <i class="fa-solid fa-trash-can"></i>

                            Hapus Draft
                        </button>
                    @endif

                    @if($bolehUbah)
                        <a
                            href="{{ route($prefix . 'edit', $item->id) }}"
                            class="leave-detail-button leave-detail-button-outline"
                        >
                            <i class="fa-solid fa-pen-to-square"></i>

                            Ubah Draft
                        </a>
                    @endif

                    @if($bolehAjukan)
                        <button
                            type="button"
                            class="leave-detail-button leave-detail-button-primary leave-action-full"
                            data-leave-dialog="leaveSubmitDialog"
                        >
                            <i class="fa-solid fa-paper-plane"></i>

                            Kirim Pengajuan
                        </button>
                    @endif

                    @if($bolehBatal)
                        <button
                            type="button"
                            class="leave-detail-button leave-detail-button-danger-outline leave-action-full"
                            data-leave-dialog="leaveCancelDialog"
                        >
                            <i class="fa-solid fa-ban"></i>

                            Batalkan Pengajuan
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <div class="leave-detail-back">
        <a
            href="{{ route($prefix . 'index') }}"
            class="leave-detail-button leave-detail-button-secondary"
        >
            <i class="fa-solid fa-arrow-left"></i>

            Kembali
        </a>
    </div>

    @if($bolehAjukan)
        <dialog
            class="leave-detail-dialog"
            id="leaveSubmitDialog"
            aria-labelledby="leaveSubmitTitle"
        >
            <div class="leave-detail-dialog-content">
                <div class="leave-detail-dialog-header">
                    <span class="leave-detail-dialog-icon leave-tone-info">
                        <i class="fa-solid fa-paper-plane"></i>
                    </span>

                    <button
                        type="button"
                        class="leave-detail-dialog-close"
                        data-leave-close
                        aria-label="Tutup dialog"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <h3 id="leaveSubmitTitle">
                    Kirim Pengajuan Cuti?
                </h3>

                <p class="leave-detail-dialog-description">
                    Pastikan seluruh informasi sudah benar.
                    Setelah dikirim, pengajuan tidak dapat
                    diubah dan akan diteruskan untuk persetujuan.
                </p>

                <div class="leave-detail-dialog-summary">
                    <strong>{{ $namaCuti }}</strong>

                    <p>{{ $periode }}</p>

                    <p>{{ $jumlahDiajukan }} hari diajukan</p>
                </div>

                <form
                    method="POST"
                    action="{{ route($prefix . 'ajukan', $item->id) }}"
                    data-leave-action-form
                >
                    @csrf

                    <div class="leave-detail-dialog-actions">
                        <button
                            type="button"
                            class="leave-detail-button leave-detail-button-secondary"
                            data-leave-close
                        >
                            Kembali
                        </button>

                        <button
                            type="submit"
                            class="leave-detail-button leave-detail-button-primary"
                            data-loading-text="Mengirim..."
                        >
                            <i class="fa-solid fa-paper-plane"></i>

                            Ya, Kirim
                        </button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif

    @if($bolehHapus)
        <dialog
            class="leave-detail-dialog"
            id="leaveDeleteDialog"
            aria-labelledby="leaveDeleteTitle"
        >
            <div class="leave-detail-dialog-content">
                <div class="leave-detail-dialog-header">
                    <span class="leave-detail-dialog-icon leave-tone-danger">
                        <i class="fa-solid fa-trash-can"></i>
                    </span>

                    <button
                        type="button"
                        class="leave-detail-dialog-close"
                        data-leave-close
                        aria-label="Tutup dialog"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <h3 id="leaveDeleteTitle">
                    Hapus Draft Cuti?
                </h3>

                <p class="leave-detail-dialog-description">
                    Draft pengajuan ini akan dihapus.
                    Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="leave-detail-dialog-summary">
                    <strong>{{ $namaCuti }}</strong>

                    <p>{{ $periode }}</p>

                    <p>{{ $jumlahDiajukan }} hari diajukan</p>
                </div>

                <form
                    method="POST"
                    action="{{ route($prefix . 'destroy', $item->id) }}"
                    data-leave-action-form
                >
                    @csrf
                    @method('DELETE')

                    <div class="leave-detail-dialog-actions">
                        <button
                            type="button"
                            class="leave-detail-button leave-detail-button-secondary"
                            data-leave-close
                        >
                            Kembali
                        </button>

                        <button
                            type="submit"
                            class="leave-detail-button leave-detail-button-danger"
                            data-loading-text="Menghapus..."
                        >
                            <i class="fa-solid fa-trash-can"></i>

                            Ya, Hapus
                        </button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif

    @if($bolehBatal)
        <dialog
            class="leave-detail-dialog"
            id="leaveCancelDialog"
            aria-labelledby="leaveCancelTitle"
        >
            <div class="leave-detail-dialog-content">
                <div class="leave-detail-dialog-header">
                    <span class="leave-detail-dialog-icon leave-tone-danger">
                        <i class="fa-solid fa-ban"></i>
                    </span>

                    <button
                        type="button"
                        class="leave-detail-dialog-close"
                        data-leave-close
                        aria-label="Tutup dialog"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <h3 id="leaveCancelTitle">
                    Batalkan Pengajuan Cuti?
                </h3>

                <p class="leave-detail-dialog-description">
                    Proses persetujuan akan dihentikan.
                    Riwayat pengajuan tetap tersimpan dan
                    reservasi kuota yang terkait akan dilepaskan
                    sesuai ketentuan sistem.
                </p>

                <div class="leave-detail-dialog-summary">
                    <strong>{{ $namaCuti }}</strong>

                    <p>{{ $periode }}</p>

                    <p>{{ $item->status_label }}</p>
                </div>

                <form
                    method="POST"
                    action="{{ route($prefix . 'batal', $item->id) }}"
                    data-leave-action-form
                    id="leaveCancelForm"
                >
                    @csrf

                    <label
                        for="leaveCancelReason"
                        class="leave-detail-field-label"
                    >
                        Alasan Pembatalan
                        <span style="color: #dc2626">*</span>
                    </label>

                    <textarea
                        name="alasan"
                        id="leaveCancelReason"
                        class="leave-detail-dialog-textarea"
                        placeholder="Tuliskan alasan pembatalan pengajuan..."
                        maxlength="10000"
                        rows="4"
                        required
                    >{{ old('alasan') }}</textarea>

                    <span
                        class="leave-detail-dialog-counter"
                        id="leaveCancelCounter"
                    >
                        0 / 10.000 karakter
                    </span>

                    <div
                        class="leave-detail-dialog-error"
                        id="leaveCancelError"
                        role="alert"
                    ></div>

                    @error('alasan')
                        <div class="leave-detail-dialog-error">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="leave-detail-dialog-actions">
                        <button
                            type="button"
                            class="leave-detail-button leave-detail-button-secondary"
                            data-leave-close
                        >
                            Kembali
                        </button>

                        <button
                            type="submit"
                            class="leave-detail-button leave-detail-button-danger"
                            data-loading-text="Membatalkan..."
                        >
                            <i class="fa-solid fa-ban"></i>

                            Ya, Batalkan
                        </button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const page = document.querySelector(
            '.leave-detail-page'
        );

        if (!page) {
            return;
        }

        const dateTrack = document.getElementById(
            'leaveDetailDateTrack'
        );

        const previousButton = document.getElementById(
            'leaveDatePrevious'
        );

        const nextButton = document.getElementById(
            'leaveDateNext'
        );

        const reducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        );

        const numberFormatter = new Intl.NumberFormat(
            'id-ID'
        );

        function updateDateNavigation() {
            if (
                !dateTrack ||
                !previousButton ||
                !nextButton
            ) {
                return;
            }

            const maximumScroll = Math.max(
                0,
                dateTrack.scrollWidth -
                dateTrack.clientWidth
            );

            previousButton.disabled =
                dateTrack.scrollLeft <= 2;

            nextButton.disabled =
                dateTrack.scrollLeft >= maximumScroll - 2;
        }

        function scrollDates(direction) {
            if (!dateTrack) {
                return;
            }

            const distance = Math.max(
                100,
                dateTrack.clientWidth * .75
            );

            dateTrack.scrollBy({
                left: direction * distance,
                behavior: reducedMotion.matches
                    ? 'auto'
                    : 'smooth',
            });
        }

        if (
            dateTrack &&
            previousButton &&
            nextButton
        ) {
            previousButton.addEventListener(
                'click',
                function () {
                    scrollDates(-1);
                }
            );

            nextButton.addEventListener(
                'click',
                function () {
                    scrollDates(1);
                }
            );

            dateTrack.addEventListener(
                'scroll',
                updateDateNavigation,
                { passive: true }
            );

            dateTrack.addEventListener(
                'wheel',
                function (event) {
                    if (
                        event.shiftKey ||
                        Math.abs(event.deltaX) >
                        Math.abs(event.deltaY)
                    ) {
                        return;
                    }

                    const maximumScroll =
                        dateTrack.scrollWidth -
                        dateTrack.clientWidth;

                    if (maximumScroll <= 0) {
                        return;
                    }

                    const canScroll =
                        event.deltaY > 0
                            ? dateTrack.scrollLeft <
                                maximumScroll - 2
                            : dateTrack.scrollLeft > 2;

                    if (!canScroll) {
                        return;
                    }

                    event.preventDefault();

                    dateTrack.scrollLeft += event.deltaY;
                },
                { passive: false }
            );

            window.addEventListener(
                'resize',
                updateDateNavigation
            );

            if ('ResizeObserver' in window) {
                const observer = new ResizeObserver(
                    updateDateNavigation
                );

                observer.observe(dateTrack);
            }

            updateDateNavigation();
        }

        const dialogTriggers = page.querySelectorAll(
            '[data-leave-dialog]'
        );

        const dialogs = page.querySelectorAll(
            '.leave-detail-dialog'
        );

        let previousBodyOverflow = '';

        function openDialog(dialog) {
            if (
                !dialog ||
                dialog.open ||
                typeof dialog.showModal !== 'function'
            ) {
                return;
            }

            previousBodyOverflow =
                document.body.style.overflow;

            dialog.showModal();

            document.body.style.overflow = 'hidden';
        }

        function closeDialog(dialog) {
            if (!dialog || !dialog.open) {
                return;
            }

            if (dialog.dataset.submitting === 'true') {
                return;
            }

            dialog.close();
        }

        dialogTriggers.forEach(function (trigger) {
            trigger.addEventListener(
                'click',
                function () {
                    const dialog = document.getElementById(
                        trigger.dataset.leaveDialog
                    );

                    openDialog(dialog);
                }
            );
        });

        dialogs.forEach(function (dialog) {
            const closeButtons = dialog.querySelectorAll(
                '[data-leave-close]'
            );

            closeButtons.forEach(function (button) {
                button.addEventListener(
                    'click',
                    function () {
                        closeDialog(dialog);
                    }
                );
            });

            dialog.addEventListener(
                'click',
                function (event) {
                    if (event.target !== dialog) {
                        return;
                    }

                    const rect =
                        dialog.getBoundingClientRect();

                    const outside =
                        event.clientX < rect.left ||
                        event.clientX > rect.right ||
                        event.clientY < rect.top ||
                        event.clientY > rect.bottom;

                    if (outside) {
                        closeDialog(dialog);
                    }
                }
            );

            dialog.addEventListener(
                'cancel',
                function (event) {
                    if (
                        dialog.dataset.submitting === 'true'
                    ) {
                        event.preventDefault();
                    }
                }
            );

            dialog.addEventListener(
                'close',
                function () {
                    document.body.style.overflow =
                        previousBodyOverflow;
                }
            );
        });

        const cancelForm = document.getElementById(
            'leaveCancelForm'
        );

        const cancelReason = document.getElementById(
            'leaveCancelReason'
        );

        const cancelCounter = document.getElementById(
            'leaveCancelCounter'
        );

        const cancelError = document.getElementById(
            'leaveCancelError'
        );

        function updateCancelCounter() {
            if (!cancelReason || !cancelCounter) {
                return;
            }

            cancelCounter.textContent =
                `${numberFormatter.format(cancelReason.value.length)} / 10.000 karakter`;
        }

        if (cancelReason) {
            cancelReason.addEventListener(
                'input',
                function () {
                    updateCancelCounter();

                    cancelReason.setCustomValidity('');

                    if (cancelError) {
                        cancelError.textContent = '';
                    }
                }
            );

            updateCancelCounter();
        }

        const actionForms = page.querySelectorAll(
            '[data-leave-action-form]'
        );

        actionForms.forEach(function (form) {
            const submitButton = form.querySelector(
                'button[type="submit"]'
            );

            if (!submitButton) {
                return;
            }

            submitButton.dataset.originalContent =
                submitButton.innerHTML;

            form.addEventListener(
                'submit',
                function (event) {
                    if (
                        form.dataset.submitting === 'true'
                    ) {
                        event.preventDefault();
                        return;
                    }

                    if (
                        form === cancelForm &&
                        cancelReason
                    ) {
                        const reason =
                            cancelReason.value.trim();

                        if (!reason) {
                            event.preventDefault();

                            const message =
                                'Alasan pembatalan wajib diisi.';

                            if (cancelError) {
                                cancelError.textContent =
                                    message;
                            }

                            cancelReason.setCustomValidity(
                                message
                            );

                            cancelReason.reportValidity();

                            return;
                        }

                        cancelReason.value = reason;

                        cancelReason.setCustomValidity('');
                    }

                    if (!form.checkValidity()) {
                        event.preventDefault();

                        form.reportValidity();

                        return;
                    }

                    form.dataset.submitting = 'true';

                    const dialog = form.closest('dialog');

                    if (dialog) {
                        dialog.dataset.submitting = 'true';

                        dialog.querySelectorAll(
                            '[data-leave-close]'
                        ).forEach(function (button) {
                            button.disabled = true;
                        });
                    }

                    submitButton.disabled = true;

                    const spinner =
                        document.createElement('i');

                    spinner.className =
                        'fa-solid fa-spinner fa-spin';

                    const loadingText =
                        document.createTextNode(
                            ' ' +
                            (
                                submitButton.dataset.loadingText ||
                                'Memproses...'
                            )
                        );

                    submitButton.replaceChildren(
                        spinner,
                        loadingText
                    );
                }
            );
        });

        window.addEventListener(
            'pageshow',
            function () {
                actionForms.forEach(function (form) {
                    delete form.dataset.submitting;

                    const button = form.querySelector(
                        'button[type="submit"]'
                    );

                    if (button) {
                        button.disabled = false;

                        button.innerHTML =
                            button.dataset.originalContent;
                    }
                });

                dialogs.forEach(function (dialog) {
                    delete dialog.dataset.submitting;

                    dialog.querySelectorAll(
                        '[data-leave-close]'
                    ).forEach(function (button) {
                        button.disabled = false;
                    });
                });

                updateDateNavigation();
            }
        );

        if (@json($item->status === 'pending_konfirmasi_pemohon' && $errors->has('alasan'))) {
            openDialog(document.getElementById('leaveRejectDecisionDialog'));
        }

        const reopenCancelDialog = @json(
            $bolehBatal && $errors->has('alasan')
        );

        if (reopenCancelDialog) {
            openDialog(
                document.getElementById(
                    'leaveCancelDialog'
                )
            );
        }
    });
</script>
@endpush
