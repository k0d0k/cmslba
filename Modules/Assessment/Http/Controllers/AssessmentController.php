<?php

namespace Modules\Assessment\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Assessment\Entities\AssessmentAnswer;
use Modules\Assessment\Entities\AssessmentCategory;
use Modules\Assessment\Entities\AssessmentOption;
use Modules\Assessment\Entities\AssessmentQuestion;
use Modules\Assessment\Entities\AssessmentSection;
use Modules\Assessment\Entities\AssessmentTemplate;
use Modules\Assessment\Entities\AssessmentTemplateVersion;
use Modules\Assessment\Entities\PatientAssessment;
use Modules\Appointments\Models\Appointment;
use Modules\Cabang\Models\Cabang;
use Modules\Lba\Models\LbaExamination;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Yajra\DataTables\Facades\DataTables;

class AssessmentController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = PatientAssessment::class;
    protected string $view = 'assessment::admin.assessments';
    protected string $routeName = 'admin.assessments';
    protected string $menuKey = 'assessment';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('assessment.title');
    }

    /** Filter index: cabang + periode tanggal (default hari ini). */
    protected function filters(Request $request): array
    {
        $today = now()->toDateString();

        return [
            'branch_id'  => $request->input('branch_id'),
            'start_date' => $request->input('start_date', $today),
            'end_date'   => $request->input('end_date', $today),
        ];
    }

    /** Query daftar assessment dengan filter cabang + periode tanggal. */
    protected function query()
    {
        $filters = $this->filters(request());

        $query = PatientAssessment::query()
            ->with(['pelanggan', 'template.category', 'branch'])
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']));

        if (! empty($filters['start_date'])) {
            $query->where('assessment_date', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (! empty($filters['end_date'])) {
            $query->where('assessment_date', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $this->applyDefaultOrder($query, ['assessment_date' => 'desc']);
    }

    public function index()
    {
        $this->authorizeAbility('view');

        // Tombol Kelola Template hanya untuk role principal (admin_principal &
        // user_principal); mitra tidak melihat tombol ini.
        $user = $this->user();
        $canManageTemplates = $user && $user->isPrincipal();

        return view($this->view . '.index', [
            'title' => $this->title(),
            'routeName' => $this->routeName,
            'filters' => $this->filters(request()),
            'filterCabangs' => Cabang::orderBy('name')->get(),
            'hiddenColumns' => $this->hiddenColumns,
            'canCreate' => $this->can('create'),
            'canManageTemplates' => $canManageTemplates,
        ]);
    }

    /** DataTables daftar assessment (filter mengikuti form index). */
    public function data()
    {
        $this->authorizeAbility('view');

        $dt = DataTables::eloquent($this->query())->addIndexColumn();

        $dt->addColumn('patient_name', fn ($row) => optional($row->pelanggan)->name ?: '-');
        $dt->addColumn('template_name', fn ($row) => optional($row->template)->name ?: '-');
        $dt->addColumn('branch_name', fn ($row) => optional($row->branch)->name ?: '-');
        $dt->editColumn('assessment_date', fn ($row) => optional($row->assessment_date)->format('d/m/Y H:i'));
        $dt->editColumn('status', fn ($row) => '<span class="badge badge-secondary">' . e($row->status) . '</span>');

        $dt->filterColumn('patient_name', fn ($q, $kw) => $q->whereHas('pelanggan', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('template_name', fn ($q, $kw) => $q->whereHas('template', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('branch_name', fn ($q, $kw) => $q->whereHas('branch', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));

        $dt->addColumn('actions', function ($row) {
            $show = '<a class="btn btn-secondary btn-sm" href="'
                . route($this->routeName . '.show', $row->getRouteKey()) . '">'
                . '<i data-lucide="eye"></i> ' . e(__('common.view')) . '</a>';

            $edit = '';
            if ($this->can('update')) {
                $edit = '<a class="btn btn-primary btn-sm" href="'
                    . route($this->routeName . '.edit', $row->getRouteKey()) . '">'
                    . '<i data-lucide="pencil"></i> ' . e(__('common.edit')) . '</a>';
            }

            return '<div class="flex items-center gap-2">' . $show . $edit . '</div>';
        });

        $dt->rawColumns(['status', 'actions']);

        return $dt->toJson();
    }

    public function create()
    {
        $this->authorizeAbility('create');

        $versions = AssessmentTemplateVersion::query()
            ->with(['template.category', 'sections.questions.options'])
            ->where('status', 'published')
            ->whereHas('template', fn ($q) => $q->where('status', 'published'))
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', now()->toDateString()))
            ->orderByDesc('published_at')
            ->get();

        $appointments = Appointment::with(['patient', 'branch', 'serviceType', 'status'])
            ->orderByDesc('booking_date')
            ->limit(500)
            ->get();

        // Assessment yang sudah ada per pasien (untuk menampilkan status
        // completed/not completed di halaman create).
        $selectedPatientId = request()->query('patient_id');
        $patientAssessments = collect();
        if ($selectedPatientId) {
            $patientAssessments = PatientAssessment::where('pelanggan_id', $selectedPatientId)
                ->orWhere('patient_id', (string) $selectedPatientId)
                ->with('template')
                ->orderByDesc('assessment_date')
                ->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'assessment_number' => $a->assessment_number,
                    'status' => $a->status,
                    'assessment_date' => optional($a->assessment_date)->format('d/m/Y H:i'),
                    'template_name' => optional($a->template)->name,
                    'show_url' => route($this->routeName . '.show', $a->getRouteKey()),
                ]);
        }

        return view($this->view . '.create', [
            'title' => __('assessment.create_title'),
            'patients' => $this->patientsQuery()->orderBy('name')->get(),
            'appointments' => $appointments,
            'versions' => $versions,
            'selectedPatientId' => $selectedPatientId,
            'selectedAppointmentId' => request()->query('appointment_id'),
            'selectedVersionId' => request()->query('template_version_id') ?: optional($versions->first())->id,
            'patientAssessments' => $patientAssessments,
            'versionsData' => $versions->mapWithKeys(fn ($version) => [
                $version->id => [
                    'sections' => $version->sections->map(fn ($section) => [
                        'code' => $section->code,
                        'name' => $section->translatedName(),
                        'description' => $section->description,
                        'questions' => $section->questions->map(fn ($question) => [
                            'id' => $question->id,
                            'label' => $question->translatedLabel(),
                            'description' => $question->description,
                            'input_type' => $question->input_type,
                            'default_value' => $question->default_value,
                            'placeholder' => $question->placeholder,
                            'unit' => $question->unit,
                            'is_required' => $question->is_required,
                            'options' => $question->options->map(fn ($option) => [
                                'label' => $option->label,
                                'value' => $option->value,
                            ])->values(),
                        ])->values(),
                    ])->values(),
                ],
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAbility('create');

        $data = $request->validate([
            'patient_id' => ['required', 'integer'],
            'template_version_id' => ['required', 'string'],
            'appointment_id' => ['nullable', 'string'],
            'lba_examination_id' => ['nullable', 'string'],
            'chief_complaint' => ['nullable', 'string', 'max:5000'],
            'clinical_notes' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', 'in:completed,not completed'],
            'answers' => ['nullable', 'array'],
        ]);

        $patient = $this->patientsQuery()->findOrFail($data['patient_id']);

        // Cegah assessment ganda: pasien (pelanggan_id/patient_id) yang sama sudah ada.
        if ($existing = $this->findExistingAssessmentForPatient($patient)) {
            return back()
                ->withInput()
                ->with('swal_error', $this->duplicateAssessmentMessage($patient, $existing));
        }

        $version = AssessmentTemplateVersion::with(['template', 'sections.questions.options'])
            ->where('status', 'published')
            ->whereHas('template', fn ($q) => $q->where('status', 'published'))
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', now()->toDateString()))
            ->findOrFail($data['template_version_id']);

        $appointment = null;
        if (! empty($data['appointment_id'])) {
            $appointment = Appointment::findOrFail($data['appointment_id']);
            $matchesPatient = (string) $appointment->pelanggan_id === (string) $patient->id
                || (string) $appointment->patient_id === (string) $patient->id;
            if (! $matchesPatient) {
                throw ValidationException::withMessages([
                    'appointment_id' => __('assessment.appointment_patient_mismatch'),
                ]);
            }
        }

        $isCompleted = $data['status'] === 'completed';

        // Pemeriksaan LBA yang dipakai untuk section "Observasi Mikroskopis oleh
        // Operator". Field observasi diisi di workspace dan disalin ke
        // assessment_answers saat assessment disimpan (bukan dari form).
        $observationExam = ! empty($data['lba_examination_id'])
            ? LbaExamination::find($data['lba_examination_id'])
            : ($appointment ? LbaExamination::where('appointment_id', $appointment->id)->first() : null);

        $observationQuestionCodes = [
            'OBSERVATION_AREA'              => 'observation_area',
            'RBC_VISUAL_DESCRIPTION'        => 'rbc_visual_description',
            'CELL_DISTRIBUTION_DESCRIPTION'   => 'cell_distribution_description',
            'VISIBLE_STRUCTURE_DESCRIPTION'  => 'visible_structure_description',
            'MOTION_OBSERVATION'            => 'motion_observation',
            'OPERATOR_OBSERVATION'           => 'operator_observation',
        ];

        $questionMap = $version->sections
            ->flatMap(fn ($section) => $section->questions)
            ->keyBy('id');
        $answers = $data['answers'] ?? [];
        $errors = [];

        foreach ($questionMap as $question) {
            $value = $answers[$question->id] ?? null;
            // Field observasi selalu diambil dari pemeriksaan LBA, bukan form.
            if (isset($observationQuestionCodes[$question->code]) && $observationExam) {
                $field = $observationQuestionCodes[$question->code];
                $value = $observationExam->{$field};
                $answers[$question->id] = $value;
            }
            if ($question->is_required && blank($value)) {
                $errors['answers.' . $question->id] = __('assessment.required_answer', ['question' => $question->label]);
                continue;
            }
            if (blank($value)) {
                continue;
            }
            if ($question->input_type === 'number' && ! is_numeric($value)) {
                $errors['answers.' . $question->id] = __('assessment.invalid_number', ['question' => $question->label]);
                continue;
            }

            $values = is_array($value) ? $value : [$value];
            $allowed = $question->options->pluck('value')->all();
            if ($allowed && collect($values)->contains(fn ($item) => ! in_array((string) $item, $allowed, true))) {
                $errors['answers.' . $question->id] = __('assessment.invalid_option', ['question' => $question->label]);
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $assessment = DB::connection('tenant')->transaction(function () use ($patient, $version, $appointment, $data, $questionMap, $answers, $isCompleted) {
            $now = now();
            $assessment = PatientAssessment::create([
                'patient_id' => (string) $patient->id,
                'pelanggan_id' => $patient->id,
                'branch_id' => $appointment?->branch_id,
                'appointment_id' => $appointment?->id,
                'template_id' => $version->template_id,
                'template_version_id' => $version->id,
                'assessment_number' => $this->nextAssessmentNumber(),
                'assessment_date' => $now,
                'doctor_id' => auth()->id(),
                'status' => $data['status'],
                'chief_complaint' => $data['chief_complaint'] ?? null,
                'clinical_notes' => $data['clinical_notes'] ?? null,
                'started_at' => $now,
                'completed_at' => $isCompleted ? $now : null,
                'created_by' => auth()->id(),
            ]);

            foreach ($questionMap as $question) {
                $value = $answers[$question->id] ?? null;
                if (blank($value)) {
                    continue;
                }

                $normalized = is_array($value) ? array_values($value) : $value;
                $scalar = is_array($normalized) ? null : (string) $normalized;
                AssessmentAnswer::create([
                    'assessment_id' => $assessment->id,
                    'question_id' => $question->id,
                    'answer_value' => ['value' => $normalized],
                    'answer_text' => $scalar,
                    'numeric_value' => $scalar !== null && is_numeric($scalar) ? $scalar : null,
                    'boolean_value' => $scalar === null ? null : (in_array(strtolower($scalar), ['1', 'true', 'yes'], true) ? true : (in_array(strtolower($scalar), ['0', 'false', 'no'], true) ? false : null)),
                    'unit' => $question->unit,
                    'examined_by' => auth()->id(),
                    'examined_at' => $now,
                    'group_instance' => 0,
                ]);
            }

            return $assessment;
        });

        // Dari dashboard pasien: kembali ke dashboard setelah tersimpan.
        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('assessment.saved'));
        }

        return redirect()
            ->route($this->routeName . '.show', $assessment->getRouteKey())
            ->with('success', __('assessment.saved'));
    }

    /**
     * Pastikan pemeriksaan LBA tersedia untuk pasien/appointment terpilih, lalu
     * kembalikan URL ruang kerja mikroskop. Dipanggil dari section "Observasi
     * Mikroskopis" pada halaman create assessment.
     *
     * FK: lba_examinations.patient_id diset ke pelanggans.id (sebagai string)
     * agar selaras dengan patient_assessments.pelanggan_id dan appointments.pelanggan_id.
     */
    public function microscope(Request $request)
    {
        $this->authorizeAbility('create');

        $data = $request->validate([
            'patient_id' => ['required', 'integer'],
            'appointment_id' => ['nullable', 'string'],
        ]);

        $patient = $this->patientsQuery()->findOrFail($data['patient_id']);
        $appointment = ! empty($data['appointment_id']) ? Appointment::find($data['appointment_id']) : null;

        // Cari pemeriksaan LBA yang sudah ada untuk appointment ini.
        $examination = $appointment
            ? LbaExamination::where('appointment_id', $appointment->id)->first()
            : null;

        if (! $examination) {
            $examination = LbaExamination::create([
                'patient_id' => (string) $patient->id,
                'branch_id' => $appointment?->branch_id,
                'appointment_id' => $appointment?->id,
                'operator_user_id' => (string) auth()->id(),
                'mode' => 'manual',
                'status' => LbaExamination::STATUS_IN_PROGRESS_ID,
                'captured_at' => now(),
                'created_by' => (string) auth()->id(),
            ]);
        }

        return response()->json([
            'examination_id' => $examination->id,
            'workspace_url' => route('admin.lba_assessments.workspace', $examination->getRouteKey()),
            'result_url' => route('admin.lba_examinations.result', $examination->getRouteKey()),
        ]);
    }

    /**
     * Daftar gambar mikroskop + data observasi operator untuk sebuah pemeriksaan LBA.
     * Dipakai untuk preview dan prefill (read-only) pada section observasi mikroskopis.
     */
    public function microscopeImages(Request $request)
    {
        $this->authorizeAbility('view');

        $data = $request->validate([
            'examination_id' => ['required', 'string'],
        ]);

        $examination = LbaExamination::findOrFail($data['examination_id']);

        $images = \Modules\Lba\Models\LbaImage::where('examination_id', $data['examination_id'])
            ->orderBy('created_at')
            ->get()
            ->map(fn ($image) => [
                'id' => $image->id,
                'url' => route('admin.lba_assessments.image_file', $image->id),
                'label' => $image->instrument_label ?: $image->original_name,
                'captured_at' => optional($image->captured_at)->format('d/m/Y H:i'),
            ]);

        // Field observasi yang diisi operator di workspace; dipakai untuk prefill
        // section MICROSCOPIC_OBSERVATION (read-only) pada halaman create assessment.
        $observation = [
            'observation_area'              => $examination->observation_area,
            'rbc_visual_description'        => $examination->rbc_visual_description,
            'cell_distribution_description' => $examination->cell_distribution_description,
            'visible_structure_description' => $examination->visible_structure_description,
            'motion_observation'            => $examination->motion_observation,
            'operator_observation'          => $examination->operator_observation,
        ];

        return response()->json(['images' => $images, 'observation' => $observation]);
    }

    public function show($assessment)
    {
        $this->authorizeAbility('view');

        $record = PatientAssessment::with([
            'pelanggan', 'template.category', 'templateVersion.sections.questions.options',
            'answers.question', 'vitalSigns', 'diagnoses', 'plans', 'attachments',
            'appointment.patient', 'appointment.pelanggan', 'appointment.serviceType',
        ])->findOrFail($assessment);

        [$lbaExamination, $lbaImages] = $this->resolveLbaImages($record->appointment_id);

        return view($this->view . '.show', [
            'title' => __('assessment.detail_title'),
            'assessment' => $record,
            'lbaExamination' => $lbaExamination,
            'lbaImages' => $lbaImages,
            'canUpdate' => $this->can('update'),
        ]);
    }

    /**
     * Versi cetak assessment: header berisi logo & nama mitra serta nama,
     * telepon, dan email cabang (mengikuti header laporan penjualan).
     */
    public function print($assessment)
    {
        $this->authorizeAbility('view');

        $record = PatientAssessment::with([
            'pelanggan', 'template.category', 'templateVersion.sections.questions.options',
            'answers.question', 'vitalSigns', 'diagnoses', 'plans', 'attachments',
            'appointment.patient', 'appointment.pelanggan', 'appointment.serviceType', 'branch',
        ])->findOrFail($assessment);

        [, $lbaImages] = $this->resolveLbaImages($record->appointment_id);

        return view($this->view . '.print', [
            'title' => __('assessment.detail_title'),
            'routeName' => $this->routeName,
            'assessment' => $record,
            'lbaImages' => $lbaImages,
            'mitra' => $this->currentMitra(),
            'cabang' => $record->branch,
        ]);
    }

    /**
     * Pemeriksaan LBA & gambar mikroskop terkait appointment assessment.
     *
     * @return array{0: ?LbaExamination, 1: \Illuminate\Support\Collection<int, array<string, mixed>>}
     */
    private function resolveLbaImages(?string $appointmentId): array
    {
        $examination = $appointmentId
            ? LbaExamination::where('appointment_id', $appointmentId)->first()
            : null;

        if (! $examination) {
            return [null, collect()];
        }

        $images = \Modules\Lba\Models\LbaImage::where('examination_id', $examination->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($image) => [
                'id' => $image->id,
                'url' => route('admin.lba_assessments.image_file', $image->id),
                'label' => $image->instrument_label ?: $image->original_name,
                'captured_at' => optional($image->captured_at)->format('d/m/Y H:i'),
            ]);

        return [$examination, $images];
    }

    /** Mitra aktif (binding `active_mitra`) atau mitra milik user yang login. */
    protected function currentMitra(): ?Mitra
    {
        if (app()->bound('active_mitra')) {
            return app('active_mitra');
        }

        $mitraId = $this->user()?->mitra_id;

        return $mitraId ? Mitra::find($mitraId) : null;
    }

    /**
     * Form edit assessment (termasuk untuk status completed).
     * Merender halaman create dengan data assessment yang sudah ada.
     */
    public function edit($assessment)
    {
        $this->authorizeAbility('update');

        $record = PatientAssessment::with([
            'pelanggan', 'template.category', 'templateVersion.sections.questions.options',
            'answers.question',
        ])->findOrFail($assessment);

        $versions = AssessmentTemplateVersion::query()
            ->with(['template.category', 'sections.questions.options'])
            ->where('status', 'published')
            ->whereHas('template', fn ($q) => $q->where('status', 'published'))
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', now()->toDateString()))
            ->orderByDesc('published_at')
            ->get();

        $appointments = Appointment::with(['patient', 'branch', 'serviceType', 'status'])
            ->orderByDesc('booking_date')
            ->limit(500)
            ->get();

        // Pemetaan jawaban existing untuk prefill field di form.
        $existingAnswers = $record->answers->mapWithKeys(fn ($a) => [
            $a->question_id => data_get($a->answer_value, 'value', $a->answer_text),
        ])->all();

        return view($this->view . '.create', [
            'title' => __('assessment.edit_title'),
            'patients' => $this->patientsQuery()->orderBy('name')->get(),
            'appointments' => $appointments,
            'versions' => $versions,
            'selectedPatientId' => $record->pelanggan_id ?: $record->patient_id,
            'selectedAppointmentId' => $record->appointment_id,
            'selectedVersionId' => $record->template_version_id,
            'existingAnswers' => $existingAnswers,
            'editingAssessmentId' => $record->id,
            'chiefComplaint' => $record->chief_complaint,
            'clinicalNotes' => $record->clinical_notes,
            'assessmentStatus' => $record->status,
            'versionsData' => $versions->mapWithKeys(fn ($version) => [
                $version->id => [
                    'sections' => $version->sections->map(fn ($section) => [
                        'code' => $section->code,
                        'name' => $section->translatedName(),
                        'description' => $section->description,
                        'questions' => $section->questions->map(fn ($question) => [
                            'id' => $question->id,
                            'label' => $question->translatedLabel(),
                            'description' => $question->description,
                            'input_type' => $question->input_type,
                            'default_value' => $question->default_value,
                            'placeholder' => $question->placeholder,
                            'unit' => $question->unit,
                            'is_required' => $question->is_required,
                            'options' => $question->options->map(fn ($option) => [
                                'label' => $option->label,
                                'value' => $option->value,
                            ])->values(),
                        ])->values(),
                    ])->values(),
                ],
            ]),
        ]);
    }

    /**
     * Update assessment yang sudah ada (termasuk untuk status completed).
     */
    public function update(Request $request, $assessment)
    {
        $this->authorizeAbility('update');

        $data = $request->validate([
            'patient_id' => ['required', 'integer'],
            'template_version_id' => ['required', 'string'],
            'appointment_id' => ['nullable', 'string'],
            'lba_examination_id' => ['nullable', 'string'],
            'chief_complaint' => ['nullable', 'string', 'max:5000'],
            'clinical_notes' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', 'in:completed,not completed'],
            'answers' => ['nullable', 'array'],
        ]);

        $record = PatientAssessment::findOrFail($assessment);

        $patient = $this->patientsQuery()->findOrFail($data['patient_id']);
        $version = AssessmentTemplateVersion::with(['template', 'sections.questions.options'])
            ->where('status', 'published')
            ->whereHas('template', fn ($q) => $q->where('status', 'published'))
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', now()->toDateString()))
            ->findOrFail($data['template_version_id']);

        $appointment = null;
        if (! empty($data['appointment_id'])) {
            $appointment = Appointment::findOrFail($data['appointment_id']);
        }

        $observationExam = ! empty($data['lba_examination_id'])
            ? LbaExamination::find($data['lba_examination_id'])
            : ($appointment ? LbaExamination::where('appointment_id', $appointment->id)->first() : null);

        $observationQuestionCodes = [
            'OBSERVATION_AREA'              => 'observation_area',
            'RBC_VISUAL_DESCRIPTION'        => 'rbc_visual_description',
            'CELL_DISTRIBUTION_DESCRIPTION'   => 'cell_distribution_description',
            'VISIBLE_STRUCTURE_DESCRIPTION'  => 'visible_structure_description',
            'MOTION_OBSERVATION'            => 'motion_observation',
            'OPERATOR_OBSERVATION'           => 'operator_observation',
        ];

        $questionMap = $version->sections->flatMap(fn ($s) => $s->questions)->keyBy('id');
        $answers = $data['answers'] ?? [];
        $errors = [];

        foreach ($questionMap as $question) {
            $value = $answers[$question->id] ?? null;
            if (isset($observationQuestionCodes[$question->code]) && $observationExam) {
                $field = $observationQuestionCodes[$question->code];
                $value = $observationExam->{$field};
                $answers[$question->id] = $value;
            }
            if ($question->is_required && blank($value)) {
                $errors['answers.' . $question->id] = __('assessment.required_answer', ['question' => $question->label]);
                continue;
            }
            if (blank($value)) continue;
            if ($question->input_type === 'number' && ! is_numeric($value)) {
                $errors['answers.' . $question->id] = __('assessment.invalid_number', ['question' => $question->label]);
                continue;
            }
            $values = is_array($value) ? $value : [$value];
            $allowed = $question->options->pluck('value')->all();
            if ($allowed && collect($values)->contains(fn ($item) => ! in_array((string) $item, $allowed, true))) {
                $errors['answers.' . $question->id] = __('assessment.invalid_option', ['question' => $question->label]);
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        DB::connection('tenant')->transaction(function () use ($record, $patient, $version, $appointment, $data, $questionMap, $answers) {
            $now = now();
            $isCompleted = $data['status'] === 'completed';
            $record->update([
                'patient_id' => (string) $patient->id,
                'pelanggan_id' => $patient->id,
                'branch_id' => $appointment?->branch_id,
                'appointment_id' => $appointment?->id,
                'template_id' => $version->template_id,
                'template_version_id' => $version->id,
                'chief_complaint' => $data['chief_complaint'] ?? null,
                'clinical_notes' => $data['clinical_notes'] ?? null,
                'status' => $data['status'],
                'completed_at' => $isCompleted ? $now : null,
            ]);

            AssessmentAnswer::where('assessment_id', $record->id)->delete();

            foreach ($questionMap as $question) {
                $value = $answers[$question->id] ?? null;
                if (blank($value)) continue;

                $normalized = is_array($value) ? array_values($value) : $value;
                $scalar = is_array($normalized) ? null : (string) $normalized;
                AssessmentAnswer::create([
                    'assessment_id' => $record->id,
                    'question_id' => $question->id,
                    'answer_value' => ['value' => $normalized],
                    'answer_text' => $scalar,
                    'numeric_value' => $scalar !== null && is_numeric($scalar) ? $scalar : null,
                    'boolean_value' => $scalar === null ? null : (in_array(strtolower($scalar), ['1', 'true', 'yes'], true) ? true : (in_array(strtolower($scalar), ['0', 'false', 'no'], true) ? false : null)),
                    'unit' => $question->unit,
                    'examined_by' => auth()->id(),
                    'examined_at' => $now,
                    'group_instance' => 0,
                ]);
            }
        });

        return redirect()
            ->route($this->routeName . '.show', $record->getRouteKey())
            ->with('success', __('assessment.saved'));
    }

    public function templates()
    {
        abort_unless($this->can('view') || $this->can('create') || $this->can('update'), 403);

        return view($this->view . '.templates', [
            'title' => __('assessment.templates_title'),
            'categories' => AssessmentCategory::with(['templates.versions.sections.questions.options'])
                ->orderBy('name')
                ->get(),
            'canCreate' => $this->can('create'),
            'canUpdate' => $this->can('update'),
        ]);
    }

    public function createTemplate()
    {
        $this->authorizeAbility('create');

        return view($this->view . '.template-create', [
            'title' => __('assessment.template_create_title'),
            'categories' => AssessmentCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeTemplate(Request $request)
    {
        $this->authorizeAbility('create');
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'category_id' => ['required', 'string', 'exists:tenant.assessment_categories,id'],
            'code' => ['required', 'string', 'max:50', 'unique:tenant.assessment_templates,code'],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'definition' => ['required', 'json'],
        ]);
        $definition = json_decode($data['definition'], true);
        $this->validateTemplateDefinition($definition ?: []);

        $template = DB::connection('tenant')->transaction(function () use ($data, $definition) {
            $template = AssessmentTemplate::create([
                'category_id' => $data['category_id'],
                'code' => strtoupper($data['code']),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => 'published',
                'created_by' => auth()->id(),
                'published_at' => now(),
            ]);
            $version = AssessmentTemplateVersion::create([
                'template_id' => $template->id,
                'version' => 1,
                'status' => 'published',
                'effective_from' => now()->toDateString(),
                'published_at' => now(),
                'published_by' => auth()->id(),
            ]);

            $this->persistTemplateDefinition($version, $definition);

            return $template;
        });

        return redirect()->route($this->routeName . '.templates')
            ->with('success', __('assessment.template_saved', ['name' => $template->name]));
    }

    public function editTemplate($template)
    {
        $this->authorizeAbility('update');

        $record = AssessmentTemplate::with(['versions.sections.questions.options'])
            ->findOrFail($template);
        $version = $record->versions->sortByDesc('version')->first();

        return view($this->view . '.template-create', [
            'title' => __('assessment.template_edit_title'),
            'categories' => AssessmentCategory::where('is_active', true)->orderBy('name')->get(),
            'template' => $record,
            'definition' => json_encode(
                $this->buildTemplateDefinition($version),
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
            ),
        ]);
    }

    public function updateTemplate(Request $request, $template)
    {
        $this->authorizeAbility('update');
        $record = AssessmentTemplate::findOrFail($template);
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'category_id' => ['required', 'string', 'exists:tenant.assessment_categories,id'],
            'code' => ['required', 'string', 'max:50', 'unique:tenant.assessment_templates,code,' . $record->id],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'in:draft,published'],
            'definition' => ['required', 'json'],
        ]);
        $definition = json_decode($data['definition'], true);
        $this->validateTemplateDefinition($definition ?: []);

        DB::connection('tenant')->transaction(function () use ($record, $data, $definition) {
            $record->update([
                'category_id' => $data['category_id'],
                'code' => strtoupper($data['code']),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
                'published_at' => $data['status'] === 'published' ? now() : null,
            ]);

            $nextVersion = ((int) $record->versions()->max('version')) + 1;

            // Versi baru dibuat agar assessment lama tetap terikat pada definisi versi sebelumnya.
            $version = AssessmentTemplateVersion::create([
                'template_id' => $record->id,
                'version' => $nextVersion,
                'status' => $data['status'],
                'effective_from' => now()->toDateString(),
                'published_at' => $data['status'] === 'published' ? now() : null,
                'published_by' => auth()->id(),
            ]);

            $this->persistTemplateDefinition($version, $definition);
        });

        return redirect()->route($this->routeName . '.templates')
            ->with('success', __('assessment.template_updated', ['name' => $data['name']]));
    }

    /** Validasi struktur definisi template (sections/questions/options). */
    private function validateTemplateDefinition(array $definition): void
    {
        $validator = Validator::make($definition, [
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.code' => ['required', 'string', 'max:50'],
            'sections.*.name' => ['required', 'string', 'max:150'],
            'sections.*.name_id' => ['nullable', 'string', 'max:150'],
            'sections.*.name_en' => ['nullable', 'string', 'max:150'],
            'sections.*.name_ms' => ['nullable', 'string', 'max:150'],
            'sections.*.questions' => ['required', 'array', 'min:1'],
            'sections.*.questions.*.code' => ['required', 'string', 'max:100'],
            'sections.*.questions.*.label' => ['required', 'string', 'max:255'],
            'sections.*.questions.*.label_id' => ['nullable', 'string', 'max:255'],
            'sections.*.questions.*.label_en' => ['nullable', 'string', 'max:255'],
            'sections.*.questions.*.label_ms' => ['nullable', 'string', 'max:255'],
            'sections.*.questions.*.input_type' => ['required', 'in:text,textarea,number,date,datetime-local,select,radio,checkbox,boolean'],
            'sections.*.questions.*.options' => ['nullable', 'array'],
            'sections.*.questions.*.options.*.label' => ['required_with:sections.*.questions.*.options', 'string', 'max:150'],
            'sections.*.questions.*.options.*.value' => ['required_with:sections.*.questions.*.options', 'string', 'max:100'],
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
        foreach ($definition['sections'] as $sectionIndex => $section) {
            foreach ($section['questions'] as $questionIndex => $question) {
                if (in_array($question['input_type'], ['select', 'radio', 'checkbox'], true)
                    && empty($question['options'])) {
                    throw ValidationException::withMessages([
                        "definition.sections.{$sectionIndex}.questions.{$questionIndex}.options" => __('assessment.options_required'),
                    ]);
                }
            }
        }
    }

    /** Simpan sections/questions/options dari definisi ke sebuah versi template. */
    private function persistTemplateDefinition(AssessmentTemplateVersion $version, array $definition): void
    {
        foreach ($definition['sections'] as $sectionIndex => $sectionData) {
            $nameId = $sectionData['name_id'] ?? $sectionData['name'] ?? null;
            $section = AssessmentSection::create([
                'template_version_id' => $version->id,
                'code' => strtoupper($sectionData['code']),
                'name' => $sectionData['name'] ?? $nameId,
                'name_id' => $nameId,
                'name_en' => $sectionData['name_en'] ?? null,
                'name_ms' => $sectionData['name_ms'] ?? null,
                'description' => $sectionData['description'] ?? null,
                'sort_order' => $sectionIndex + 1,
                'is_repeatable' => (bool) ($sectionData['is_repeatable'] ?? false),
            ]);
            foreach ($sectionData['questions'] as $questionIndex => $questionData) {
                $questionLabelId = $questionData['label_id'] ?? $questionData['label'] ?? null;
                $question = AssessmentQuestion::create([
                    'section_id' => $section->id,
                    'code' => strtoupper($questionData['code']),
                    'label' => $questionData['label'] ?? $questionLabelId,
                    'label_id' => $questionLabelId,
                    'label_en' => $questionData['label_en'] ?? null,
                    'label_ms' => $questionData['label_ms'] ?? null,
                    'description' => $questionData['description'] ?? null,
                    'input_type' => $questionData['input_type'],
                    'data_type' => $questionData['data_type'] ?? 'string',
                    'unit' => $questionData['unit'] ?? null,
                    'placeholder' => $questionData['placeholder'] ?? null,
                    'is_required' => (bool) ($questionData['required'] ?? false),
                    'sort_order' => $questionIndex + 1,
                ]);
                foreach (($questionData['options'] ?? []) as $optionIndex => $optionData) {
                    AssessmentOption::create([
                        'question_id' => $question->id,
                        'label' => $optionData['label'],
                        'value' => $optionData['value'],
                        'sort_order' => $optionIndex + 1,
                    ]);
                }
            }
        }
    }

    /** Bangun definisi JSON dari versi template (untuk prefill builder saat edit). */
    private function buildTemplateDefinition(?AssessmentTemplateVersion $version): array
    {
        if (! $version) {
            return ['sections' => []];
        }

        return [
            'sections' => $version->sections->map(fn ($section) => [
                'code' => $section->code,
                'name' => $section->name_id ?: $section->name,
                'name_id' => $section->name_id ?: $section->name,
                'name_en' => $section->name_en,
                'name_ms' => $section->name_ms,
                'description' => $section->description,
                'questions' => $section->questions->map(fn ($question) => [
                    'code' => $question->code,
                    'label' => $question->label_id ?: ($question->label ?: $question->label_en),
                    'label_id' => $question->label_id ?: $question->label,
                    'label_en' => $question->label_en,
                    'label_ms' => $question->label_ms,
                    'description' => $question->description,
                    'placeholder' => $question->placeholder,
                    'input_type' => $question->input_type,
                    'required' => (bool) $question->is_required,
                    'options' => $question->options->map(fn ($option) => [
                        'label' => $option->label,
                        'value' => $option->value,
                    ])->values(),
                ])->values(),
            ])->values(),
        ];
    }

    private function patientsQuery()
    {
        $query = Pelanggan::query();
        $uuid = $this->activeMitraUuid();

        return $uuid ? $query->where('mitra_uuid', $uuid) : $query;
    }

    /**
     * Assessment yang sudah ada untuk pasien (pelanggan_id/patient_id) yang sama;
     * null bila belum ada.
     */
    private function findExistingAssessmentForPatient(Pelanggan $patient): ?PatientAssessment
    {
        return PatientAssessment::query()
            ->where(function ($q) use ($patient) {
                $q->where('pelanggan_id', $patient->id)
                    ->orWhere('patient_id', (string) $patient->id);
            })
            ->orderByDesc('assessment_date')
            ->first();
    }

    /** Pesan SweetAlert saat assessment pasien sudah terdaftar. */
    private function duplicateAssessmentMessage(Pelanggan $patient, PatientAssessment $existing): string
    {
        $label = trim(($patient->patient_number ?: $patient->id) . ' ' . $patient->name);

        return __('assessment.duplicate_assessment', [
            'patient' => $label,
            'number'  => $existing->assessment_number ?: $existing->id,
        ]);
    }

    private function activeMitraUuid(): ?string
    {
        if (app()->bound('active_mitra')) {
            return app('active_mitra')->uuid;
        }
        $mitraId = $this->user()?->mitra_id;

        return $mitraId ? Mitra::find($mitraId)?->uuid : null;
    }

    private function nextAssessmentNumber(): string
    {
        $prefix = 'ASM-' . now()->format('ymd');
        $last = PatientAssessment::where('assessment_number', 'like', $prefix . '-%')
            ->orderByDesc('assessment_number')
            ->value('assessment_number');
        $next = $last && preg_match('/-(\d+)$/', $last, $matches) ? (int) $matches[1] + 1 : 1;

        return $prefix . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
