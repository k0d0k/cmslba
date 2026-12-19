<?php

namespace Modules\Appointments\Http\Controllers;

use Illuminate\Support\Carbon;
use Modules\Appointments\Models\Appointment;
use Modules\Appointments\Models\AppointmentServiceType;
use Modules\Appointments\Models\AppointmentStatus;
use Modules\Cabang\Models\Cabang;
use Modules\Events\Models\Event;
use Modules\Mitra\Models\Mitra;
use Modules\User\Models\User;

class AppointmentReportController extends AppointmentController
{
    protected string $menuKey = 'appointment_report';

    public function report()
    {
        $this->authorizeAbility('view');

        $request = request();
        $request->validate([
            'mitra_uuid' => ['nullable', 'string'],
            'cabang_id' => ['nullable', 'integer'],
            'events_id' => ['nullable', 'integer'],
            'staff_user_id' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $filters = [
            'mitra_uuid' => $request->input('mitra_uuid'),
            'cabang_id' => $request->input('cabang_id'),
            'events_id' => $request->input('events_id'),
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

        $appointments = Appointment::query()
            ->with([
                'patient',
                'branch',
                'event',
                'status',
                'staffUser',
                'serviceType',
                'latestStatusHistory',
            ])
            ->when($filters['mitra_uuid'], fn ($query, $uuid) => $query->where('mitra_uuid', $uuid))
            ->when($filters['cabang_id'], fn ($query, $id) => $query->where('branch_id', $id))
            ->when($filters['events_id'], fn ($query, $id) => $query->where('events_id', $id))
            ->when($filters['staff_user_id'], fn ($query, $id) => $query->where('staff_user_id', $id))
            ->whereBetween('starts_at', [$rangeStart, $rangeEnd])
            ->orderBy('branch_id')
            ->orderBy('events_id')
            ->orderBy('starts_at')
            ->get();

        $statuses = AppointmentStatus::orderBy('id')->get();
        $allServiceTypes = AppointmentServiceType::orderBy('name')->get();

        $zeroCounts = function () use ($statuses) {
            $counts = [];
            foreach ($statuses as $status) {
                $counts[$status->id] = 0;
            }
            return $counts;
        };

        $sections = $appointments->groupBy('branch_id')->map(function ($branchAppointments) {
            return [
                'branch' => $branchAppointments->first()->branch,
                'appointments' => $branchAppointments,
                'events' => $branchAppointments->groupBy(fn ($appointment) => $appointment->events_id ?: 'none'),
            ];
        });

        $staffResume = $appointments->groupBy('branch_id')->map(function ($branchAppointments) use ($zeroCounts, $selectedMitra) {
            $branch = $branchAppointments->first()->branch;
            $branchId = $branch?->id;

            $staffMembers = User::query()
                ->whereHas('roles', fn ($q) => $q->where('name', 'operator'))
                ->when($selectedMitra, fn ($q, $m) => $q->where('mitra_id', $m->id))
                ->when($branchId, fn ($q, $id) => $q->where('cabang_id', $id))
                ->orderBy('name')
                ->get();

            $rows = $staffMembers->map(function ($staff) use ($branchAppointments, $zeroCounts) {
                $staffAppointments = $branchAppointments->where('staff_user_id', $staff->id);
                $counts = $zeroCounts();
                foreach ($staffAppointments as $appointment) {
                    $counts[$appointment->status_id] = ($counts[$appointment->status_id] ?? 0) + 1;
                }
                return ['label' => $staff->name, 'counts' => $counts];
            });

            return [
                'branch' => $branch,
                'rows' => $rows,
            ];
        })->values();

        $serviceResume = $appointments->groupBy('branch_id')->map(function ($branchAppointments) use ($zeroCounts, $allServiceTypes) {
            $branch = $branchAppointments->first()->branch;

            $rows = $allServiceTypes->map(function ($serviceType) use ($branchAppointments, $zeroCounts) {
                $serviceAppointments = $branchAppointments->where('service_type_id', $serviceType->id);
                $counts = $zeroCounts();
                foreach ($serviceAppointments as $appointment) {
                    $counts[$appointment->status_id] = ($counts[$appointment->status_id] ?? 0) + 1;
                }
                return ['label' => $serviceType->name, 'counts' => $counts];
            });

            return [
                'branch' => $branch,
                'rows' => $rows,
            ];
        })->values();

        $cabangs = Cabang::query()
            ->when($filters['mitra_uuid'], fn ($query, $uuid) => $query->where('mitra_uuid', $uuid))
            ->orderBy('name')
            ->get();

        $events = Event::query()
            ->when($filters['mitra_uuid'], fn ($query, $uuid) => $query->where('mitra_uuid', $uuid))
            ->when($filters['cabang_id'], fn ($query, $id) => $query->where('cabang_id', $id))
            ->orderBy('name')
            ->get();

        $staff = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'operator'))
            ->when($selectedMitra, fn ($query, $mitra) => $query->where('mitra_id', $mitra->id))
            ->when($filters['cabang_id'], fn ($query, $id) => $query->where('cabang_id', $id))
            ->orderBy('name')
            ->get();

        return view('appointments::admin.appointments.report', [
            'title' => __('appointments.report_title'),
            'filters' => $filters,
            'filterMitras' => $activeMitra ? collect([$activeMitra]) : Mitra::orderBy('name')->get(),
            'filterCabangs' => $cabangs,
            'filterEvents' => $events,
            'filterStaff' => $staff,
            'selectedMitra' => $selectedMitra,
            'selectedStaff' => $staff->firstWhere('id', (int) $filters['staff_user_id']),
            'statuses' => $statuses,
            'sections' => $sections,
            'staffResume' => $staffResume,
            'serviceResume' => $serviceResume,
            'appointmentCount' => $appointments->count(),
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'reportingUserName' => auth()->user()?->name,
        ]);
    }
}
