@extends('layouts.app')

@section('title', 'Detail Persetujuan Cuti')

@push('styles')
<style>
    .cad-page {
        --cad-primary: #0875a5;
        --cad-text: #202b36;
        --cad-muted: #64748b;
        --cad-border: #e2e8ed;
        width: 100%;
        min-width: 0;
        padding: 24px 28px 32px;
        color: var(--cad-text);
    }

    .cad-page * {
        box-sizing: border-box;
    }

    .cad-page a {
        text-decoration: none;
    }

    .cad-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .cad-eyebrow {
        display: flex;
        align-items: center;
        gap: 9px;
        color: var(--cad-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: 1px;
        margin-bottom: 10px;
    }

    .cad-eyebrow-dot {
        width: 9px;
        height: 9px;
        background: #10b981;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .cad-header h1 {
        margin: 0;
        font-size: 30px;
        font-weight: 750;
        line-height: 1.3;
        letter-spacing: -.8px;
        color: var(--cad-text);
    }

    .cad-header p {
        margin: 7px 0 0;
        color: var(--cad-muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .cad-panel {
        min-width: 0;
        padding: 24px;
        margin-bottom: 20px;
        background: #fff;
        border: 1px solid var(--cad-border);
        border-radius: 13px;
    }

    .cad-panel-heading {
        margin-bottom: 22px;
    }

    .cad-section-label {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        color: var(--cad-primary);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .9px;
        line-height: 1.5;
    }

    .cad-panel-heading h2 {
        margin: 0;
        color: var(--cad-text);
        font-size: 21px;
        font-weight: 750;
        letter-spacing: -.5px;
        line-height: 1.4;
    }

    .cad-panel-heading p {
        margin: 7px 0 0;
        color: var(--cad-muted);
        font-size: 13px;
        line-height: 1.7;
    }

    .cad-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.5;
    }

    .cad-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }

    .cad-tone-warning {
        --cad-tone: #a16207;
        --cad-tone-bg: #fef3c7;
        --cad-tone-border: #f2e2a7;
    }

    .cad-tone-success {
        --cad-tone: #15803d;
        --cad-tone-bg: #e4f7ec;
        --cad-tone-border: #ccebd8;
    }

    .cad-tone-danger {
        --cad-tone: #be123c;
        --cad-tone-bg: #fee9ed;
        --cad-tone-border: #f5cbd5;
    }

    .cad-tone-info {
        --cad-tone: #0875a5;
        --cad-tone-bg: #e5f3fa;
        --cad-tone-border: #cde5f0;
    }

    .cad-tone-neutral {
        --cad-tone: #64748b;
        --cad-tone-bg: #f0f4f7;
        --cad-tone-border: #e2e8ed;
    }

    .cad-status {
        color: var(--cad-tone, #64748b);
        background: var(--cad-tone-bg, #f0f4f7);
    }

    .cad-profile {
        display: flex;
        align-items: center;
        gap: 17px;
        padding-bottom: 22px;
        margin-bottom: 22px;
        border-bottom: 1px solid #edf1f5;
    }

    .cad-avatar {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        height: 70px;
        flex-shrink: 0;
        overflow: hidden;
        background: linear-gradient(145deg, #0875a5, #0891b2);
        border-radius: 17px;
        color: #fff;
        font-size: 24px;
        font-weight: 750;
    }

    .cad-avatar img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .cad-profile-info {
        flex: 1;
        min-width: 0;
    }

    .cad-profile-name {
        margin: 0;
        color: #263548;
        font-size: 21px;
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .cad-profile-position {
        margin-top: 5px;
        color: var(--cad-muted);
        font-size: 13px;
        line-height: 1.6;
    }

    .cad-profile-nip {
        margin-top: 4px;
        color: #8793a2;
        font-size: 12px;
    }

    .cad-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
    }

    .cad-info-item {
        min-width: 0;
    }

    .cad-info-label {
        display: block;
        margin-bottom: 6px;
        color: var(--cad-muted);
        font-size: 12px;
        font-weight: 500;
    }

    .cad-info-value {
        display: block;
        color: #334155;
        font-size: 14px;
        font-weight: 650;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .cad-reason {
        padding: 17px;
        margin-top: 22px;
        background: #f5f8fa;
        border: 1px solid var(--cad-border);
        border-radius: 11px;
    }

    .cad-reason-label {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 9px;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
    }

    .cad-reason-text {
        margin: 0;
        color: #334155;
        font-size: 13px;
        line-height: 1.9;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .cad-documents {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .cad-document {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 15px;
        border: 1px solid var(--cad-border);
        border-radius: 11px;
    }

    .cad-document-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 45px;
        height: 45px;
        flex-shrink: 0;
        background: #edf5f9;
        border-radius: 11px;
        color: var(--cad-primary);
        font-size: 19px;
    }

    .cad-document-info {
        flex: 1;
        min-width: 0;
    }

    .cad-document-name {
        display: block;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.6;
    }

    .cad-document-description {
        display: block;
        margin-top: 4px;
        color: var(--cad-muted);
        font-size: 11px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .cad-document-download {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 13px;
        background: #e8f4fb;
        border: 1px solid #d5e8f2;
        border-radius: 9px;
        color: var(--cad-primary);
        font-size: 12px;
        font-weight: 650;
        transition: .2s ease;
        flex-shrink: 0;
    }

    .cad-document-download:hover {
        background: var(--cad-primary);
        border-color: var(--cad-primary);
        color: #fff;
    }

    .cad-document-unavailable {
        padding: 10px;
        color: #94a3b8;
        font-size: 13px;
    }

    .cad-timeline {
        display: flex;
        flex-direction: column;
    }

    .cad-timeline-item {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 15px;
        padding-bottom: 25px;
    }

    .cad-timeline-item:not(:last-child)::before {
        position: absolute;
        top: 35px;
        bottom: 0;
        left: 17px;
        width: 2px;
        background: #e2e8ed;
        content: '';
    }

    .cad-timeline-item:last-child {
        padding-bottom: 0;
    }

    .cad-timeline-icon {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        flex-shrink: 0;
        background: var(--cad-tone-bg, #f0f4f7);
        border: 1px solid var(--cad-tone-border, #e2e8ed);
        border-radius: 50%;
        color: var(--cad-tone, #64748b);
        font-size: 13px;
    }

    .cad-timeline-content {
        flex: 1;
        min-width: 0;
        padding-top: 2px;
    }

    .cad-timeline-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 9px;
    }

    .cad-timeline-title h3 {
        margin: 0;
        color: #334155;
        font-size: 14px;
        font-weight: 700;
        line-height: 1.6;
    }

    .cad-timeline-person {
        margin-top: 4px;
        color: var(--cad-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .cad-timeline-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--cad-tone, #64748b);
        font-size: 11px;
        font-weight: 650;
    }

    .cad-timeline-counts {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }

    .cad-timeline-count {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 9px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
    }

    .cad-timeline-count.is-approved {
        background: #e4f7ec;
        color: #15803d;
    }

    .cad-timeline-count.is-rejected {
        background: #fee9ed;
        color: #be123c;
    }

    .cad-timeline-note {
        padding: 12px 14px;
        margin-top: 10px;
        background: #f5f8fa;
        border: 1px solid var(--cad-border);
        border-radius: 9px;
    }

    .cad-timeline-note strong {
        display: block;
        margin-bottom: 5px;
        color: #475569;
        font-size: 11px;
    }

    .cad-timeline-note p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.8;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .cad-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 24px;
    }

    .cad-stat {
        --stat-color: #0891b2;
        --stat-bg: #e6f4fa;
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
        min-height: 106px;
        padding: 17px;
        background: var(--stat-bg);
        border: 1px solid var(--cad-border);
        border-left: 4px solid var(--stat-color);
        border-radius: 12px;
    }

    .cad-stat.is-approved {
        --stat-color: #10a578;
        --stat-bg: #e7f8f0;
    }

    .cad-stat.is-rejected {
        --stat-color: #e35c78;
        --stat-bg: #fceef1;
    }

    .cad-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 43px;
        height: 43px;
        flex-shrink: 0;
        background: rgba(255, 255, 255, .85);
        border-radius: 11px;
        color: var(--stat-color);
        font-size: 17px;
    }

    .cad-stat-label {
        display: block;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.5;
    }

    .cad-stat-value {
        display: block;
        margin-top: 3px;
        color: #182c3c;
        font-size: 29px;
        font-weight: 750;
        line-height: 1.3;
    }

    .cad-stat-description {
        display: block;
        margin-top: 3px;
        color: var(--cad-muted);
        font-size: 11px;
    }

    .cad-date-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 13px;
    }

    .cad-date-heading h3 {
        margin: 0;
        color: #334155;
        font-size: 14px;
        font-weight: 700;
    }

    .cad-date-navigation {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .cad-date-nav-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 33px;
        height: 33px;
        padding: 0;
        background: #fff;
        border: 1px solid var(--cad-border);
        border-radius: 8px;
        color: var(--cad-muted);
        font-size: 12px;
        cursor: pointer;
    }

    .cad-date-nav-button:hover:not(:disabled) {
        background: #e8f4fb;
        color: var(--cad-primary);
    }

    .cad-date-nav-button:disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    .cad-date-track {
        display: flex;
        align-items: stretch;
        gap: 10px;
        min-width: 0;
        padding: 3px 2px 12px;
        overflow-x: auto;
        scroll-behavior: smooth;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 #f1f5f9;
    }

    .cad-date-track::-webkit-scrollbar {
        height: 5px;
    }

    .cad-date-track::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 10px;
    }

    .cad-date-track::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }

    .cad-date-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 110px;
        min-height: 137px;
        flex: 0 0 110px;
        padding: 14px 9px;
        background: var(--cad-tone-bg, #f0f4f7);
        border: 1px solid var(--cad-tone-border, #e2e8ed);
        border-radius: 12px;
        text-align: center;
    }

    .cad-date-day {
        color: var(--cad-tone, #64748b);
        font-size: 11px;
        font-weight: 650;
        line-height: 1.5;
    }

    .cad-date-number {
        color: #263548;
        font-size: 28px;
        font-weight: 750;
        line-height: 1.2;
    }

    .cad-date-month {
        color: var(--cad-muted);
        font-size: 10px;
        line-height: 1.5;
    }

    .cad-date-status {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        margin-top: 3px;
        color: var(--cad-tone, #64748b);
        font-size: 10px;
        font-weight: 650;
        line-height: 1.5;
    }

    .cad-date-legend {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 14px;
    }

    .cad-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--cad-muted);
        font-size: 11px;
    }

    .cad-legend-dot {
        width: 8px;
        height: 8px;
        flex-shrink: 0;
        background: var(--cad-tone, #64748b);
        border-radius: 50%;
    }

    .cad-selection-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .cad-small-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 8px 12px;
        background: #fff;
        border: 1px solid var(--cad-border);
        border-radius: 8px;
        color: #475569;
        font-family: inherit;
        font-size: 11px;
        font-weight: 650;
        cursor: pointer;
        transition: .2s ease;
    }

    .cad-small-button:hover {
        background: #e8f4fb;
        border-color: #d5e8f2;
        color: var(--cad-primary);
    }

    .cad-choice {
        position: relative;
        display: block;
        width: 110px;
        flex: 0 0 110px;
        margin: 0;
        cursor: pointer;
    }

    .cad-choice input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        overflow: hidden;
    }

    .cad-choice-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        min-height: 145px;
        padding: 14px 9px;
        background: #fdf0f2;
        border: 1px solid #efc5ce;
        border-radius: 12px;
        color: #be123c;
        text-align: center;
        transition: .18s ease;
    }

    .cad-choice input:checked + .cad-choice-content {
        background: var(--cad-primary);
        border-color: var(--cad-primary);
        color: #fff;
    }

    .cad-choice input:focus-visible + .cad-choice-content {
        outline: 3px solid #7dd3fc;
        outline-offset: 2px;
    }

    .cad-choice:hover .cad-choice-content {
        box-shadow: 0 3px 10px rgba(15, 23, 42, .08);
    }

    .cad-choice-day {
        font-size: 11px;
        font-weight: 600;
    }

    .cad-choice-number {
        font-size: 29px;
        font-weight: 750;
        line-height: 1.2;
    }

    .cad-choice-month {
        font-size: 10px;
        opacity: .85;
    }

    .cad-choice-state {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        margin-top: 5px;
        font-size: 10px;
        font-weight: 650;
    }

    .cad-choice-state i {
        font-size: 14px;
    }

    .cad-choice-approved {
        display: none;
    }

    .cad-choice input:checked + .cad-choice-content .cad-choice-approved {
        display: flex;
    }

    .cad-choice input:checked + .cad-choice-content .cad-choice-rejected {
        display: none;
    }

    .cad-decision-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 13px;
        margin: 20px 0;
    }

    .cad-decision-stat {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 16px;
        background: var(--cad-tone-bg);
        border: 1px solid var(--cad-tone-border);
        border-radius: 11px;
    }

    .cad-decision-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        background: rgba(255, 255, 255, .8);
        border-radius: 10px;
        color: var(--cad-tone);
        font-size: 18px;
    }

    .cad-decision-stat-label {
        display: block;
        color: var(--cad-tone);
        font-size: 12px;
        font-weight: 650;
    }

    .cad-decision-stat-value {
        display: block;
        margin-top: 4px;
        color: var(--cad-tone);
        font-size: 23px;
        font-weight: 750;
        line-height: 1.3;
    }

    .cad-field {
        min-width: 0;
        margin-bottom: 18px;
    }

    .cad-field label {
        display: block;
        margin-bottom: 9px;
        color: #475569;
        font-size: 13px;
        font-weight: 700;
    }

    .cad-required {
        color: #be123c;
    }

    .cad-optional {
        color: #94a3b8;
        font-size: 11px;
        font-weight: 500;
    }

    .cad-input,
    .cad-textarea {
        display: block;
        width: 100%;
        padding: 12px 14px;
        background: #fff;
        border: 1px solid #dce3e9;
        border-radius: 10px;
        outline: none;
        color: #334155;
        font-family: inherit;
        font-size: 13px;
        line-height: 1.7;
        transition: .2s ease;
    }

    .cad-input {
        min-height: 45px;
    }

    .cad-textarea {
        min-height: 120px;
        resize: vertical;
    }

    .cad-input:focus,
    .cad-textarea:focus {
        border-color: var(--cad-primary);
        box-shadow: 0 0 0 3px rgba(8, 117, 165, .08);
    }

    .cad-input::placeholder,
    .cad-textarea::placeholder {
        color: #94a3b8;
    }

    .cad-input.is-invalid,
    .cad-textarea.is-invalid {
        border-color: #e35c78;
    }

    .cad-field-footer {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-top: 7px;
    }

    .cad-field-hint {
        color: var(--cad-muted);
        font-size: 11px;
        line-height: 1.7;
    }

    .cad-field-hint.is-required {
        color: #be123c;
    }

    .cad-character-count {
        color: #94a3b8;
        font-size: 11px;
        white-space: nowrap;
    }

    .cad-field-error {
        margin-top: 7px;
        color: #be123c;
        font-size: 12px;
        line-height: 1.7;
    }

    .cad-notice {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 14px 16px;
        margin-bottom: 20px;
        background: #edf6fb;
        border: 1px solid #d5e8f2;
        border-radius: 10px;
        color: #0875a5;
        font-size: 12px;
        line-height: 1.8;
    }

    .cad-notice i {
        flex-shrink: 0;
        margin-top: 4px;
        font-size: 15px;
    }

    .cad-notice.is-warning {
        background: #fffbeb;
        border-color: #f3e4b6;
        color: #a16207;
    }

    .cad-sk-panel {
        padding: 20px;
        margin-top: 22px;
        margin-bottom: 22px;
        background: #f5f8fa;
        border: 1px solid var(--cad-border);
        border-radius: 12px;
    }

    .cad-sk-panel h3 {
        margin: 0 0 6px;
        color: #334155;
        font-size: 16px;
        font-weight: 750;
    }

    .cad-sk-description {
        margin: 0 0 18px;
        color: var(--cad-muted);
        font-size: 12px;
        line-height: 1.8;
    }

    .cad-sk-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .cad-upload {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 145px;
        padding: 20px;
        background: #fff;
        border: 1px dashed #b8d2e1;
        border-radius: 11px;
        text-align: center;
        cursor: pointer;
        transition: .2s ease;
    }

    .cad-upload:hover,
    .cad-upload:focus-within {
        background: #f0f8fc;
        border-color: var(--cad-primary);
    }

    .cad-upload input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }

    .cad-upload-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        background: #e8f4fb;
        border-radius: 11px;
        color: var(--cad-primary);
        font-size: 19px;
    }

    .cad-upload-title {
        color: #334155;
        font-size: 13px;
        font-weight: 700;
    }

    .cad-upload-description {
        color: var(--cad-muted);
        font-size: 11px;
    }

    .cad-file-preview {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        margin-top: 10px;
        background: #fff;
        border: 1px solid var(--cad-border);
        border-radius: 9px;
    }

    .cad-file-preview > i {
        color: #be123c;
        font-size: 23px;
    }

    .cad-file-info {
        flex: 1;
        min-width: 0;
    }

    .cad-file-name {
        display: block;
        color: #334155;
        font-size: 12px;
        font-weight: 650;
        overflow-wrap: anywhere;
    }

    .cad-file-size {
        display: block;
        margin-top: 4px;
        color: var(--cad-muted);
        font-size: 11px;
    }

    .cad-file-remove {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0;
        background: #fee9ed;
        border: 0;
        border-radius: 8px;
        color: #be123c;
        cursor: pointer;
    }

    .cad-form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 11px;
        padding-top: 20px;
        margin-top: 22px;
        border-top: 1px solid #edf1f5;
    }

    .cad-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 43px;
        padding: 11px 17px;
        border: 1px solid transparent;
        border-radius: 9px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.6;
        cursor: pointer;
        transition: .2s ease;
    }

    .cad-button-primary {
        background: var(--cad-primary);
        border-color: var(--cad-primary);
        color: #fff;
    }

    .cad-button-primary:hover:not(:disabled) {
        background: #075d85;
        border-color: #075d85;
        color: #fff;
    }

    .cad-button-danger {
        background: #fff;
        border-color: #f0c1cc;
        color: #be123c;
    }

    .cad-button-danger:hover:not(:disabled) {
        background: #fee9ed;
        color: #be123c;
    }

    .cad-button-solid-danger {
        background: #be123c;
        border-color: #be123c;
        color: #fff;
    }

    .cad-button-solid-danger:hover:not(:disabled) {
        background: #9f1239;
        color: #fff;
    }

    .cad-button-secondary {
        background: #fff;
        border-color: var(--cad-border);
        color: #475569;
    }

    .cad-button-secondary:hover:not(:disabled) {
        background: #f1f5f9;
        color: #334155;
    }

    .cad-button:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .cad-back {
        display: flex;
        justify-content: flex-start;
        padding-top: 2px;
    }

    .cad-alert {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 15px 17px;
        margin-bottom: 20px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.8;
    }

    .cad-alert > i {
        flex-shrink: 0;
        margin-top: 5px;
    }

    .cad-alert.is-success {
        background: #ecfdf5;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .cad-alert.is-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    .cad-alert ul {
        padding-left: 17px;
        margin: 5px 0 0;
    }

    .cad-readonly {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 20px;
        margin-bottom: 20px;
        background: #fff;
        border: 1px solid var(--cad-border);
        border-radius: 12px;
    }

    .cad-readonly-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        background: #edf5f9;
        border-radius: 11px;
        color: var(--cad-primary);
        font-size: 18px;
    }

    .cad-readonly h3 {
        margin: 0 0 5px;
        color: #334155;
        font-size: 14px;
        font-weight: 700;
    }

    .cad-readonly p {
        margin: 0;
        color: var(--cad-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .cad-empty {
        padding: 25px 15px;
        background: #f8fafc;
        border: 1px dashed var(--cad-border);
        border-radius: 10px;
        color: var(--cad-muted);
        font-size: 12px;
        text-align: center;
        line-height: 1.8;
    }

    .cad-dialog {
        width: min(460px, calc(100% - 32px));
        max-height: calc(100% - 32px);
        padding: 0;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #e2e8ed;
        border-radius: 17px;
        color: #334155;
        box-shadow: 0 20px 65px rgba(15, 23, 42, .18);
    }

    .cad-dialog::backdrop {
        background: rgba(15, 23, 42, .48);
        backdrop-filter: blur(3px);
    }

    .cad-dialog-content {
        padding: 26px;
    }

    .cad-dialog-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 57px;
        height: 57px;
        margin-bottom: 17px;
        background: #e8f4fb;
        border-radius: 15px;
        color: #0875a5;
        font-size: 24px;
    }

    .cad-dialog-icon.is-danger {
        background: #fee9ed;
        color: #be123c;
    }

    .cad-dialog h3 {
        margin: 0 0 9px;
        color: #202b36;
        font-size: 20px;
        font-weight: 750;
        line-height: 1.4;
    }

    .cad-dialog-description {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.8;
    }

    .cad-dialog-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin: 19px 0;
    }

    .cad-dialog-stat {
        padding: 13px;
        background: var(--cad-tone-bg);
        border-radius: 9px;
        color: var(--cad-tone);
    }

    .cad-dialog-stat span {
        display: block;
        font-size: 11px;
        font-weight: 650;
    }

    .cad-dialog-stat strong {
        display: block;
        margin-top: 5px;
        font-size: 22px;
        font-weight: 750;
    }

    .cad-dialog-warning {
        padding: 12px 14px;
        background: #f5f8fa;
        border-radius: 9px;
        color: #64748b;
        font-size: 11px;
        line-height: 1.8;
    }

    .cad-dialog-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 22px;
    }

    .cad-page [hidden] {
        display: none !important;
    }

    @media (max-width: 1199.98px) {
        .cad-panel {
            padding: 20px;
        }

        .cad-stat {
            padding: 14px;
            gap: 11px;
        }
    }

    @media (max-width: 991.98px) {
        .cad-page {
            padding: 20px;
        }

        .cad-header h1 {
            font-size: 27px;
        }

        .cad-stat-icon {
            width: 36px;
            height: 36px;
            font-size: 15px;
        }
    }

    @media (max-width: 767.98px) {
        .cad-page {
            padding: 16px 16px 28px;
        }

        .cad-header {
            align-items: flex-start;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 18px;
        }

        .cad-eyebrow {
            margin-bottom: 7px;
            font-size: 10px;
        }

        .cad-eyebrow-dot {
            width: 7px;
            height: 7px;
        }

        .cad-header h1 {
            font-size: 24px;
        }

        .cad-header p {
            font-size: 12px;
        }

        .cad-panel {
            padding: 16px;
            margin-bottom: 15px;
            border-radius: 12px;
        }

        .cad-panel-heading {
            margin-bottom: 17px;
        }

        .cad-section-label {
            font-size: 10px;
            letter-spacing: .7px;
        }

        .cad-panel-heading h2 {
            font-size: 18px;
        }

        .cad-panel-heading p {
            font-size: 12px;
        }

        .cad-profile {
            gap: 12px;
            padding-bottom: 17px;
            margin-bottom: 17px;
        }

        .cad-avatar {
            width: 56px;
            height: 56px;
            border-radius: 13px;
            font-size: 19px;
        }

        .cad-profile-name {
            font-size: 17px;
        }

        .cad-profile-position {
            font-size: 11px;
        }

        .cad-profile-nip {
            font-size: 11px;
        }

        .cad-info-grid {
            gap: 17px 12px;
        }

        .cad-info-label {
            font-size: 11px;
        }

        .cad-info-value {
            font-size: 12px;
        }

        .cad-reason {
            padding: 13px;
            margin-top: 18px;
        }

        .cad-reason-text {
            font-size: 12px;
        }

        .cad-document {
            gap: 10px;
            padding: 12px;
        }

        .cad-document-icon {
            width: 37px;
            height: 37px;
            border-radius: 9px;
            font-size: 16px;
        }

        .cad-document-name {
            font-size: 12px;
        }

        .cad-document-description {
            font-size: 10px;
        }

        .cad-document-download {
            width: 34px;
            height: 34px;
            padding: 0;
        }

        .cad-download-label {
            display: none;
        }

        .cad-timeline-item {
            gap: 11px;
            padding-bottom: 21px;
        }

        .cad-timeline-title h3 {
            font-size: 13px;
        }

        .cad-timeline-person {
            font-size: 11px;
        }

        .cad-timeline-note {
            padding: 10px 12px;
        }

        .cad-stats {
            gap: 8px;
            margin-bottom: 20px;
        }

        .cad-stat {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            min-height: 0;
            padding: 11px 9px;
            border-left-width: 3px;
            border-radius: 9px;
        }

        .cad-stat-icon {
            width: 29px;
            height: 29px;
            border-radius: 8px;
            font-size: 12px;
        }

        .cad-stat-label {
            font-size: 10px;
        }

        .cad-stat-value {
            font-size: 24px;
        }

        .cad-stat-description {
            font-size: 9px;
        }

        .cad-date-card,
        .cad-choice {
            width: 94px;
            flex-basis: 94px;
        }

        .cad-date-card {
            min-height: 125px;
            padding: 12px 7px;
        }

        .cad-choice-content {
            min-height: 132px;
            padding: 12px 7px;
        }

        .cad-date-number,
        .cad-choice-number {
            font-size: 26px;
        }

        .cad-date-track {
            gap: 8px;
        }

        .cad-date-legend {
            gap: 10px;
        }

        .cad-legend-item {
            font-size: 10px;
        }

        .cad-selection-actions {
            gap: 6px;
        }

        .cad-small-button {
            padding: 7px 9px;
            font-size: 10px;
        }

        .cad-decision-summary {
            gap: 9px;
        }

        .cad-decision-stat {
            gap: 8px;
            padding: 12px 9px;
        }

        .cad-decision-stat-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            font-size: 14px;
        }

        .cad-decision-stat-label {
            font-size: 10px;
        }

        .cad-decision-stat-value {
            font-size: 19px;
        }

        .cad-input,
        .cad-textarea {
            font-size: 16px;
        }

        .cad-input::placeholder,
        .cad-textarea::placeholder {
            font-size: 12px;
        }

        .cad-sk-panel {
            padding: 14px;
        }

        .cad-sk-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 0;
        }

        .cad-form-actions {
            flex-direction: column-reverse;
            align-items: stretch;
            gap: 9px;
        }

        .cad-form-actions .cad-button {
            width: 100%;
        }

        .cad-back .cad-button {
            width: 100%;
        }

        .cad-dialog-content {
            padding: 21px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .cad-page * {
            transition: none !important;
            scroll-behavior: auto !important;
        }
    }

    .cad-document-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex-shrink: 0;
        margin-left: auto;
    }

    .cad-document-actions .cad-document-download {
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
        .cad-document {
            flex-wrap: wrap;
        }

        .cad-document-actions {
            flex-basis: 100%;
        }
    }
    .cad-issue-sk { background: #fff; }
    .cad-issue-file { padding: 8px; cursor: pointer; }
    .cad-issue-file::file-selector-button { border: 0; border-radius: 7px; padding: 10px 14px; margin-right: 12px; background: #e8f4fb; color: var(--cad-primary); font: inherit; font-weight: 700; cursor: pointer; }
    .cad-issue-file + .cad-sk-description { margin: 7px 0 0; }
    @media (max-width: 640px) { .cad-issue-sk .cad-sk-grid { grid-template-columns: 1fr; gap: 0; } .cad-issue-sk .cad-button { width: 100%; } }
</style>
@endpush

@section('content')
@php
    $role = auth()->user()->role;

    $isDirektur = false;

    $bisaMemutuskan = $aktif &&
        $item->status === 'pending_' . $role;

    $nama = $item->pegawai?->nama ?? 'Pegawai';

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

    if (is_string($foto) && trim($foto) !== '') {
        $foto = ltrim(trim($foto), '/');

        $fotoUrl = str_starts_with($foto, 'storage/')
            ? asset($foto)
            : asset('storage/' . $foto);
    }

    $mulai = $item->tanggal_mulai->copy()->locale('id');

    $selesai = $item->tanggal_selesai->copy()->locale('id');

    $periode = $mulai->isSameDay($selesai)
        ? $mulai->translatedFormat('j F Y')
        : $mulai->translatedFormat('j F Y')
            . ' - '
            . $selesai->translatedFormat('j F Y');

    $tanggalPengajuan = $item->tanggal_pengajuan
        ? \Illuminate\Support\Carbon::parse(
            $item->tanggal_pengajuan
        )->locale('id')->translatedFormat('j F Y')
        : 'Belum tersedia';

    $statusPengajuan = [
        'draft' => ['Draft', 'neutral'],
        'pending_atasan' => ['Menunggu Atasan', 'warning'],
        'pending_kepala_bagian' => ['Menunggu Kepala Bagian', 'warning'],
        'pending_direktur' => ['Menunggu Direktur', 'warning'],
        'pending_konfirmasi_pemohon' => ['Menunggu Konfirmasi Pemohon', 'warning'],
        'pending_penerbitan_sk' => ['Menunggu Penerbitan SK', 'warning'],
        'approved' => ['Disetujui', 'success'],
        'partially_approved' => ['Disetujui Sebagian', 'success'],
        'rejected' => ['Ditolak', 'danger'],
        'cancelled' => ['Dibatalkan', 'neutral'],
    ];

    $statusHeader = $bisaMemutuskan
        ? ['Menunggu Anda', 'warning']
        : (
            $statusPengajuan[$item->status]
            ?? [$item->status_label, 'neutral']
        );

    $statusPersetujuan = [
        'waiting' => ['neutral', 'fa-clock'],
        'pending' => ['warning', 'fa-clock'],
        'approved' => ['success', 'fa-check'],
        'partially_approved' => ['info', 'fa-check-double'],
        'rejected' => ['danger', 'fa-xmark'],
        'skipped' => ['neutral', 'fa-forward-step'],
        'cancelled' => ['neutral', 'fa-ban'],
    ];

    $statusTanggal = [
        'pending' => ['Menunggu', 'warning', 'fa-clock'],
        'approved' => ['Disetujui', 'success', 'fa-check'],
        'rejected' => ['Ditolak', 'danger', 'fa-xmark'],
        'excluded' => ['Tidak dihitung', 'neutral', 'fa-minus'],
        'cancelled' => ['Dibatalkan', 'neutral', 'fa-ban'],
    ];

    $details = $item->details
        ->sortBy('tanggal')
        ->values();

    $persetujuans = $item->persetujuans->values();

    $isFinal = in_array(
        $item->status,
        ['approved', 'partially_approved', 'rejected'],
        true
    );

    $jumlahDiajukan = (int) $item->jumlah_hari_diajukan;

    $jumlahDisetujui = $isFinal
        ? (int) $item->jumlah_hari_disetujui
        : '-';

    $jumlahDitolak = $isFinal
        ? $details->where('status', 'rejected')->count()
        : '-';

    $tanggalDiterima = collect(
        $aktif?->tanggal_diterima ?? []
    )
        ->filter(fn ($tanggal) => is_string($tanggal))
        ->unique()
        ->sort()
        ->values()
        ->all();

    $tanggalTerpilih = session()->hasOldInput()
        ? old('tanggal_disetujui', [])
        : $tanggalDiterima;

    $tanggalTerpilih = is_array($tanggalTerpilih)
        ? array_values(
            array_intersect(
                $tanggalDiterima,
                array_filter($tanggalTerpilih, 'is_string')
            )
        )
        : [];

    if (old('keputusan') === 'tolak') {
        $tanggalTerpilih = [];
    }

    $jumlahDiterima = count($tanggalDiterima);

    $jumlahTerpilih = count($tanggalTerpilih);

    $jumlahTidakTerpilih = $jumlahDiterima - $jumlahTerpilih;

    $statistik = [
        [
            'label' => 'Diajukan',
            'value' => $jumlahDiajukan,
            'icon' => 'fa-calendar-days',
            'class' => '',
        ],
        [
            'label' => 'Disetujui',
            'value' => $jumlahDisetujui,
            'icon' => 'fa-circle-check',
            'class' => 'is-approved',
        ],
        [
            'label' => 'Ditolak',
            'value' => $jumlahDitolak,
            'icon' => 'fa-circle-xmark',
            'class' => 'is-rejected',
        ],
    ];
@endphp

<div class="cad-page" id="cadPage">
    <header class="cad-header">
        <div>
            <div class="cad-eyebrow">
                <span class="cad-eyebrow-dot"></span>
                MANAJEMEN CUTI
            </div>

            <h1>Detail Persetujuan Cuti</h1>

            <p>
                Periksa informasi pengajuan dan tentukan
                keputusan cuti pegawai.
            </p>
        </div>

        <span class="cad-status cad-tone-{{ $statusHeader[1] }}">
            <span class="cad-status-dot"></span>

            {{ $statusHeader[0] }}
        </span>
    </header>

    @if($role === 'direktur' && $item->status === 'pending_penerbitan_sk')
        <form class="cad-sk-panel cad-issue-sk" method="POST" enctype="multipart/form-data" action="{{ route($prefix . 'terbitkan-sk', $item->id) }}">
            @csrf
            <div class="cad-section-label"><i class="fa-solid fa-file-contract"></i> PENERBITAN SURAT KEPUTUSAN</div>
            <h3>Terbitkan SK Cuti</h3>
            <p class="cad-sk-description">Pemohon telah menerima keputusan Direktur. Lengkapi informasi SK untuk meresmikan cuti.</p>
            <div class="cad-sk-grid">
                <div class="cad-field">
                    <label for="issueSkNumber">Nomor SK <span class="cad-required">*</span></label>
                    <input id="issueSkNumber" class="cad-input @error('nomor_sk') is-invalid @enderror" name="nomor_sk" value="{{ old('nomor_sk') }}" maxlength="150" placeholder="Masukkan nomor surat keputusan" required>
                    @error('nomor_sk')<div class="cad-field-error">{{ $message }}</div>@enderror
                </div>
                <div class="cad-field">
                    <label for="issueSkDate">Tanggal SK <span class="cad-required">*</span></label>
                    <input id="issueSkDate" class="cad-input @error('tanggal_sk') is-invalid @enderror" type="date" name="tanggal_sk" value="{{ old('tanggal_sk', now('Asia/Jakarta')->toDateString()) }}" max="{{ now('Asia/Jakarta')->toDateString() }}" required>
                    @error('tanggal_sk')<div class="cad-field-error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="cad-field">
                <label for="issueSkFile">Dokumen SK (PDF) <span class="cad-required">*</span></label>
                <input id="issueSkFile" class="cad-input cad-issue-file @error('file_sk') is-invalid @enderror" type="file" name="file_sk" accept=".pdf,application/pdf" required>
                <p class="cad-sk-description">Format PDF, maksimal 10 MB.</p>
                @error('file_sk')<div class="cad-field-error">{{ $message }}</div>@enderror
            </div>
            <button class="cad-button cad-button-primary" type="submit"><i class="fa-solid fa-file-circle-check"></i> Terbitkan SK</button>
        </form>
    @endif
    @if(session('success'))
        <div class="cad-alert is-success" role="status">
            <i class="fa-solid fa-circle-check"></i>

            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="cad-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="cad-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Pengajuan keputusan belum berhasil.</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <section class="cad-panel">
        <div class="cad-panel-heading">
            <div class="cad-section-label">
                <i class="fa-solid fa-user"></i>
                INFORMASI PEMOHON
            </div>
        </div>

        <div class="cad-profile">
            <div class="cad-avatar">
                {{ $inisial ?: 'P' }}

                @if($fotoUrl)
                    <img
                        src="{{ $fotoUrl }}"
                        alt=""
                        id="cadProfileImage"
                    >
                @endif
            </div>

            <div class="cad-profile-info">
                <h2 class="cad-profile-name">
                    {{ $nama }}
                </h2>

                <div class="cad-profile-position">
                    {{ $jabatan }}
                </div>

                <div class="cad-profile-nip">
                    NIP: {{ $nip }}
                </div>
            </div>
        </div>

        <div class="cad-info-grid">
            <div class="cad-info-item">
                <span class="cad-info-label">
                    Nomor Pengajuan
                </span>

                <strong class="cad-info-value">
                    {{ $item->nomor_pengajuan ?? 'Belum tersedia' }}
                </strong>
            </div>

            <div class="cad-info-item">
                <span class="cad-info-label">
                    Jenis Cuti
                </span>

                <strong class="cad-info-value">
                    {{ $item->jenisCuti?->nama ?? 'Pengajuan Cuti' }}
                </strong>
            </div>

            <div class="cad-info-item">
                <span class="cad-info-label">
                    Tanggal Pengajuan
                </span>

                <strong class="cad-info-value">
                    {{ $tanggalPengajuan }}
                </strong>
            </div>

            <div class="cad-info-item">
                <span class="cad-info-label">
                    Periode Cuti
                </span>

                <strong class="cad-info-value">
                    {{ $periode }}
                </strong>
            </div>
        </div>

        <div class="cad-reason">
            <div class="cad-reason-label">
                <i class="fa-regular fa-message"></i>
                Alasan Pengajuan
            </div>

            <p class="cad-reason-text">{{ $item->alasan ?: 'Tidak ada alasan pengajuan.' }}</p>
        </div>
    </section>

    <section class="cad-panel">
        <div class="cad-panel-heading">
            <div class="cad-section-label">
                <i class="fa-solid fa-folder-open"></i>
                DOKUMEN PENGAJUAN
            </div>

            <h2>Dokumen Pendukung</h2>

            <p>
                Dokumen yang berkaitan dengan pengajuan cuti pegawai.
            </p>
        </div>

        <div class="cad-documents">
            <div class="cad-document">
                <div class="cad-document-icon">
                    <i class="fa-regular fa-file-pdf"></i>
                </div>

                <div class="cad-document-info">
                    <strong class="cad-document-name">
                        Surat Permohonan Cuti
                    </strong>

                    <span class="cad-document-description">
                        {{ $item->suratPermohonanFinal
                            ? 'Dokumen PDF tersedia'
                            : 'Surat permohonan belum tersedia' }}
                    </span>
                </div>

                @if($item->suratPermohonanFinal)
                    <div class="cad-document-actions">
                        <a href="{{ route($prefix . 'surat', ['id' => $item->id, 'mode' => 'lihat']) }}" target="_blank" rel="noopener noreferrer" class="cad-document-download">
                            <i class="fa-solid fa-eye"></i>
                            Lihat
                        </a>
                        <a href="{{ route($prefix . 'surat', $item->id) }}" class="cad-document-download">
                            <i class="fa-solid fa-download"></i>
                            Unduh
                        </a>
                    </div>
                @else
                    <span class="cad-document-unavailable">
                        <i class="fa-solid fa-minus"></i>
                    </span>
                @endif
            </div>

            <div class="cad-document">
                <div class="cad-document-icon">
                    <i class="fa-solid fa-paperclip"></i>
                </div>

                <div class="cad-document-info">
                    <strong class="cad-document-name">
                        Lampiran Pengajuan
                    </strong>

                    <span class="cad-document-description">
                        @if($item->lampiran)
                            Lampiran tersedia.
                        @else
                            Tidak ada lampiran pengajuan
                        @endif
                    </span>
                </div>

                @if($item->lampiran)
                    <div class="cad-document-actions">
                        <a href="{{ route($prefix . 'lampiran', ['id' => $item->id, 'mode' => 'lihat']) }}" target="_blank" rel="noopener noreferrer" class="cad-document-download">
                            <i class="fa-solid fa-eye"></i>
                            Lihat
                        </a>
                        <a href="{{ route($prefix . 'lampiran', $item->id) }}" class="cad-document-download">
                            <i class="fa-solid fa-download"></i>
                            Unduh
                        </a>
                    </div>
@else
<span class="cad-document-unavailable"><i class="fa-solid fa-minus"></i></span>
@endif
            </div>

            <div class="cad-document">
                <div class="cad-document-icon">
                    <i class="fa-solid fa-file-contract"></i>
                </div>

                <div class="cad-document-info">
                    <strong class="cad-document-name">
                        Surat Keputusan Cuti
                    </strong>

                    <span class="cad-document-description">
                        @if($item->skCutiTerbit)
                            Nomor SK:
                            {{ $item->skCutiTerbit->nomor_sk }}
                        @else
                            Surat keputusan belum diterbitkan
                        @endif
                    </span>
                </div>

                @if($item->skCutiTerbit)
                    <div class="cad-document-actions">
                        <a href="{{ route($prefix . 'sk', ['id' => $item->id, 'mode' => 'lihat']) }}" target="_blank" rel="noopener noreferrer" class="cad-document-download">
                            <i class="fa-solid fa-eye"></i>
                            Lihat
                        </a>
                        <a href="{{ route($prefix . 'sk', $item->id) }}" class="cad-document-download">
                            <i class="fa-solid fa-download"></i>
                            Unduh
                        </a>
                    </div>
                @else
                    <span class="cad-document-unavailable">
                        <i class="fa-solid fa-minus"></i>
                    </span>
                @endif
            </div>
        </div>
    </section>

    <section class="cad-panel">
        <div class="cad-panel-heading">
            <div class="cad-section-label">
                <i class="fa-solid fa-code-branch"></i>
                ALUR PERSETUJUAN
            </div>

            <h2>Riwayat Persetujuan</h2>

            <p>
                Pantau setiap tahapan persetujuan pengajuan cuti.
            </p>
        </div>

        <div class="cad-timeline">
            @if($item->tanggal_pengajuan)
                <div class="cad-timeline-item">
                    <div class="cad-timeline-icon cad-tone-success">
                        <i class="fa-solid fa-check"></i>
                    </div>

                    <div class="cad-timeline-content">
                        <div class="cad-timeline-title">
                            <h3>Pengajuan Dikirim</h3>

                            <span class="cad-timeline-status cad-tone-success">
                                <span class="cad-status-dot"></span>
                                Selesai
                            </span>
                        </div>

                        <div class="cad-timeline-person">
                            {{ $nama }} | {{ $tanggalPengajuan }}
                        </div>
                    </div>
                </div>
            @endif

            @foreach($persetujuans as $p)
                @php
                    $timelineStatus = $statusPersetujuan[$p->status]
                        ?? ['neutral', 'fa-clock'];

                    $tahapSaya = $bisaMemutuskan &&
                        (int) $p->id === (int) $aktif->id;

                    $sudahDiputuskan = in_array(
                        $p->status,
                        ['approved', 'partially_approved', 'rejected'],
                        true
                    );
                @endphp

                <div class="cad-timeline-item">
                    <div class="cad-timeline-icon cad-tone-{{ $timelineStatus[0] }}">
                        <i class="fa-solid {{ $timelineStatus[1] }}"></i>
                    </div>

                    <div class="cad-timeline-content">
                        <div class="cad-timeline-title">
                            <h3>
                                Persetujuan {{ $p->role_label }}
                            </h3>

                            <span class="cad-timeline-status cad-tone-{{ $timelineStatus[0] }}">
                                <span class="cad-status-dot"></span>

                                {{ $tahapSaya
                                    ? 'Menunggu Anda'
                                    : $p->status_label }}
                            </span>
                        </div>

                        <div class="cad-timeline-person">
                            {{ $p->approver?->nama ?? 'Approver belum tersedia' }}

                            @if($tahapSaya)
                                | Tahapan Anda
                            @endif
                        </div>

                        @if($sudahDiputuskan)
                            <div class="cad-timeline-counts">
                                <span class="cad-timeline-count is-approved">
                                    <i class="fa-solid fa-check"></i>

                                    {{ (int) $p->jumlah_hari_disetujui }}
                                    disetujui
                                </span>

                                <span class="cad-timeline-count is-rejected">
                                    <i class="fa-solid fa-xmark"></i>

                                    {{ (int) $p->jumlah_hari_ditolak }}
                                    ditolak
                                </span>
                            </div>
                        @endif

                        @if(filled($p->catatan))
                            <div class="cad-timeline-note">
                                <strong>Catatan Persetujuan</strong>

                                <p>{{ $p->catatan }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            @if($item->skCutiTerbit)
                <div class="cad-timeline-item">
                    <div class="cad-timeline-icon cad-tone-success">
                        <i class="fa-solid fa-file-circle-check"></i>
                    </div>

                    <div class="cad-timeline-content">
                        <div class="cad-timeline-title">
                            <h3>Surat Keputusan Diterbitkan</h3>

                            <span class="cad-timeline-status cad-tone-success">
                                <span class="cad-status-dot"></span>
                                Selesai
                            </span>
                        </div>

                        <div class="cad-timeline-person">
                            Nomor SK:
                            {{ $item->skCutiTerbit->nomor_sk }}
                        </div>
                    </div>
                </div>
            @elseif($item->status === 'rejected')
                <div class="cad-timeline-item">
                    <div class="cad-timeline-icon cad-tone-danger">
                        <i class="fa-solid fa-xmark"></i>
                    </div>

                    <div class="cad-timeline-content">
                        <div class="cad-timeline-title">
                            <h3>Pengajuan Ditolak</h3>

                            <span class="cad-timeline-status cad-tone-danger">
                                <span class="cad-status-dot"></span>
                                Selesai
                            </span>
                        </div>

                        <div class="cad-timeline-person">
                            Pengajuan cuti tidak disetujui.
                        </div>
                    </div>
                </div>
            @elseif($item->status === 'cancelled')
                <div class="cad-timeline-item">
                    <div class="cad-timeline-icon cad-tone-neutral">
                        <i class="fa-solid fa-ban"></i>
                    </div>

                    <div class="cad-timeline-content">
                        <div class="cad-timeline-title">
                            <h3>Pengajuan Dibatalkan</h3>

                            <span class="cad-timeline-status cad-tone-neutral">
                                <span class="cad-status-dot"></span>
                                Dibatalkan
                            </span>
                        </div>

                        <div class="cad-timeline-person">
                            Proses persetujuan telah dihentikan.
                        </div>
                    </div>
                </div>
            @endif

            @if(
                !$item->tanggal_pengajuan &&
                $persetujuans->isEmpty() &&
                !$item->skCutiTerbit &&
                !in_array($item->status, ['rejected', 'cancelled'], true)
            )
                <div class="cad-empty">
                    Belum ada riwayat persetujuan.
                </div>
            @endif
        </div>
    </section>

    <section class="cad-panel">
        <div class="cad-panel-heading">
            <div class="cad-section-label">
                <i class="fa-solid fa-calendar-days"></i>
                DETAIL TANGGAL CUTI
            </div>

            <h2>Periode Pengajuan</h2>

            <p>
                Rincian seluruh tanggal yang diajukan oleh pegawai.
            </p>
        </div>

        <div class="cad-stats">
            @foreach($statistik as $stat)
                <div class="cad-stat {{ $stat['class'] }}">
                    <div class="cad-stat-icon">
                        <i class="fa-solid {{ $stat['icon'] }}"></i>
                    </div>

                    <div>
                        <span class="cad-stat-label">
                            {{ $stat['label'] }}
                        </span>

                        <strong class="cad-stat-value">
                            {{ $stat['value'] }}
                        </strong>

                        <span class="cad-stat-description">
                            Hari cuti
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="cad-date-heading">
            <h3>{{ $periode }}</h3>

            @if($details->isNotEmpty())
                <div class="cad-date-navigation">
                    <button
                        type="button"
                        class="cad-date-nav-button"
                        data-cad-scroll="cadDetailDates"
                        data-direction="-1"
                        aria-label="Tanggal sebelumnya"
                    >
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>

                    <button
                        type="button"
                        class="cad-date-nav-button"
                        data-cad-scroll="cadDetailDates"
                        data-direction="1"
                        aria-label="Tanggal berikutnya"
                    >
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            @endif
        </div>

        @if($details->isNotEmpty())
            <div class="cad-date-track" id="cadDetailDates">
                @foreach($details as $detail)
                    @php
                        $tanggal = $detail->tanggal
                            ->copy()
                            ->locale('id');

                        $tanggalStatus = $statusTanggal[$detail->status]
                            ?? [$detail->status, 'neutral', 'fa-minus'];
                    @endphp

                    <div class="cad-date-card cad-tone-{{ $tanggalStatus[1] }}">
                        <span class="cad-date-day">
                            {{ $tanggal->translatedFormat('l') }}
                        </span>

                        <strong class="cad-date-number">
                            {{ $tanggal->format('d') }}
                        </strong>

                        <span class="cad-date-month">
                            {{ $tanggal->translatedFormat('M Y') }}
                        </span>

                        <span class="cad-date-status">
                            <i class="fa-solid {{ $tanggalStatus[2] }}"></i>

                            {{ $tanggalStatus[0] }}
                        </span>
                    </div>
                @endforeach
            </div>

            <div class="cad-date-legend">
                <span class="cad-legend-item cad-tone-warning">
                    <span class="cad-legend-dot"></span>
                    Menunggu
                </span>

                <span class="cad-legend-item cad-tone-success">
                    <span class="cad-legend-dot"></span>
                    Disetujui
                </span>

                <span class="cad-legend-item cad-tone-danger">
                    <span class="cad-legend-dot"></span>
                    Ditolak
                </span>

                <span class="cad-legend-item cad-tone-neutral">
                    <span class="cad-legend-dot"></span>
                    Tidak dihitung / dibatalkan
                </span>
            </div>
        @else
            <div class="cad-empty">
                Belum ada rincian tanggal cuti.
            </div>
        @endif
    </section>

    @if($bisaMemutuskan && $jumlahDiterima > 0)
        <section class="cad-panel" id="cadDecisionPanel">
            <div class="cad-panel-heading">
                <div class="cad-section-label">
                    <i class="fa-solid fa-clipboard-check"></i>
                    KEPUTUSAN PERSETUJUAN
                </div>

                <h2>Tentukan Persetujuan Cuti</h2>

                <p>
                    Pilih tanggal yang ingin disetujui.
                    Tanggal yang tidak dipilih akan ditolak
                    pada tahapan Anda.
                </p>
            </div>

            <form
                method="POST"
                enctype="multipart/form-data"
                action="{{ route($prefix . 'proses', $item->id) }}"
                id="cadDecisionForm"
                data-director="{{ $isDirektur ? '1' : '0' }}"
            >
                @csrf

                <div class="cad-notice">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        Terdapat <strong>{{ $jumlahDiterima }} hari</strong>
                        yang dapat Anda proses pada tahapan ini.

                        Pilih kartu tanggal untuk menyetujui atau
                        membatalkan pilihan tanggal tersebut.
                    </div>
                </div>

                <div class="cad-date-heading">
                    <h3>Pilih Tanggal</h3>

                    <div class="cad-selection-actions">
                        <button
                            type="button"
                            class="cad-small-button"
                            id="cadSelectAll"
                        >
                            <i class="fa-solid fa-check-double"></i>
                            Pilih Semua
                        </button>

                        <button
                            type="button"
                            class="cad-small-button"
                            id="cadClearAll"
                        >
                            <i class="fa-solid fa-xmark"></i>
                            Kosongkan
                        </button>

                        <div class="cad-date-navigation">
                            <button
                                type="button"
                                class="cad-date-nav-button"
                                data-cad-scroll="cadChoiceDates"
                                data-direction="-1"
                                aria-label="Tanggal sebelumnya"
                            >
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>

                            <button
                                type="button"
                                class="cad-date-nav-button"
                                data-cad-scroll="cadChoiceDates"
                                data-direction="1"
                                aria-label="Tanggal berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="cad-date-track" id="cadChoiceDates">
                    @foreach($tanggalDiterima as $tanggal)
                        @php
                            $date = \Illuminate\Support\Carbon::parse(
                                $tanggal
                            )->locale('id');
                        @endphp

                        <label class="cad-choice">
                            <input
                                type="checkbox"
                                name="tanggal_disetujui[]"
                                value="{{ $tanggal }}"
                                data-cad-date-choice
                                aria-label="Setujui {{ $date->translatedFormat('l, j F Y') }}"
                                @checked(in_array($tanggal, $tanggalTerpilih, true))
                            >

                            <span class="cad-choice-content">
                                <span class="cad-choice-day">
                                    {{ $date->translatedFormat('l') }}
                                </span>

                                <strong class="cad-choice-number">
                                    {{ $date->format('d') }}
                                </strong>

                                <span class="cad-choice-month">
                                    {{ $date->translatedFormat('M Y') }}
                                </span>

                                <span class="cad-choice-state cad-choice-approved">
                                    <i class="fa-solid fa-circle-check"></i>
                                    Setujui
                                </span>

                                <span class="cad-choice-state cad-choice-rejected">
                                    <i class="fa-solid fa-circle-xmark"></i>
                                    Tolak
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>

                @error('tanggal_disetujui')
                    <div class="cad-field-error">
                        {{ $message }}
                    </div>
                @enderror

                <div class="cad-decision-summary" aria-live="polite">
                    <div class="cad-decision-stat cad-tone-success">
                        <div class="cad-decision-stat-icon">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>

                        <div>
                            <span class="cad-decision-stat-label">
                                Akan Disetujui
                            </span>

                            <strong class="cad-decision-stat-value">
                                <span id="cadApprovedCount">
                                    {{ $jumlahTerpilih }}
                                </span>
                                hari
                            </strong>
                        </div>
                    </div>

                    <div class="cad-decision-stat cad-tone-danger">
                        <div class="cad-decision-stat-icon">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </div>

                        <div>
                            <span class="cad-decision-stat-label">
                                Akan Ditolak
                            </span>

                            <strong class="cad-decision-stat-value">
                                <span id="cadRejectedCount">
                                    {{ $jumlahTidakTerpilih }}
                                </span>
                                hari
                            </strong>
                        </div>
                    </div>
                </div>

                <div class="cad-field">
                    <label for="cadNote">
                        Catatan Persetujuan

                        <span
                            class="cad-required"
                            id="cadNoteRequired"
                            @if($jumlahTidakTerpilih === 0) hidden @endif
                        >
                            *
                        </span>

                        <span
                            class="cad-optional"
                            id="cadNoteOptional"
                            @if($jumlahTidakTerpilih > 0) hidden @endif
                        >
                            (Opsional)
                        </span>
                    </label>

                    <textarea
                        name="catatan"
                        id="cadNote"
                        class="cad-textarea @error('catatan') is-invalid @enderror"
                        rows="4"
                        maxlength="16000"
                        placeholder="Tuliskan catatan atau alasan keputusan Anda..."
                    >{{ old('catatan') }}</textarea>

                    <div class="cad-field-footer">
                        <span
                            class="cad-field-hint"
                            id="cadNoteHint"
                        >
                            Tambahkan catatan jika diperlukan.
                        </span>

                        <span class="cad-character-count">
                            <span id="cadNoteCount">0</span>/16000
                        </span>
                    </div>

                    @error('catatan')
                        <div class="cad-field-error">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                @if($isDirektur)
                    <div class="cad-sk-panel" id="cadSkPanel">
                        <div class="cad-section-label">
                            <i class="fa-solid fa-file-contract"></i>
                            PENERBITAN SURAT KEPUTUSAN
                        </div>

                        <h3>Informasi Surat Keputusan Cuti</h3>

                        <p class="cad-sk-description">
                            Lengkapi informasi dan unggah dokumen SK
                            untuk menyelesaikan persetujuan cuti.
                        </p>

                        <div class="cad-sk-grid">
                            <div class="cad-field">
                                <label for="cadSkNumber">
                                    Nomor SK
                                    <span class="cad-required">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="nomor_sk"
                                    id="cadSkNumber"
                                    class="cad-input @error('nomor_sk') is-invalid @enderror"
                                    value="{{ old('nomor_sk') }}"
                                    maxlength="150"
                                    placeholder="Masukkan nomor surat keputusan"
                                >

                                @error('nomor_sk')
                                    <div class="cad-field-error">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="cad-field">
                                <label for="cadSkDate">
                                    Tanggal SK
                                    <span class="cad-required">*</span>
                                </label>

                                <input
                                    type="date"
                                    name="tanggal_sk"
                                    id="cadSkDate"
                                    class="cad-input @error('tanggal_sk') is-invalid @enderror"
                                    value="{{ old('tanggal_sk', now('Asia/Jakarta')->toDateString()) }}"
                                    max="{{ now('Asia/Jakarta')->toDateString() }}"
                                >

                                @error('tanggal_sk')
                                    <div class="cad-field-error">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        </div>

                        <div class="cad-field">
                            <label for="cadSkFile">
                                Dokumen SK
                                <span class="cad-required">*</span>
                            </label>

                            <div class="cad-upload">
                                <span class="cad-upload-icon">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </span>

                                <strong class="cad-upload-title">
                                    Klik untuk mengunggah dokumen SK
                                </strong>

                                <span class="cad-upload-description">
                                    Format PDF, maksimal 10 MB
                                </span>

                                <input
                                    type="file"
                                    name="file_sk"
                                    id="cadSkFile"
                                    accept=".pdf,application/pdf"
                                    aria-label="Unggah dokumen surat keputusan"
                                >
                            </div>

                            <div
                                class="cad-file-preview"
                                id="cadFilePreview"
                                hidden
                            >
                                <i class="fa-solid fa-file-pdf"></i>

                                <div class="cad-file-info">
                                    <strong
                                        class="cad-file-name"
                                        id="cadFileName"
                                    ></strong>

                                    <span
                                        class="cad-file-size"
                                        id="cadFileSize"
                                    ></span>
                                </div>

                                <button
                                    type="button"
                                    class="cad-file-remove"
                                    id="cadRemoveFile"
                                    aria-label="Hapus dokumen yang dipilih"
                                >
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>

                            <div
                                class="cad-field-error"
                                id="cadFileError"
                                hidden
                            ></div>

                            @error('file_sk')
                                <div class="cad-field-error">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div
                        class="cad-notice is-warning"
                        id="cadSkRejectNotice"
                        hidden
                    >
                        <i class="fa-solid fa-circle-info"></i>

                        <div>
                            Penolakan seluruh tanggal tidak memerlukan
                            penerbitan surat keputusan cuti.
                        </div>
                    </div>
                @endif

                <div
                    class="cad-alert is-error"
                    id="cadDecisionError"
                    role="alert"
                    hidden
                >
                    <i class="fa-solid fa-circle-exclamation"></i>

                    <span id="cadDecisionErrorText"></span>
                </div>

                <div class="cad-form-actions">
                    <button
                        type="submit"
                        name="keputusan"
                        value="tolak"
                        class="cad-button cad-button-danger"
                        id="cadRejectButton"
                        formnovalidate
                    >
                        <i class="fa-solid fa-circle-xmark"></i>
                        Tolak Seluruhnya
                    </button>

                    <button
                        type="submit"
                        name="keputusan"
                        value="proses"
                        class="cad-button cad-button-primary"
                        id="cadApproveButton"
                    >
                        <i class="fa-solid {{ $isDirektur ? 'fa-file-circle-check' : 'fa-check' }}"></i>

                        {{ $isDirektur
                            ? 'Finalisasi SK'
                            : 'Simpan Persetujuan' }}
                    </button>
                </div>

                <noscript>
                    <div class="cad-notice is-warning">
                        <i class="fa-solid fa-triangle-exclamation"></i>

                        Aktifkan JavaScript untuk menggunakan
                        konfirmasi dan ringkasan keputusan interaktif.
                    </div>
                </noscript>
            </form>
        </section>

        <dialog
            class="cad-dialog"
            id="cadConfirmDialog"
            aria-labelledby="cadDialogTitle"
            aria-describedby="cadDialogDescription"
        >
            <div class="cad-dialog-content">
                <div class="cad-dialog-icon" id="cadDialogIcon">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>

                <h3 id="cadDialogTitle">
                    Konfirmasi Persetujuan
                </h3>

                <p
                    class="cad-dialog-description"
                    id="cadDialogDescription"
                ></p>

                <div class="cad-dialog-summary">
                    <div class="cad-dialog-stat cad-tone-success">
                        <span>Disetujui</span>

                        <strong>
                            <span id="cadDialogApproved">0</span>
                            hari
                        </strong>
                    </div>

                    <div class="cad-dialog-stat cad-tone-danger">
                        <span>Ditolak</span>

                        <strong>
                            <span id="cadDialogRejected">0</span>
                            hari
                        </strong>
                    </div>
                </div>

                <div class="cad-dialog-warning">
                    Pastikan keputusan Anda sudah benar.
                    Keputusan yang telah dikirim tidak dapat
                    diubah melalui halaman ini.
                </div>

                <div class="cad-dialog-actions">
                    <button
                        type="button"
                        class="cad-button cad-button-secondary"
                        id="cadDialogCancel"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        class="cad-button cad-button-primary"
                        id="cadDialogConfirm"
                    >
                        <i class="fa-solid fa-check"></i>
                        Konfirmasi
                    </button>
                </div>
            </div>
        </dialog>
    @elseif($bisaMemutuskan)
        <div class="cad-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Tanggal persetujuan tidak tersedia.</strong>

                <div>
                    Tidak ada tanggal yang diterima pada tahapan ini.
                    Periksa data pengajuan sebelum melanjutkan.
                </div>
            </div>
        </div>
    @else
        <div class="cad-readonly">
            <div class="cad-readonly-icon">
                <i class="fa-solid fa-circle-info"></i>
            </div>

            <div>
                <h3>Tidak Ada Keputusan yang Diperlukan</h3>

                <p>
                    Pengajuan ini tidak sedang menunggu keputusan Anda.
                    Informasi pengajuan dan riwayat persetujuan tetap
                    dapat dilihat.
                </p>
            </div>
        </div>
    @endif

    <div class="cad-back">
        <a
            href="{{ route($prefix . 'index') }}"
            class="cad-button cad-button-secondary"
        >
            <i class="fa-solid fa-arrow-left"></i>
            Kembali
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const page = document.getElementById('cadPage');

        if (!page) {
            return;
        }

        const profileImage = document.getElementById('cadProfileImage');

        if (profileImage) {
            function removeBrokenImage() {
                profileImage.remove();
            }

            profileImage.addEventListener(
                'error',
                removeBrokenImage,
                { once: true }
            );

            if (
                profileImage.complete &&
                profileImage.naturalWidth === 0
            ) {
                removeBrokenImage();
            }
        }

        const navigationButtons = Array.from(
            page.querySelectorAll('[data-cad-scroll]')
        );

        const tracks = Array.from(
            page.querySelectorAll('.cad-date-track')
        );

        function updateNavigation(track) {
            const maxScroll =
                track.scrollWidth - track.clientWidth;

            navigationButtons
                .filter(function (button) {
                    return button.dataset.cadScroll === track.id;
                })
                .forEach(function (button) {
                    const direction = Number(
                        button.dataset.direction
                    );

                    button.disabled = direction < 0
                        ? track.scrollLeft <= 2
                        : track.scrollLeft >= maxScroll - 2;
                });
        }

        navigationButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                const track = document.getElementById(
                    button.dataset.cadScroll
                );

                if (!track) {
                    return;
                }

                const direction = Number(
                    button.dataset.direction
                );

                const distance = Math.max(
                    120,
                    Math.floor(track.clientWidth * .75)
                );

                track.scrollBy({
                    left: distance * direction,
                    behavior: window.matchMedia(
                        '(prefers-reduced-motion: reduce)'
                    ).matches
                        ? 'auto'
                        : 'smooth'
                });
            });
        });

        tracks.forEach(function (track) {
            track.addEventListener(
                'scroll',
                function () {
                    updateNavigation(track);
                },
                { passive: true }
            );

            updateNavigation(track);
        });

        window.addEventListener('resize', function () {
            tracks.forEach(updateNavigation);
        });

        if ('ResizeObserver' in window) {
            const observer = new ResizeObserver(function () {
                tracks.forEach(updateNavigation);
            });

            tracks.forEach(function (track) {
                observer.observe(track);
            });
        }

        const form = document.getElementById('cadDecisionForm');

        if (!form) {
            return;
        }

        const isDirector = form.dataset.director === '1';

        const choices = Array.from(
            form.querySelectorAll('[data-cad-date-choice]')
        );

        const total = choices.length;

        const selectAll = document.getElementById('cadSelectAll');
        const clearAll = document.getElementById('cadClearAll');

        const approvedCount = document.getElementById(
            'cadApprovedCount'
        );

        const rejectedCount = document.getElementById(
            'cadRejectedCount'
        );

        const note = document.getElementById('cadNote');
        const noteCount = document.getElementById('cadNoteCount');
        const noteHint = document.getElementById('cadNoteHint');

        const noteRequired = document.getElementById(
            'cadNoteRequired'
        );

        const noteOptional = document.getElementById(
            'cadNoteOptional'
        );

        const approveButton = document.getElementById(
            'cadApproveButton'
        );

        const rejectButton = document.getElementById(
            'cadRejectButton'
        );

        const decisionError = document.getElementById(
            'cadDecisionError'
        );

        const decisionErrorText = document.getElementById(
            'cadDecisionErrorText'
        );

        const skPanel = document.getElementById('cadSkPanel');

        const skRejectNotice = document.getElementById(
            'cadSkRejectNotice'
        );

        const skNumber = document.getElementById('cadSkNumber');
        const skDate = document.getElementById('cadSkDate');
        const skFile = document.getElementById('cadSkFile');

        const filePreview = document.getElementById(
            'cadFilePreview'
        );

        const fileName = document.getElementById('cadFileName');
        const fileSize = document.getElementById('cadFileSize');
        const fileError = document.getElementById('cadFileError');
        const removeFile = document.getElementById('cadRemoveFile');

        const dialog = document.getElementById(
            'cadConfirmDialog'
        );

        const dialogIcon = document.getElementById(
            'cadDialogIcon'
        );

        const dialogTitle = document.getElementById(
            'cadDialogTitle'
        );

        const dialogDescription = document.getElementById(
            'cadDialogDescription'
        );

        const dialogApproved = document.getElementById(
            'cadDialogApproved'
        );

        const dialogRejected = document.getElementById(
            'cadDialogRejected'
        );

        const dialogCancel = document.getElementById(
            'cadDialogCancel'
        );

        const dialogConfirm = document.getElementById(
            'cadDialogConfirm'
        );

        const originalApproveHtml = approveButton.innerHTML;
        const originalRejectHtml = rejectButton.innerHTML;
        const originalConfirmHtml = dialogConfirm.innerHTML;

        let pendingDecision = null;
        let confirmedDecision = null;
        let submitting = false;

        function getSelectedCount() {
            return choices.filter(function (choice) {
                return choice.checked;
            }).length;
        }

        function clearDecisionError() {
            decisionError.hidden = true;
            decisionErrorText.textContent = '';
        }

        function showDecisionError(message, field = null) {
            decisionErrorText.textContent = message;
            decisionError.hidden = false;

            if (field) {
                field.focus();
            } else {
                decisionError.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }
        }

        function updateNoteRequirement(required) {
            noteRequired.hidden = !required;
            noteOptional.hidden = required;

            note.required = required;

            noteHint.classList.toggle(
                'is-required',
                required
            );

            noteHint.textContent = required
                ? 'Catatan wajib diisi apabila terdapat penolakan.'
                : 'Tambahkan catatan jika diperlukan.';
        }

        function updateNoteCount() {
            noteCount.textContent = Array.from(
                note.value
            ).length;
        }

        function updateSkFields(required) {
            if (!isDirector) {
                return;
            }

            skPanel.hidden = !required;
            skRejectNotice.hidden = required;

            [skNumber, skDate, skFile].forEach(function (field) {
                field.required = required;
                field.disabled = !required;
            });
        }

        function updateSummary() {
            const selected = getSelectedCount();

            const rejected = total - selected;

            approvedCount.textContent = selected;
            rejectedCount.textContent = rejected;

            updateNoteRequirement(rejected > 0);

            updateSkFields(selected > 0);

            approveButton.disabled =
                submitting || selected === 0;

            rejectButton.disabled = submitting;

            clearDecisionError();
        }

        function setAllChoices(checked) {
            choices.forEach(function (choice) {
                choice.checked = checked;
            });

            updateSummary();
        }

        choices.forEach(function (choice) {
            choice.addEventListener(
                'change',
                updateSummary
            );
        });

        selectAll.addEventListener('click', function () {
            setAllChoices(true);
        });

        clearAll.addEventListener('click', function () {
            setAllChoices(false);
        });

        note.addEventListener('input', function () {
            updateNoteCount();

            clearDecisionError();
        });

        function formatFileSize(bytes) {
            if (bytes < 1024) {
                return bytes + ' B';
            }

            if (bytes < 1024 * 1024) {
                return (bytes / 1024).toFixed(1) + ' KB';
            }

            return (
                bytes / (1024 * 1024)
            ).toFixed(2) + ' MB';
        }

        function validateSkFile(file) {
            if (!file) {
                return 'Dokumen SK wajib diunggah.';
            }

            if (
                !file.name.toLowerCase().endsWith('.pdf') ||
                (
                    file.type &&
                    file.type !== 'application/pdf'
                )
            ) {
                return 'Dokumen SK harus berformat PDF.';
            }

            if (file.size === 0) {
                return 'Dokumen SK tidak boleh kosong.';
            }

            if (file.size > 10 * 1024 * 1024) {
                return 'Ukuran dokumen SK maksimal 10 MB.';
            }

            return null;
        }

        function clearFilePreview() {
            if (!isDirector) {
                return;
            }

            filePreview.hidden = true;
            fileName.textContent = '';
            fileSize.textContent = '';
        }

        function updateFilePreview() {
            if (!isDirector) {
                return;
            }

            fileError.hidden = true;
            fileError.textContent = '';

            const file = skFile.files[0];

            if (!file) {
                clearFilePreview();
                return;
            }

            const error = validateSkFile(file);

            if (error) {
                skFile.value = '';

                clearFilePreview();

                fileError.textContent = error;
                fileError.hidden = false;

                return;
            }

            fileName.textContent = file.name;
            fileSize.textContent = formatFileSize(file.size);
            filePreview.hidden = false;
        }

        if (isDirector) {
            skFile.addEventListener(
                'change',
                function () {
                    updateFilePreview();
                    clearDecisionError();
                }
            );

            removeFile.addEventListener(
                'click',
                function () {
                    skFile.value = '';

                    clearFilePreview();

                    fileError.hidden = true;
                    fileError.textContent = '';
                }
            );

            [skNumber, skDate].forEach(function (field) {
                field.addEventListener(
                    'input',
                    clearDecisionError
                );
            });
        }

        function validateDecision(decision) {
            const selected = decision === 'tolak'
                ? 0
                : getSelectedCount();

            const rejected = total - selected;

            clearDecisionError();

            if (decision === 'proses' && selected === 0) {
                showDecisionError(
                    'Pilih minimal satu tanggal atau gunakan Tolak Seluruhnya.'
                );

                return false;
            }

            if (rejected > 0 && note.value.trim() === '') {
                showDecisionError(
                    'Catatan wajib diisi apabila terdapat penolakan.',
                    note
                );

                return false;
            }

            if (note.value.length > 16000) {
                showDecisionError(
                    'Catatan maksimal 16000 karakter.',
                    note
                );

                return false;
            }

            if (isDirector && selected > 0) {
                if (skNumber.value.trim() === '') {
                    showDecisionError(
                        'Nomor SK wajib diisi.',
                        skNumber
                    );

                    return false;
                }

                if (skNumber.value.length > 150) {
                    showDecisionError(
                        'Nomor SK maksimal 150 karakter.',
                        skNumber
                    );

                    return false;
                }

                if (!skDate.value) {
                    showDecisionError(
                        'Tanggal SK wajib diisi.',
                        skDate
                    );

                    return false;
                }

                if (
                    skDate.max &&
                    skDate.value > skDate.max
                ) {
                    showDecisionError(
                        'Tanggal SK tidak boleh melebihi hari ini.',
                        skDate
                    );

                    return false;
                }

                const error = validateSkFile(
                    skFile.files[0]
                );

                if (error) {
                    showDecisionError(
                        error,
                        skFile
                    );

                    return false;
                }
            }

            return true;
        }

        function openConfirmation(decision) {
            const selected = decision === 'tolak'
                ? 0
                : getSelectedCount();

            const rejected = total - selected;

            pendingDecision = decision;

            dialogApproved.textContent = selected;
            dialogRejected.textContent = rejected;

            const isReject = decision === 'tolak';

            dialogIcon.classList.toggle(
                'is-danger',
                isReject
            );

            dialogIcon.innerHTML = isReject
                ? '<i class="fa-solid fa-circle-xmark"></i>'
                : '<i class="fa-solid fa-clipboard-check"></i>';

            dialogTitle.textContent = isReject
                ? 'Konfirmasi Penolakan'
                : (
                    isDirector
                        ? 'Konfirmasi Finalisasi SK'
                        : 'Konfirmasi Persetujuan'
                );

            dialogDescription.textContent = isReject
                ? 'Seluruh tanggal yang diterima pada tahapan Anda akan ditolak.'
                : (
                    isDirector
                        ? 'Keputusan persetujuan akan diselesaikan dan surat keputusan cuti akan diterbitkan.'
                        : 'Keputusan tanggal terpilih akan disimpan dan pengajuan diproses sesuai alur persetujuan.'
                );

            dialogConfirm.classList.toggle(
                'cad-button-primary',
                !isReject
            );

            dialogConfirm.classList.toggle(
                'cad-button-solid-danger',
                isReject
            );

            dialogConfirm.innerHTML = isReject
                ? '<i class="fa-solid fa-xmark"></i> Konfirmasi Penolakan'
                : '<i class="fa-solid fa-check"></i> Konfirmasi';

            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                const message =
                    dialogDescription.textContent +
                    '\n\nDisetujui: ' + selected +
                    ' hari\nDitolak: ' + rejected + ' hari';

                if (window.confirm(message)) {
                    submitConfirmedDecision();
                } else {
                    pendingDecision = null;
                }
            }
        }

        function submitConfirmedDecision() {
            if (!pendingDecision || submitting) {
                return;
            }

            const decision = pendingDecision;

            if (!validateDecision(decision)) {
                if (dialog.open) {
                    dialog.close();
                }

                pendingDecision = null;

                return;
            }

            confirmedDecision = decision;

            if (dialog.open) {
                dialog.close();
            }

            const submitter = decision === 'tolak'
                ? rejectButton
                : approveButton;

            form.requestSubmit(submitter);

            if (!submitting) {
                confirmedDecision = null;
            }
        }

        form.addEventListener('submit', function (event) {
            if (submitting) {
                event.preventDefault();
                return;
            }

            const decision = event.submitter?.value;

            if (!['proses', 'tolak'].includes(decision)) {
                event.preventDefault();

                showDecisionError(
                    'Silakan pilih keputusan persetujuan.'
                );

                return;
            }

            if (!validateDecision(decision)) {
                event.preventDefault();
                return;
            }

            if (confirmedDecision !== decision) {
                event.preventDefault();

                openConfirmation(decision);

                return;
            }

            if (decision === 'tolak') {
                choices.forEach(function (choice) {
                    choice.checked = false;
                });

                updateSkFields(false);
            }

            submitting = true;

            form.setAttribute('aria-busy', 'true');

            const activeButton = decision === 'tolak'
                ? rejectButton
                : approveButton;

            activeButton.innerHTML =
                '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';

            dialogConfirm.disabled = true;

            window.setTimeout(function () {
                approveButton.disabled = true;
                rejectButton.disabled = true;
                selectAll.disabled = true;
                clearAll.disabled = true;
            }, 0);
        });

        form.addEventListener(
            'invalid',
            function () {
                confirmedDecision = null;
            },
            true
        );

        dialogCancel.addEventListener(
            'click',
            function () {
                pendingDecision = null;
                confirmedDecision = null;

                dialog.close();
            }
        );

        dialogConfirm.addEventListener(
            'click',
            submitConfirmedDecision
        );

        dialog.addEventListener('cancel', function () {
            pendingDecision = null;
            confirmedDecision = null;
        });

        dialog.addEventListener('click', function (event) {
            if (event.target !== dialog) {
                return;
            }

            const rect = dialog.getBoundingClientRect();

            const outside =
                event.clientX < rect.left ||
                event.clientX > rect.right ||
                event.clientY < rect.top ||
                event.clientY > rect.bottom;

            if (outside && !submitting) {
                pendingDecision = null;
                confirmedDecision = null;

                dialog.close();
            }
        });

        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) {
                return;
            }

            submitting = false;
            pendingDecision = null;
            confirmedDecision = null;

            form.removeAttribute('aria-busy');

            approveButton.innerHTML = originalApproveHtml;
            rejectButton.innerHTML = originalRejectHtml;
            dialogConfirm.innerHTML = originalConfirmHtml;

            dialogConfirm.disabled = false;
            selectAll.disabled = false;
            clearAll.disabled = false;

            if (dialog.open) {
                dialog.close();
            }

            updateSummary();
            updateNoteCount();

            if (isDirector) {
                updateFilePreview();
            }
        });

        updateSummary();
        updateNoteCount();

        if (isDirector) {
            updateFilePreview();
        }
    });
</script>
@endpush
