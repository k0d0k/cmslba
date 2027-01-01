<?php

namespace Modules\Lba\Http\Controllers;

use Illuminate\Support\Carbon;
use Modules\Cabang\Models\Cabang;
use Modules\Lba\Models\LbaExamination;
use Modules\Lba\Models\LbaExaminationStatus;
use Modules\Mitra\Models\Mitra;
use Modules\User\Models\User;

/**
 * Menu Laporan Pemeriksaan LBA.
 *
 * Menyajikan resume pemeriksaan per petugas & per mode (halaman 1) serta
 * laporan detail per tanggal yang dikelompokkan per cabang & mode (halaman 2
 * dst). Layout & format mengikuti Laporan Konsultasi
 * (admin/consultations/report) dan disesuaikan dengan tabel `lba_examinations`.
 */
class LbaExaminationReportController extends LbaExaminationController
{
    protected string $menuKey = 'lba_examination_report';

    /** Pilihan mode pemeriksaan LBA (mode → label). */
    protected function modeOptions(): array
    {
        return [
            'manual' => __('lba.mode_manual'),
            'ai'     => __('lba.mode_ai'),
            'hybrid' => __('lba.mode_hybrid'),
        ];
    }

    public function report()
    {
        $this->authorizeAbility('view');

        $request = request();
        $request->validate([
            'mitra_uuid'       => ['nullable', 'string'],
            'cabang_id'        => ['nullable', 'string'],
            'mode'             => ['nullable', 'string'],
            'operator_user_id' => ['nullable', 'string'],
            'start_date'       => ['nullable', 'date_format:Y-m-d'],
            'end_date'         => ['nullable', 'date_format:Y-m-d'],
        ]);

        $filters = [
            'mitra_uuid'       => $request->input('mitra_uuid'),
            'cabang_id'        => $request->input('cabang_id'),
            'mode'             => $request->input('mode'),
            'operator_user_id' => $request->input('operator_user_id'),
            'start_date'       => $request->input('start_date'),
            'end_date'         => $request->input('end_date'),
        ];
        $activeMitra = $this->currentMitra();
        if ($activeMitra) {
            $filters['mitra_uuid'] = $activeMitra->uuid;
        }
        $filters['start_date'] = $filters['start_date'] ?: now()->toDateString();
        $filters['end_date'] = $filters['end_date'] ?: now()->toDateString();

        $selectedMitra = $activeMitra ?: (
            $filters['mitra_uuid']
                ? Mitra::where('uuid', $filters['mitra_uuid'])->first()
                : null
        );

        $rangeStart = Carbon::parse($filters['start_date'])->startOfDay();
        $rangeEnd = Carbon::parse($filters['end_date'])->endOfDay();

        // Waktu pemeriksaan diambil dari `captured_at`, atau `created_at` bila kosong.
        $examinations = LbaExamination::query()
            ->with([
                'patient',
                'branch',
                'examinationStatus',
                'operator',
                'latestEvent',
            ])
            ->when($filters['mitra_uuid'], fn ($query, $uuid) => $query->whereHas('branch', fn ($q) => $q->where('mitra_uuid', $uuid)))
            ->when($filters['cabang_id'], fn ($query, $id) => $query->where('branch_id', $id))
            ->when($filters['mode'], fn ($query, $mode) => $query->where('mode', $mode))
            ->when($filters['operator_user_id'], fn ($query, $id) => $query->where('operator_user_id', $id))
            ->whereRaw('COALESCE(captured_at, created_at) between ? and ?', [$rangeStart, $rangeEnd])
            ->orderBy('branch_id')
            ->orderByRaw('COALESCE(captured_at, created_at)')
            ->get();

        $statuses = LbaExaminationStatus::orderBy('id')->get();

        $statusCounts = function ($rows) use ($statuses) {
            $counts = [];
            foreach ($statuses as $status) {
                $counts[$status->id] = $rows->where('status', $status->id)->count();
            }
            return $counts;
        };

        $modeLabels = $this->modeOptions();

        $sections = $examinations->groupBy('branch_id')->map(function ($branchExaminations) {
            return [
                'branch' => $branchExaminations->first()->branch,
                'examinations' => $branchExaminations,
                'modes' => $branchExaminations->groupBy(fn ($examination) => $examination->mode ?: 'manual'),
            ];
        });

        $operatorResume = $examinations->groupBy('branch_id')->map(function ($branchExaminations) use ($statusCounts) {
            $rows = $branchExaminations->groupBy(fn ($e) => $e->operator_user_id ?: 'none')
                ->map(function ($operatorExaminations) use ($statusCounts) {
                    return [
                        'label' => $operatorExaminations->first()->operator?->name ?? __('lba.no_operator'),
                        'counts' => $statusCounts($operatorExaminations),
                    ];
                })
                ->values();
            return [
                'branch' => $branchExaminations->first()->branch,
                'rows' => $rows,
            ];
        })->values();

        $modeResume = $examinations->groupBy('branch_id')->map(function ($branchExaminations) use ($statusCounts, $modeLabels) {
            $rows = $branchExaminations->groupBy(fn ($e) => $e->mode ?: 'manual')
                ->map(function ($modeExaminations) use ($statusCounts, $modeLabels) {
                    $mode = $modeExaminations->first()->mode ?: 'manual';
                    return [
                        'label' => $modeLabels[$mode] ?? $mode,
                        'counts' => $statusCounts($modeExaminations),
                    ];
                })
                ->values();
            return [
                'branch' => $branchExaminations->first()->branch,
                'rows' => $rows,
            ];
        })->values();

        $cabangs = Cabang::query()
            ->when($filters['mitra_uuid'], fn ($query, $uuid) => $query->where('mitra_uuid', $uuid))
            ->orderBy('name')
            ->get();

        $operators = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'operator'))
            ->when($selectedMitra, fn ($query, $mitra) => $query->where('mitra_id', $mitra->id))
            ->when($filters['cabang_id'], fn ($query, $id) => $query->where('cabang_id', $id))
            ->orderBy('name')
            ->get();

        return view('lba::admin.lba_examinations.report', [
            'title' => __('lba.report_title'),
            'filters' => $filters,
            'filterMitras' => $activeMitra ? collect([$activeMitra]) : Mitra::orderBy('name')->get(),
            'filterCabangs' => $cabangs,
            'filterModes' => $modeLabels,
            'filterOperators' => $operators,
            'selectedMitra' => $selectedMitra,
            'statuses' => $statuses,
            'sections' => $sections,
            'operatorResume' => $operatorResume,
            'modeResume' => $modeResume,
            'modeLabels' => $modeLabels,
            'examinationCount' => $examinations->count(),
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'reportingUserName' => auth()->user()?->name,
        ]);
    }
}
