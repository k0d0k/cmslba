<?php

namespace Modules\Appointments\Http\Controllers;

use Illuminate\Support\Carbon;
use Modules\Appointments\Models\Appointment;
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

        $sections = $appointments->groupBy('branch_id')->map(function ($branchAppointments) {
            return [
                'branch' => $branchAppointments->first()->branch,
                'appointments' => $branchAppointments,
                'events' => $branchAppointments->groupBy(fn ($appointment) => $appointment->events_id ?: 'none'),
            ];
        });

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
        $statuses = AppointmentStatus::orderBy('id')->get();
        $resumeStatuses = $this->resumeStatuses($statuses);
        $resumeRows = $sections->map(function ($section) use ($resumeStatuses) {
            return [
                'branch' => $section['branch'],
                'counts' => $resumeStatuses->mapWithKeys(fn ($status) => [
                    $status->id => $section['appointments']->where('status_id', $status->id)->count(),
                ]),
            ];
        });

        return view('admin.appointments.report', [
            'title' => __('appointments.report_title'),
            'filters' => $filters,
            'filterMitras' => $activeMitra ? collect([$activeMitra]) : Mitra::orderBy('name')->get(),
            'filterCabangs' => $cabangs,
            'filterEvents' => $events,
            'filterStaff' => $staff,
            'selectedMitra' => $selectedMitra,
            'selectedStaff' => $staff->firstWhere('id', (int) $filters['staff_user_id']),
            'statuses' => $statuses,
            'resumeStatuses' => $resumeStatuses,
            'resumeRows' => $resumeRows,
            'reportingUserName' => $this->user()?->name,
            'sections' => $sections,
            'appointmentCount' => $appointments->count(),
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
        ]);
    }

    protected function resumeStatuses($statuses)
    {
        $preferredNames = [
            ['terjadwal', 'scheduled', 'dijadualkan'],
            ['konfirmasi', 'dikonfirmasi', 'confirmed', 'disahkan'],
            ['hadir', 'present', 'check in'],
            ['tidak hadir', 'no show'],
            ['dibatalkan', 'batalkan', 'cancelled', 'canceled'],
        ];
        $ordered = collect();

        foreach ($preferredNames as $names) {
            $status = $statuses->first(function ($status) use ($names) {
                $name = strtolower(preg_replace('/[-_]+/', ' ', trim($status->name)));

                return in_array($name, $names, true);
            });

            if ($status && ! $ordered->contains('id', $status->id)) {
                $ordered->push($status);
            }
        }

        return $ordered
            ->concat($statuses->reject(fn ($status) => $ordered->contains('id', $status->id)))
            ->values();
    }
}
