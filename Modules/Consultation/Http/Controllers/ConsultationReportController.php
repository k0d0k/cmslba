<?php

namespace Modules\Consultation\Http\Controllers;

use Illuminate\Support\Carbon;
use Modules\Cabang\Models\Cabang;
use Modules\Consultation\Models\Consultation;
use Modules\Consultation\Models\ConsultationChannel;
use Modules\Consultation\Models\ConsultationStatus;
use Modules\Mitra\Models\Mitra;
use Modules\User\Models\User;

/**
 * Menu Laporan Konsultasi.
 *
 * Menyajikan resume petugas & kanal konsultasi (halaman 1) serta laporan
 * detail per tanggal yang dikelompokkan per cabang & kanal (halaman 2 dst).
 * Format mengikuti Laporan Janji Temu (admin/appointments/report) dan
 * disesuaikan dengan tabel `consultations`.
 */
class ConsultationReportController extends ConsultationController
{
    protected string $menuKey = 'consultation_report';

    public function report()
    {
        $this->authorizeAbility('view');

        $request = request();
        $request->validate([
            'mitra_uuid' => ['nullable', 'string'],
            'cabang_id' => ['nullable', 'integer'],
            'channel_id' => ['nullable', 'integer'],
            'staff_user_id' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $filters = [
            'mitra_uuid' => $request->input('mitra_uuid'),
            'cabang_id' => $request->input('cabang_id'),
            'channel_id' => $request->input('channel_id'),
            'staff_user_id' => $request->input('staff_user_id'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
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

        $consultations = Consultation::query()
            ->with([
                'patient',
                'branch',
                'staffUser',
                'consultationChannel',
                'consultationStatus',
                'serviceType',
                'appointment.event',
                'latestStatusHistory',
            ])
            ->when($filters['mitra_uuid'], fn ($query, $uuid) => $query->whereHas('branch', fn ($q) => $q->where('mitra_uuid', $uuid)))
            ->when($filters['cabang_id'], fn ($query, $id) => $query->where('branch_id', $id))
            ->when($filters['channel_id'], fn ($query, $id) => $query->where('channel_id', $id))
            ->when($filters['staff_user_id'], fn ($query, $id) => $query->where('staff_user_id', $id))
            ->whereBetween('started_at', [$rangeStart, $rangeEnd])
            ->orderBy('branch_id')
            ->orderBy('started_at')
            ->get();

        $statuses = ConsultationStatus::orderBy('id')->get();

        $statusCounts = function ($rows) use ($statuses) {
            $counts = [];
            foreach ($statuses as $status) {
                $counts[$status->id] = $rows->where('status', $status->id)->count();
            }
            return $counts;
        };

        $sections = $consultations->groupBy('branch_id')->map(function ($branchConsultations) {
            return [
                'branch' => $branchConsultations->first()->branch,
                'consultations' => $branchConsultations,
                'channels' => $branchConsultations->groupBy(fn ($consultation) => $consultation->channel_id ?: 'none'),
            ];
        });

        $staffResume = $consultations->groupBy('branch_id')->map(function ($branchConsultations) use ($statusCounts) {
            $rows = $branchConsultations->groupBy(fn ($c) => $c->staff_user_id ?: 'none')
                ->map(function ($staffConsultations) use ($statusCounts) {
                    return [
                        'label' => $staffConsultations->first()->staffUser?->name ?? __('consultation.no_staff'),
                        'counts' => $statusCounts($staffConsultations),
                    ];
                })
                ->values();
            return [
                'branch' => $branchConsultations->first()->branch,
                'rows' => $rows,
            ];
        })->values();

        $channelResume = $consultations->groupBy('branch_id')->map(function ($branchConsultations) use ($statusCounts) {
            $rows = $branchConsultations->groupBy(fn ($c) => $c->channel_id ?: 'none')
                ->map(function ($channelConsultations) use ($statusCounts) {
                    return [
                        'label' => $channelConsultations->first()->consultationChannel?->name ?? __('consultation.no_channel'),
                        'counts' => $statusCounts($channelConsultations),
                    ];
                })
                ->values();
            return [
                'branch' => $branchConsultations->first()->branch,
                'rows' => $rows,
            ];
        })->values();

        $cabangs = Cabang::query()
            ->when($filters['mitra_uuid'], fn ($query, $uuid) => $query->where('mitra_uuid', $uuid))
            ->orderBy('name')
            ->get();

        $channels = ConsultationChannel::orderBy('name')->get();

        $staff = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'operator'))
            ->when($selectedMitra, fn ($query, $mitra) => $query->where('mitra_id', $mitra->id))
            ->when($filters['cabang_id'], fn ($query, $id) => $query->where('cabang_id', $id))
            ->orderBy('name')
            ->get();

        return view('consultation::admin.consultations.report', [
            'title' => __('consultation.report_title'),
            'filters' => $filters,
            'filterMitras' => $activeMitra ? collect([$activeMitra]) : Mitra::orderBy('name')->get(),
            'filterCabangs' => $cabangs,
            'filterChannels' => $channels,
            'filterStaff' => $staff,
            'selectedMitra' => $selectedMitra,
            'statuses' => $statuses,
            'sections' => $sections,
            'staffResume' => $staffResume,
            'channelResume' => $channelResume,
            'consultationCount' => $consultations->count(),
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'reportingUserName' => auth()->user()?->name,
        ]);
    }
}
