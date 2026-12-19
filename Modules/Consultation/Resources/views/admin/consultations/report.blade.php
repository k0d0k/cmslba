@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $statusCount = max(1, $statuses->count());
        $reportingUser = $reportingUserName ?? '';
    @endphp

    {{-- Form filter (tidak ikut cetak) --}}
    <div class="card mb-4 appointment-report-no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.consultations.report') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="form-label" for="report-mitra">{{ __('common.mitra') }}</label>
                    <select id="report-mitra" name="mitra_uuid" class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($filterMitras as $mitra)
                            <option value="{{ $mitra->uuid }}" @selected((string) ($filters['mitra_uuid'] ?? '') === (string) $mitra->uuid)>
                                {{ $mitra->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="report-cabang">{{ __('common.branch') }}</label>
                    <select id="report-cabang" name="cabang_id" class="form-control">
                        <option value="">{{ __('common.all_branches') }}</option>
                        @foreach($filterCabangs as $cabang)
                            <option value="{{ $cabang->id }}" @selected((string) ($filters['cabang_id'] ?? '') === (string) $cabang->id)>
                                {{ $cabang->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="report-channel">{{ __('consultation.channel') }}</label>
                    <select id="report-channel" name="channel_id" class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($filterChannels as $channel)
                            <option value="{{ $channel->id }}" @selected((string) ($filters['channel_id'] ?? '') === (string) $channel->id)>
                                {{ $channel->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="report-staff">{{ __('common.staff') }}</label>
                    <select id="report-staff" name="staff_user_id" class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($filterStaff as $staff)
                            <option value="{{ $staff->id }}" @selected((string) ($filters['staff_user_id'] ?? '') === (string) $staff->id)>
                                {{ $staff->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="report-start-date">{{ __('appointments.date_from') }}</label>
                    <div class="appointment-date-picker">
                        <input id="report-start-date" type="date" name="start_date" lang="{{ app()->getLocale() }}"
                               value="{{ $filters['start_date'] }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="report-end-date">{{ __('appointments.date_to') }}</label>
                    <div class="appointment-date-picker">
                        <input id="report-end-date" type="date" name="end_date" lang="{{ app()->getLocale() }}"
                               value="{{ $filters['end_date'] }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="lg:col-span-4 flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i data-lucide="filter" aria-hidden="true"></i> {{ __('common.filter') }}
                    </button>
                    <a href="{{ route('admin.consultations.report') }}" class="btn btn-secondary btn-sm">
                        <i data-lucide="rotate-ccw" aria-hidden="true"></i> {{ __('common.reset') }}
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                        <i data-lucide="printer" aria-hidden="true"></i> {{ __('consultation.print_report') }}
                    </button>
                    <span class="ml-auto text-xs text-slate-500">
                        {{ __('consultation.period') }}:
                        {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}
                    </span>
                </div>
            </form>
        </div>
    </div>

    {{-- ============= HALAMAN 1: RESUME PETUGAS + KANAL KONSULTASI ============= --}}
    <article class="appointment-report-sheet appointment-report-page">
        <div class="appointment-report-heading">
            <h1>{{ __('consultation.resume_title') }}</h1>
            <p>{{ __('consultation.resume_by_staff') }}</p>
            <p>{{ __('consultation.period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
        </div>

        <div class="appointment-report-table-wrap">
            <table class="appointment-report-table">
                <thead>
                    <tr>
                        <th rowspan="2">{{ __('consultation.number_short') }}</th>
                        <th rowspan="2" width="10%">{{ __('common.branch') }}</th>
                        <th rowspan="2" width="20%">{{ __('consultation.staff_col') }}</th>
                        <th colspan="{{ $statusCount }}">{{ __('common.status') }}</th>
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
                        @php $branchName = $branchGroup['branch']?->name ?? __('consultation.no_branch'); @endphp
                        @foreach($branchGroup['rows'] as $rowIndex => $row)
                            <tr>
                                @if($rowIndex === 0)
                                    <td class="appointment-report-number" rowspan="{{ $branchGroup['rows']->count() }}">{{ $loop->parent->iteration }}</td>
                                    <td rowspan="{{ $branchGroup['rows']->count() }}">{{ $branchName }}</td>
                                @endif
                                <td>{{ $row['label'] }}</td>
                                @forelse($statuses as $status)
                                    <td class="appointment-report-status">{{ $row['counts'][$status->id] ?? 0 }}</td>
                                @empty
                                    <td>0</td>
                                @endforelse
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="{{ 3 + $statusCount }}" class="appointment-report-empty">{{ __('consultation.report_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="appointment-report-heading">
            <h1>{{ __('consultation.resume_title') }}</h1>
            <p>{{ __('consultation.resume_by_channel') }}</p>
            <p>{{ __('consultation.period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
        </div>

        <div class="appointment-report-table-wrap">
            <table class="appointment-report-table">
                <thead>
                    <tr>
                        <th rowspan="2">{{ __('consultation.number_short') }}</th>
                        <th rowspan="2" width="10%">{{ __('common.branch') }}</th>
                        <th rowspan="2" width="20%">{{ __('consultation.channel_col') }}</th>
                        <th colspan="{{ $statusCount }}">{{ __('common.status') }}</th>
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
                    @forelse($channelResume as $branchGroup)
                        @php $branchName = $branchGroup['branch']?->name ?? __('consultation.no_branch'); @endphp
                        @foreach($branchGroup['rows'] as $rowIndex => $row)
                            <tr>
                                @if($rowIndex === 0)
                                    <td class="appointment-report-number" rowspan="{{ $branchGroup['rows']->count() }}">{{ $loop->parent->iteration }}</td>
                                    <td rowspan="{{ $branchGroup['rows']->count() }}">{{ $branchName }}</td>
                                @endif
                                <td>{{ $row['label'] }}</td>
                                @forelse($statuses as $status)
                                    <td class="appointment-report-status">{{ $row['counts'][$status->id] ?? 0 }}</td>
                                @empty
                                    <td>0</td>
                                @endforelse
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="{{ 3 + $statusCount }}" class="appointment-report-empty">{{ __('consultation.report_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

      
    </article>

    {{-- ============= HALAMAN 2 DST: LAPORAN BERDASARKAN TANGGAL ============= --}}
    <article class="appointment-report-sheet appointment-report-page appointment-report-page-break">
        <header class="appointment-report-header">
            <div class="appointment-report-logo">
                @if($selectedMitra?->logo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($selectedMitra->logo) }}"
                         alt="{{ $selectedMitra->name }}">
                @else
                    <span>{{ $selectedMitra?->name ?? __('common.mitra') }}</span>
                @endif
            </div>
            <div class="appointment-report-mitra">
                <strong>{{ $selectedMitra?->name ?? __('common.mitra') }}</strong>
                @if($selectedMitra?->address)
                    <span>{{ $selectedMitra->address }}</span>
                @endif
                <span>
                    {{ $selectedMitra?->phone ?? '' }}
                    @if($selectedMitra?->phone && $selectedMitra?->email) &middot; @endif
                    {{ $selectedMitra?->email ?? '' }}
                </span>
            </div>
        </header>

        <div class="appointment-report-heading">
            <h1>{{ $title }}</h1>
            <p>{{ __('consultation.report_by_date') }}</p>
            <p>{{ __('consultation.period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
        </div>

        @forelse($sections as $section)
            @php
                $branchName = $section['branch']?->name ?? __('consultation.no_branch');
            @endphp
            <section class="appointment-report-branch">
                <div class="appointment-report-branch-title">
                    <span>{{ __('consultation.branch_name') }}</span>
                    <strong>: {{ $branchName }}</strong>
                </div>

                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th rowspan="2">{{ __('consultation.number_short') }}</th>
                                <th rowspan="2" width="15%">{{ __('common.patient') }}</th>
                                <th rowspan="2" width="15%">{{ __('consultation.staff_col') }}</th>
                                <th colspan="{{ $statusCount }}">{{ __('common.status') }}</th>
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
                            @foreach($section['channels'] as $channelConsultations)
                                <tr class="appointment-report-event">
                                    <td colspan="{{ 3 + $statusCount }}">
                                        {{ $channelConsultations->first()->consultationChannel?->name ?? __('consultation.no_channel') }}
                                    </td>
                                </tr>
                                @foreach($channelConsultations as $consultation)
                                    <tr>
                                        <td class="appointment-report-number">{{ $loop->iteration }}</td>
                                        <td>{{ $consultation->patient?->name ?? '—' }}</td>
                                        <td>{{ $consultation->staffUser?->name ?? '—' }}</td>
                                        @forelse($statuses as $status)
                                            <td class="appointment-report-status">
                                                @if((string) $consultation->status === (string) $status->id)
                                                    <span aria-label="{{ $status->name }}">&#10003;</span>
                                                @endif
                                            </td>
                                        @empty
                                            <td class="appointment-report-status">&ndash;</td>
                                        @endforelse
                                    </tr>
                                @endforeach
                            @endforeach
                            <tr class="appointment-report-subtotal">
                                <td colspan="2">{{ __('consultation.branch_subtotal', ['branch' => $branchName]) }}</td>
                                <td></td>
                                @forelse($statuses as $status)
                                    <td>{{ $section['consultations']->where('status', $status->id)->count() }}</td>
                                @empty
                                    <td>0</td>
                                @endforelse
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="appointment-report-empty">{{ __('consultation.report_empty') }}</div>
        @endforelse
          <footer class="appointment-report-staff">
            <span>{{ __('consultation.report_staff') }}</span>
            <strong>{{ $reportingUser ? '(' . $reportingUser . ')' : '—' }}</strong>
        </footer>
    </article>
@endsection
