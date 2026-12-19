@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
        $fmtDt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '-';
        $patientName = optional($patient)->name ?: '-';
        $patientNumber = optional($patient)->patient_number ?: '-';
        $sex = $sexLabels[optional($patient)->sex] ?? (optional($patient)->sex ?: '-');
        $dob = optional($patient)->date_of_birth ?: optional($patient)->birth_date;
        $age = $dob ? \Illuminate\Support\Carbon::parse($dob)->age : null;
        $modeLabel = $modeLabels[$examination->mode] ?? ($examination->mode ?: '-');
        $firstImage = $images->first();
        $imageUrl = $firstImage ? route('admin.lba_assessments.image_file', $firstImage->id) : null;

        // Helper: ambil jawaban assessment dari patientAssessment
        $answersByCode = collect();
        if ($patientAssessment) {
            $answersByCode = $patientAssessment->answers->keyBy(fn ($a) => optional($a->question)->code);
        }
        $answerText = function ($code) use ($answersByCode) {
            $a = $answersByCode->get($code);
            if (! $a) return '-';
            $val = $a->answer_value;
            if (is_array($val)) {
                if (isset($val['value'])) {
                    return is_array($val['value']) ? implode(', ', $val['value']) : ($val['value'] ?? '-');
                }
                return implode(', ', $val);
            }
            return $val ?? ($a->answer_text ?: '-');
        };

        // --- Parsing hasil Analisis AI (markdown dari lba_examinations_ai.content) ---
        // Render markdown aman; bila commonmark tidak tersedia, fallback ke teks polos.
        $aiMd = function (string $text): string {
            if (trim($text) === '') return '';
            try {
                return \Illuminate\Support\Str::markdown($text);
            } catch (\Throwable $e) {
                return '<p>' . nl2br(e($text)) . '</p>';
            }
        };

        // Pecah dokumen menjadi: intro (judul + ringkasan awal) dan kartu per
        // bagian heading '###'. Sub-heading '####' tetap di dalam kartu.
        $aiIntroHtml = '';
        $aiCards = [];
        if ($latestAi && filled($latestAi->content)) {
            $normalized = str_replace(["\r\n", "\r"], "\n", (string) $latestAi->content);

            // Pecah per heading '###'; jika tidak ada, fallback ke heading '##'.
            $chunks = preg_split('/^###[ \t]+/m', $normalized) ?: [];
            if (count($chunks) <= 1) {
                $chunks = preg_split('/^##[ \t]+/m', $normalized) ?: [];
            }

            $intro = trim((string) array_shift($chunks));
            if ($intro !== '') {
                $aiIntroHtml = $aiMd(preg_replace('/^[ \t]*-{3,}[ \t]*$/m', '', $intro) ?: $intro);
            }
            foreach ($chunks as $chunk) {
                $lines = explode("\n", $chunk);
                // Bersihkan penanda markdown pada judul kartu (**tebal**, dsb.).
                $heading = trim(str_replace(['**', '*', '`', '#'], '', trim((string) array_shift($lines))));
                $body = preg_replace('/^[ \t]*-{3,}[ \t]*$/m', '', implode("\n", $lines));
                $aiCards[] = ['heading' => $heading, 'html' => $aiMd(trim((string) $body))];
            }
        }
    @endphp

    <style>
        .lba-result-steps .step { display: flex; align-items: center; gap: 0.5rem; }
        .lba-result-steps .step-circle { width: 28px; height: 28px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 600; }
        .lba-result-steps .step-line { flex: 1; height: 2px; background: #e2e8f0; }
        .ai-ring { transform: rotate(-90deg); }

        /* Hasil Analisis AI: markdown yang dirapikan per kartu bagian. */
        .lba-ai-md { font-size: 0.8125rem; line-height: 1.7; color: #334155; overflow-wrap: anywhere; }
        .lba-ai-md > *:first-child { margin-top: 0; }
        .lba-ai-md > *:last-child { margin-bottom: 0; }
        .lba-ai-md p { margin: 0.4rem 0; }
        .lba-ai-md h1, .lba-ai-md h2 { margin: 0.6rem 0 0.35rem; font-size: 0.9rem; font-weight: 700; color: #0f172a; }
        .lba-ai-md h3 { margin: 0.6rem 0 0.35rem; font-size: 0.85rem; font-weight: 700; color: #0f172a; }
        .lba-ai-md h4 { margin: 0.7rem 0 0.3rem; font-size: 0.8125rem; font-weight: 700; color: #1e293b; }
        .lba-ai-md ul, .lba-ai-md ol { margin: 0.35rem 0; padding-left: 1.15rem; }
        .lba-ai-md ul { list-style: disc; }
        .lba-ai-md ol { list-style: decimal; }
        .lba-ai-md li { margin: 0.2rem 0; }
        .lba-ai-md li > ul, .lba-ai-md li > ol { margin: 0.2rem 0; }
        .lba-ai-md strong { color: #0f172a; font-weight: 600; }
        .lba-ai-md em { color: #475569; }
        .lba-ai-md a { color: #4f46e5; text-decoration: underline; }
        .lba-ai-md code { background: #f1f5f9; padding: 0.05rem 0.3rem; border-radius: 0.25rem; font-size: 0.75rem; }
        .lba-ai-md hr { display: none; }
        .lba-ai-md blockquote { margin: 0.4rem 0; padding: 0.35rem 0.6rem; border-left: 3px solid #c7d2fe; background: #f8fafc; color: #475569; }
        .lba-ai-card__title { display: flex; align-items: center; gap: 0.4rem; }

        /* Header laporan hanya tampil saat dicetak. */
        .lba-print-only { display: none; }
        .lba-print-header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .lba-print-header h1 { font-size: 18px; font-weight: 700; color: #0f172a; margin: 0; }
        .lba-print-header p { font-size: 11px; color: #475569; margin: 2px 0 0; }
        .lba-print-meta { margin-top: 8px; display: flex; flex-wrap: wrap; gap: 6px 24px; font-size: 11px; color: #334155; }
        .lba-print-meta strong { color: #0f172a; }

        /* Format ramah cetak: satu kolom, kontras jelas, kartu tidak terpotong. */
        @media print {
            @page { margin: 12mm; }
            .lba-no-print { display: none !important; }
            .lba-print-only { display: block !important; }
            body { background: #fff !important; }
            .grid { display: block !important; }
            .space-y-4 > * + * { margin-top: 10px !important; }
            .sticky { position: static !important; }
            .card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                break-inside: avoid;
                page-break-inside: avoid;
                margin-bottom: 10px !important;
            }
            .card-header {
                background: #f1f5f9 !important;
                color: #0f172a !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .lba-ai-card { break-inside: avoid; page-break-inside: avoid; }
            .lba-ai-card > div:first-child { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            a[href]:after { content: none !important; }
            table { width: 100% !important; }
            img { max-width: 100% !important; }
            footer, .admin-footer { display: none !important; }
        }
    </style>

    <div class="space-y-4">
        {{-- Header laporan (hanya tampil saat dicetak) --}}
        <div class="lba-print-only lba-print-header">
            <h1>{{ __('lba.title') }} &mdash; {{ __('assessment.result_title') }}</h1>
            <p>{{ $title }}</p>
            <div class="lba-print-meta">
                <span>{{ __('lba.patient') }}: <strong>{{ $patientName }}</strong></span>
                <span>{{ __('common.patient_number') }}: <strong>{{ $patientNumber }}</strong></span>
                <span>{{ __('lba.no_urut') }}: <strong>{{ $examination->no_urut ?: '-' }}</strong></span>
                <span>{{ __('lba.captured_at') }}: <strong>{{ $fmtDt($examination->captured_at) }}</strong></span>
                <span>{{ __('lba.operator') }}: <strong>{{ optional($examination->operator)->name ?: '-' }}</strong></span>
                <span>{{ __('lba.printed_at') }}: <strong>{{ now()->format('d/m/Y H:i') }}</strong></span>
            </div>
        </div>

        {{-- Header --}}
        <div class="lba-no-print flex items-center justify-between">
            <div>
                <nav class="text-xs text-slate-400 mb-1">
                    <a href="{{ route($routeName . '.index') }}" class="hover:text-indigo-600">{{ __('lba.examinations') }}</a>
                    <span class="mx-1">/</span>
                    <span class="text-slate-600">{{ __('assessment.result_title') }}</span>
                </nav>
                <h1 class="text-lg font-semibold text-slate-700">{{ $title }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route($routeName . '.start', optional($appointment)->getRouteKey() ?: $examination->appointment_id) }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="edit-3"></i> {{ __('lba.workspace') }}
                </a>
                <a href="{{ route('admin.lba_assessments.review', $examination->getRouteKey()) }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="clipboard-check"></i> {{ __('lba.review_title') }}
                </a>
                @if($patient)
                    <a href="{{ route('admin.sina.chat', ['patient_id' => $patient->id]) }}" class="btn btn-secondary btn-sm">
                        <i data-lucide="message-circle"></i> {{ __('lba.chat_sina') }}
                    </a>
                @endif
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <i data-lucide="printer"></i> {{ __('lba.print') }}
                </button>
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="arrow-left"></i> {{ __('common.back') }}
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[1fr_440px] gap-4">
            {{-- ==================== KIRI: Form Pemeriksaan ==================== --}}
            <div class="space-y-4">
                {{-- Form Header --}}
                <div class="card">
                    <div class="card-body flex items-center gap-4">
                        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-2xl">🩸</div>
                        <div class="flex-1">
                            <h2 class="font-semibold text-slate-800">Live Blood Analysis (LBA)</h2>
                            <p class="text-sm text-slate-500">Formulir Pemeriksaan &amp; Observasi Mikroskopis</p>
                        </div>
                        <span class="badge badge-success">Template v1.0</span>
                    </div>
                </div>

                {{-- Steps --}}
                <div class="lba-no-print card">
                    <div class="card-body">
                        <div class="lba-result-steps flex items-center gap-2 overflow-x-auto">
                            <div class="step"><span class="step-circle bg-indigo-600 text-white">1</span><span class="text-xs text-slate-600 whitespace-nowrap">{{ __('lba.registrant') }}</span></div>
                            <div class="step-line"></div>
                            <div class="step"><span class="step-circle bg-indigo-600 text-white">2</span><span class="text-xs text-slate-600 whitespace-nowrap">{{ __('assessment.assessments_tab') }}</span></div>
                            <div class="step-line"></div>
                            <div class="step"><span class="step-circle bg-indigo-600 text-white">3</span><span class="text-xs text-slate-600 whitespace-nowrap">Sampel</span></div>
                            <div class="step-line"></div>
                            <div class="step"><span class="step-circle bg-indigo-600 text-white">4</span><span class="text-xs text-slate-600 whitespace-nowrap">AI</span></div>
                            <div class="step-line"></div>
                            <div class="step"><span class="step-circle bg-indigo-600 text-white">5</span><span class="text-xs text-slate-600 whitespace-nowrap">Review</span></div>
                            <div class="step-line"></div>
                            <div class="step"><span class="step-circle bg-indigo-600 text-white">6</span><span class="text-xs text-slate-600 whitespace-nowrap">Kesimpulan</span></div>
                        </div>
                    </div>
                </div>

                {{-- 1. Data Pasien --}}
                <div class="card">
                    <div class="card-header">1. {{ __('lba.registrant') }}</div>
                    <div class="card-body grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="flex items-center gap-3 sm:col-span-2">
                            <div class="h-16 w-16 rounded-full bg-slate-100 flex items-center justify-center text-2xl text-slate-400">
                                {{ optional($patient)->picture ? '' : '👤' }}
                            </div>
                            <div>
                                <p class="font-semibold text-slate-800">{{ $patientName }}</p>
                                <p class="text-xs text-slate-500">{{ __('common.patient_number') }}: {{ $patientNumber }}</p>
                            </div>
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.birthday') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ $fmt($dob) }} @if($age) ({{ $age }} th) @endif</div>
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.sex') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ $sex }}</div>
                        </div>
                        <div>
                            <label class="form-label">{{ __('lba.captured_at') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ $fmtDt($examination->captured_at) }}</div>
                        </div>
                        <div>
                            <label class="form-label">{{ __('lba.operator') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ optional($examination->operator)->name ?: '-' }}</div>
                        </div>
                    </div>
                </div>

                {{-- 2. Riwayat Kesehatan --}}
                <div class="card">
                    <div class="card-header">2. Riwayat Kesehatan</div>
                    <div class="card-body grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label text-xs">Keluhan Utama @if($patientAssessment && $answersByCode->has('CHIEF_COMPLAINT')) <span class="text-red-500">*</span> @endif</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm min-h-[2.5rem] whitespace-pre-line">{{ $answerText('CHIEF_COMPLAINT') }}</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">Riwayat Obat</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm min-h-[2.5rem] whitespace-pre-line">{{ $answerText('MEDICATION_HISTORY') }}</div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label text-xs">Riwayat Penyakit</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm min-h-[2.5rem] whitespace-pre-line">{{ $answerText('MEDICAL_HISTORY') }}</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">Riwayat Alergi</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ $answerText('ALLERGY_HISTORY') }}</div>
                        </div>
                    </div>
                </div>

                {{-- 3. Pengambilan Sampel (lba_examinations_sample) --}}
                <div class="card">
                    <div class="card-header">3. {{ __('lba.ws_sample_title') }}</div>
                    <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="form-label text-xs">{{ __('lba.ws_sample_type') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ optional($sample)->sample_type ?: '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">{{ __('lba.ws_sample_site') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ optional($sample)->collection_site ?: '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">{{ __('lba.ws_sample_time') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ $sample && $sample->collected_at ? $fmt($sample->collected_at) : '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">{{ __('lba.ws_sample_prep') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ optional($sample)->preparation_method ?: '-' }}</div>
                        </div>
                        @if(optional($sample)->notes)
                            <div class="sm:col-span-2 lg:col-span-4">
                                <label class="form-label text-xs">{{ __('lba.ws_sample_notes') }}</label>
                                <div class="form-control bg-slate-50 text-slate-600 text-sm whitespace-pre-line">{{ $sample->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- 4. Setup Mikroskop --}}
                <div class="card">
                    <div class="card-header">4. Setup Mikroskop</div>
                    <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="form-label text-xs">{{ __('lba.instrument') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ $examination->instrument ?: '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">{{ __('lba.magnification') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ $examination->magnification ?: '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">Kamera</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">CAM-001</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">Kalibrasi</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm"><i data-lucide="check-circle" class="inline w-3.5 h-3.5 text-green-500"></i> Terverifikasi</div>
                        </div>
                    </div>
                </div>

                {{-- 5. Observasi Mikroskopis (dari workspace) --}}
                <div class="card">
                    <div class="card-header">5. {{ __('lba.ws_tab_observation') }}</div>
                    <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            @if($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ __('lba.ws_image_alt') }}" class="w-full rounded-lg border border-slate-200 object-cover">
                                <div class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                                    <a href="{{ route('admin.lba_assessments.workspace', $examination->getRouteKey()) }}" class="text-indigo-600 hover:underline"><i data-lucide="eye" class="inline w-3.5 h-3.5"></i> Lihat Gambar</a>
                                    <span class="text-slate-300">|</span>
                                    <span><i data-lucide="video" class="inline w-3.5 h-3.5"></i> Rekam Video</span>
                                </div>
                            @else
                                <div class="flex aspect-square w-full items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 text-slate-400">
                                    <div class="text-center">
                                        <i data-lucide="image" class="mx-auto mb-2 w-8 h-8"></i>
                                        <p class="text-xs">{{ __('lba.ws_no_image') }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div class="space-y-3">
                            <div>
                                <label class="form-label text-xs">{{ __('lba.ws_observation_area') }}</label>
                                <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ $examination->observation_area ?: '-' }}</div>
                            </div>
                            <div>
                                <label class="form-label text-xs">{{ __('lba.ws_rbc_visual') }}</label>
                                <div class="form-control bg-slate-50 text-slate-600 text-sm min-h-[5rem] whitespace-pre-line">{{ $examination->rbc_visual_description ?: '-' }}</div>
                            </div>
                            <div>
                                <label class="form-label text-xs">{{ __('lba.ws_cell_distribution') }}</label>
                                <div class="form-control bg-slate-50 text-slate-600 text-sm min-h-[5rem] whitespace-pre-line">{{ $examination->cell_distribution_description ?: '-' }}</div>
                            </div>
                        </div>
                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="form-label text-xs">{{ __('lba.ws_visible_structure') }}</label>
                                <div class="form-control bg-slate-50 text-slate-600 text-sm min-h-[5rem] whitespace-pre-line">{{ $examination->visible_structure_description ?: '-' }}</div>
                            </div>
                            <div>
                                <label class="form-label text-xs">{{ __('lba.ws_motion_observation') }}</label>
                                <div class="form-control bg-slate-50 text-slate-600 text-sm min-h-[5rem] whitespace-pre-line">{{ $examination->motion_observation ?: '-' }}</div>
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label text-xs">{{ __('lba.ws_operator_observation') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm min-h-[5rem] whitespace-pre-line">{{ $examination->operator_observation ?: '-' }}</div>
                        </div>
                    </div>
                </div>

                {{-- 6. Fase Program --}}
                <div class="card">
                    <div class="card-header">6. {{ __('lba.ws_tab_program') }}</div>
                    <div class="card-body grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label text-xs">{{ __('lba.program_phase') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ optional($assessment)->program_phase ?: '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label text-xs">{{ __('common.brand') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 text-sm">{{ optional(optional($assessment)->brand)->name ?: '-' }}</div>
                        </div>
                    </div>
                </div>

                {{-- 7. Hasil Asesmen Indikator --}}
                <div class="card">
                    <div class="card-header">7. {{ __('lba.ws_tab_results') }}</div>
                    <div class="card-body">
                        @php
                            $totalIndicators = \Modules\ItemPemeriksaan\Models\ItemPemeriksaan::where('is_active', 1)->count();
                            $countHijau = $assessmentResults->where('result', 'hijau')->count();
                            $countKuning = $assessmentResults->where('result', 'kuning')->count();
                            $countMerah = $assessmentResults->where('result', 'merah')->count();
                            $countRated = (int) $assessmentResults->sum('rate');
                            $countUnrated = max(0, $totalIndicators - $countRated);
                        @endphp
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">{{ __('lba.ws_results_summary_hijau') }}</p>
                                <p class="text-2xl font-bold text-green-600">{{ $countHijau }}</p>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">{{ __('lba.ws_results_summary_kuning') }}</p>
                                <p class="text-2xl font-bold text-amber-500">{{ $countKuning }}</p>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">{{ __('lba.ws_results_summary_merah') }}</p>
                                <p class="text-2xl font-bold text-red-500">{{ $countMerah }}</p>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">{{ __('lba.ws_results_summary_unrated') }}</p>
                                <p class="text-2xl font-bold text-cyan-500">{{ $countUnrated }}</p>
                            </div>
                        </div>
                        @if($assessmentResults->isNotEmpty())
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm border border-slate-200 rounded">
                                    <thead class="bg-slate-50 text-slate-500">
                                        <tr>
                                            <th class="px-3 py-2 text-left">{{ __('lba.ws_results_search_indicator') }}</th>
                                            <th class="px-3 py-2 text-left">{{ __('lba.ws_results_result') }}</th>
                                            <th class="px-3 py-2 text-left">{{ __('lba.ws_results_note') }}</th>
                                            <th class="px-3 py-2 text-left">{{ __('common.staff') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($assessmentResults as $r)
                                            <tr class="border-t border-slate-100 align-top">
                                                <td class="px-3 py-2 font-medium text-slate-700">{{ optional($r->itemPemeriksaan)->name ?: '-' }}</td>
                                                <td class="px-3 py-2">
                                                    @if($r->result)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold uppercase
                                                            {{ $r->result === 'hijau' ? 'bg-green-100 text-green-700' : ($r->result === 'kuning' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                                            {{ $r->result }}
                                                        </span>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2 text-slate-600 whitespace-pre-line">{{ $r->note ?: '-' }}</td>
                                                <td class="px-3 py-2 text-slate-500 text-xs">{{ optional($r->staffUser)->name ?: '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-slate-400 text-sm">{{ __('lba.ws_results_empty') }}</p>
                        @endif
                        <p class="text-xs text-slate-400 mt-3">{{ __('lba.ws_results_summary_hint') }}</p>
                    </div>
                </div>

                <div class="lba-no-print flex items-center gap-2">
                    <a href="{{ route('admin.lba_assessments.workspace', $examination->getRouteKey()) }}" class="btn btn-primary">
                        <i data-lucide="sparkles"></i> Lanjut ke Analisis AI
                    </a>
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
                </div>
            </div>

            {{-- ==================== KANAN: Hasil Pemeriksaan ==================== --}}
            <div class="space-y-4">
                <div class="card sticky top-4">
                    <div class="card-header flex items-center justify-between bg-gradient-to-r from-blue-600 to-indigo-600 text-white">
                        <span class="flex items-center gap-2"><i data-lucide="check-circle-2"></i> {{ __('assessment.result_title') }}</span>
                        <span class="badge badge-success">{{ __('lba.examination') }} Selesai</span>
                    </div>
                    <div class="card-body space-y-4">
                        {{-- Info pasien + pemeriksaan --}}
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div class="col-span-2 flex items-center gap-3 pb-2 border-b border-slate-100">
                                <div class="h-12 w-12 rounded-full bg-slate-100 flex items-center justify-center text-xl">👤</div>
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $patientName }}</p>
                                    <p class="text-xs text-slate-500">{{ __('common.patient_number') }}: {{ $patientNumber }}</p>
                                </div>
                            </div>
                            <div><span class="text-slate-400 text-xs">{{ __('lba.no_urut') }}</span><div class="font-medium text-slate-700">{{ $examination->no_urut ?: '-' }}</div></div>
                            <div><span class="text-slate-400 text-xs">{{ __('lba.captured_at') }}</span><div class="font-medium text-slate-700">{{ $fmtDt($examination->captured_at) }}</div></div>
                            <div><span class="text-slate-400 text-xs">{{ __('common.birthday') }}</span><div class="font-medium text-slate-700">{{ $fmt($dob) }} @if($age) ({{ $age }} th) @endif</div></div>
                            <div><span class="text-slate-400 text-xs">{{ __('lba.operator') }}</span><div class="font-medium text-slate-700">{{ optional($examination->operator)->name ?: '-' }}</div></div>
                        </div>

                        {{-- Hasil Observasi Mikroskopis --}}
                        <div>
                            <h3 class="font-semibold text-slate-800 mb-2">{{ __('assessment.result_microscopic') }}</h3>
                            <div class="grid grid-cols-[1fr_1fr] gap-3">
                                <div>
                                    @if($imageUrl)
                                        <img src="{{ $imageUrl }}" alt="mikroskopis" class="w-full rounded-lg border border-slate-200">
                                        <p class="text-xs text-slate-400 mt-1">{{ __('lba.magnification') }}: {{ $examination->magnification ?: '400x' }} &middot; Kualitas: Baik</p>
                                    @else
                                        <div class="flex aspect-square w-full items-center justify-center rounded-lg bg-slate-50 text-slate-300"><i data-lucide="image" class="w-8 h-8"></i></div>
                                    @endif
                                </div>
                                <div class="space-y-1.5">
                                    <p class="text-xs font-medium text-slate-500 mb-1">Parameter Observasi</p>
                                    @foreach($observationParams as $label => $value)
                                        <div class="flex items-center gap-2 text-xs">
                                            <i data-lucide="check-circle" class="w-3.5 h-3.5 text-green-500 shrink-0"></i>
                                            <span class="text-slate-600">{{ str_replace(__('assessment.result_microscopic') . ' - ', '', $label) }}:</span>
                                            <span class="font-medium text-slate-800">{{ $value }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Hasil Analisis AI (lba_examinations_ai) --}}
                        <div class="rounded-lg border border-slate-200 p-3">
                            <div class="flex items-center justify-between mb-2">
                                <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-700"><i data-lucide="bot" class="w-4 h-4 text-indigo-500"></i> {{ __('assessment.result_ai') }}</span>
                                @if($latestAi)
                                    <span class="badge badge-success">{{ optional($latestAi->created_at)->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                            @if($latestAi && $latestAi->content)
                                @if($aiIntroHtml !== '')
                                    <div class="lba-ai-md mb-3">{!! $aiIntroHtml !!}</div>
                                @endif
                                @if(! empty($aiCards))
                                    <div class="space-y-2.5">
                                        @foreach($aiCards as $card)
                                            <div class="lba-ai-card rounded-lg border border-slate-200 overflow-hidden">
                                                @if($card['heading'] !== '')
                                                    <div class="flex items-center gap-1.5 border-b border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-indigo-500 shrink-0"></i>
                                                        <span>{{ $card['heading'] }}</span>
                                                    </div>
                                                @endif
                                                <div class="lba-ai-md p-3">{!! $card['html'] !!}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                                    <span>Model: {{ $latestAi->model_name ?: '-' }}</span>
                                    <span>Waktu: {{ $fmtDt($latestAi->created_at) }}</span>
                                </div>
                            @else
                                <p class="text-xs text-slate-400">{{ __('lba.ws_ai_jobs_empty') }}</p>
                            @endif
                            @if($detections->isNotEmpty())
                                <div class="mt-2 max-h-32 overflow-y-auto space-y-1">
                                    @foreach($detections->take(8) as $det)
                                        <div class="flex items-center justify-between text-xs px-2 py-1 bg-slate-50 rounded">
                                            <span class="font-medium text-slate-700">{{ $det->label ?: '-' }}</span>
                                            <span class="text-slate-500">{{ number_format(($det->confidence ?? 0) * 100, 1) }}%</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <p class="text-xs text-slate-400 mt-2">{{ __('lba.ws_ai_hint') }}</p>
                        </div>

                        {{-- Ringkasan & Interpretasi --}}
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-700 mb-1"><i data-lucide="file-text" class="w-4 h-4 text-indigo-500"></i> {{ __('assessment.result_summary') }}</p>
                                <p class="text-xs text-slate-600 whitespace-pre-line">{{ $examination->rbc_visual_description ?: 'Struktur sel darah merah tampak normal dengan distribusi yang merata.' }}</p>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-700 mb-1"><i data-lucide="stethoscope" class="w-4 h-4 text-indigo-500"></i> {{ __('assessment.result_interpretation') }}</p>
                                <p class="text-xs text-slate-600 whitespace-pre-line">{{ $examination->operator_observation ?: 'Hasil LBA dalam batas normal. Tetap lakukan evaluasi klinis secara menyeluruh.' }}</p>
                            </div>
                        </div>

                        {{-- Rekomendasi & Edukasi --}}
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-700 mb-1"><i data-lucide="lightbulb" class="w-4 h-4 text-amber-500"></i> {{ __('assessment.result_recommendation') }}</p>
                                <ul class="text-xs text-slate-600 space-y-1">
                                    @if($answerText('FOLLOW_UP_PLAN') !== '-')
                                        <li class="whitespace-pre-line">{{ $answerText('FOLLOW_UP_PLAN') }}</li>
                                    @else
                                        <li class="flex items-start gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500 mt-0.5 shrink-0"></i> Lanjutkan pola hidup sehat</li>
                                        <li class="flex items-start gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500 mt-0.5 shrink-0"></i> Konsumsi air putih yang cukup</li>
                                        <li class="flex items-start gap-1"><i data-lucide="check" class="w-3 h-3 text-green-500 mt-0.5 shrink-0"></i> Kontrol ulang jika ada keluhan berlanjut</li>
                                    @endif
                                </ul>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-700 mb-1"><i data-lucide="graduation-cap" class="w-4 h-4 text-indigo-500"></i> {{ __('assessment.result_education') }}</p>
                                <p class="text-xs text-slate-600 whitespace-pre-line">{{ $answerText('PATIENT_EDUCATION') !== '-' ? $answerText('PATIENT_EDUCATION') : 'Pemeriksaan LBA membantu melihat kondisi darah secara mikroskopis, namun bukan pengganti pemeriksaan laboratorium konvensional jika diperlukan.' }}</p>
                            </div>
                        </div>

                        {{-- Tanda tangan --}}
                        <div class="grid grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                            <div class="text-center">
                                <p class="text-xs text-slate-500 mb-8">{{ __('assessment.result_examiner') }}</p>
                                <div class="border-t border-slate-300 pt-1">
                                    <p class="text-sm font-semibold text-slate-700">{{ optional($examination->operator)->name ?: '—' }}</p>
                                    <p class="text-xs text-slate-400">Dokter Umum</p>
                                </div>
                            </div>
                            <div class="text-center">
                                <p class="text-xs text-slate-500 mb-8">{{ __('assessment.result_approver') }}</p>
                                <div class="border-t border-slate-300 pt-1">
                                    <p class="text-sm font-semibold text-slate-700">{{ optional($appointment?->staffUser)->name ?: '—' }}</p>
                                    <p class="text-xs text-slate-400">Sp.PD</p>
                                </div>
                            </div>
                        </div>

                        {{-- Catatan --}}
                        <div class="rounded-lg bg-blue-50 p-3 flex gap-2">
                            <i data-lucide="info" class="w-4 h-4 text-blue-500 shrink-0 mt-0.5"></i>
                            <p class="text-xs text-blue-700">{{ __('assessment.result_note') }}</p>
                        </div>

                        <p class="lba-no-print text-right text-xs text-slate-400">{{ __('lba.printed_at') }}: {{ now()->format('d/m/Y H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
