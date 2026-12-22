@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $fmt = fn ($value, string $format = 'd/m/Y H:i') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
        $sexLabels = ['male' => __('lba.sex_male'), 'female' => __('lba.sex_female')];
    @endphp

    
<style>
/* ==========================================================
   LBA LABORATORY WORKSPACE
   Theme: Modern Clinical Laboratory / Premium Medical UI
   ========================================================== */

.lba-ws {
    --lba-ws-bg: #f3f7fa;
    --lba-ws-panel: #ffffff;
    --lba-ws-line: #dce6ed;

    --lba-ws-fg: #243746;
    --lba-ws-muted: #738797;

    --lba-ws-teal: #087f8c;
    --lba-ws-bright: #16a6a6;
    --lba-ws-light: #e5f5f5;

    --lba-ws-navy: #163247;
    --lba-ws-dark: #102638;

    background: var(--lba-ws-bg);
    border: 1px solid var(--lba-ws-line);
    border-radius: 14px;
    padding: 1.25rem;
    color: var(--lba-ws-fg);
    font-family: Inter, "Segoe UI", sans-serif;
}

/* ================= HEADER ================= */

.lba-ws__bar {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--lba-ws-line);
}

.lba-ws__eyebrow {
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: var(--lba-ws-teal);
}

.lba-ws__title {
    margin-top: 0.25rem;
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--lba-ws-navy);
}

.lba-ws__meta {
    margin-top: 0.375rem;
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    font-size: 0.75rem;
    color: var(--lba-ws-muted);
}

.lba-ws__bar-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

/* ================= BUTTON ================= */

.lba-ws__btn {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.55rem 0.9rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 8px;
    background: #fff;
    color: var(--lba-ws-navy);
    font-size: 0.8125rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: all .2s ease;
}

.lba-ws__btn:hover {
    background: var(--lba-ws-light);
    border-color: var(--lba-ws-bright);
    color: var(--lba-ws-teal);
}

.lba-ws__btn:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.lba-ws__btn--primary {
    border-color: var(--lba-ws-teal);
    background: var(--lba-ws-teal);
    color: #fff;
}

.lba-ws__btn--primary:hover {
    background: #066b76;
    border-color: #066b76;
    color: #fff;
}

.lba-ws__btn--danger {
    border-color: #f3c7ce;
    color: #c24155;
    background: #fff;
}

.lba-ws__btn--danger:hover {
    background: #fff0f2;
}

.lba-ws__btn.is-active {
    border-color: var(--lba-ws-teal);
    background: var(--lba-ws-light);
    color: var(--lba-ws-teal);
}

/* ================= MAIN GRID ================= */

.lba-ws__grid {
    display: grid;
    gap: 1rem;
    margin-top: 1rem;
    grid-template-columns: minmax(0, 1fr);
}

@media (min-width: 1100px) {
    .lba-ws__grid {
        grid-template-columns: 9.5rem minmax(0, 1fr) 20rem;
    }
}

/* ================= IMAGE RAIL ================= */

.lba-ws__rail {
    display: flex;
    flex-direction: column;
    gap: .5rem;
}

.lba-ws__rail-title {
    font-size: .6875rem;
    font-weight: 700;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--lba-ws-muted);
}

.lba-ws__rail-list {
    display: flex;
    flex-direction: column;
    gap: .5rem;
}

.lba-ws-thumb {
    position: relative;
    display: block;
    width: 100%;
    padding: 0;
    border: 2px solid transparent;
    border-radius: 9px;
    background: #e7eef3;
    overflow: hidden;
    cursor: pointer;
    transition: border-color .2s;
}

.lba-ws-thumb img {
    display: block;
    width: 100%;
    height: 4.25rem;
    object-fit: cover;
}

.lba-ws-thumb.is-active {
    border-color: var(--lba-ws-teal);
}

.lba-ws-thumb__count {
    position: absolute;
    right: .25rem;
    bottom: .25rem;
    padding: .0625rem .375rem;
    border-radius: 999px;
    background: rgba(16,38,56,.85);
    font-size: .625rem;
    color: #fff;
}

/* ================= IMAGE WORKSPACE ================= */

.lba-ws__center {
    display: flex;
    flex-direction: column;
    gap: .625rem;
    min-width: 0;
}

.lba-ws__toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: .375rem;
}

.lba-ws__stage {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 20rem;
    max-height: 70vh;
    padding: .75rem;
    border: 1px solid #d4e1e9;
    border-radius: 10px;
    background: #eaf0f4;
    overflow: hidden;
    touch-action: none;
}

.lba-ws__canvas {
    position: relative;
    display: inline-block;
    line-height: 0;
    transform-origin: center center;
}

.lba-ws__image {
    display: block;
    max-width: 100%;
    max-height: 64vh;
    width: auto;
    height: auto;
    user-select: none;
    -webkit-user-drag: none;
}

.lba-ws__overlay {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.lba-ws__shape {
    pointer-events: none;
}

.lba-ws__shape--selectable {
    pointer-events: auto;
    cursor: pointer;
}

.lba-ws__stage--draw {
    cursor: crosshair;
}

.lba-ws__stage--pan {
    cursor: grab;
}

.lba-ws__zoombar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .5rem;
    font-size: .75rem;
    color: var(--lba-ws-muted);
}

.lba-ws__range {
    width: 8rem;
}

/* ================= RIGHT PANEL ================= */

.lba-ws__panel {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.lba-ws__block {
    padding: .95rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 11px;
    background: #fff;
    box-shadow: 0 2px 8px rgba(25,55,75,.035);
}

.lba-ws__block-title {
    font-size: .6875rem;
    font-weight: 700;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--lba-ws-teal);
    margin-bottom: .75rem;
}

.lba-ws__dl {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: .4rem .75rem;
    font-size: .8125rem;
}

.lba-ws__dl dt {
    color: var(--lba-ws-muted);
}

.lba-ws__dl dd {
    color: var(--lba-ws-navy);
    font-weight: 500;
    overflow-wrap: anywhere;
}

.lba-ws__field {
    display: flex;
    flex-direction: column;
    gap: .3rem;
    margin-bottom: .625rem;
}

.lba-ws__label {
    font-size: .75rem;
    font-weight: 600;
    color: #526b7c;
}

/* ================= INPUT ================= */

.lba-ws__input,
.lba-ws__textarea {
    width: 100%;
    padding: .55rem .7rem;
    border: 1px solid #d6e1e8;
    border-radius: 7px;
    background: #fbfdfe;
    color: var(--lba-ws-navy);
    font-size: .8125rem;
    transition: border-color .2s, box-shadow .2s;
}

.lba-ws__input:focus,
.lba-ws__textarea:focus {
    outline: none;
    border-color: var(--lba-ws-bright);
    box-shadow: 0 0 0 3px rgba(22,166,166,.12);
    background: #fff;
}

.lba-ws__input[readonly] {
    color: var(--lba-ws-muted);
    background: #f1f5f8;
}

.lba-ws__inputgroup {
    display: flex;
    align-items: stretch;
    gap: .375rem;
}

.lba-ws__inputgroup .lba-ws__input {
    flex: 1 1 auto;
    min-width: 0;
}

.lba-ws__inputgroup .lba-ws__btn {
    flex: 0 0 auto;
}

.lba-ws__textarea {
    resize: vertical;
    min-height: 3.5rem;
}

/* ================= LIST ================= */

.lba-ws__list {
    display: flex;
    flex-direction: column;
    gap: .375rem;
    margin: 0;
    padding: 0;
    list-style: none;
    max-height: 16rem;
    overflow-y: auto;
}

.lba-ws__item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    width: 100%;
    padding: .55rem .7rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 7px;
    background: #f8fbfc;
    color: var(--lba-ws-fg);
    font-size: .8125rem;
    text-align: left;
    cursor: pointer;
    transition: all .2s ease;
}

.lba-ws__item:hover {
    border-color: var(--lba-ws-bright);
    background: #effafa;
}

.lba-ws__item.is-active {
    border-color: var(--lba-ws-teal);
    background: #e7f5f5;
    color: var(--lba-ws-teal);
}

.lba-ws__item-type {
    font-size: .625rem;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: var(--lba-ws-teal);
}

.lba-ws__empty {
    font-size: .8125rem;
    color: var(--lba-ws-muted);
}

.lba-ws__hint {
    font-size: .6875rem;
    color: var(--lba-ws-muted);
}

.lba-ws__mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: .6875rem;
    word-break: break-all;
}

/* ================= CAPTURE ================= */

.lba-ws__capture {
    margin-bottom: .625rem;
}

.lba-ws__capture-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .5rem;
}

.lba-ws__capture-select {
    max-width: 16rem;
}

.lba-ws__capture-video {
    display: block;
    width: 100%;
    max-height: 20rem;
    margin-top: .625rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 8px;
    background: #102638;
    object-fit: contain;
}

.lba-ws__capture-error {
    margin-top: .5rem;
    font-size: .75rem;
    color: #c24155;
}

.lba-ws__capture-progress {
    margin-top: .5rem;
    font-size: .75rem;
    color: var(--lba-ws-teal);
}

/* ================= AI ANALYSIS ================= */

.lba-ws__shape--ai {
    stroke-dasharray: 6 4;
}

.lba-ws__badge {
    display: inline-flex;
    align-items: center;
    gap: .25rem;
    padding: .125rem .45rem;
    border-radius: 999px;
    font-size: .625rem;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.lba-ws__badge--ai {
    background: #f3eafa;
    color: #9346ad;
}

.lba-ws__badge--human {
    background: #fff5dc;
    color: #a66c08;
}

.lba-ws__suggestion {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    padding: .45rem .55rem;
    border: 1px dashed #d8b7e5;
    border-radius: 7px;
    background: #fbf6fd;
    font-size: .75rem;
}

.lba-ws__suggestion-label {
    color: var(--lba-ws-fg);
    overflow-wrap: anywhere;
}

.lba-ws__suggestion-conf {
    color: #9346ad;
    font-weight: 700;
    white-space: nowrap;
}

.lba-ws__statusrow {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    font-size: .75rem;
}

.lba-ws__ai-result {
    margin-top: .75rem;
}

.lba-ws__ai-output {
    margin-bottom: .5rem;
    padding: .8rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 8px;
    background: #f6f9fb;
    color: #304b5e;
    font-size: .8125rem;
    line-height: 1.65;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    max-height: 26rem;
    overflow-y: auto;
}

.lba-ws__list--ai {
    max-height: 44rem;
}

.lba-ws__ai-entry {
    padding: .7rem;
    border: 1px solid #e7d8ed;
    border-radius: 8px;
    background: #fcf9fd;
}

.lba-ws__ai-entry-head {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: .5rem;
    margin-bottom: .5rem;
    font-size: .75rem;
    font-weight: 700;
    color: #9346ad;
}

.lba-ws__ai-entry-meta {
    font-weight: 400;
    color: var(--lba-ws-muted);
}

.lba-ws__ai-entry .lba-ws__ai-output {
    margin-bottom: 0;
}

/* Toolbar Analisis AI: SINA AI + pilih model + Generate */
.lba-ws__ai-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .75rem;
    margin: .25rem 0 .5rem;
}

.lba-ws__ai-brand {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    font-weight: 700;
    color: var(--lba-ws-navy);
}

.lba-ws__ai-brand-sub {
    font-weight: 400;
    color: var(--lba-ws-muted);
}

.lba-ws__ai-model {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
}

.lba-ws__ai-model .lba-ws__input {
    min-width: 13rem;
}

.lba-ws__ai-entry-actions {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
}

.lba-ws__ai-status {
    border: 1px solid #dbe1e6;
    border-radius: 999px;
    padding: .15rem .55rem;
    font-size: .625rem;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    cursor: pointer;
    transition: all .15s ease;
}

.lba-ws__ai-status--active {
    border-color: #b7e3c9;
    background: #e7f6ee;
    color: #1a7f4b;
}

.lba-ws__ai-status--inactive {
    border-color: #dbe1e6;
    background: #f1f3f5;
    color: #64748b;
}

.lba-ws__ai-entry.is-active {
    border-color: #b7e3c9;
    background: #f4fbf7;
}

/* ================= VISIBILITY ================= */

.lba-ws .hidden {
    display: none !important;
}

/* ================= UPLOAD MODAL ================= */

#lba-ws-upload-modal {
    color: #243746;
}

#lba-ws-upload-modal .lba-ws__hint {
    color: #64748b;
}

/* ================= ASSESSMENT RESULTS ================= */

.lba-ws__results {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.lba-ws__results-row {
    display: grid;
    gap: .75rem;
    grid-template-columns: 1fr;
}

@media (min-width: 720px) {
    .lba-ws__results-row {
        grid-template-columns: 1fr 1fr;
    }
}

/* ================= RESULT COLORS ================= */

.lba-ws__color-group {
    display: flex;
    flex-wrap: wrap;
    gap: .5rem;
}

.lba-ws__color-btn {
    display: inline-flex;
    align-items: center;
    gap: .375rem;
    padding: .55rem 1rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 8px;
    background: #fff;
    color: var(--lba-ws-fg);
    font-size: .8125rem;
    font-weight: 600;
    cursor: pointer;
    transition: all .2s ease;
}

.lba-ws__color-btn:hover {
    background: #f5f9fa;
}

.lba-ws__color-btn.is-active {
    border-color: currentColor;
    box-shadow: 0 0 0 2px rgba(0,0,0,.04);
}

.lba-ws__color-btn[data-value="hijau"] {
    color: #16834b;
}

.lba-ws__color-btn[data-value="kuning"] {
    color: #b77908;
}

.lba-ws__color-btn[data-value="merah"] {
    color: #cf4355;
}

.lba-ws__color-swatch {
    width: .875rem;
    height: .875rem;
    border-radius: 999px;
    display: inline-block;
}

.lba-ws__color-btn[data-value="hijau"] .lba-ws__color-swatch {
    background: #22a565;
}

.lba-ws__color-btn[data-value="kuning"] .lba-ws__color-swatch {
    background: #e5a72c;
}

.lba-ws__color-btn[data-value="merah"] .lba-ws__color-swatch {
    background: #dc5363;
}

/* ================= SUMMARY CARDS ================= */

.lba-ws__summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .75rem;
    margin: 1rem 0;
}

@media (min-width: 720px) {
    .lba-ws__summary {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}

.lba-ws__summary-card {
    padding: 1rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 11px;
    background: #fff;
    display: flex;
    flex-direction: column;
    gap: .3rem;
    box-shadow: 0 2px 8px rgba(25,55,75,.035);
}

.lba-ws__summary-label {
    font-size: .6875rem;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: var(--lba-ws-muted);
}

.lba-ws__summary-value {
    font-size: 2rem;
    font-weight: 800;
    line-height: 1.1;
    color: var(--lba-ws-navy);
}

.lba-ws__summary-card[data-color="hijau"] .lba-ws__summary-value {
    color: #16834b;
}

.lba-ws__summary-card[data-color="kuning"] .lba-ws__summary-value {
    color: #b77908;
}

.lba-ws__summary-card[data-color="merah"] .lba-ws__summary-value {
    color: #cf4355;
}

.lba-ws__summary-card[data-color="unrated"] .lba-ws__summary-value {
    color: var(--lba-ws-teal);
}

.lba-ws__summary-hint {
    font-size: .75rem;
    color: var(--lba-ws-muted);
    margin: 0 0 1rem;
}

/* ================= RESULT ITEMS ================= */

.lba-ws__result-item {
    display: flex;
    flex-direction: column;
    gap: .5rem;
    padding: .85rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 9px;
    background: #fff;
}

.lba-ws__result-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
}

