@extends('layouts.admin')

@section('title', $title)

@section('content')
    {{-- Saat mencetak: sembunyikan footer layout (copyright). --}}
    <style>
        @media print {
            footer { display: none !important; }
        }
    </style>

    {{-- Tombol aksi (tidak ikut tercetak). --}}
    <div class="card mb-4 appointment-report-no-print">
        <div class="card-body flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                <i data-lucide="printer" aria-hidden="true"></i> {{ __('resep.print') }}
            </button>
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.resep_queue.index') }}">
                <i data-lucide="arrow-left" aria-hidden="true"></i> {{ __('common.back') }}
            </a>
        </div>
    </div>

    <div class="appointment-report-wrapper">
        @include('resep::admin.resep._print_sheet', [
            'config'            => $config,
            'resep'             => $resep,
            'mitra'             => $mitra,
            'cabang'            => $cabang,
            'assessmentResults' => $assessmentResults ?? collect(),
            'totalIndicators'   => $totalIndicators ?? null,
            'examinationNoUrut' => $examinationNoUrut ?? null,
            'examinationCapturedAt' => $examinationCapturedAt ?? null,
        ])
    </div>
@endsection
