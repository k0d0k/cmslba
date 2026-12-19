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

    <form method="POST" action="{{ route($routeName . '.store') }}" class="space-y-4 w-full">
        @csrf
        <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
        @if(!empty($redirectTo ?? null))
            <input type="hidden" name="_redirect" value="{{ $redirectTo }}">
        @endif

        {{-- ==================== Data Pendaftar & Informasi Janji Temu ====================
             Ditampilkan dalam format tabel identik halaman admin/consultations/start. --}}
        <div class="assessment-print-info">
            <table>
                <tbody>
                    <tr>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('lba.registrant') }}</th></tr>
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
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('lba.appointment_info') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('lba.schedule') }}</th>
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
    <div class="card mt-4">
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
@endsection