.lba-ws__result-name {
    font-size: .875rem;
    font-weight: 700;
    color: var(--lba-ws-navy);
}

.lba-ws__result-meta {
    font-size: .6875rem;
    color: var(--lba-ws-muted);
}

.lba-ws__result-note {
    font-size: .8125rem;
    color: #526b7c;
    white-space: pre-wrap;
}

.lba-ws__badge-result {
    display: inline-flex;
    align-items: center;
    gap: .25rem;
    padding: .2rem .55rem;
    border-radius: 999px;
    font-size: .6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
}

.lba-ws__badge-result[data-value="hijau"] {
    background: #e7f6ed;
    color: #16834b;
}

.lba-ws__badge-result[data-value="kuning"] {
    background: #fff6df;
    color: #a66c08;
}

.lba-ws__badge-result[data-value="merah"] {
    background: #fff0f1;
    color: #cf4355;
}

.lba-ws__result-actions {
    display: flex;
    gap: .375rem;
}

/* ================= ICON BUTTON ================= */

.lba-ws__icon-btn {
    display: inline-flex;
    align-items: center;
    gap: .25rem;
    padding: .3rem .55rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 6px;
    background: #fff;
    color: var(--lba-ws-fg);
    font-size: .75rem;
    font-weight: 600;
    cursor: pointer;
    transition: all .2s ease;
}

.lba-ws__icon-btn:hover {
    background: var(--lba-ws-light);
    border-color: var(--lba-ws-bright);
}

.lba-ws__icon-btn--danger {
    border-color: #f3c7ce;
    color: #c24155;
}

.lba-ws__icon-btn--danger:hover {
    background: #fff0f2;
}

.lba-ws__icon-btn--primary {
    border-color: var(--lba-ws-teal);
    background: var(--lba-ws-teal);
    color: #fff;
}

.lba-ws__icon-btn--primary:hover {
    background: #066b76;
}

.lba-ws__result-rate {
    margin-top: .375rem;
}

.lba-ws__badge-rate {
    display: inline-flex;
    align-items: center;
    gap: .375rem;
    padding: .3rem .65rem;
    border-radius: 999px;
    font-size: .6875rem;
    font-weight: 600;
}

.lba-ws__badge-rate svg {
    width: .875rem;
    height: .875rem;
}

.lba-ws__badge-rate.is-rated {
    background: #e7f6ed;
    color: #16834b;
}

.lba-ws__badge-rate.is-unrated {
    background: #edf2f5;
    color: var(--lba-ws-muted);
}

.lba-ws__result-actions svg {
    width: .875rem;
    height: .875rem;
}

/* ================= SELECT2 ================= */

.lba-ws .select2-container--default .select2-selection--single {
    background: #fbfdfe;
    border: 1px solid #d6e1e8;
    border-radius: 7px;
    height: 2.25rem;
}

.lba-ws .select2-container--default .select2-selection--single .select2-selection__rendered {
    color: var(--lba-ws-navy);
    line-height: 2.25rem;
    font-size: .8125rem;
}

.lba-ws .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 2.25rem;
}

.lba-ws .select2-container--default .select2-selection--single .select2-selection__arrow b {
    border-color: #718797 transparent transparent transparent;
}

.select2-dropdown {
    background: #fff;
    border: 1px solid var(--lba-ws-line);
    border-radius: 7px;
    overflow: hidden;
}

.select2-container--default .select2-search--dropdown .select2-search__field {
    background: #fbfdfe;
    border: 1px solid var(--lba-ws-line);
    color: var(--lba-ws-navy);
}

.select2-container--default .select2-results__option {
    color: var(--lba-ws-fg);
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background: var(--lba-ws-teal);
    color: #fff;
}

.select2-container--default .select2-results__option[aria-selected="true"] {
    background: var(--lba-ws-light);
    color: var(--lba-ws-teal);
}

/* ================= TABS ================= */

.lba-ws__tabs {
    margin-top: 1rem;
}

.lba-ws__tablist {
    display: flex;
    flex-wrap: wrap;
    gap: .375rem;
    padding-bottom: .5rem;
    border-bottom: 1px solid var(--lba-ws-line);
    margin-bottom: .875rem;
}

.lba-ws__tab {
    display: inline-flex;
    align-items: center;
    gap: .375rem;
    padding: .55rem .9rem;
    border: 1px solid transparent;
    border-radius: 8px;
    background: transparent;
    color: var(--lba-ws-muted);
    font-size: .8125rem;
    font-weight: 600;
    cursor: pointer;
    transition: all .2s ease;
}

.lba-ws__tab:hover {
    color: var(--lba-ws-teal);
    background: var(--lba-ws-light);
}

.lba-ws__tab.is-active {
    color: #fff;
    border-color: var(--lba-ws-teal);
    background: var(--lba-ws-teal);
}

.lba-ws__tabpanel {
    display: none;
    flex-direction: column;
    gap: .75rem;
}

.lba-ws__tabpanel.is-active {
    display: flex;
}

/* ================= REGISTRANT ================= */

.lba-ws .lba-ws__registrant {
    margin-top: .875rem;
    padding: .95rem 1rem;
    border: 1px solid var(--lba-ws-line);
    border-radius: 11px;
    background: #fff;
}

.lba-ws .lba-ws__registrant th,
.lba-ws .lba-ws__registrant td {
    color: var(--lba-ws-fg);
}

.lba-ws .lba-ws__registrant .assessment-print-section {
    color: var(--lba-ws-teal);
    border-bottom-color: var(--lba-ws-line);
}

.lba-ws .lba-ws__registrant .assessment-print-label,
.lba-ws .lba-ws__registrant .assessment-print-colon {
    color: var(--lba-ws-muted);
}

/* ================= RESPONSIVE ================= */

@media (max-width: 640px) {
    .lba-ws {
        padding: .85rem;
        border-radius: 10px;
    }

    .lba-ws__title {
        font-size: 1.1rem;
    }

    .lba-ws__summary {
        gap: .5rem;
    }

    .lba-ws__summary-card {
        padding: .75rem;
    }

    .lba-ws__summary-value {
        font-size: 1.6rem;
    }

    .lba-ws__stage {
        min-height: 15rem;
    }
}

/* ================= SCROLLBAR ================= */

.lba-ws * {
    scrollbar-width: thin;
    scrollbar-color: #b8cbd5 transparent;
}

.lba-ws *::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

.lba-ws *::-webkit-scrollbar-thumb {
    background: #b8cbd5;
    border-radius: 10px;
}

.lba-ws *::-webkit-scrollbar-track {
    background: transparent;
}

        /* ==================== Tabel riwayat status ==================== */
        .lba-ws__table-wrap { overflow-x: auto; border: 1px solid var(--lba-ws-line); border-radius: 0.625rem; }
        .lba-ws__table { width: 100%; border-collapse: collapse; font-size: 0.8125rem; }
        .lba-ws__table th,
        .lba-ws__table td { padding: 0.55rem 0.75rem; text-align: left; color: var(--lba-ws-fg); vertical-align: top; }
        .lba-ws__table thead th { background: rgba(255, 255, 255, 0.06); color: var(--lba-ws-muted); font-size: 0.6875rem; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; white-space: nowrap; border-bottom: 1px solid var(--lba-ws-line); }
        .lba-ws__table tbody td { border-bottom: 1px solid var(--lba-ws-line); }
        .lba-ws__table tbody tr:nth-child(even) { background: rgba(255, 255, 255, 0.035); }
        .lba-ws__table tbody tr:hover { background: rgba(10, 165, 166, 0.14); }
        .lba-ws__table tbody tr:last-child td { border-bottom: 0; }
        .lba-ws__table th:first-child,
        .lba-ws__table td:first-child { padding-left: 0.9rem; }
        .lba-ws__table th:last-child,
        .lba-ws__table td:last-child { padding-right: 0.9rem; }

