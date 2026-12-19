@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $sexLabels = ['male' => __('consultation.sex_male'), 'female' => __('consultation.sex_female')];
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
        $patientName = optional($patient)->name ?? '-';
        $existing = $existing ?? null;
        $staffDefault = old('staff_user_id', optional($existing)->staff_user_id ?? $appointment->staff_user_id);
        $typeDefault = old('type', optional($existing)->type ?? $appointment->service_type_id);
        $branchDefault = old('branch_id', optional($existing)->branch_id ?? $defaultBranch);
        $eventDefault = old('events_id', optional($existing)->events_id ?? $appointment->events_id);
        $statusDefault = old('status', optional($existing)->status ?? ($defaultStatusId ?? 1));
        $channelDefault = old('channel_id', optional($existing)->channel_id);
        $reasonDefault = old('reason', optional($existing)->reason);
        $summaryDefault = old('summary', optional($existing)->summary);
        $startedValue = old('started_at', optional($existing)->started_at?->format('Y-m-d\TH:i') ?? $startedAt->format('Y-m-d\TH:i'));
    @endphp

    <form method="POST" action="{{ route($routeName . '.store') }}" class="space-y-4 max-w-4xl">
        @csrf
        <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
        @if(!empty($redirectTo ?? null))
            <input type="hidden" name="_redirect" value="{{ $redirectTo }}">
        @endif

        {{-- ==================== Data Pendaftar & Informasi Janji Temu ====================
             Ditampilkan tanpa kolom input, dengan format tabel identik halaman
             cetak assessment (Data Pasien / Detail Asesmen). --}}
        <div class="assessment-print-info">
            <table>
                <tbody>
                    <tr>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('consultation.registrant') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.name') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $patientName }}</td>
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
                                        <td>{{ $fmt(optional($patient)->date_of_birth ?: optional($patient)->birth_date) }}</td>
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
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('consultation.appointment_info') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('consultation.schedule') }}</th>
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
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- ==================== Detail Konsultasi ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('consultation.detail') }}</div>
            <div class="card-body space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="form-label" for="consultation-branch">{{ __('common.branch') }} <span class="text-red-500">*</span></label>
                        <select id="consultation-branch" name="branch_id" class="form-control" required>
                            @foreach($cabangs as $c)
                                <option value="{{ $c->id }}" @selected((string) $branchDefault === (string) $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('branch_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="consultation-event">{{ __('consultation.location_event') }}</label>
                        <select id="consultation-event" name="events_id" class="form-control">
                            <option value="">-</option>
                            @foreach($events as $event)
                                <option value="{{ $event->id }}" data-branch="{{ $event->cabang_id }}"
                                    @selected((string) $eventDefault === (string) $event->id)>
                                    {{ $event->name }}{{ $event->location ? ' — ' . $event->location : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-slate-400 text-xs mt-1">{{ __('consultation.location_event_hint') }}</p>
                        @error('events_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="consultation-staff">{{ __('consultation.staff_operator') }}</label>
                        <select id="consultation-staff" name="staff_user_id" class="form-control">
                            <option value="">{{ __('consultation.staff_default') }}</option>
                            @foreach($staffs as $staff)
                                <option value="{{ $staff->id }}" @selected((string) $staffDefault === (string) $staff->id)>{{ $staff->name }}</option>
                            @endforeach
                        </select>
                        @error('staff_user_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="consultation-type">{{ __('appointments.service_type') }}</label>
                        <select id="consultation-type" name="type" class="form-control">
                            <option value="">{{ __('common.select') }}</option>
                            @foreach($serviceTypes as $service)
                                <option value="{{ $service->id }}" @selected((string) $typeDefault === (string) $service->id)>{{ $service->name }}</option>
                            @endforeach
                        </select>
                        @error('type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="consultation-channel">{{ __('consultation.channel') }} <span class="text-red-500">*</span></label>
                        <select id="consultation-channel" name="channel_id" class="form-control" required>
                            <option value="">-</option>
                            @foreach($channels as $channel)
                                <option value="{{ $channel->id }}" @selected((string) $channelDefault === (string) $channel->id)>{{ $channel->name }}</option>
                            @endforeach
                        </select>
                        @error('channel_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="consultation-status">{{ __('consultation.status') }} <span class="text-red-500">*</span></label>
                        <select id="consultation-status" name="status" class="form-control" required>
                            @foreach($statuses as $status)
                                <option value="{{ $status->id }}" @selected((string) $statusDefault === (string) $status->id)>{{ $status->name }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="form-label" for="consultation-started-at">{{ __('consultation.started_at') }}</label>
                    <input id="consultation-started-at" type="datetime-local" name="started_at" class="form-control" value="{{ $startedValue }}">
                    <p class="text-slate-400 text-xs mt-1">{{ __('consultation.started_at_hint') }}</p>
                    @error('started_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="consultation-reason">{{ __('consultation.reason') }}</label>
                    <textarea id="consultation-reason" name="reason" rows="3" class="form-control">{{ $reasonDefault }}</textarea>
                    @error('reason') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label" for="consultation-summary">{{ __('consultation.summary') }}</label>
                    <textarea id="consultation-summary" name="summary" rows="4" class="form-control">{{ $summaryDefault }}</textarea>
                    <p class="text-slate-400 text-xs mt-1">{{ __('consultation.ended_at_hint') }}</p>
                    @error('summary') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('consultation.save') }}</button>
            <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
        </div>
    </form>

    {{-- ==================== Riwayat Konsultasi ==================== --}}
    <div class="card mt-4 max-w-4xl">
        <div class="card-header">{{ __('consultation.history_title') }}</div>
        <div class="card-body !p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-slate-500 border-b border-slate-100">
                            <th class="px-4 py-2">{{ __('consultation.history_date') }}</th>
                            <th class="px-4 py-2">{{ __('consultation.history_status') }}</th>
                            <th class="px-4 py-2">{{ __('consultation.history_change') }}</th>
                            <th class="px-4 py-2">{{ __('consultation.history_note') }}</th>
                            <th class="px-4 py-2">{{ __('consultation.history_result') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($histories as $history)
                            <tr class="border-b border-slate-50 align-top">
                                <td class="px-4 py-2 whitespace-nowrap">{{ optional($history->changed_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                <td class="px-4 py-2">{{ optional(optional($history->consultation)->consultationStatus)->name ?: '-' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $history->from_status ?: '-' }} &rarr; {{ $history->to_status ?: '-' }}</td>
                                <td class="px-4 py-2">{{ $history->note ?: '-' }}</td>
                                <td class="px-4 py-2">{{ optional($history->consultation)->summary ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-slate-400">{{ __('consultation.history_empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
