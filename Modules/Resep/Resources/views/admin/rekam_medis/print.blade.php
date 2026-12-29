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
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.rekam_medis.index') }}">
                <i data-lucide="arrow-left" aria-hidden="true"></i> {{ __('common.back') }}
            </a>
        </div>
    </div>

    <div class="appointment-report-wrapper">
        {{-- Lembar resep (sama dengan admin/resep/{id}/print), termasuk halaman
             hasil asesmen indikator. --}}
        @include('resep::admin.resep._print_sheet', [
            'config'                => $config,
            'resep'                 => $resep,
            'mitra'                 => $mitra,
            'cabang'                => $cabang,
            'assessmentResults'     => $assessmentResults ?? collect(),
            'totalIndicators'       => $totalIndicators ?? null,
            'examinationNoUrut'     => $examinationNoUrut ?? null,
            'examinationCapturedAt' => $examinationCapturedAt ?? null,
        ])

        {{-- Bagian tambahan rekam medis: konsultasi, pemeriksaan LBA, asesmen LBA,
             hasil analisis AI, dan gambar pemeriksaan LBA (bila ada datanya). --}}
        @include('resep::admin.rekam_medis._print_medical_record', [
            'consultation'      => $consultation ?? null,
            'examination'       => $examination ?? null,
            'assessment'        => $assessment ?? null,
            'assessmentResults' => $assessmentResults ?? collect(),
            'aiAnalyses'        => $aiAnalyses ?? collect(),
            'lbaImages'         => $lbaImages ?? collect(),
        ])
    </div>
@endsection
