
@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $statusCount = max(1, $statuses->count());
        $reportingUser = $reportingUserName ?? '';
        $startDate = $filters['start_date'] ?? '';
        $endDate = $filters['end_date'] ?? '';
    @endphp

    {{-- =========================================================
         FILTER LAPORAN (TIDAK IKUT DICETAK)
    ========================================================== --}}
    <div class="card mb-4 appointment-report-no-print">
        <div class="card-body">
            <form method="GET"
                  action="{{ route('admin.appointments.report') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">

                {{-- Filter Mitra --}}
                <div>
                    <label class="form-label" for="report-mitra">
                        {{ __('common.mitra') }}
                    </label>
                    <select id="report-mitra"
                            name="mitra_uuid"
                            class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($filterMitras as $mitra)
                            <option value="{{ $mitra->uuid }}"
                                @selected((string) ($filters['mitra_uuid'] ?? '') === (string) $mitra->uuid)>
                                {{ $mitra->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Filter Cabang --}}
                <div>
                    <label class="form-label" for="report-cabang">
                        {{ __('common.branch') }}
                    </label>
                    <select id="report-cabang"
                            name="cabang_id"
                            class="form-control">
                        <option value="">{{ __('common.all_branches') }}</option>
                        @foreach($filterCabangs as $cabang)
                            <option value="{{ $cabang->id }}"
                                @selected((string) ($filters['cabang_id'] ?? '') === (string) $cabang->id)>
                                {{ $cabang->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Filter Event --}}
                <div>
                    <label class="form-label" for="report-event">
                        {{ __('events.title') }}
                    </label>
                    <select id="report-event"
                            name="events_id"
                            class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($filterEvents as $event)
                            <option value="{{ $event->id }}"
                                @selected((string) ($filters['events_id'] ?? '') === (string) $event->id)>
                                {{ $event->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Filter Staff --}}
                <div>
                    <label class="form-label" for="report-staff">
                        {{ __('common.staff') }}
                    </label>
                    <select id="report-staff"
                            name="staff_user_id"
                            class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($filterStaff as $staff)
                            <option value="{{ $staff->id }}"
                                @selected((string) ($filters['staff_user_id'] ?? '') === (string) $staff->id)>
                                {{ $staff->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tanggal Mulai --}}
                <div>
                    <label class="form-label" for="report-start-date">
                        {{ __('appointments.date_from') }}
                    </label>

                    <div class="appointment-date-picker">
                        <input id="report-start-date"
                               type="date"
                               name="start_date"
                               lang="{{ app()->getLocale() }}"
                               value="{{ $startDate }}"
                               class="form-control appointment-date-input">

                        <button type="button"
                                class="appointment-date-trigger"
                                data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                {{-- Tanggal Selesai --}}
                <div>
                    <label class="form-label" for="report-end-date">
                        {{ __('appointments.date_to') }}
                    </label>

                    <div class="appointment-date-picker">
                        <input id="report-end-date"
                               type="date"
                               name="end_date"
                               lang="{{ app()->getLocale() }}"
                               value="{{ $endDate }}"
                               class="form-control appointment-date-input">

                        <button type="button"
                                class="appointment-date-trigger"
                                data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                {{-- Tombol Filter --}}
                <div class="lg:col-span-4 flex flex-wrap items-center gap-2">

                    <button type="submit" class="btn btn-primary btn-sm">
                        <i data-lucide="filter" aria-hidden="true"></i>
                        {{ __('common.filter') }}
                    </button>

                    <a href="{{ route('admin.appointments.report') }}"
                       class="btn btn-secondary btn-sm">
                        <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                        {{ __('common.reset') }}
                    </a>

                    <button type="button"
                            class="btn btn-secondary btn-sm"
                            onclick="window.print()">
                        <i data-lucide="printer" aria-hidden="true"></i>
                        {{ __('appointments.print_report') }}
                    </button>

                    <span class="ml-auto text-xs text-slate-500">
                        {{ __('appointments.period') }}:
                        {{ $rangeStart->format('d/m/Y') }}
                        &ndash;
                        {{ $rangeEnd->format('d/m/Y') }}
                    </span>
                </div>
            </form>
        </div>
    </div>


    {{-- =========================================================
         WRAPPER LAPORAN
    ========================================================== --}}
    <div class="appointment-report-wrapper">

        {{-- =====================================================
             HALAMAN 1
             RESUME PETUGAS DAN JENIS LAYANAN
        ====================================================== --}}
        <article class="appointment-report-sheet appointment-report-page">

            {{-- HEADER MITRA --}}
            <header class="appointment-report-header">

                <div class="appointment-report-logo">
                    @if($selectedMitra?->logo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($selectedMitra->logo) }}"
                             alt="{{ $selectedMitra->name }}">
                    @else
                        <span>
                            {{ $selectedMitra?->name ?? __('common.mitra') }}
                        </span>
                    @endif
                </div>

                <div class="appointment-report-mitra">
                    <strong>
                        {{ $selectedMitra?->name ?? __('common.mitra') }}
                    </strong>

                    @if($selectedMitra?->address)
                        <span>{{ $selectedMitra->address }}</span>
                    @endif

                    <span>
                        {{ $selectedMitra?->phone ?? '' }}

                        @if($selectedMitra?->phone && $selectedMitra?->email)
                            &middot;
                        @endif

                        {{ $selectedMitra?->email ?? '' }}
                    </span>
                </div>

            </header>


            {{-- =================================================
                 RESUME BERDASARKAN PETUGAS
            ================================================== --}}
            <div class="appointment-report-heading">
                <h1>{{ __('appointments.resume_title') }}</h1>

                <p>{{ __('appointments.resume_by_staff') }}</p>

                <p>
                    {{ __('appointments.period') }}:
                    {{ $rangeStart->format('d/m/Y') }}
                    &ndash;
                    {{ $rangeEnd->format('d/m/Y') }}
                </p>
            </div>

            <div class="appointment-report-table-wrap">
                <table class="appointment-report-table">

                    <thead>
                        <tr>
                            <th rowspan="2">
                                {{ __('appointments.number_short') }}
                            </th>

                            <th rowspan="2" width="10%">
                                {{ __('common.branch') }}
                            </th>

                            <th rowspan="2" width="20%">
                                {{ __('appointments.staff_doctor') }}
                            </th>

                            <th colspan="{{ $statusCount }}">
                                {{ __('common.status') }}
                            </th>
                        </tr>

                        <tr>
                            @forelse($statuses as $status)
                                <th>{{ $status->name }}</th>
                            @empty
                                <th>&ndash;</th>
                            @endforelse
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($staffResume as $branchGroup)

                            @php
                                $branchName = $branchGroup['branch']?->name
                                    ?? __('appointments.no_branch');
                            @endphp

                            @foreach($branchGroup['rows'] as $rowIndex => $row)
                                <tr>

                                    @if($rowIndex === 0)
                                        <td class="appointment-report-number"
                                            rowspan="{{ $branchGroup['rows']->count() }}">
                                            {{ $loop->parent->iteration }}
                                        </td>

                                        <td rowspan="{{ $branchGroup['rows']->count() }}">
                                            {{ $branchName }}
                                        </td>
                                    @endif

                                    <td>{{ $row['label'] }}</td>

                                    @forelse($statuses as $status)
                                        <td class="appointment-report-status">
                                            {{ $row['counts'][$status->id] ?? 0 }}
                                        </td>
                                    @empty
                                        <td>0</td>
                                    @endforelse

                                </tr>
                            @endforeach

                        @empty
                            <tr>
                                <td colspan="{{ 3 + $statusCount }}"
                                    class="appointment-report-empty">
                                    {{ __('appointments.report_empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>


            {{-- =================================================
                 RESUME BERDASARKAN JENIS LAYANAN
            ================================================== --}}
            <div class="appointment-report-heading">
                <h1>{{ __('appointments.resume_title') }}</h1>

                <p>{{ __('appointments.resume_by_service') }}</p>

                <p>
                    {{ __('appointments.period') }}:
                    {{ $rangeStart->format('d/m/Y') }}
                    &ndash;
                    {{ $rangeEnd->format('d/m/Y') }}
                </p>
            </div>

            <div class="appointment-report-table-wrap">
                <table class="appointment-report-table">

                    <thead>
                        <tr>
                            <th rowspan="2">
                                {{ __('appointments.number_short') }}
                            </th>

                            <th rowspan="2" width="10%">
                                {{ __('common.branch') }}
                            </th>

                            <th rowspan="2" width="20%">
                                {{ __('appointments.service_type_col') }}
                            </th>

                            <th colspan="{{ $statusCount }}">
                                {{ __('common.status') }}
                            </th>
                        </tr>

                        <tr>
                            @forelse($statuses as $status)
                                <th>{{ $status->name }}</th>
                            @empty
                                <th>&ndash;</th>
                            @endforelse
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($serviceResume as $branchGroup)

                            @php
                                $branchName = $branchGroup['branch']?->name
                                    ?? __('appointments.no_branch');
                            @endphp

                            @foreach($branchGroup['rows'] as $rowIndex => $row)
                                <tr>

                                    @if($rowIndex === 0)
                                        <td class="appointment-report-number"
                                            rowspan="{{ $branchGroup['rows']->count() }}">
                                            {{ $loop->parent->iteration }}
                                        </td>

                                        <td rowspan="{{ $branchGroup['rows']->count() }}">
                                            {{ $branchName }}
                                        </td>
                                    @endif

                                    <td>{{ $row['label'] }}</td>

                                    @forelse($statuses as $status)
                                        <td class="appointment-report-status">
                                            {{ $row['counts'][$status->id] ?? 0 }}
                                        </td>
                                    @empty
                                        <td>0</td>
                                    @endforelse

                                </tr>
                            @endforeach

                        @empty
                            <tr>
                                <td colspan="{{ 3 + $statusCount }}"
                                    class="appointment-report-empty">
                                    {{ __('appointments.report_empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </article>


        {{-- =====================================================
             HALAMAN 2 DST
             LAPORAN BERDASARKAN TANGGAL
        ====================================================== --}}
        <article class="appointment-report-sheet appointment-report-page appointment-report-page-break">

            {{-- JUDUL LAPORAN --}}
            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>

                <p>{{ __('appointments.report_by_date') }}</p>

                <p>
                    {{ __('appointments.period') }}:
                    {{ $rangeStart->format('d/m/Y') }}
                    &ndash;
                    {{ $rangeEnd->format('d/m/Y') }}
                </p>
            </div>


            {{-- LOOP CABANG --}}
            @forelse($sections as $section)

                @php
                    $branchName = $section['branch']?->name
                        ?? __('appointments.no_branch');

                    $appointmentNumber = 0;
                @endphp

                <section class="appointment-report-branch">

                    {{-- NAMA CABANG --}}
                    <div class="appointment-report-branch-title">
                        <span>{{ __('appointments.branch_name') }}</span>
                        <strong>: {{ $branchName }}</strong>
                    </div>


                    {{-- TABEL APPOINTMENT --}}
                    <div class="appointment-report-table-wrap">
                        <table class="appointment-report-table">

                            <thead>
                                <tr>
                                    <th rowspan="2">
                                        {{ __('appointments.number_short') }}
                                    </th>

                                    <th rowspan="2">
                                        {{ __('common.patient') }}
                                    </th>

                                    <th rowspan="2">
                                        {{ __('appointments.staff_doctor') }}
                                    </th>

                                    <th colspan="{{ $statusCount }}">
                                        {{ __('common.status') }}
                                    </th>

                                    <th rowspan="2">
                                        {{ __('appointments.remark') }}
                                    </th>
                                </tr>

                                <tr>
                                    @forelse($statuses as $status)
                                        <th>{{ $status->name }}</th>
                                    @empty
                                        <th>&ndash;</th>
                                    @endforelse
                                </tr>
                            </thead>


                            <tbody>

                                {{-- LOOP EVENT --}}
                                @foreach($section['events'] as $eventAppointments)

                                    <tr class="appointment-report-event">
                                        <td colspan="{{ 4 + $statusCount }}">
                                            {{ $eventAppointments->first()->event?->name
                                                ?? __('appointments.no_event') }}
                                        </td>
                                    </tr>


                                    {{-- LOOP APPOINTMENT --}}
                                    @foreach($eventAppointments as $appointment)

                                        @php
                                            $appointmentNumber++;
                                        @endphp

                                        <tr>

                                            <td class="appointment-report-number">
                                                {{ $appointmentNumber }}
                                            </td>

                                            <td>
                                                {{ $appointment->patient?->name ?? '—' }}
                                            </td>

                                            <td>
                                                {{ $appointment->staffUser?->name ?? '—' }}
                                            </td>


                                            {{-- STATUS --}}
                                            @forelse($statuses as $status)

                                                <td class="appointment-report-status">

                                                    @if((string) $appointment->status_id === (string) $status->id)
                                                        <span aria-label="{{ $status->name }}">
                                                            &#10003;
                                                        </span>
                                                    @endif

                                                </td>

                                            @empty

                                                <td class="appointment-report-status">
                                                    &ndash;
                                                </td>

                                            @endforelse


                                            {{-- CATATAN --}}
                                            <td class="appointment-report-note">
                                                {{ $appointment->latestStatusHistory?->note ?: '—' }}
                                            </td>

                                        </tr>

                                    @endforeach

                                @endforeach


                                {{-- SUBTOTAL CABANG --}}
                                <tr class="appointment-report-subtotal">

                                    <td colspan="2">
                                        {{ __('appointments.branch_subtotal', [
                                            'branch' => $branchName
                                        ]) }}
                                    </td>

                                    <td></td>

                                    @forelse($statuses as $status)

                                        <td>
                                            {{ $section['appointments']
                                                ->where('status_id', $status->id)
                                                ->count() }}
                                        </td>

                                    @empty

                                        <td>0</td>

                                    @endforelse

                                    <td></td>

                                </tr>

                            </tbody>

                        </table>
                    </div>

                </section>

            @empty

                <div class="appointment-report-empty">
                    {{ __('appointments.report_empty') }}
                </div>

            @endforelse


            {{-- =================================================
                 FOOTER PETUGAS PEMBUAT LAPORAN
            ================================================== --}}
            <footer class="appointment-report-staff">
                <span>{{ __('appointments.report_staff') }}</span>

                <strong>
                    {{ $reportingUser ? '(' . $reportingUser . ')' : '—' }}
                </strong>
            </footer>

        </article>

    </div>
@endsection