</style>

    <div class="lba-ws" id="lba-ws">
        <div class="lba-ws__bar">
            <div>
                <p class="lba-ws__eyebrow">{{ __('lba.ws_eyebrow') }}</p>
                <p class="lba-ws__meta" style="text-align:right">
                    <span>{{ __('lba.ws_id_examination') }}- {{ $examination->no_urut ?: $examination->id }}</span>
                    <span>·</span>
                    <span>{{ __('lba.status') }}: {{ optional($examination->examinationStatus)->name ?: '-' }}</span>
                    <span>·</span>
                    <span>{{ __('lba.mode') }}: {{ $modeLabels[$examination->mode] ?? ($examination->mode ?: '-') }}</span>
                </p>
            </div>
            <div class="lba-ws__bar-actions">
              
                <a class="lba-ws__btn lba-ws__btn--primary" href="{{ route($routeName . '.review', $examination->getRouteKey()) }}">
                    <i data-lucide="clipboard-check"></i> {{ __('lba.ws_assessment_form') }}
                </a>
                <a class="lba-ws__btn" href="{{ route($routeName . '.index') }}">
                    <i data-lucide="arrow-left"></i> {{ __('lba.ws_back') }}
                </a>
            </div>
        </div>

        {{-- ==================== Data Pendaftar & Informasi Janji Temu ====================
             Format tabel identik halaman lba_examinations/start/{id}. --}}
        <div class="assessment-print-info lba-ws__registrant">
            <table>
                <tbody>
                    <tr>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('lba.registrant') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.name') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.patient_number') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->patient_number ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.sex') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $sexLabels[optional($patient)->sex] ?? (optional($patient)->sex ?: '-') }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.birthday') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $fmt(optional($patient)->date_of_birth ?: optional($patient)->birth_date, 'd/m/Y') }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.phone') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->phone ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.email') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->email ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.address') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->address ?: '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                        @if($appointment)
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('lba.appointment_info') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('lba.schedule') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $fmt($appointment->booking_date ?: $appointment->starts_at, 'd/m/Y H:i') }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.branch') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($appointment->branch)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('appointments.service_type') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($appointment->serviceType)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.staff') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($appointment->staffUser)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('events.title') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($appointment->event)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.status') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($appointment->status)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('appointments.no_urut') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $appointment->no_urut ?: '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                        @endif
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="lba-ws__grid">
            {{-- ==================== Rail: thumbnail gambar ==================== --}}
            <aside class="lba-ws__rail">
                  @if ($config['canAnnotate'] ?? false)
                    <button class="lba-ws__btn lba-ws__btn--primary" type="button" data-modal-target="lba-ws-upload-modal" data-ws-upload-open>
                        <i data-lucide="upload"></i> {{ __('lba.ws_upload') }}
                    </button>
                @endif
                <p class="lba-ws__rail-title">{{ __('lba.ws_images') }}</p>
                <div class="lba-ws__rail-list" data-ws-thumbs></div>
            </aside>

            {{-- ==================== Kolom tengah: capture + viewer ==================== --}}
            <section class="lba-ws__center">
                <div class="lba-ws__block lba-ws__capture">
                    <p class="lba-ws__block-title">{{ __('lba.ws_capture_title') }}</p>
                    <p class="lba-ws__empty hidden" data-ws-cam-unsupported>{{ __('lba.ws_capture_not_supported') }}</p>
                    <div data-ws-cam-body>
                        <div class="lba-ws__capture-row">
                            <select class="lba-ws__input lba-ws__capture-select" data-ws-cam-select></select>
                            <button class="lba-ws__btn lba-ws__btn--primary" type="button" data-ws-cam-start>
                                <i data-lucide="video"></i> {{ __('lba.ws_capture_start') }}
                            </button>
                            <button class="lba-ws__btn hidden" type="button" data-ws-cam-stop>
                                <i data-lucide="square"></i> {{ __('lba.ws_capture_stop') }}
                            </button>
                            <button class="lba-ws__btn lba-ws__btn--primary hidden" type="button" data-ws-cam-shoot>
                                <i data-lucide="camera"></i> {{ __('lba.ws_capture_shoot') }}
                            </button>
                        </div>
                        <video class="lba-ws__capture-video hidden" autoplay muted playsinline data-ws-video></video>
                        <canvas style="display:none" data-ws-cam-canvas></canvas>
                        <p class="lba-ws__hint">{{ __('lba.ws_capture_hint') }}</p>
                        <p class="lba-ws__capture-error hidden" data-ws-cam-error></p>
                        <p class="lba-ws__capture-progress hidden" data-ws-cam-progress>
                            {{ __('lba.ws_uploading') }} <span data-ws-cam-percent></span>
                        </p>
                    </div>
                </div>

                <p class="lba-ws__empty hidden" data-ws-no-image>{{ __('lba.ws_no_image') }}</p>

                <div data-ws-viewer>
                    <div class="lba-ws__toolbar">
                        <button class="lba-ws__btn is-active" type="button" data-ws-tool="select">{{ __('lba.ws_tool_select') }}</button>
                        <button class="lba-ws__btn" type="button" data-ws-tool="point">{{ __('lba.ws_tool_point') }}</button>
                        <button class="lba-ws__btn" type="button" data-ws-tool="rectangle">{{ __('lba.ws_tool_rectangle') }}</button>
                        <button class="lba-ws__btn" type="button" data-ws-tool="polygon">{{ __('lba.ws_tool_polygon') }}</button>
                        <button class="lba-ws__btn hidden" type="button" data-ws-undo>{{ __('lba.ws_undo_point') }}</button>
                        <button class="lba-ws__btn lba-ws__btn--primary hidden" type="button" data-ws-finish>{{ __('lba.ws_finish_polygon') }}</button>
                    </div>

                    <div class="lba-ws__stage lba-ws__stage--pan" data-ws-stage>
                        <div class="lba-ws__canvas" data-ws-canvas>
                            <img class="lba-ws__image" alt="{{ __('lba.ws_image_alt') }}" draggable="false" data-ws-image>
                            <svg class="lba-ws__overlay" preserveAspectRatio="none" data-ws-overlay>
                                <g data-ws-shapes></g>
                                <g data-ws-preview></g>
                            </svg>
                        </div>
                    </div>

                    <div class="lba-ws__zoombar">
                        <button class="lba-ws__btn" type="button" data-ws-zoom-out>−</button>
                        <span data-ws-zoom-label>100%</span>
                        <button class="lba-ws__btn" type="button" data-ws-zoom-in>+</button>
                        <button class="lba-ws__btn" type="button" data-ws-fit>{{ __('lba.ws_zoom_fit') }}</button>
                        <label class="lba-ws__label" for="lba-ws-brightness">{{ __('lba.ws_brightness') }}</label>
                        <input class="lba-ws__range" id="lba-ws-brightness" max="200" min="20" type="range" value="100" data-ws-brightness>
                        <label class="lba-ws__label" for="lba-ws-contrast">{{ __('lba.ws_contrast') }}</label>
                        <input class="lba-ws__range" id="lba-ws-contrast" max="200" min="20" type="range" value="100" data-ws-contrast>
                        <span class="lba-ws__hint">{{ __('lba.ws_display_hint') }}</span>
                    </div>
                    <p class="lba-ws__hint">{{ __('lba.ws_pan_hint') }}</p>
                </div>
            </section>

            {{-- ==================== Panel kanan ==================== --}}
            <aside class="lba-ws__panel">
                <div class="lba-ws__block">
                    <p class="lba-ws__block-title">{{ __('lba.ws_examination') }}</p>
                    <dl class="lba-ws__dl">
                        <dt>{{ __('common.branch') }}</dt>
                        <dd>{{ optional($examination->branch)->name ?: '-' }}</dd>
                        <dt>{{ __('lba.captured_at') }}</dt>
                        <dd>{{ $fmt($examination->captured_at) }}</dd>
                        <dt>{{ __('lba.instrument') }}</dt>
                        <dd>{{ $examination->instrument ?: '-' }}</dd>
                        <dt>{{ __('lba.magnification') }}</dt>
                        <dd data-ws-exam-magnification>{{ $examination->magnification ?: '-' }}</dd>
                        <dt>{{ __('lba.ws_images') }}</dt>
                        <dd>{{ $imageCount }}</dd>
                    </dl>
                </div>

                <div class="lba-ws__block" data-ws-image-meta>
                    <p class="lba-ws__block-title">{{ __('lba.ws_image_meta') }}</p>
                    <dl class="lba-ws__dl">
                        <dt>{{ __('lba.ws_source') }}</dt>
                        <dd data-ws-meta-source>-</dd>
                        <dt>{{ __('lba.captured_at') }}</dt>
                        <dd data-ws-meta-captured>-</dd>
                        <dt>{{ __('lba.instrument') }}</dt>
                        <dd data-ws-meta-instrument>-</dd>
                        <dt>{{ __('lba.ws_checksum') }}</dt>
                        <dd><span class="lba-ws__mono" data-ws-meta-checksum>-</span></dd>
                    </dl>
                </div>

                

                <div class="lba-ws__block">
                    <p class="lba-ws__block-title">{{ __('lba.ws_selected_annotation') }}</p>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-label">{{ __('lba.ws_label') }}</label>
                        <input class="lba-ws__input" id="lba-ws-label" type="text" data-ws-label>
                    </div>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-notes">{{ __('lba.ws_notes') }}</label>
                        <textarea class="lba-ws__textarea" id="lba-ws-notes" data-ws-notes></textarea>
                    </div>
                    <div class="lba-ws__statusrow">
                        <span class="lba-ws__hint" data-ws-selected-hint>{{ __('lba.ws_selected_none') }}</span>
                        <button class="lba-ws__btn lba-ws__btn--danger hidden" type="button" data-ws-delete>
                            <i data-lucide="trash-2"></i> {{ __('common.delete') }}
                        </button>
                    </div>
                    <p class="lba-ws__hint">{{ __('lba.ws_annotation_hint') }}</p>
                </div>

                <div class="lba-ws__block">
                    <p class="lba-ws__block-title">{{ __('lba.ws_annotations') }} (<span data-ws-annotations-count>0</span>)</p>
                    <ul class="lba-ws__list" data-ws-annotations></ul>
                </div>

               
            </aside>
        </div>
        {{-- ==================== Tab: Fase Program / Observasi / Hasil / AI ==================== --}}
        <div class="lba-ws__block lba-ws__tabs" data-ws-tabs>
            <div class="lba-ws__tablist" role="tablist">
                <button class="lba-ws__tab is-active" type="button" role="tab" data-ws-tab="program">
                    <i data-lucide="git-branch"></i> {{ __('lba.ws_tab_program') }}
                </button>
                <button class="lba-ws__tab" type="button" role="tab" data-ws-tab="sample">
                    <i data-lucide="test-tube-2"></i> {{ __('lba.ws_tab_sample') }}
                </button>
                <button class="lba-ws__tab" type="button" role="tab" data-ws-tab="observation">
                    <i data-lucide="microscope"></i> {{ __('lba.ws_tab_observation') }}
                </button>
                <button class="lba-ws__tab" type="button" role="tab" data-ws-tab="results">
                    <i data-lucide="list-checks"></i> {{ __('lba.ws_tab_results') }}
                </button>
                <button class="lba-ws__tab" type="button" role="tab" data-ws-tab="ai">
                    <i data-lucide="sparkles"></i> {{ __('lba.ws_tab_ai') }}
                </button>
                <button class="lba-ws__tab" type="button" role="tab" data-ws-tab="status">
                    <i data-lucide="activity"></i> {{ __('lba.ws_tab_status') }}
                </button>
            </div>

            {{-- Panel: Fase Program (relasi phase_programs + mitra_brands) --}}
            <div class="lba-ws__tabpanel is-active" data-ws-panel="program">
                <form data-ws-program-form>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-program-phase">{{ __('lba.ws_program_phase') }}</label>
                        <select class="lba-ws__input" id="lba-ws-program-phase" data-ws-program-phase>
                            <option value="">{{ __('lba.ws_program_phase_placeholder') }}</option>
                            @foreach($phasePrograms as $phase)
                                <option value="{{ $phase->name }}" @selected(optional($currentAssessment)->program_phase === $phase->name)>{{ $phase->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-program-brand">{{ __('common.brand') }}</label>
                        <select class="lba-ws__input" id="lba-ws-program-brand" data-ws-program-brand>
                            <option value="">{{ __('lba.ws_program_brand_placeholder') }}</option>
                            @foreach($mitraBrands as $brand)
                                <option value="{{ $brand->id }}" @selected((string) optional($currentAssessment)->brand_id === (string) $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lba-ws__statusrow">
                        <span class="lba-ws__hint" data-ws-program-status></span>
                        <button class="lba-ws__btn lba-ws__btn--primary" type="submit">
                            <i data-lucide="save"></i> {{ __('lba.save') }}
                        </button>
                    </div>
                </form>
                <p class="lba-ws__hint">{{ __('lba.ws_program_hint') }}</p>
            </div>

            {{-- Panel: Pengambilan Sampel (lba_examinations_sample) --}}
            <div class="lba-ws__tabpanel" data-ws-panel="sample" data-ws-sample>
                <p class="lba-ws__block-title">{{ __('lba.ws_sample_title') }}</p>
                <p class="lba-ws__hint mb-3">{{ __('lba.ws_sample_hint') }}</p>
                <form data-ws-sample-form>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-sample-type">{{ __('lba.ws_sample_type') }}</label>
                        <input class="lba-ws__input" id="lba-ws-sample-type" type="text" data-ws-sample="sample_type">
                    </div>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-sample-site">{{ __('lba.ws_sample_site') }}</label>
                        @if(($sampleBranches ?? collect())->isNotEmpty())
                            <select class="lba-ws__input" id="lba-ws-sample-site" data-ws-sample="collection_site">
                                <option value="">{{ __('lba.ws_sample_site_select') }}</option>
                                @foreach($sampleBranches as $branch)
                                    <option value="{{ $branch->name }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            <span class="lba-ws__hint">{{ __('lba.ws_sample_site_pick_hint') }}</span>
                        @else
                            <input class="lba-ws__input" id="lba-ws-sample-site" type="text" data-ws-sample="collection_site" readonly>
                            <span class="lba-ws__hint">{{ __('lba.ws_sample_site_hint') }}</span>
                        @endif
                    </div>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-sample-time">{{ __('lba.ws_sample_time') }}</label>
                        <div class="lba-ws__inputgroup">
                            <input class="lba-ws__input" id="lba-ws-sample-time" type="date" data-ws-sample="collected_at">
                            <button class="lba-ws__btn" type="button" data-ws-sample-date-pick aria-label="{{ __('lba.ws_sample_time') }}" title="{{ __('lba.ws_sample_time') }}">
                                <i data-lucide="calendar"></i>
                            </button>
                        </div>
                    </div>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-sample-prep">{{ __('lba.ws_sample_prep') }}</label>
                        <input class="lba-ws__input" id="lba-ws-sample-prep" type="text" data-ws-sample="preparation_method">
                    </div>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-sample-notes">{{ __('lba.ws_sample_notes') }}</label>
                        <textarea class="lba-ws__textarea" id="lba-ws-sample-notes" data-ws-sample="notes"></textarea>
                    </div>
                    <div class="lba-ws__statusrow">
                        <span class="lba-ws__hint" data-ws-sample-status></span>
                        <button class="lba-ws__btn lba-ws__btn--primary" type="button" data-ws-sample-save>
                            <i data-lucide="save"></i> {{ __('lba.ws_sample_save') }}
                        </button>
                    </div>
                </form>
            </div>

            {{-- Panel: Observasi Mikroskopis oleh Operator --}}
            <div class="lba-ws__tabpanel" data-ws-panel="observation" data-ws-observation>
                    <p class="lba-ws__block-title">{{ __('lba.ws_observation_title') }}</p>
                    <p class="lba-ws__hint mb-3">{{ __('lba.ws_observation_hint') }}</p>
                    <form data-ws-observation-form>
                        <div class="lba-ws__field">
                            <label class="lba-ws__label" for="lba-ws-obs-area">{{ __('lba.ws_observation_area') }}</label>
                            <input class="lba-ws__input" id="lba-ws-obs-area" type="text" data-ws-obs="observation_area">
                        </div>
                        <div class="lba-ws__field">
                            <label class="lba-ws__label" for="lba-ws-obs-rbc">{{ __('lba.ws_rbc_visual') }}</label>
                            <textarea class="lba-ws__textarea" id="lba-ws-obs-rbc" data-ws-obs="rbc_visual_description"></textarea>
                        </div>
                        <div class="lba-ws__field">
                            <label class="lba-ws__label" for="lba-ws-obs-dist">{{ __('lba.ws_cell_distribution') }}</label>
                            <textarea class="lba-ws__textarea" id="lba-ws-obs-dist" data-ws-obs="cell_distribution_description"></textarea>
                        </div>
                        <div class="lba-ws__field">
                            <label class="lba-ws__label" for="lba-ws-obs-struct">{{ __('lba.ws_visible_structure') }}</label>
                            <textarea class="lba-ws__textarea" id="lba-ws-obs-struct" data-ws-obs="visible_structure_description"></textarea>
                        </div>
                        <div class="lba-ws__field">
                            <label class="lba-ws__label" for="lba-ws-obs-motion">{{ __('lba.ws_motion_observation') }}</label>
                            <textarea class="lba-ws__textarea" id="lba-ws-obs-motion" data-ws-obs="motion_observation"></textarea>
                        </div>
                        <div class="lba-ws__field">
                            <label class="lba-ws__label" for="lba-ws-obs-op">{{ __('lba.ws_operator_observation') }} *</label>
                            <textarea class="lba-ws__textarea" id="lba-ws-obs-op" data-ws-obs="operator_observation" required></textarea>
                        </div>
                        <div class="lba-ws__statusrow">
                            <span class="lba-ws__hint" data-ws-obs-status></span>
                            <button class="lba-ws__btn lba-ws__btn--primary" type="button" data-ws-obs-save>
                                <i data-lucide="save"></i> {{ __('lba.ws_observation_save') }}
                            </button>
                        </div>
                    </form>
                </div>

            {{-- Panel: Hasil Asesmen Indikator --}}
            <div class="lba-ws__tabpanel" data-ws-panel="results">
            <p class="lba-ws__block-title">{{ __('lba.ws_results_title') }}</p>

            {{-- Info asesmen (pemeriksaan + merek) --}}
            <div class="lba-ws__results-row">
                <div class="lba-ws__field">
                    <label class="lba-ws__label">{{ __('lba.ws_results_examination') }}</label>
                    <div class="lba-ws__input" style="cursor:default">{{ $examination->no_urut ?: $examination->id }}</div>
                </div>
                {{-- Field asesmen disembunyikan: tidak terpakai karena sudah
                     terwakili oleh lba_assessments.examination_id. Select tetap
                     ada di DOM untuk kebutuhan JS penyimpanan hasil. --}}
                <div class="lba-ws__field" style="display:none" aria-hidden="true">
                    <label class="lba-ws__label">{{ __('lba.ws_results_brand') }}</label>
                    <select class="lba-ws__input" data-ws-result-assessment>
                        <option value="">{{ __('lba.ws_results_no_assessment') }}</option>
                        @foreach($assessments as $asm)
                            <option value="{{ $asm->id }}" data-brand="{{ optional($asm->brand)->name }}">
                                {{ optional($asm->brand)->name ?: '-' }}
                                · {{ $asm->catalog_version ?: '-' }}
                                · {{ $asm->status ?: 'draft' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Form tambah hasil indikator --}}
            <form data-ws-result-form>
                <div class="lba-ws__field">
                    <label class="lba-ws__label" for="lba-ws-result-indicator">{{ __('lba.ws_results_search_indicator') }}</label>
                    <select class="js-select2 lba-ws__input" id="lba-ws-result-indicator" data-ws-result-indicator data-placeholder="{{ __('lba.ws_results_search_indicator_placeholder') }}">
                        <option value="">&nbsp;</option>
                        @foreach($itemPemeriksaans as $ip)
                            <option value="{{ $ip->id }}">{{ $ip->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lba-ws__field">
                    <label class="lba-ws__label">{{ __('lba.ws_results_result') }}</label>
                    <div class="lba-ws__color-group" data-ws-result-colors>
                        <button type="button" class="lba-ws__color-btn is-active" data-value="hijau">
                            <span class="lba-ws__color-swatch"></span> {{ __('lba.ws_results_color_hijau') }}
                        </button>
                        <button type="button" class="lba-ws__color-btn" data-value="kuning">
                            <span class="lba-ws__color-swatch"></span> {{ __('lba.ws_results_color_kuning') }}
                        </button>
                        <button type="button" class="lba-ws__color-btn" data-value="merah">
                            <span class="lba-ws__color-swatch"></span> {{ __('lba.ws_results_color_merah') }}
                        </button>
                    </div>
                </div>

                <div class="lba-ws__field">
                    <label class="lba-ws__label" for="lba-ws-result-note">{{ __('lba.ws_results_note') }}</label>
                    <textarea class="lba-ws__textarea" id="lba-ws-result-note" data-ws-result-note rows="2"></textarea>
                </div>

                <div class="lba-ws__statusrow">
                    <span class="lba-ws__hint" data-ws-result-status></span>
                    <button class="lba-ws__btn hidden" type="button" data-ws-result-cancel>
                        {{ __('lba.ws_results_cancel') }}
                    </button>
                    <button class="lba-ws__btn lba-ws__btn--primary" type="submit" data-ws-result-save>
                        <i data-lucide="save"></i> <span data-ws-result-save-label>{{ __('lba.ws_results_save') }}</span>
                    </button>
                </div>
            </form>

            {{-- Ringkasan jumlah hasil per warna --}}
            @php
                $countHijau = $results->where('result', 'hijau')->count();
                $countKuning = $results->where('result', 'kuning')->count();
                $countMerah = $results->where('result', 'merah')->count();
                $countRated = (int) $results->sum('rate');
                $countUnrated = max(0, $itemPemeriksaans->count() - $countRated);
            @endphp
            <div class="lba-ws__summary" data-ws-results-summary>
                <div class="lba-ws__summary-card" data-color="hijau">
                    <span class="lba-ws__summary-label">{{ __('lba.ws_results_summary_hijau') }}</span>
                    <span class="lba-ws__summary-value" data-ws-summary-count="hijau">{{ $countHijau }}</span>
                </div>
                <div class="lba-ws__summary-card" data-color="kuning">
                    <span class="lba-ws__summary-label">{{ __('lba.ws_results_summary_kuning') }}</span>
                    <span class="lba-ws__summary-value" data-ws-summary-count="kuning">{{ $countKuning }}</span>
                </div>
                <div class="lba-ws__summary-card" data-color="merah">
                    <span class="lba-ws__summary-label">{{ __('lba.ws_results_summary_merah') }}</span>
                    <span class="lba-ws__summary-value" data-ws-summary-count="merah">{{ $countMerah }}</span>
                </div>
                <div class="lba-ws__summary-card" data-color="unrated">
                    <span class="lba-ws__summary-label">{{ __('lba.ws_results_summary_unrated') }}</span>
                    <span class="lba-ws__summary-value" data-ws-summary-count="unrated">{{ $countUnrated }}</span>
                </div>
            </div>
            <p class="lba-ws__summary-hint">{{ __('lba.ws_results_summary_hint') }}</p>

            {{-- Daftar hasil yang sudah dicatat --}}
            <div>
                <p class="lba-ws__block-title">{{ __('lba.ws_results_list') }} (<span data-ws-results-count>{{ $results->count() }}</span>)</p>
                <div class="lba-ws__list" data-ws-results-list>
                    @forelse($results as $r)
                        <div class="lba-ws__result-item"
                             data-result-id="{{ $r->id }}"
                             data-item-id="{{ $r->item_pemeriksaans_id }}"
                             data-assessments-id="{{ $r->assessments_id }}"
                             data-result="{{ $r->result }}"
                             data-rate="{{ (int) $r->rate }}"
                             data-rate-by-name="{{ $r->rate_by && $r->rate_by !== '0' ? optional(\Modules\User\Models\User::find($r->rate_by))->name : '' }}"
                             data-rate-date="{{ optional($r->rate_date)->format('d/m/Y H:i') }}"
                             data-note="{{ $r->note }}">
                            <div class="lba-ws__result-head">
                                <span class="lba-ws__result-name">{{ optional($r->itemPemeriksaan)->name ?: '-' }}</span>
                                @if($r->result)
                                    <span class="lba-ws__badge-result" data-value="{{ $r->result }}">{{ $r->result }}</span>
                                @endif
                            </div>
                            @if($r->note)
                                <div class="lba-ws__result-note">{{ $r->note }}</div>
                            @endif
                            <div class="lba-ws__result-meta">
                                {{ optional($r->staffUser)->name ?: '-' }}
                                · {{ optional($r->created_at)->format('d/m/Y H:i') }}
                            </div>
                            <div class="lba-ws__result-rate" data-ws-result-rate-info>
                                @if($r->rate)
                                    <span class="lba-ws__badge-rate is-rated">
                                        <i data-lucide="check-circle-2"></i>
                                        {{ __('lba.ws_results_rate_by') }}: {{ $r->rate_by && $r->rate_by !== '0' ? optional(\Modules\User\Models\User::find($r->rate_by))->name : '-' }}
                                        · {{ optional($r->rate_date)->format('d/m/Y H:i') }}
                                    </span>
                                @else
                                    <span class="lba-ws__badge-rate is-unrated">
                                        <i data-lucide="circle-dashed"></i>
                                        {{ __('lba.ws_results_not_yet_rated') }}
                                    </span>
                                @endif
                            </div>
                            <div class="lba-ws__result-actions">
                                <button class="lba-ws__icon-btn" type="button" data-ws-result-edit>
                                    <i data-lucide="pencil"></i> {{ __('lba.ws_results_edit') }}
                                </button>
                                <button class="lba-ws__icon-btn lba-ws__icon-btn--danger" type="button" data-ws-result-delete>
                                    <i data-lucide="trash-2"></i> {{ __('lba.ws_results_delete') }}
                                </button>
                                @if(!$r->rate)
                                <button class="lba-ws__icon-btn lba-ws__icon-btn--primary" type="button" data-ws-result-rate>
                                    <i data-lucide="check-check"></i> {{ __('lba.ws_results_rate') }}
                                </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="lba-ws__empty">{{ __('lba.ws_results_empty') }}</p>
                    @endforelse
                </div>
            </div>
            </div>

            {{-- Panel: Analisis AI --}}
            <div class="lba-ws__tabpanel" data-ws-panel="ai">
                <p class="lba-ws__block-title">{{ __('lba.ws_ai_analysis') }}</p>

                {{-- Toolbar: SINA AI + pilih model + tombol Generate.
                     Tidak ada input manual di sini: sumber data yang ditanyakan ke AI
                     diambil dari tab Observasi Mikroskop (oleh Operator) dan Hasil
                     Asesmen Indikator. --}}
                <div class="lba-ws__ai-toolbar">
                    <div class="lba-ws__ai-brand">
                        <i data-lucide="brain-circuit"></i> SINA AI
                        @if($patient)
                            <span class="lba-ws__ai-brand-sub">· {{ $patient->name }}</span>
                        @endif
                    </div>
                    <div class="lba-ws__ai-model">
                        <label class="lba-ws__label" for="lba-ws-ai-model">{{ __('sina.model') }}</label>
                        <select class="lba-ws__input" id="lba-ws-ai-model" data-ws-ai-model>
                            <option value="">{{ $sinaConfig['model'] ?? __('sina.model_default') }}</option>
                        </select>
                    </div>
                    <button class="lba-ws__btn lba-ws__btn--primary" type="button" data-ws-ai-generate>
                        <i data-lucide="sparkles"></i> <span data-ws-ai-generate-label>{{ __('lba.ws_ai_generate') }}</span>
                    </button>
                </div>
                <p class="lba-ws__hint">{{ __('lba.ws_ai_generate_hint') }}</p>
                <p class="lba-ws__hint" data-ws-ai-status></p>

                <div class="lba-ws__ai-result hidden" data-ws-ai-result>
                    <p class="lba-ws__block-title">{{ __('lba.ws_ai_result_title') }}</p>
                    <div class="lba-ws__ai-output" data-ws-ai-output></div>
                </div>
                <p class="lba-ws__hint hidden" data-ws-ai-meta></p>

                <p class="lba-ws__block-title mt-3">{{ __('lba.ws_ai_saved_title') }}</p>
                <p class="lba-ws__hint mb-2">{{ __('lba.ws_ai_status_hint') }}</p>
                <ul class="lba-ws__list lba-ws__list--ai" data-ws-jobs></ul>
                <ul class="lba-ws__list" data-ws-detections></ul>
                <p class="lba-ws__hint">{{ __('lba.ws_ai_hint') }}</p>
            </div>

            {{-- Panel: Status Pemeriksaan LBA (lba_examinations.status + lba_examination_events) --}}
            <div class="lba-ws__tabpanel" data-ws-panel="status" data-ws-status>
                <p class="lba-ws__block-title">{{ __('lba.ws_status_title') }}</p>
                <p class="lba-ws__hint mb-3">{{ __('lba.ws_status_hint') }}</p>
                <form data-ws-status-form>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-status-select">{{ __('common.status') }}</label>
                        <select class="lba-ws__input" id="lba-ws-status-select" data-ws-status-select>
                            @foreach($statuses as $status)
                                <option value="{{ $status->id }}" @selected((int) $currentStatusId === (int) $status->id)>{{ $status->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lba-ws__field">
                        <label class="lba-ws__label" for="lba-ws-status-note">{{ __('lba.ws_status_note') }}</label>
                        <textarea class="lba-ws__textarea" id="lba-ws-status-note" rows="2" placeholder="{{ __('lba.ws_status_note_placeholder') }}" data-ws-status-note></textarea>
                    </div>
                    <div class="lba-ws__statusrow">
                        <span class="lba-ws__hint" data-ws-status-status></span>
                        <button class="lba-ws__btn lba-ws__btn--primary" type="submit">
                            <i data-lucide="save"></i> {{ __('lba.save') }}
                        </button>
                    </div>
                </form>

                <p class="lba-ws__block-title mt-4">{{ __('lba.ws_status_history') }}</p>
                <div class="lba-ws__table-wrap">
                    <table class="lba-ws__table">
                        <thead>
                            <tr>
                                <th>{{ __('lba.ws_status_col_change') }}</th>
                                <th>{{ __('lba.ws_status_col_actor') }}</th>
                                <th>{{ __('lba.ws_status_col_time') }}</th>
                                <th>{{ __('lba.ws_status_col_note') }}</th>
                            </tr>
                        </thead>
                        <tbody data-ws-status-events>
                            @forelse($statusEvents as $event)
                                <tr>
                                    <td>{{ $statusNames[$event->from_status] ?? ($event->from_status ?: '-') }} &rarr; {{ $statusNames[$event->to_status] ?? ($event->to_status ?: '-') }}</td>
                                    <td>{{ optional($event->actor)->name ?: '-' }}</td>
                                    <td>{{ $fmt($event->occurred_at ?: $event->created_at) }}</td>
                                    <td>{{ $event->note ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr data-ws-status-empty><td colspan="4">{{ __('lba.ws_status_events_empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        {{-- ==================== Modal unggah gambar ==================== --}}
        <div class="modal-overlay" id="lba-ws-upload-modal" data-modal data-ws-upload-modal>
            <div class="modal-box w-full max-w-lg">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <h3 class="text-base font-semibold text-slate-800">{{ __('lba.ws_upload_title') }}</h3>
                    <button class="text-xl leading-none text-slate-400 hover:text-slate-600" type="button" data-modal-close aria-label="{{ __('common.close') }}">&times;</button>
                </div>
                <form data-ws-upload-form>
                    <div class="mb-3">
                        <label class="form-label" for="lba-ws-upload-file">{{ __('lba.ws_upload_file') }}</label>
                        <input class="form-control" id="lba-ws-upload-file" type="file" accept="image/*" required data-ws-upload-file>
                        <p class="lba-ws__hint mt-1">{{ __('lba.ws_upload_hint') }}</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="lba-ws-upload-instrument">{{ __('lba.instrument') }}</label>
                        <input class="form-control" id="lba-ws-upload-instrument" type="text" maxlength="255" value="{{ $examination->instrument }}" data-ws-upload-instrument>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="lba-ws-upload-magnification">{{ __('lba.magnification') }}</label>
                        <input class="form-control" id="lba-ws-upload-magnification" type="text" maxlength="255" value="{{ $examination->magnification }}" data-ws-upload-magnification>
                    </div>
                    <p class="hidden text-sm text-rose-600" data-ws-upload-error></p>
                    <p class="hidden text-sm text-slate-500" data-ws-upload-progress>
                        {{ __('lba.ws_uploading') }} <span data-ws-upload-percent></span>
                    </p>
                    <div class="mt-4 flex justify-end gap-2">
                        <button class="btn btn-secondary" type="button" data-modal-close>{{ __('common.cancel') }}</button>
                        <button class="btn btn-primary" type="submit" data-ws-upload-submit>
                            <i data-lucide="upload"></i> {{ __('lba.ws_upload_submit') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script type="application/json" id="lba-ws-data">{!! json_encode($config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>

    <script>
        (function () {
            const root = document.getElementById('lba-ws');
            const dataEl = document.getElementById('lba-ws-data');
            if (!root || !dataEl) return;

            const cfg = JSON.parse(dataEl.textContent || '{}');
            const NS = 'http://www.w3.org/2000/svg';
            const labels = cfg.labels || {};

            const state = {
                images: cfg.images || [],
                annotations: cfg.annotations || [],
                detections: cfg.detections || [],
                jobs: cfg.jobs || [],
                aiResults: cfg.aiResults || [],
                currentImageId: (cfg.images && cfg.images.length) ? cfg.images[0].id : null,
                tool: 'select',
                selectedId: null,
                zoom: 1,
                panX: 0,
                panY: 0,
                brightness: 100,
                contrast: 100,
                polygon: [],
                rectStart: null,
                rectEnd: null,
                panning: false,
                panStart: null,
                panOrigin: null,
            };

            const $ = (sel) => root.querySelector(sel);
            const $$ = (sel) => Array.prototype.slice.call(root.querySelectorAll(sel));

            const els = {
                thumbs: $('[data-ws-thumbs]'),
                viewer: $('[data-ws-viewer]'),
                noImage: $('[data-ws-no-image]'),
                stage: $('[data-ws-stage]'),
                canvas: $('[data-ws-canvas]'),
                image: $('[data-ws-image]'),
                overlay: $('[data-ws-overlay]'),
                shapes: $('[data-ws-shapes]'),
                preview: $('[data-ws-preview]'),
                zoomLabel: $('[data-ws-zoom-label]'),
                brightness: $('[data-ws-brightness]'),
                contrast: $('[data-ws-contrast]'),
                metaSource: $('[data-ws-meta-source]'),
                metaCaptured: $('[data-ws-meta-captured]'),
                metaInstrument: $('[data-ws-meta-instrument]'),
                metaChecksum: $('[data-ws-meta-checksum]'),
                examMagnification: $('[data-ws-exam-magnification]'),
                label: $('[data-ws-label]'),
                notes: $('[data-ws-notes]'),
                selectedHint: $('[data-ws-selected-hint]'),
                deleteBtn: $('[data-ws-delete]'),
                annotationList: $('[data-ws-annotations]'),
                annotationCount: $('[data-ws-annotations-count]'),
                jobsList: $('[data-ws-jobs]'),
                detectionsList: $('[data-ws-detections]'),
                aiGenerate: $('[data-ws-ai-generate]'),
                aiGenerateLabel: $('[data-ws-ai-generate-label]'),
                aiModel: $('[data-ws-ai-model]'),
                aiStatus: $('[data-ws-ai-status]'),
                aiResult: $('[data-ws-ai-result]'),
                aiOutput: $('[data-ws-ai-output]'),
                aiMeta: $('[data-ws-ai-meta]'),
                undoBtn: $('[data-ws-undo]'),
                finishBtn: $('[data-ws-finish]'),
                toolButtons: $$('[data-ws-tool]'),
            };

            const show = (el, on) => { if (el) el.classList.toggle('hidden', !on); };

            const currentImage = () => state.images.find((i) => i.id === state.currentImageId) || null;
            const currentAnnotations = () => state.annotations.filter((a) => a.image_id === state.currentImageId);
            const currentDetections = () => state.detections.filter((d) => d.image_id === state.currentImageId);
            const currentJobs = () => state.jobs.filter((j) => j.image_id === state.currentImageId);

            const sourceLabel = (src) => ({
                manual_import: labels.sourceManual,
                camera: labels.sourceCamera,
                upload: labels.sourceUpload,
            }[src] || src || '-');

            const typeLabel = (type) => (labels.type && labels.type[type]) || type;

            // Perbarui baris "Pembesaran" pada kartu Pemeriksaan setelah unggahan.
            const applyExamMagnification = (value) => {
                if (els.examMagnification && value) els.examMagnification.textContent = value;
            };

            const headers = () => ({
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
            });

            // ------------------------------------------------------------------
            // Render
            // ------------------------------------------------------------------
            function render() {
                renderThumbs();
                const img = currentImage();

                if (!img) {
                    show(els.viewer, false);
                    show(els.noImage, true);
                    if (els.image) els.image.removeAttribute('src');
                    state.selectedId = null;
                    els.annotationCount.textContent = '0';
                    els.annotationList.innerHTML = '';
                    renderAi();
                    syncSelectionUI();
                    return;
                }

                show(els.noImage, false);
                show(els.viewer, true);

                if (els.image.getAttribute('src') !== img.url) {
                    els.image.setAttribute('src', img.url);
                }
                els.overlay.setAttribute('viewBox', '0 0 ' + img.width + ' ' + img.height);

                els.metaSource.textContent = sourceLabel(img.source);
                els.metaCaptured.textContent = img.captured_at || '-';
                els.metaInstrument.textContent = img.instrument_label || labels.instrumentFallback || '-';
                els.metaChecksum.textContent = img.checksum || '-';

                applyTransform();
                applyFilter();
                renderShapes();
                renderPreview();
                renderAnnotationList();
                renderAi();
                syncSelectionUI();
            }

            function renderThumbs() {
                els.thumbs.innerHTML = '';
                state.images.forEach((img) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'lba-ws-thumb' + (img.id === state.currentImageId ? ' is-active' : '');
                    const im = document.createElement('img');
                    im.src = img.url;
                    im.alt = labels.imageAlt || '';
                    btn.appendChild(im);
                    const count = document.createElement('span');
                    count.className = 'lba-ws-thumb__count';
                    count.textContent = String(state.annotations.filter((a) => a.image_id === img.id).length);
                    btn.appendChild(count);
                    btn.addEventListener('click', () => selectImage(img.id));
                    els.thumbs.appendChild(btn);
                });
            }

            function selectImage(id) {
                if (state.currentImageId === id) return;
                state.currentImageId = id;
                state.selectedId = null;
                state.polygon = [];
                state.rectStart = null;
                state.rectEnd = null;
                state.zoom = 1;
                state.panX = 0;
                state.panY = 0;
                els.label.value = '';
                els.notes.value = '';
                render();
            }

            function geomElement(geom) {
                if (!geom) return null;
                if (Array.isArray(geom.points)) {
                    const poly = document.createElementNS(NS, 'polygon');
                    const img = currentImage();
                    if (img) {
                        // Koordinat absolut (viewBox = dimensi gambar).
                        poly.setAttribute('points', geom.points.map((p) => ((p[0] * img.width) + ',' + (p[1] * img.height))).join(' '));
                    }
                    return poly;
                }
                if (geom.width != null && geom.height != null) {
                    const img = currentImage();
                    const r = document.createElementNS(NS, 'rect');
                    if (img) {
                        r.setAttribute('x', geom.x * img.width);
                        r.setAttribute('y', geom.y * img.height);
                        r.setAttribute('width', geom.width * img.width);
                        r.setAttribute('height', geom.height * img.height);
                    }
                    return r;
                }
                if (geom.x != null && geom.y != null) {
                    const img = currentImage();
                    const c = document.createElementNS(NS, 'circle');
                    c.setAttribute('r', 6);
                    if (img) {
                        c.setAttribute('cx', geom.x * img.width);
                        c.setAttribute('cy', geom.y * img.height);
                    }
                    return c;
                }
                return null;
            }

            function renderShapes() {
                els.shapes.innerHTML = '';

                // Deteksi AI (garis putus-putus magenta) — non-interaktif.
                currentDetections().forEach((d) => {
                    const el = geomElement(d.geometry);
                    if (!el) return;
                    el.setAttribute('class', 'lba-ws__shape lba-ws__shape--ai');
                    el.setAttribute('fill', 'rgba(232,121,249,0.12)');
                    el.setAttribute('stroke', '#e879f9');
                    el.setAttribute('stroke-width', '2');
                    el.setAttribute('vector-effect', 'non-scaling-stroke');
                    els.shapes.appendChild(el);
                });

                // Anotasi manusia (teal).
                currentAnnotations().forEach((a) => {
                    const el = geomElement(a.geometry);
                    if (!el) return;
                    const selected = a.id === state.selectedId;
                    el.setAttribute('class', 'lba-ws__shape lba-ws__shape--selectable');
                    el.setAttribute('fill', selected ? 'rgba(127,227,224,0.35)' : 'rgba(10,165,166,0.18)');
                    el.setAttribute('stroke', selected ? '#7fe3e0' : '#0aa5a6');
                    el.setAttribute('stroke-width', selected ? '3' : '2');
                    el.setAttribute('vector-effect', 'non-scaling-stroke');
                    el.addEventListener('click', (e) => {
                        e.stopPropagation();
                        selectAnnotation(a.id);
                    });
                    els.shapes.appendChild(el);
                });
            }

            function renderPreview() {
                els.preview.innerHTML = '';
                const img = currentImage();
                if (!img) return;

                if (state.rectStart && state.rectEnd) {
                    const x = Math.min(state.rectStart.x, state.rectEnd.x) * img.width;
                    const y = Math.min(state.rectStart.y, state.rectEnd.y) * img.height;
                    const w = Math.abs(state.rectEnd.x - state.rectStart.x) * img.width;
                    const h = Math.abs(state.rectEnd.y - state.rectStart.y) * img.height;
                    const r = document.createElementNS(NS, 'rect');
                    r.setAttribute('x', x);
                    r.setAttribute('y', y);
                    r.setAttribute('width', w);
                    r.setAttribute('height', h);
                    r.setAttribute('fill', 'rgba(10,165,166,0.18)');
                    r.setAttribute('stroke', '#0aa5a6');
                    r.setAttribute('stroke-width', '2');
                    r.setAttribute('stroke-dasharray', '6 4');
                    r.setAttribute('vector-effect', 'non-scaling-stroke');
                    els.preview.appendChild(r);
                }

                if (state.polygon.length) {
                    const poly = document.createElementNS(NS, 'polyline');
                    poly.setAttribute('points', state.polygon.map((p) => ((p[0] * img.width) + ',' + (p[1] * img.height))).join(' '));
                    poly.setAttribute('fill', 'none');
                    poly.setAttribute('stroke', '#0aa5a6');
                    poly.setAttribute('stroke-width', '2');
                    poly.setAttribute('stroke-dasharray', '6 4');
                    poly.setAttribute('vector-effect', 'non-scaling-stroke');
                    els.preview.appendChild(poly);
                    state.polygon.forEach((p) => {
                        const c = document.createElementNS(NS, 'circle');
                        c.setAttribute('cx', p[0] * img.width);
                        c.setAttribute('cy', p[1] * img.height);
                        c.setAttribute('r', 3);
                        c.setAttribute('fill', '#0aa5a6');
                        els.preview.appendChild(c);
                    });
                }
            }

            function renderAnnotationList() {
                const items = currentAnnotations();
                els.annotationCount.textContent = String(items.length);
                els.annotationList.innerHTML = '';

                if (!items.length) {
                    const li = document.createElement('li');
                    li.className = 'lba-ws__empty';
                    li.textContent = labels.annotationEmpty || '-';
                    els.annotationList.appendChild(li);
                    return;
                }

                items.forEach((a) => {
                    const li = document.createElement('li');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'lba-ws__item' + (a.id === state.selectedId ? ' is-active' : '');
                    const left = document.createElement('span');
                    left.textContent = a.label ? a.label : ('#' + a.id.slice(-6));
                    const right = document.createElement('span');
                    right.className = 'lba-ws__item-type';
                    right.textContent = typeLabel(a.type);
                    btn.appendChild(left);
                    btn.appendChild(right);
                    btn.addEventListener('click', () => selectAnnotation(a.id));
                    li.appendChild(btn);
                    els.annotationList.appendChild(li);
                });
            }

            function renderAi() {
                els.jobsList.innerHTML = '';
                els.detectionsList.innerHTML = '';

                const saved = state.aiResults || [];
                const jobs = currentJobs();
                if (!saved.length && !jobs.length) {
                    const li = document.createElement('li');
                    li.className = 'lba-ws__empty';
                    li.textContent = labels.aiJobsEmpty || '-';
                    els.jobsList.appendChild(li);
                } else {
                    // Hasil generate AI yang tersimpan (dari tab Analisis AI).
                    saved.forEach((r) => {
                        const li = document.createElement('li');
                        li.className = 'lba-ws__ai-entry' + (r.status === 'active' ? ' is-active' : '');

                        const head = document.createElement('div');
                        head.className = 'lba-ws__ai-entry-head';
                        const title = document.createElement('span');
                        title.textContent = r.model_name || 'AI';

                        const actions = document.createElement('span');
                        actions.className = 'lba-ws__ai-entry-actions';
                        const meta = document.createElement('span');
                        meta.className = 'lba-ws__ai-entry-meta';
                        meta.textContent = [r.requested_by_name, r.created_at].filter(Boolean).join(' · ');
                        actions.appendChild(meta);

                        // Tombol status aktif/nonaktif; hanya status aktif yang
                        // dipakai pada laporan/review.
                        const toggle = document.createElement('button');
                        toggle.type = 'button';
                        const isActive = r.status === 'active';
                        toggle.className = 'lba-ws__ai-status ' + (isActive ? 'lba-ws__ai-status--active' : 'lba-ws__ai-status--inactive');
                        toggle.textContent = isActive ? (labels.aiActive || 'Active') : (labels.aiInactive || 'Inactive');
                        toggle.title = labels.aiStatusConfirm || '';
                        toggle.addEventListener('click', () => setAiResultStatus(r, toggle, li));
                        actions.appendChild(toggle);

                        head.appendChild(title);
                        head.appendChild(actions);

                        const body = document.createElement('div');
                        body.className = 'lba-ws__ai-output';
                        body.textContent = r.content || '';

                        li.appendChild(head);
                        li.appendChild(body);
                        els.jobsList.appendChild(li);
                    });

                    jobs.forEach((j) => {
                        const li = document.createElement('li');
                        li.className = 'lba-ws__item';
                        const left = document.createElement('span');
                        left.textContent = (j.model_name || j.provider || 'AI');
                        const right = document.createElement('span');
                        right.className = 'lba-ws__badge lba-ws__badge--ai';
                        right.textContent = j.status || labels.badgeAi || 'AI';
                        li.appendChild(left);
                        li.appendChild(right);
                        els.jobsList.appendChild(li);
                    });
                }

                const detections = currentDetections();
                if (!detections.length) {
                    const li = document.createElement('li');
                    li.className = 'lba-ws__empty';
                    li.textContent = labels.aiEmpty || '-';
                    els.detectionsList.appendChild(li);
                } else {
                    detections.forEach((d) => {
                        const li = document.createElement('li');
                        li.className = 'lba-ws__suggestion';
                        const left = document.createElement('span');
                        left.className = 'lba-ws__suggestion-label';
                        left.textContent = d.label || '-';
                        const right = document.createElement('span');
                        right.className = 'lba-ws__suggestion-conf';
                        right.textContent = (d.confidence != null ? Math.round(d.confidence * 100) + '%' : '');
                        li.appendChild(left);
                        li.appendChild(right);
                        els.detectionsList.appendChild(li);
                    });
                }
            }

            function applyTransform() {
                if (els.canvas) {
                    els.canvas.style.transform = 'translate(' + state.panX + 'px, ' + state.panY + 'px) scale(' + state.zoom + ')';
                }
                if (els.zoomLabel) els.zoomLabel.textContent = Math.round(state.zoom * 100) + '%';
            }

            function applyFilter() {
                if (els.image) {
                    els.image.style.filter = 'brightness(' + state.brightness + '%) contrast(' + state.contrast + '%)';
                }
            }

            // ------------------------------------------------------------------
            // Pemilihan anotasi
            // ------------------------------------------------------------------
            function selectAnnotation(id) {
                state.selectedId = id;
                const a = state.annotations.find((x) => x.id === id);
                if (a) {
                    els.label.value = a.label || '';
                    els.notes.value = a.notes || '';
                }
                renderShapes();
                renderAnnotationList();
                syncSelectionUI();
                if (window.initIcons) window.initIcons(root);
            }

            function syncSelectionUI() {
                const hasSelection = !!state.selectedId;
                show(els.deleteBtn, hasSelection);
                if (els.selectedHint) {
                    els.selectedHint.textContent = hasSelection
                        ? (labels.selectedEditing || labels.selectedNone || '')
                        : (labels.selectedNone || '');
                }
            }

            // ------------------------------------------------------------------
            // Interaksi viewer (geser / zoom / gambar)
            // ------------------------------------------------------------------
            function norm(event) {
                const rect = els.canvas.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) return { x: 0, y: 0 };
                const clamp = (v) => Math.min(1, Math.max(0, v));
                return {
                    x: clamp((event.clientX - rect.left) / rect.width),
                    y: clamp((event.clientY - rect.top) / rect.height),
                };
            }

            function startPan(event) {
                state.panning = true;
                state.panStart = { x: event.clientX, y: event.clientY };
                state.panOrigin = { x: state.panX, y: state.panY };
            }

            function onPointerDown(event) {
                if (state.panning) return;
                const tool = state.tool;

                if (event.button === 1 || (event.button === 0 && tool === 'select')) {
                    if (event.target.closest('.lba-ws__shape--selectable')) return;
                    startPan(event);
                    return;
                }

                if (event.button !== 0 || !cfg.canAnnotate || !currentImage()) return;

                const p = norm(event);
                if (tool === 'point') {
                    createAnnotation('point', { x: p.x, y: p.y });
                } else if (tool === 'rectangle') {
                    state.rectStart = p;
                    state.rectEnd = p;
                    renderPreview();
                } else if (tool === 'polygon') {
                    state.polygon.push([p.x, p.y]);
                    renderPreview();
                }
            }

            function onPointerMove(event) {
                if (state.panning) {
                    state.panX = state.panOrigin.x + (event.clientX - state.panStart.x);
                    state.panY = state.panOrigin.y + (event.clientY - state.panStart.y);
                    applyTransform();
                    return;
                }
                if (state.rectStart) {
                    state.rectEnd = norm(event);
                    renderPreview();
                }
            }

            function onPointerUp(event) {
                if (state.panning) {
                    state.panning = false;
                    return;
                }
                if (state.rectStart) {
                    const start = state.rectStart;
                    const end = state.rectEnd || norm(event);
                    const x = Math.min(start.x, end.x);
                    const y = Math.min(start.y, end.y);
                    const width = Math.abs(end.x - start.x);
                    const height = Math.abs(end.y - start.y);
                    state.rectStart = null;
                    state.rectEnd = null;
                    renderPreview();
                    if (width > 0.005 && height > 0.005 && cfg.canAnnotate) {
                        createAnnotation('rectangle', { x: x, y: y, width: width, height: height });
                    }
                }
            }

            function setTool(tool) {
                state.tool = tool;
                state.polygon = [];
                state.rectStart = null;
                state.rectEnd = null;
                els.toolButtons.forEach((b) => b.classList.toggle('is-active', b.dataset.wsTool === tool));
                show(els.undoBtn, tool === 'polygon');
                show(els.finishBtn, tool === 'polygon');
                if (els.stage) {
                    els.stage.classList.toggle('lba-ws__stage--draw', tool !== 'select');
                    els.stage.classList.toggle('lba-ws__stage--pan', tool === 'select');
                }
                renderPreview();
            }

            // ------------------------------------------------------------------
            // Simpan (AJAX)
            // ------------------------------------------------------------------
            async function createAnnotation(type, geometry) {
                const img = currentImage();
                if (!img) return;
                try {
                    const res = await fetch(cfg.urls.annotationStore, {
                        method: 'POST',
                        headers: headers(),
                        body: JSON.stringify({
                            image_id: img.id,
                            type: type,
                            geometry: geometry,
                            label: els.label.value || null,
                            notes: els.notes.value || null,
                        }),
                    });
                    if (!res.ok) throw new Error('store');
                    const data = await res.json();
                    if (data.annotation) {
                        state.annotations.push(data.annotation);
                        renderThumbs();
                        renderShapes();
                        renderAnnotationList();
                        selectAnnotation(data.annotation.id);
                    }
                } catch (e) {
                    if (window.Swal) window.Swal.fire({ icon: 'error', title: 'Gagal', text: 'Anotasi tidak dapat disimpan.' });
                }
            }

            let saveTimer = null;
            function saveSelected() {
                if (!state.selectedId) return;
                const id = state.selectedId;
                const url = cfg.urls.annotationUpdate.replace('__ID__', id);
                clearTimeout(saveTimer);
                saveTimer = setTimeout(async () => {
                    try {
                        const res = await fetch(url, {
                            method: 'PUT',
                            headers: headers(),
                            body: JSON.stringify({ label: els.label.value || null, notes: els.notes.value || null }),
                        });
                        if (!res.ok) throw new Error('update');
                        const data = await res.json();
                        if (data.annotation) {
                            const idx = state.annotations.findIndex((a) => a.id === id);
                            if (idx >= 0) state.annotations[idx] = data.annotation;
                            renderAnnotationList();
                        }
                    } catch (e) {
                        /* dibiarkan — pengguna dapat mencoba lagi */
                    }
                }, 600);
            }

            async function deleteSelected() {
                if (!state.selectedId) return;
                const id = state.selectedId;
                if (window.Swal) {
                    const confirm = await window.Swal.fire({
                        icon: 'warning',
                        title: 'Hapus anotasi?',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        reverseButtons: true,
                    });
                    if (!confirm.isConfirmed) return;
                }
                try {
                    const res = await fetch(cfg.urls.annotationDestroy.replace('__ID__', id), {
                        method: 'DELETE',
                        headers: headers(),
                    });
                    if (!res.ok) throw new Error('destroy');
                    state.annotations = state.annotations.filter((a) => a.id !== id);
                    state.selectedId = null;
                    els.label.value = '';
                    els.notes.value = '';
                    render();
                } catch (e) {
                    if (window.Swal) window.Swal.fire({ icon: 'error', title: 'Gagal', text: 'Anotasi tidak dapat dihapus.' });
                }
            }

            // ------------------------------------------------------------------
            // Kamera (tangkapan langsung, hanya di perangkat ini)
            // ------------------------------------------------------------------
            const cam = {
                select: $('[data-ws-cam-select]'),
                startBtn: $('[data-ws-cam-start]'),
                stopBtn: $('[data-ws-cam-stop]'),
                shootBtn: $('[data-ws-cam-shoot]'),
                video: $('[data-ws-video]'),
                canvas: $('[data-ws-cam-canvas]'),
                error: $('[data-ws-cam-error]'),
                progress: $('[data-ws-cam-progress]'),
                percent: $('[data-ws-cam-percent]'),
                unsupported: $('[data-ws-cam-unsupported]'),
                body: $('[data-ws-cam-body]'),
                stream: null,
                devices: [],
                deviceId: '',
                streaming: false,
            };

            function camError(text) {
                if (cam.error) {
                    cam.error.textContent = text || '';
                    show(cam.error, !!text);
                }
            }

            function camSupported() {
                return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
            }

            async function camEnumerate() {
                try {
                    const devices = await navigator.mediaDevices.enumerateDevices();
                    cam.devices = devices.filter((d) => d.kind === 'videoinput');
                    cam.select.innerHTML = '';
                    cam.devices.forEach((d) => {
                        const opt = document.createElement('option');
                        opt.value = d.deviceId;
                        opt.textContent = d.label || 'Kamera';
                        cam.select.appendChild(opt);
                    });
                    if (!cam.deviceId && cam.devices.length) {
                        cam.deviceId = cam.devices[0].deviceId;
                        cam.select.value = cam.deviceId;
                    }
                } catch (e) {
                    cam.devices = [];
                }
            }

            async function camStart() {
                if (!camSupported()) return;
                camError('');
                cam.startBtn.disabled = true;
                try {
                    const constraints = {
                        video: cam.deviceId ? { deviceId: { exact: cam.deviceId } } : true,
                        audio: false,
                    };
                    cam.stream = await navigator.mediaDevices.getUserMedia(constraints);
                    cam.video.srcObject = cam.stream;
                    await cam.video.play().catch(function () {});
                    cam.streaming = true;
                    show(cam.video, true);
                    show(cam.startBtn, false);
                    show(cam.stopBtn, true);
                    show(cam.shootBtn, true);
                    await camEnumerate();
                } catch (e) {
                    camError(camErrText(e));
                    camStop();
                } finally {
                    cam.startBtn.disabled = false;
                }
            }

            function camStop() {
                if (cam.stream) {
                    cam.stream.getTracks().forEach((t) => t.stop());
                    cam.stream = null;
                }
                cam.streaming = false;
                show(cam.video, false);
                show(cam.startBtn, true);
                show(cam.stopBtn, false);
                show(cam.shootBtn, false);
            }

            function camErrText(e) {
                if (e && (e.name === 'NotAllowedError' || e.name === 'SecurityError')) return labels.captureDenied || '';
                if (e && (e.name === 'NotFoundError' || e.name === 'OverconstrainedError')) return labels.captureNotFound || '';
                return labels.captureGeneric || '';
            }

            function camDeviceLabel() {
                const d = cam.devices.find((x) => x.deviceId === cam.deviceId);
                return d && d.label ? d.label : '';
            }

            function camCapture() {
                const video = cam.video;
                if (!video || !video.videoWidth || !video.videoHeight) return;
                cam.canvas.width = video.videoWidth;
                cam.canvas.height = video.videoHeight;
                cam.canvas.getContext('2d').drawImage(video, 0, 0, cam.canvas.width, cam.canvas.height);

                camError('');
                cam.shootBtn.disabled = true;

                cam.canvas.toBlob(function (blob) {
                    cam.shootBtn.disabled = false;
                    if (!blob) {
                        camError(labels.captureGeneric || '');
                        return;
                    }
                    uploadCapture(new File([blob], 'capture-' + Date.now() + '.jpg', { type: 'image/jpeg' }));
                }, 'image/jpeg', 0.92);
            }

            function uploadCapture(file) {
                show(cam.progress, true);
                if (cam.percent) cam.percent.textContent = '0%';

                const form = new FormData();
                form.append('image', file);
                form.append('source', 'camera');
                form.append('instrument_label', camDeviceLabel());
                if (up.magnification && up.magnification.value) form.append('magnification', up.magnification.value);

                // XMLHttpRequest dipakai agar progres unggah dapat ditampilkan.
                const xhr = new XMLHttpRequest();
                xhr.open('POST', cfg.urls.imageStore, true);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-CSRF-TOKEN', cfg.csrf);
                xhr.upload.onprogress = function (e) {
                    if (e.lengthComputable && cam.percent) {
                        cam.percent.textContent = Math.round((e.loaded / e.total) * 100) + '%';
                    }
                };
                xhr.onload = function () {
                    show(cam.progress, false);
                    if (xhr.status >= 200 && xhr.status < 300) {
                        try {
                            const data = JSON.parse(xhr.responseText);
                            if (data.image) {
                                state.images.push(data.image);
                                state.currentImageId = data.image.id;
                                state.selectedId = null;
                                applyExamMagnification(data.magnification);
                                render();
                            }
                        } catch (err) {
                            camError(labels.captureGeneric || '');
                        }
                    } else {
                        camError(labels.captureGeneric || '');
                    }
                };
                xhr.onerror = function () {
                    show(cam.progress, false);
                    camError(labels.captureGeneric || '');
                };
                xhr.send(form);
            }

            // ------------------------------------------------------------------
            // Unggah gambar (modal)
            // ------------------------------------------------------------------
            const up = {
                form: $('[data-ws-upload-form]'),
                openBtn: $('[data-ws-upload-open]'),
                file: $('[data-ws-upload-file]'),
                instrument: $('[data-ws-upload-instrument]'),
                magnification: $('[data-ws-upload-magnification]'),
                progress: $('[data-ws-upload-progress]'),
                percent: $('[data-ws-upload-percent]'),
                error: $('[data-ws-upload-error]'),
                submit: $('[data-ws-upload-submit]'),
                modal: $('[data-ws-upload-modal]'),
            };

            function upError(text) {
                if (up.error) {
                    up.error.textContent = text || '';
                    show(up.error, !!text);
                }
            }

            function closeUploadModal() {
                if (up.modal) up.modal.classList.remove('open');
            }

            function uploadImage(form) {
                if (!up.file || !up.file.files || !up.file.files.length) {
                    upError(labels.uploadFileRequired || '');
                    return;
                }

                upError('');
                const magValue = up.magnification ? up.magnification.value : '';
                const body = new FormData();
                body.append('image', up.file.files[0]);
                body.append('source', 'upload');
                if (up.instrument && up.instrument.value) body.append('instrument_label', up.instrument.value);
                if (magValue) body.append('magnification', magValue);

                show(up.progress, true);
                if (up.percent) up.percent.textContent = '0%';
                if (up.submit) up.submit.disabled = true;

                // XMLHttpRequest dipakai agar progres unggah dapat ditampilkan.
                const xhr = new XMLHttpRequest();
                xhr.open('POST', cfg.urls.imageStore, true);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-CSRF-TOKEN', cfg.csrf);
                xhr.upload.onprogress = function (e) {
                    if (e.lengthComputable && up.percent) {
                        up.percent.textContent = Math.round((e.loaded / e.total) * 100) + '%';
                    }
                };
                xhr.onload = function () {
                    show(up.progress, false);
                    if (up.submit) up.submit.disabled = false;
                    if (xhr.status >= 200 && xhr.status < 300) {
                        try {
                            const data = JSON.parse(xhr.responseText);
                            if (data.image) {
                                state.images.push(data.image);
                                state.currentImageId = data.image.id;
                                state.selectedId = null;
                                applyExamMagnification(data.magnification || magValue);
                                form.reset();
                                closeUploadModal();
                                render();
                                return;
                            }
                        } catch (err) { /* jatuh ke galat umum */ }
                    }
                    upError(labels.uploadError || '');
                };
                xhr.onerror = function () {
                    show(up.progress, false);
                    if (up.submit) up.submit.disabled = false;
                    upError(labels.uploadError || '');
                };
                xhr.send(body);
            }

            if (up.form) {
                up.form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    uploadImage(up.form);
                });
            }

            if (up.openBtn) {
                up.openBtn.addEventListener('click', function () {
                    upError('');
                    show(up.progress, false);
                    if (up.form) up.form.reset();
                });
            }

            // ------------------------------------------------------------------
            // Observasi Mikroskopis oleh Operator (diisi di workspace, read-only di assessment)
            // ------------------------------------------------------------------
            const obs = {
                form: $('[data-ws-observation-form]'),
                fields: $$('[data-ws-obs]'),
                saveBtn: $('[data-ws-obs-save]'),
                status: $('[data-ws-obs-status]'),
            };
            const obsLabels = (labels.observation) || {};

            // Isi field observasi dari data pemeriksaan yang sudah ada.
            const obsData = cfg.observation || {};
            obs.fields.forEach((f) => {
                const key = f.dataset.wsObs;
                if (obsData[key] != null) f.value = obsData[key];
            });

            let obsTimer = null;
            function setObsStatus(text, isError) {
                if (obs.status) {
                    obs.status.textContent = text || '';
                    obs.status.style.color = isError ? '#ffb4c6' : '';
                }
            }

            async function saveObservation() {
                if (!obs.form || !cfg.urls.observationStore) return;
                const payload = {};
                obs.fields.forEach((f) => { payload[f.dataset.wsObs] = f.value || null; });
                try {
                    const res = await fetch(cfg.urls.observationStore, {
                        method: 'POST',
                        headers: headers(),
                        body: JSON.stringify(payload),
                    });
                    if (!res.ok) throw new Error('save');
                    setObsStatus(obsLabels.saved || 'Tersimpan', false);
                    setTimeout(() => setObsStatus('', false), 2000);
                } catch (e) {
                    setObsStatus(obsLabels.saveError || 'Gagal menyimpan.', true);
                }
            }

            function scheduleSaveObservation() {
                clearTimeout(obsTimer);
                obsTimer = setTimeout(saveObservation, 800);
            }

            obs.fields.forEach((f) => f.addEventListener('input', scheduleSaveObservation));
            if (obs.saveBtn) obs.saveBtn.addEventListener('click', saveObservation);

            // ------------------------------------------------------------------
            // Pengambilan Sampel (lba_examinations_sample, diisi di workspace)
            // ------------------------------------------------------------------
            const smp = {
                form: $('[data-ws-sample-form]'),
                fields: $$('[data-ws-sample]'),
                saveBtn: $('[data-ws-sample-save]'),
                status: $('[data-ws-sample-status]'),
            };
            const smpLabels = (labels.sample) || {};

            // Isi field sampel dari data yang sudah ada.
            const smpData = cfg.sample || {};
            smp.fields.forEach((f) => {
                const key = f.dataset.wsSample;
                if (smpData[key] != null) f.value = smpData[key];
            });

            let smpTimer = null;
            function setSampleStatus(text, isError) {
                if (smp.status) {
                    smp.status.textContent = text || '';
                    smp.status.style.color = isError ? '#ffb4c6' : '';
                }
            }

            async function saveSample() {
                if (!smp.form || !cfg.urls.sampleStore) return;
                const payload = {};
                smp.fields.forEach((f) => { payload[f.dataset.wsSample] = f.value || null; });
                try {
                    const res = await fetch(cfg.urls.sampleStore, {
                        method: 'POST',
                        headers: headers(),
                        body: JSON.stringify(payload),
                    });
                    if (!res.ok) throw new Error('save');
                    setSampleStatus(smpLabels.saved || 'Tersimpan', false);
                    setTimeout(() => setSampleStatus('', false), 2000);
                } catch (e) {
                    setSampleStatus(smpLabels.saveError || 'Gagal menyimpan.', true);
                }
            }

            function scheduleSaveSample() {
                clearTimeout(smpTimer);
                smpTimer = setTimeout(saveSample, 800);
            }

            smp.fields.forEach((f) => {
                f.addEventListener('input', scheduleSaveSample);
                f.addEventListener('change', scheduleSaveSample);
            });
            if (smp.saveBtn) smp.saveBtn.addEventListener('click', saveSample);

            // Pemilih tanggal pengambilan: gunakan tombol (tanpa isi manual).
            const smpDateInput = $('[data-ws-sample="collected_at"]');
            const smpDateBtn = $('[data-ws-sample-date-pick]');
            if (smpDateInput) {
                smpDateInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Tab' || e.key === 'Enter' || e.key.startsWith('Arrow') || e.ctrlKey || e.metaKey) return;
                    e.preventDefault();
                });
            }
            if (smpDateBtn && smpDateInput) {
                smpDateBtn.addEventListener('click', () => {
                    if (typeof smpDateInput.showPicker === 'function') {
                        try {
                            smpDateInput.showPicker();
                            return;
                        } catch (e) { /* fallback di bawah */ }
                    }
                    smpDateInput.focus();
                    smpDateInput.click();
                });
            }

            // ------------------------------------------------------------------
            // Status Pemeriksaan LBA (lba_examinations.status + lba_examination_events)
            // ------------------------------------------------------------------
            const statEls = {
                form: $('[data-ws-status-form]'),
                select: $('[data-ws-status-select]'),
                note: $('[data-ws-status-note]'),
                status: $('[data-ws-status-status]'),
                events: $('[data-ws-status-events]'),
            };
            const statLabels = labels.status || {};

            const setStatMessage = (msg, ok) => {
                if (!statEls.status) return;
                statEls.status.textContent = msg || '';
                statEls.status.style.color = ok === true ? '#7fe3e0' : (ok === false ? '#ffb4c6' : '');
            };

            const appendStatusEvent = (ev) => {
                if (!statEls.events) return;
                const empty = statEls.events.querySelector('[data-ws-status-empty]');
                if (empty) empty.remove();
                const tr = document.createElement('tr');
                [
                    (ev.from || '-') + ' \u2192 ' + (ev.to || '-'),
                    ev.actor || statLabels.actorSystem || '-',
                    ev.at || '-',
                    ev.note || '-',
                ].forEach((text) => {
                    const td = document.createElement('td');
                    td.textContent = text;
                    tr.appendChild(td);
                });
                statEls.events.prepend(tr);
            };

            if (statEls.form) {
                statEls.form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    if (!statEls.select) return;
                    setStatMessage(statLabels.saving || '', null);
                    try {
                        const res = await fetch(cfg.urls.statusStore, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': cfg.csrf,
                            },
                            body: JSON.stringify({
                                status: statEls.select.value,
                                note: statEls.note ? (statEls.note.value || null) : null,
                            }),
                        });
                        const json = await res.json().catch(() => ({}));
                        if (!res.ok || !json.ok) throw new Error(json.message || statLabels.saveError);
                        setStatMessage(json.message || statLabels.saved, true);
                        if (!json.unchanged && json.event) {
                            appendStatusEvent(json.event);
                            if (statEls.note) statEls.note.value = '';
                        }
                    } catch (err) {
                        setStatMessage(err.message || statLabels.saveError, false);
                    }
                });
            }

            // ------------------------------------------------------------------
            // Ikat event
            // ------------------------------------------------------------------
            els.toolButtons.forEach((b) => b.addEventListener('click', () => setTool(b.dataset.wsTool)));
            els.undoBtn && els.undoBtn.addEventListener('click', () => { state.polygon.pop(); renderPreview(); });
            els.finishBtn && els.finishBtn.addEventListener('click', () => {
                if (state.polygon.length >= 3 && cfg.canAnnotate) {
                    createAnnotation('polygon', { points: state.polygon });
                }
                state.polygon = [];
                renderPreview();
            });

            $('[data-ws-zoom-in]') && $('[data-ws-zoom-in]').addEventListener('click', () => { state.zoom = Math.min(8, state.zoom * 1.25); applyTransform(); });
            $('[data-ws-zoom-out]') && $('[data-ws-zoom-out]').addEventListener('click', () => { state.zoom = Math.max(0.25, state.zoom / 1.25); applyTransform(); });
            $('[data-ws-fit]') && $('[data-ws-fit]').addEventListener('click', () => { state.zoom = 1; state.panX = 0; state.panY = 0; applyTransform(); });

            els.brightness && els.brightness.addEventListener('input', () => { state.brightness = Number(els.brightness.value); applyFilter(); });
            els.contrast && els.contrast.addEventListener('input', () => { state.contrast = Number(els.contrast.value); applyFilter(); });

            els.label && els.label.addEventListener('input', saveSelected);
            els.notes && els.notes.addEventListener('input', saveSelected);
            els.deleteBtn && els.deleteBtn.addEventListener('click', deleteSelected);

            els.stage && els.stage.addEventListener('pointerdown', onPointerDown);
            els.stage && els.stage.addEventListener('pointermove', onPointerMove);
            els.stage && els.stage.addEventListener('pointerup', onPointerUp);
            els.stage && els.stage.addEventListener('pointerleave', onPointerUp);

            cam.startBtn && cam.startBtn.addEventListener('click', camStart);
            cam.stopBtn && cam.stopBtn.addEventListener('click', camStop);
            cam.shootBtn && cam.shootBtn.addEventListener('click', camCapture);
            cam.select && cam.select.addEventListener('change', function () {
                cam.deviceId = cam.select.value;
                if (cam.streaming) { camStop(); camStart(); }
            });

            if (camSupported()) {
                show(cam.unsupported, false);
                show(cam.body, true);
                camEnumerate();
            } else {
                show(cam.unsupported, true);
                show(cam.body, false);
            }

            // ------------------------------------------------------------------
            // Hasil Asesmen Indikator (lba_assessments_results)
            // ------------------------------------------------------------------
            const res = {
                form: $('[data-ws-result-form]'),
                indicator: $('[data-ws-result-indicator]'),
                assessment: $('[data-ws-result-assessment]'),
                colors: $$('[data-ws-result-colors] .lba-ws__color-btn'),
                note: $('[data-ws-result-note]'),
                saveBtn: $('[data-ws-result-save]'),
                saveLabel: $('[data-ws-result-save-label]'),
                cancelBtn: $('[data-ws-result-cancel]'),
                status: $('[data-ws-result-status]'),
                list: $('[data-ws-results-list]'),
                count: $('[data-ws-results-count]'),
                summary: {
                    hijau:   $('[data-ws-summary-count="hijau"]'),
                    kuning:  $('[data-ws-summary-count="kuning"]'),
                    merah:   $('[data-ws-summary-count="merah"]'),
                    unrated: $('[data-ws-summary-count="unrated"]'),
                },
            };
            const DEFAULT_RESULT_COLOR = 'hijau';
            let selectedResultColor = DEFAULT_RESULT_COLOR;
            let editingResultId = null;
            const defaultResultSaveLabel = res.saveLabel ? res.saveLabel.textContent : (labels.resultSave || 'Simpan Hasil');

            function setResultStatus(text, isError) {
                if (res.status) {
                    res.status.textContent = text || '';
                    res.status.style.color = isError ? '#ffb4c6' : '';
                }
            }

            function applyResultColorButtons() {
                res.colors.forEach((b) => b.classList.toggle('is-active', b.dataset.value === selectedResultColor));
            }

            // Warna hasil wajib dipilih; klik selalu menetapkan (tidak toggle-off).
            function setResultColor(value) {
                selectedResultColor = value;
                applyResultColorButtons();
            }

            res.colors.forEach((b) => b.addEventListener('click', () => setResultColor(b.dataset.value)));
            applyResultColorButtons();

            function resetResultForm() {
                editingResultId = null;
                if (res.indicator && window.$) {
                    window.$(res.indicator).val(null).trigger('change');
                } else if (res.indicator) {
                    res.indicator.value = '';
                }
                selectedResultColor = DEFAULT_RESULT_COLOR;
                applyResultColorButtons();
                if (res.note) res.note.value = '';
                if (res.cancelBtn) res.cancelBtn.classList.add('hidden');
                if (res.saveLabel) res.saveLabel.textContent = defaultResultSaveLabel;
            }

            function beginEditResult(item) {
                editingResultId = item.dataset.resultId || null;
                const itemId = item.dataset.itemId || '';
                if (res.indicator && window.$) {
                    window.$(res.indicator).val(itemId).trigger('change');
                } else if (res.indicator) {
                    res.indicator.value = itemId;
                }
                selectedResultColor = item.dataset.result || DEFAULT_RESULT_COLOR;
                applyResultColorButtons();
                if (res.assessment) res.assessment.value = item.dataset.assessmentsId || '';
                if (res.note) res.note.value = item.dataset.note || '';
                if (res.cancelBtn) res.cancelBtn.classList.remove('hidden');
                if (res.saveLabel) res.saveLabel.textContent = labels.resultUpdate || 'Perbarui Hasil';
                setResultStatus(labels.resultEditing || 'Sedang mengedit hasil indikator.', false);
                if (res.form && res.form.scrollIntoView) res.form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            function renderResultItem(data) {
                const el = document.createElement('div');
                el.className = 'lba-ws__result-item';
                el.dataset.resultId = data.id;
                el.dataset.itemId = data.item_pemeriksaans_id;
                el.dataset.assessmentsId = data.assessments_id || '';
                el.dataset.result = data.result || '';
                el.dataset.rate = String(data.rate ?? 0);
                el.dataset.rateByName = data.rate_by_name || '';
                el.dataset.rateDate = data.rate_date || '';
                el.dataset.note = data.note || '';
                const head = document.createElement('div');
                head.className = 'lba-ws__result-head';
                const name = document.createElement('span');
                name.className = 'lba-ws__result-name';
                name.textContent = data.item_pemeriksaan_name || '-';
                head.appendChild(name);
                if (data.result) {
                    const badge = document.createElement('span');
                    badge.className = 'lba-ws__badge-result';
                    badge.setAttribute('data-value', data.result);
                    badge.textContent = data.result;
                    head.appendChild(badge);
                }
                el.appendChild(head);
                if (data.note) {
                    const noteEl = document.createElement('div');
                    noteEl.className = 'lba-ws__result-note';
                    noteEl.textContent = data.note;
                    el.appendChild(noteEl);
                }
                const meta = document.createElement('div');
                meta.className = 'lba-ws__result-meta';
                meta.textContent = (data.staff_user_name || '-') + ' · ' + (data.created_at || '');
                el.appendChild(meta);

                // Badge status penilaian (sudah/belum dinilai)
                const rateWrap = document.createElement('div');
                rateWrap.className = 'lba-ws__result-rate';
                rateWrap.setAttribute('data-ws-result-rate-info', '');
                const rateBadge = document.createElement('span');
                rateBadge.className = 'lba-ws__badge-rate';
                const isRated = parseInt(data.rate || '0', 10) === 1;
                if (isRated) {
                    rateBadge.classList.add('is-rated');
                    rateBadge.innerHTML = '<i data-lucide="check-circle-2"></i> ';
                    rateBadge.appendChild(document.createTextNode(
                        (labels.resultRateBy || 'Dinilai oleh') + ': ' + (data.rate_by_name || '-') +
                        (data.rate_date ? ' · ' + data.rate_date : '')
                    ));
                } else {
                    rateBadge.classList.add('is-unrated');
                    rateBadge.innerHTML = '<i data-lucide="circle-dashed"></i> ';
                    rateBadge.appendChild(document.createTextNode(labels.resultNotYetRated || 'Belum dinilai'));
                }
                rateWrap.appendChild(rateBadge);
                el.appendChild(rateWrap);

                const actions = document.createElement('div');
                actions.className = 'lba-ws__result-actions';
                const editBtn = document.createElement('button');
                editBtn.type = 'button';
                editBtn.className = 'lba-ws__icon-btn';
                editBtn.setAttribute('data-ws-result-edit', '');
                editBtn.innerHTML = '<i data-lucide="pencil"></i> ';
                editBtn.appendChild(document.createTextNode(labels.resultEdit || 'Edit'));
                actions.appendChild(editBtn);
                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'lba-ws__icon-btn lba-ws__icon-btn--danger';
                delBtn.setAttribute('data-ws-result-delete', '');
                delBtn.innerHTML = '<i data-lucide="trash-2"></i> ';
                delBtn.appendChild(document.createTextNode(labels.resultDelete || 'Hapus'));
                actions.appendChild(delBtn);
                if (!isRated) {
                    const rateBtn = document.createElement('button');
                    rateBtn.type = 'button';
                    rateBtn.className = 'lba-ws__icon-btn lba-ws__icon-btn--primary';
                    rateBtn.setAttribute('data-ws-result-rate', '');
                    rateBtn.innerHTML = '<i data-lucide="check-check"></i> ';
                    rateBtn.appendChild(document.createTextNode(labels.resultRate || 'Nilai'));
                    actions.appendChild(rateBtn);
                }
                el.appendChild(actions);

                return el;
            }

            function resultItemEmpty() {
                const p = document.createElement('p');
                p.className = 'lba-ws__empty';
                p.textContent = labels.resultEmpty || '';
                return p;
            }

            // Hitung ulang ringkasan jumlah hasil (hijau/kuning/merah) dan indikator
            // yang belum dinilai, berdasarkan item yang dirender di daftar hasil.
            function updateResultCounts() {
                const items = res.list ? res.list.querySelectorAll('[data-result-id]') : [];
                const counts = { hijau: 0, kuning: 0, merah: 0 };
                let rated = 0;
                items.forEach((item) => {
                    const color = (item.dataset.result || '').toLowerCase();
                    if (counts.hasOwnProperty(color)) counts[color]++;
                    rated += parseInt(item.dataset.rate || '0', 10);
                });
                const totalIndicators = parseInt(cfg.totalIndicators || '0', 10);
                const unrated = Math.max(0, totalIndicators - rated);
                if (res.summary.hijau)   res.summary.hijau.textContent   = String(counts.hijau);
                if (res.summary.kuning)  res.summary.kuning.textContent  = String(counts.kuning);
                if (res.summary.merah)   res.summary.merah.textContent   = String(counts.merah);
                if (res.summary.unrated) res.summary.unrated.textContent = String(unrated);
            }

            function upsertResultItem(data) {
                if (!res.list) return;
                const node = renderResultItem(data);
                const existing = res.list.querySelector('[data-result-id="' + data.id + '"]');
                if (existing) {
                    existing.replaceWith(node);
                } else {
                    const empty = res.list.querySelector('.lba-ws__empty');
                    if (empty) empty.remove();
                    res.list.insertBefore(node, res.list.firstChild);
                    if (res.count) {
                        res.count.textContent = String(parseInt(res.count.textContent || '0', 10) + 1);
                    }
                }
                if (window.initIcons) window.initIcons(root);
                updateResultCounts();
            }

            async function deleteResultItem(item) {
                const id = item.dataset.resultId;
                if (!id) return;

                if (window.Swal) {
                    const confirm = await window.Swal.fire({
                        icon: 'warning',
                        title: labels.resultDeleteConfirm || 'Hapus hasil indikator ini?',
                        text: labels.resultDeleteConfirmText || 'Data yang dihapus tidak dapat dikembalikan.',
                        showCancelButton: true,
                        confirmButtonText: labels.resultDeleteYes || 'Ya, Hapus',
                        cancelButtonText: labels.resultDeleteNo || 'Batal',
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        reverseButtons: true,
                    });
                    if (!confirm.isConfirmed) return;
                } else if (!window.confirm(labels.resultDeleteConfirm || 'Hapus hasil indikator ini?')) {
                    return;
                }

                const url = (cfg.urls.resultDestroy || '').replace('__ID__', id);
                try {
                    const resp = await fetch(url, { method: 'DELETE', headers: headers() });
                    if (!resp.ok) throw new Error('delete');
                    if (editingResultId === id) resetResultForm();
                    item.remove();
                    if (res.count) {
                        res.count.textContent = String(Math.max(0, parseInt(res.count.textContent || '0', 10) - 1));
                    }
                    if (res.list && !res.list.querySelector('[data-result-id]')) {
                        res.list.appendChild(resultItemEmpty());
                    }
                    updateResultCounts();
                    if (window.Swal) {
                        window.Swal.fire({
                            icon: 'success',
                            title: labels.resultDeleted || 'Hasil indikator dihapus.',
                            timer: 1600,
                            showConfirmButton: false,
                        });
                    } else {
                        setResultStatus(labels.resultDeleted || 'Hasil indikator dihapus.', false);
                        setTimeout(() => setResultStatus('', false), 2000);
                    }
                } catch (err) {
                    if (window.Swal) {
                        window.Swal.fire({ icon: 'error', title: 'Gagal', text: labels.resultDeleteError || 'Gagal menghapus hasil indikator.' });
                    } else {
                        setResultStatus(labels.resultDeleteError || 'Gagal menghapus hasil indikator.', true);
                    }
                }
            }

            // Tandai hasil indikator sebagai "sudah dinilai" (rate=1).
            async function rateResultItem(item) {
                const id = item.dataset.resultId;
                if (!id) return;

                if (window.Swal) {
                    const confirm = await window.Swal.fire({
                        icon: 'question',
                        title: labels.resultRateConfirm || 'Nilai indikator ini?',
                        text: labels.resultRateConfirmText || 'Indikator akan ditandai sebagai sudah dinilai.',
                        showCancelButton: true,
                        confirmButtonText: labels.resultRateYes || 'Ya, Nilai',
                        cancelButtonText: labels.resultRateNo || 'Batal',
                        confirmButtonColor: '#0aa5a6',
                        cancelButtonColor: '#64748b',
                        reverseButtons: true,
                    });
                    if (!confirm.isConfirmed) return;
                } else if (!window.confirm(labels.resultRateConfirm || 'Nilai indikator ini?')) {
                    return;
                }

                const url = (cfg.urls.resultRate || '').replace('__ID__', id);
                try {
                    const resp = await fetch(url, { method: 'POST', headers: headers() });
                    const data = await resp.json();
                    if (!resp.ok || !data.ok) throw new Error('rate');

                    // Update data atribut item
                    item.dataset.rate = String(data.rate ?? 1);
                    item.dataset.rateByName = data.rate_by_name || '';
                    item.dataset.rateDate = data.rate_date || '';

                    // Update badge status penilaian
                    const rateInfo = item.querySelector('[data-ws-result-rate-info]');
                    if (rateInfo) {
                        const badge = rateInfo.querySelector('.lba-ws__badge-rate');
                        if (badge) {
                            badge.classList.remove('is-unrated');
                            badge.classList.add('is-rated');
                            badge.innerHTML = '<i data-lucide="check-circle-2"></i> ';
                            badge.appendChild(document.createTextNode(
                                (labels.resultRateBy || 'Dinilai oleh') + ': ' + (data.rate_by_name || '-') +
                                (data.rate_date ? ' · ' + data.rate_date : '')
                            ));
                        }
                    }

                    // Hapus tombol "Nilai" karena sudah dinilai
                    const rateBtn = item.querySelector('[data-ws-result-rate]');
                    if (rateBtn) rateBtn.remove();

                    if (window.initIcons) window.initIcons(item);
                    updateResultCounts();

                    if (window.Swal) {
                        window.Swal.fire({
                            icon: 'success',
                            title: labels.resultRated || 'Indikator berhasil dinilai.',
                            timer: 1600,
                            showConfirmButton: false,
                        });
                    } else {
                        setResultStatus(labels.resultRated || 'Indikator berhasil dinilai.', false);
                        setTimeout(() => setResultStatus('', false), 2000);
                    }
                } catch (err) {
                    if (window.Swal) {
                        window.Swal.fire({ icon: 'error', title: 'Gagal', text: labels.resultRateError || 'Gagal menandai indikator sebagai dinilai.' });
                    } else {
                        setResultStatus(labels.resultRateError || 'Gagal menandai indikator sebagai dinilai.', true);
                    }
                }
            }

            if (res.list) {
                res.list.addEventListener('click', (e) => {
                    const editBtn = e.target.closest('[data-ws-result-edit]');
                    if (editBtn) {
                        const item = editBtn.closest('[data-result-id]');
                        if (item) beginEditResult(item);
                        return;
                    }
                    const delBtn = e.target.closest('[data-ws-result-delete]');
                    if (delBtn) {
                        const item = delBtn.closest('[data-result-id]');
                        if (item) deleteResultItem(item);
                        return;
                    }
                    const rateBtn = e.target.closest('[data-ws-result-rate]');
                    if (rateBtn) {
                        const item = rateBtn.closest('[data-result-id]');
                        if (item) rateResultItem(item);
                    }
                });
            }

            if (res.cancelBtn) {
                res.cancelBtn.addEventListener('click', () => {
                    resetResultForm();
                    setResultStatus('', false);
                });
            }

            if (res.form) {
                res.form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const itemId = res.indicator ? res.indicator.value : '';
                    if (!itemId) {
                        setResultStatus(labels.resultIndicatorRequired || 'Pilih indikator terlebih dahulu.', true);
                        return;
                    }
                    if (!selectedResultColor) {
                        setResultStatus(labels.resultColorRequired || 'Pilih hasil (hijau/kuning/merah).', true);
                        return;
                    }
                    const wasEditing = !!editingResultId;
                    const payload = {
                        result_id: editingResultId,
                        assessments_id: res.assessment ? res.assessment.value : null,
                        item_pemeriksaans_id: parseInt(itemId, 10),
                        result: selectedResultColor,
                        note: res.note ? res.note.value : null,
                    };
                    if (res.saveBtn) res.saveBtn.disabled = true;
                    try {
                        const resp = await fetch(cfg.urls.resultStore, {
                            method: 'POST',
                            headers: headers(),
                            body: JSON.stringify(payload),
                        });
                        if (!resp.ok) throw new Error('save');
                        const data = await resp.json();
                        if (data.result) {
                            upsertResultItem(data.result);
                            resetResultForm();
                            setResultStatus(
                                wasEditing
                                    ? (labels.resultUpdated || 'Hasil indikator diperbarui.')
                                    : (labels.resultSaved || 'Hasil tersimpan.'),
                                false
                            );
                            setTimeout(() => setResultStatus('', false), 2000);
                        }
                    } catch (err) {
                        setResultStatus(labels.resultSaveError || 'Gagal menyimpan hasil.', true);
                    } finally {
                        if (res.saveBtn) res.saveBtn.disabled = false;
                    }
                });
            }

            // Inisialisasi select2 untuk pencarian indikator (bila belum).
            if (res.indicator && window.initSelect2) {
                window.initSelect2(root);
            }

            // Pastikan ringkasan jumlah selaras dengan daftar yang dirender.
            updateResultCounts();

            // ------------------------------------------------------------------
            // Tab navigasi (Fase Program / Observasi / Hasil / AI)
            // ------------------------------------------------------------------
            const tabs = $$('[data-ws-tab]');
            const panels = $$('[data-ws-panel]');
            tabs.forEach((tab) => tab.addEventListener('click', () => {
                const target = tab.dataset.wsTab;
                tabs.forEach((t) => t.classList.toggle('is-active', t === tab));
                panels.forEach((p) => p.classList.toggle('is-active', p.dataset.wsPanel === target));
            }));

            // ------------------------------------------------------------------
            // Fase Program (phase_programs + mitra_brands)
            // ------------------------------------------------------------------
            const prog = {
                form: $('[data-ws-program-form]'),
                phase: $('[data-ws-program-phase]'),
                brand: $('[data-ws-program-brand]'),
                status: $('[data-ws-program-status]'),
            };

            function setProgramStatus(text, isError) {
                if (prog.status) {
                    prog.status.textContent = text || '';
                    prog.status.style.color = isError ? '#ffb4c6' : '';
                }
            }

            if (prog.form) {
                prog.form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const payload = {
                        program_phase: prog.phase ? prog.phase.value : null,
                        brand_id: prog.brand ? prog.brand.value : null,
                    };
                    const submitBtn = prog.form.querySelector('button[type="submit"]');
                    if (submitBtn) submitBtn.disabled = true;
                    try {
                        const resp = await fetch(cfg.urls.programStore, {
                            method: 'POST',
                            headers: headers(),
                            body: JSON.stringify(payload),
                        });
                        if (!resp.ok) throw new Error('save');
                        setProgramStatus(labels.programSaved || 'Fase program tersimpan.', false);
                        setTimeout(() => setProgramStatus('', false), 2000);
                    } catch (err) {
                        setProgramStatus(labels.programSaveError || 'Gagal menyimpan fase program.', true);
                    } finally {
                        if (submitBtn) submitBtn.disabled = false;
                    }
                });
            }

            // ------------------------------------------------------------------
            // Analisis AI (SINA) — generate dari Observasi Mikroskop + Hasil
            // ------------------------------------------------------------------
            function setAiStatus(text, isError) {
                if (els.aiStatus) {
                    els.aiStatus.textContent = text || '';
                    els.aiStatus.style.color = isError ? '#ffb4c6' : '';
                }
            }

            // Ubah status aktif/nonaktif satu hasil analisis AI.
            function setAiResultStatus(record, btn, li) {
                if (!cfg.urls.aiStatus || !record || !record.id) return;
                const next = record.status === 'active' ? 'inactive' : 'active';
                btn.disabled = true;
                fetch(cfg.urls.aiStatus.replace('__ID__', record.id), {
                    method: 'POST',
                    headers: headers(),
                    body: JSON.stringify({ status: next }),
                })
                    .then((r) => r.json())
                    .then((json) => {
                        if (!json || !json.ok) throw new Error();
                        record.status = json.status;
                        const active = record.status === 'active';
                        btn.className = 'lba-ws__ai-status ' + (active ? 'lba-ws__ai-status--active' : 'lba-ws__ai-status--inactive');
                        btn.textContent = active ? (labels.aiActive || 'Active') : (labels.aiInactive || 'Inactive');
                        if (li) li.classList.toggle('is-active', active);
                        setAiStatus(labels.aiStatusSaved || '', false);
                    })
                    .catch(() => { setAiStatus(labels.aiStatusError || '', true); })
                    .finally(() => { btn.disabled = false; });
            }

            // Muat daftar model SINA untuk pilihan pada toolbar Analisis AI.
            if (els.aiModel && cfg.urls.aiModels) {
                fetch(cfg.urls.aiModels, { headers: { 'Accept': 'application/json' } })
                    .then((r) => r.json())
                    .then((data) => {
                        const def = data.default || els.aiModel.value || '';
                        const models = data.models || [];
                        if (def && models.indexOf(def) === -1) models.unshift(def);
                        if (models.length) {
                            els.aiModel.innerHTML = '';
                            models.forEach((m) => {
                                const o = document.createElement('option');
                                o.value = m;
                                o.textContent = m;
                                if (m === def) o.selected = true;
                                els.aiModel.appendChild(o);
                            });
                        }
                    })
                    .catch(() => {});
            }

            if (els.aiGenerate) {
                els.aiGenerate.addEventListener('click', async () => {
                    if (!cfg.urls.aiGenerate) return;

                    const originalLabel = els.aiGenerateLabel ? els.aiGenerateLabel.textContent : '';
                    els.aiGenerate.disabled = true;
                    if (els.aiGenerateLabel) els.aiGenerateLabel.textContent = labels.aiGenerating || originalLabel;
                    setAiStatus(labels.aiGenerating || '', false);

                    try {
                        const resp = await fetch(cfg.urls.aiGenerate, {
                            method: 'POST',
                            headers: headers(),
                            body: JSON.stringify({ model: els.aiModel ? els.aiModel.value : '' }),
                        });
                        const json = await resp.json().catch(() => ({}));
                        if (!resp.ok || !json.ok) {
                            throw new Error(json.error || labels.aiError || 'error');
                        }

                        if (els.aiMeta) {
                            const parts = [];
                            if (json.model) parts.push(json.model);
                            if (json.usage && json.usage.total_tokens != null) {
                                parts.push(json.usage.total_tokens + ' tokens');
                            }
                            if (json.billing && json.billing.credits != null) {
                                parts.push('-' + json.billing.credits + ' credits');
                            }
                            if (json.billing && json.billing.balance != null) {
                                parts.push('sisa ' + json.billing.balance);
                            }
                            els.aiMeta.textContent = parts.length ? ((labels.aiMeta || '') + ': ' + parts.join(' · ')) : '';
                            if (parts.length) els.aiMeta.classList.remove('hidden');
                        }

                        // Tampilkan hasil yang tersimpan pada daftar Analisis AI.
                        // Form "Hasil Analisis AI" tetap disembunyikan; isi diambil dari tabel.
                        state.aiResults.unshift({
                            id: json.id,
                            model_name: json.model,
                            content: json.content,
                            credits: json.billing ? json.billing.credits : null,
                            balance_after: json.billing ? json.billing.balance : null,
                            status: json.status || 'inactive',
                            created_at: json.created_at,
                            requested_by_name: json.requested_by_name,
                        });
                        renderAi();

                        setAiStatus('', false);
                    } catch (err) {
                        setAiStatus(err.message || labels.aiError || 'error', true);
                    } finally {
                        els.aiGenerate.disabled = false;
                        if (els.aiGenerateLabel) els.aiGenerateLabel.textContent = originalLabel || labels.aiGenerate || '';
                        if (window.initIcons) window.initIcons(root);
                    }
                });
            }

            setTool('select');
            render();
            if (window.initIcons) window.initIcons(root);
        })();
    </script>
@endsection
