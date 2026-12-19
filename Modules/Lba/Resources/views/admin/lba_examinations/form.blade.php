@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $sexLabels = ['male' => __('lba.sex_male'), 'female' => __('lba.sex_female')];
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
        $patientName = optional($patient)->name ?? '-';
        $branchDefault = old('branch_id', $examination->branch_id ?? $defaultBranch);
        $operatorDefault = old('operator_user_id', $defaultOperator);
        $modeDefault = old('mode', $examination->mode ?? 'manual');
        $statusDefault = old('status', $examination->status ?? \Modules\Lba\Models\LbaExamination::STATUS_IN_PROGRESS_ID);
        $capturedValue = old('captured_at', $startedAt ? \Illuminate\Support\Carbon::parse($startedAt)->format('Y-m-d\TH:i') : '');
        // Peta id status pemeriksaan -> nama, untuk menampilkan riwayat (disimpan sebagai id).
        $statusNames = collect($statuses ?? [])->pluck('name', 'id');
    @endphp

    <div class="space-y-4 max-w-4xl">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-slate-700">{{ $title }}</h1>
            <div class="flex items-center gap-2">
                @if($patient)
                    <a href="{{ route('admin.sina.chat', ['patient_id' => $patient->id]) }}" class="btn btn-secondary btn-sm">
                        <i data-lucide="message-circle"></i> {{ __('lba.chat_sina') }}
                    </a>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route($routeName . '.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
            @if(!empty($redirectTo ?? null))
                <input type="hidden" name="_redirect" value="{{ $redirectTo }}">
            @endif

            {{-- ==================== Data Pendaftar ==================== --}}
            <div class="card">
                <div class="card-header">{{ __('lba.registrant') }}</div>
                <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="form-label">{{ __('common.name') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ $patientName }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.patient_number') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->patient_number ?: '-' }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.sex') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">
                            {{ $sexLabels[optional($patient)->sex] ?? (optional($patient)->sex ?: '-') }}
                        </div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.birthday') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">
                            {{ $fmt(optional($patient)->date_of_birth ?: optional($patient)->birth_date) }}
                        </div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.phone') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->phone ?: '-' }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.email') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->email ?: '-' }}</div>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="form-label">{{ __('common.address') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->address ?: '-' }}</div>
                    </div>
                </div>
            </div>

            {{-- ==================== Informasi Janji Temu ==================== --}}
            <div class="card">
                <div class="card-header">{{ __('lba.appointment_info') }}</div>
                <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="form-label">{{ __('lba.schedule') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ $fmt($appointment->starts_at, 'd/m/Y H:i') }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.branch') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($appointment->branch)->name ?: '-' }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('lba.service_type') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($appointment->serviceType)->name ?: '-' }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.staff') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($appointment->staffUser)->name ?: '-' }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('events.title') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($appointment->event)->name ?: '-' }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.status') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ optional($appointment->status)->name ?: '-' }}</div>
                        <label class="form-label mt-2">{{ __('appointments.no_urut') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ $appointment->no_urut ?: '-' }}</div>
                    </div>
                </div>
            </div>

            {{-- ==================== Detail Pemeriksaan ==================== --}}
            <div class="card">
                <div class="card-header">{{ __('lba.detail') }}</div>
                <div class="card-body space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">{{ __('lba.no_urut') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600">{{ $examination->no_urut ?: '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label" for="lba-branch">{{ __('common.branch') }} <span class="text-red-500">*</span></label>
                            <select id="lba-branch" name="branch_id" class="form-control" required>
                                @foreach($cabangs as $c)
                                    <option value="{{ $c->id }}" @selected((string) $branchDefault === (string) $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                            @error('branch_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="lba-operator">{{ __('lba.operator_staff') }}</label>
                            <select id="lba-operator" name="operator_user_id" class="form-control">
                                <option value="">{{ __('lba.operator_default') }}</option>
                                @foreach($operators as $operator)
                                    <option value="{{ $operator->id }}" @selected((string) $operatorDefault === (string) $operator->id)>{{ $operator->name }}</option>
                                @endforeach
                            </select>
                            @error('operator_user_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="lba-mode">{{ __('lba.mode') }}</label>
                            <select id="lba-mode" name="mode" class="form-control">
                                @foreach($modes as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}" @selected((string) $modeDefault === (string) $modeKey)>{{ $modeLabel }}</option>
                                @endforeach
                            </select>
                            @error('mode') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="lba-status">{{ __('lba.status') }} <span class="text-red-500">*</span></label>
                            <select id="lba-status" name="status" class="form-control" required>
                                @foreach($statuses as $status)
                                    <option value="{{ $status->id }}" @selected((string) $statusDefault === (string) $status->id)>{{ $status->name }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="lba-captured-at">{{ __('lba.captured_at') }}</label>
                            <input id="lba-captured-at" type="datetime-local" name="captured_at" class="form-control" value="{{ $capturedValue }}">
                            @error('captured_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="lba-instrument">{{ __('lba.instrument') }}</label>
                            <input id="lba-instrument" type="text" name="instrument" class="form-control" value="{{ old('instrument', $examination->instrument) }}">
                            @error('instrument') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="lba-magnification">{{ __('lba.magnification') }}</label>
                            <input id="lba-magnification" type="text" name="magnification" class="form-control" value="{{ old('magnification', $examination->magnification) }}">
                            @error('magnification') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="lba-notes">{{ __('lba.notes') }}</label>
                        <textarea id="lba-notes" name="notes" rows="4" class="form-control">{{ old('notes', $examination->notes) }}</textarea>
                        @error('notes') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('lba.save') }}</button>
                @if($patient)
                    <a href="{{ route('admin.sina.chat', ['patient_id' => $patient->id]) }}" class="btn btn-secondary">
                        <i data-lucide="message-circle"></i> {{ __('lba.chat_sina') }}
                    </a>
                @endif
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
            </div>
        </form>

        {{-- ==================== Riwayat Pemeriksaan ==================== --}}
        <div class="card max-w-4xl">
            <div class="card-header">{{ __('lba.history_title') }}</div>
            <div class="card-body !p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-500 border-b border-slate-100">
                                <th class="px-4 py-2">{{ __('lba.history_date') }}</th>
                                <th class="px-4 py-2">{{ __('lba.history_change') }}</th>
                                <th class="px-4 py-2">{{ __('lba.history_note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($events as $event)
                                <tr class="border-b border-slate-50 align-top">
                                    <td class="px-4 py-2 whitespace-nowrap">{{ optional($event->occurred_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $statusNames[$event->from_status] ?? ($event->from_status ?: '-') }} &rarr; {{ $statusNames[$event->to_status] ?? ($event->to_status ?: '-') }}</td>
                                    <td class="px-4 py-2">{{ $event->note ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-slate-400">{{ __('lba.history_empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
