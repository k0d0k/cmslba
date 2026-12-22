<?php

namespace Modules\Lba\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Cabang\Models\Cabang;
use Modules\ItemPemeriksaan\Models\ItemPemeriksaan;
use Modules\Lba\Models\LbaAnalysisJob;
use Modules\Lba\Models\LbaAnnotation;
use Modules\Lba\Models\LbaAssessment;
use Modules\Lba\Models\LbaAssessmentResult;
use Modules\Lba\Models\LbaDetection;
use Modules\Lba\Models\LbaExamination;
use Modules\Lba\Models\LbaExaminationAi;
use Modules\Lba\Models\LbaExaminationEvent;
use Modules\Lba\Models\LbaExaminationSample;
use Modules\Lba\Models\LbaExaminationStatus;
use Modules\Lba\Models\LbaImage;
use Modules\Mitra\Models\Mitra;
use Modules\PhaseProgram\Models\PhaseProgram;
use Modules\Sina\Services\SinaAssistantService;
use Modules\Sina\Services\SinaChatService;
use Modules\User\Models\User;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu Penilaian LBA (admin/lba_assessments).
 *
 * Menampilkan daftar pemeriksaan LBA yang sudah dimulai beserta tautan ke
 * halaman penilaian LBA (workspace penilaian). Alur pembuatan pemeriksaan
 * berada pada menu Pemeriksaan LBA (admin/lba_examinations).
 *
 * Route didaftarkan oleh LbaServiceProvider (Routes/web.php).
 */
class LbaAssessmentController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];
    protected string $model = LbaExamination::class;
    protected string $view = 'lba::admin.lba_assessments';
    protected string $routeName = 'admin.lba_assessments';
    protected string $menuKey = 'lba_assessments';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('lba.assessments');
    }

    /** Kolom tabel index (daftar pemeriksaan LBA). */
    protected function fields(): array
    {
        return [
            ['name' => 'no_urut', 'type' => 'text', 'label' => __('lba.no_urut')],
            ['name' => 'patient_id', 'type' => 'relation', 'label' => __('common.patient'),
                'relation' => ['model' => \Modules\Pelanggan\Models\Pelanggan::class, 'label' => 'name']],
            ['name' => 'branch_id', 'type' => 'relation', 'label' => __('common.branch'),
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'captured_at', 'type' => 'datetime', 'label' => __('lba.captured_at')],
            ['name' => 'operator_user_id', 'type' => 'relation', 'label' => __('lba.operator'),
                'relation' => ['model' => User::class, 'label' => 'name_with_role']],
            ['name' => 'status', 'type' => 'relation', 'label' => __('lba.status'),
                'relation' => ['name' => 'examinationStatus', 'model' => \Modules\Lba\Models\LbaExaminationStatus::class, 'label' => 'name']],
        ];
    }

    /** Filter index. Tanggal default = hari ini. */
    protected function filters(Request $request): array
    {
        $today = now()->toDateString();

        return [
            'branch_id'  => $request->input('branch_id'),
            'start_date' => $request->input('start_date', $today),
            'end_date'   => $request->input('end_date', $today),
        ];
    }

    /** Query daftar pemeriksaan LBA (berdasarkan tanggal pemeriksaan). */
    protected function query()
    {
        $filters = $this->filters(request());

        $query = LbaExamination::query()
            ->with(['patient', 'branch', 'operator', 'examinationStatus'])
            ->whereNotNull('no_urut')
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']));

        if (! empty($filters['start_date'])) {
            $query->where('captured_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (! empty($filters['end_date'])) {
            $query->where('captured_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $query->orderByDesc('no_urut');
    }

    public function index()
    {
        $this->authorizeAbility('view');

        return view($this->view . '.index', [
            'fields'        => $this->fields(),
            'routeName'     => $this->routeName,
            'title'         => $this->title(),
            'filters'       => $this->filters(request()),
            'filterCabangs' => Cabang::orderBy('name')->get(),
            'hiddenColumns' => $this->hiddenColumns,
        ]);
    }

    public function data()
    {
        $this->authorizeAbility('view');

        $dt = DataTables::eloquent($this->query())->addIndexColumn();

        $dt->editColumn('patient_id', fn ($row) => optional($row->patient)->name);
        $dt->editColumn('branch_id', fn ($row) => optional($row->branch)->name);
        $dt->editColumn('captured_at', fn ($row) => optional($row->captured_at)->format('d/m/Y H:i'));
        $dt->editColumn('operator_user_id', fn ($row) => optional($row->operator)->name);
        $dt->editColumn('status', fn ($row) => optional($row->examinationStatus)->name);

        // Pencarian kolom relasi (nama) alih-alih id.
        $dt->filterColumn('patient_id', fn ($q, $kw) => $q->whereHas('patient', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('branch_id', fn ($q, $kw) => $q->whereHas('branch', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('status', fn ($q, $kw) => $q->whereHas('examinationStatus', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        // Operator berada pada database pusat (users) → cari id yang cocok lalu filter whereIn.
        $dt->filterColumn('operator_user_id', function ($q, $kw) {
            $ids = User::where('name', 'like', "%{$kw}%")->pluck('id')->all();
            $q->whereIn('operator_user_id', $ids ?: ['__none__']);
        });

        $dt->addColumn('actions', function ($row) {
            return '<a href="' . route($this->routeName . '.review', $row->getRouteKey()) . '" class="btn btn-sm btn-primary">'
                . '<i data-lucide="clipboard-check"></i> ' . __('lba.review_title') . '</a>';
        });

        $dt->rawColumns(['actions']);

        return $dt->toJson();
    }

    /** Halaman penilaian LBA (read-only) untuk satu pemeriksaan. */
    public function review($examination)
    {
        $this->authorizeAbility('view');

        $examination = LbaExamination::with([
            'patient', 'branch', 'examinationStatus', 'operator',
            'latestAssessment.brand',
            'appointment.patient', 'appointment.branch', 'appointment.serviceType',
            'appointment.staffUser', 'appointment.status', 'appointment.event',
        ])->findOrFail($examination);

        // Riwayat perubahan status (lba_examination_events) beserta nama status dari
        // relasi `lba_examinations_status`, selaras dengan tab Status Pemeriksaan LBA.
        $statusNames = LbaExaminationStatus::orderBy('id')->pluck('name', 'id');
        $events = LbaExaminationEvent::with('actor')
            ->where('examination_id', $examination->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();

        // Hasil asesmen indikator (lba_assessments_results) untuk pemeriksaan ini.
        // Filter by examinations_id, patient_id, appointment_id.
        $assessmentResults = LbaAssessmentResult::with(['assessment', 'itemPemeriksaan', 'staffUser'])
            ->join('lba_examinations', 'lba_assessments_results.examinations_id', '=', 'lba_examinations.id')
            ->where('lba_assessments_results.examinations_id', $examination->id)
            ->where('lba_examinations.patient_id', $examination->patient_id)
            ->where('lba_examinations.appointment_id', $examination->appointment_id)
            ->select('lba_assessments_results.*')
            ->orderByDesc('lba_assessments_results.created_at')
            ->get();

        // Analisis AI: deteksi & pekerjaan analisis.
        $detections = LbaDetection::where('examination_id', $examination->id)
            ->orderByDesc('confidence')
            ->get();

        $jobs = LbaAnalysisJob::where('examination_id', $examination->id)
            ->orderByDesc('created_at')
            ->get();

        return view($this->view . '.review', [
            'title'        => __('lba.review_title'),
            'routeName'    => $this->routeName,
            'examination'  => $examination,
            'appointment'  => $examination->appointment,
            'patient'      => $examination->patient,
            'events'       => $events,
            'statusNames'  => $statusNames,
            'assessmentResults' => $assessmentResults,
            'detections'   => $detections,
            'jobs'         => $jobs,
            'selectedMitra' => $this->currentMitra(),
            'canCreate'    => $this->can('create'),
            'canUpdate'    => $this->can('update'),
        ]);
    }

    /**
     * Simpan (buat/perbarui) penilaian LBA untuk sebuah pemeriksaan.
     *
     * Bila `assessment_id` dikirim dan memang milik pemeriksaan ini, data penilaian
     * tersebut diperbarui; jika tidak, penilaian baru dibuat. Field yang disimpan
     * sama dengan yang ditampilkan pada kartu "Penilaian LBA" di halaman review.
     */
    public function saveAssessment(Request $request, $examination)
    {
        $examination = LbaExamination::findOrFail($examination);

        $data = $request->validate([
            'assessment_id'   => ['nullable', 'string'],
            'catalog_version' => ['required', 'string', 'max:255'],
            'status'          => ['nullable', 'string', 'max:255'],
            'program_phase'   => ['nullable', 'string', 'max:255'],
            'notes'           => ['nullable', 'string', 'max:5000'],
        ]);

        $assessment = null;
        if (! empty($data['assessment_id'])) {
            $assessment = LbaAssessment::where('examination_id', $examination->id)
                ->findOrFail($data['assessment_id']);
        }

        $this->authorizeAbility($assessment ? 'update' : 'create');

        if ($assessment) {
            $assessment->fill([
                'catalog_version' => $data['catalog_version'],
                'status'          => $data['status'] ?: 'draft',
                'program_phase'   => $data['program_phase'] ?: 'not_specified',
                'notes'           => $data['notes'] ?? null,
                'last_saved_at'   => now(),
            ])->save();
        } else {
            LbaAssessment::create([
                'examination_id'  => $examination->id,
                'catalog_version' => $data['catalog_version'],
                'mode'            => $examination->mode ?: 'manual',
                'status'          => $data['status'] ?: 'draft',
                'program_phase'   => $data['program_phase'] ?: 'not_specified',
                'notes'           => $data['notes'] ?? null,
                'assessed_by'     => auth()->id(),
                'last_saved_at'   => now(),
                'created_by'      => auth()->id(),
            ]);
        }

        return redirect()
            ->route($this->routeName . '.review', $examination->getRouteKey())
            ->with('success', __('lba.assessment_saved'));
    }

    /**
     * Simpan field "Observasi Mikroskopis oleh Operator" yang diisi operator
     * di Ruang Kerja Mikroskop. Data ini kemudian ditampilkan (read-only) pada
     * section MICROSCOPIC_OBSERVATION halaman create assessment dan disalin
     * ke assessment_answers saat assessment disimpan.
     */
    public function saveObservation(Request $request, $examination)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $data = $request->validate([
            'observation_area'              => ['nullable', 'string', 'max:5000'],
            'rbc_visual_description'        => ['nullable', 'string', 'max:5000'],
            'cell_distribution_description' => ['nullable', 'string', 'max:5000'],
            'visible_structure_description' => ['nullable', 'string', 'max:5000'],
            'motion_observation'            => ['nullable', 'string', 'max:5000'],
            'operator_observation'          => ['nullable', 'string', 'max:5000'],
        ]);

        $examination->fill($data)->save();

        return response()->json(['ok' => true]);
    }

    /**
     * Simpan data pengambilan sampel (lba_examinations_sample) untuk sebuah
     * pemeriksaan. Satu pemeriksaan memiliki satu baris sampel.
     */
    public function saveSample(Request $request, $examination)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $data = $request->validate([
            'sample_type'        => ['nullable', 'string', 'max:255'],
            'collection_site'    => ['nullable', 'string', 'max:255'],
            'collected_at'       => ['nullable', 'date'],
            'preparation_method' => ['nullable', 'string', 'max:255'],
            'notes'              => ['nullable', 'string', 'max:5000'],
        ]);

        $sample = LbaExaminationSample::firstOrNew(['examination_id' => $examination->id]);

        foreach (['sample_type', 'preparation_method', 'notes'] as $field) {
            $sample->{$field} = $data[$field] ?? null;
        }
        // Lokasi pengambilan: admin_mitra/pemilik_mitra bebas memilih salah satu
        // cabang; role lain mengikuti cabang yang sedang login.
        if ($this->canPickSampleBranch()) {
            $options = $this->sampleBranchOptions()->pluck('name')->all();
            $site = $data['collection_site'] ?? null;
            $sample->collection_site = in_array($site, $options, true)
                ? $site
                : ($options[0] ?? $this->resolveSampleSite());
        } else {
            $sample->collection_site = $this->resolveSampleSite() ?: ($data['collection_site'] ?? null);
        }
        $sample->collected_at = $data['collected_at'] ?? null;
        $sample->collected_by = auth()->id();

        $sample->save();

        return response()->json([
            'ok'     => true,
            'sample' => [
                'sample_type'        => $sample->sample_type,
                'collection_site'    => $sample->collection_site,
                'collected_at'       => optional($sample->collected_at)->format('Y-m-d'),
                'collected_at_label' => optional($sample->collected_at)->format('d/m/Y'),
                'preparation_method' => $sample->preparation_method,
                'notes'              => $sample->notes,
            ],
        ]);
    }

    /**
     * Ubah status pemeriksaan LBA (`lba_examinations.status`) dan catat
     * perubahannya ke `lba_examination_events`. Status mengacu ke master
     * `lba_examinations_status` (default 1 = Terjadwal).
     */
    public function saveStatus(Request $request, $examination)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $data = $request->validate([
            'status' => ['required', 'integer'],
            'note'   => ['nullable', 'string', 'max:2000'],
        ]);

        $status = LbaExaminationStatus::find($data['status']);
        if (! $status) {
            return response()->json(['ok' => false, 'message' => __('lba.ws_status_save_error')], 422);
        }

        $fromId = (int) ($examination->status ?: LbaExamination::STATUS_SCHEDULED_ID);
        $toId = (int) $status->id;

        // Status tidak berubah: tidak perlu menulis audit baru.
        if ($fromId === $toId) {
            return response()->json([
                'ok'        => true,
                'unchanged' => true,
                'message'   => __('lba.ws_status_no_change'),
            ]);
        }

        $examination->status = $toId;
        $examination->save();

        $event = LbaExaminationEvent::create([
            'examination_id' => $examination->id,
            'from_status'    => (string) $fromId,
            'to_status'      => (string) $toId,
            'actor_id'       => auth()->id(),
            'note'           => $data['note'] ?? null,
            'occurred_at'    => now(),
        ]);

        return response()->json([
            'ok'          => true,
            'unchanged'   => false,
            'status_id'   => $toId,
            'status_name' => $status->name,
            'message'     => __('lba.ws_status_saved'),
            'event'       => [
                'id'   => $event->id,
                'from' => optional(LbaExaminationStatus::find($fromId))->name,
                'to'   => $status->name,
                'actor' => optional(auth()->user())->name,
                'note' => $data['note'] ?? null,
                'at'   => optional($event->occurred_at)->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Simpan hasil indikator (item pemeriksaan) untuk sebuah asesmen/pemeriksaan.
     *
     * Bila `result_id` dikirim dan memang milik pemeriksaan ini, data hasil
     * diperbarui; jika tidak, hasil baru dibuat. Hasil disimpan ke tabel
     * `lba_assessments_results` yang memuat item_pemeriksaans_id, result,
     * note, dan staff_user_id.
     */
    public function saveResult(Request $request, $examination)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $data = $request->validate([
            'result_id'           => ['nullable', 'string'],
            'assessments_id'      => ['nullable', 'string'],
            'item_pemeriksaans_id' => ['required', 'integer'],
            'result'              => ['nullable', 'string', 'max:255'],
            'note'                => ['nullable', 'string', 'max:5000'],
        ]);

        $result = null;
        if (! empty($data['result_id'])) {
            $result = LbaAssessmentResult::where('examinations_id', $examination->id)
                ->findOrFail($data['result_id']);
        }

        // Pastikan assessments_id (bila dikirim) memang milik pemeriksaan ini.
        $assessmentsId = $data['assessments_id'] ?? null;
        if ($assessmentsId) {
            LbaAssessment::where('examination_id', $examination->id)
                ->findOrFail($assessmentsId);
        }

        // Cegah duplikasi: satu indikator hanya boleh tercatat sekali untuk
        // kombinasi asesmen + pemeriksaan yang sama.
        $existing = LbaAssessmentResult::where('examinations_id', $examination->id)
            ->where('assessments_id', $assessmentsId)
            ->where('item_pemeriksaans_id', $data['item_pemeriksaans_id'])
            ->first();

        $payload = [
            'assessments_id'       => $assessmentsId,
            'item_pemeriksaans_id' => $data['item_pemeriksaans_id'],
            'result'               => $data['result'] ?? null,
            // Default saat menyimpan hasil: belum dinilai.
            // rate=1, rate_by, rate_date di-set saat user klik tombol "Nilai".
            'rate'                 => 0,
            'rate_by'              => '0',
            'rate_date'            => null,
            'note'                 => $data['note'] ?? null,
            'staff_user_id'        => auth()->id(),
        ];

        if ($result) {
            // Mode edit: bila baris lain sudah memakai indeks yang sama,
            // hapus agar tidak terjadi duplikasi.
            if ($existing && $existing->id !== $result->id) {
                $existing->delete();
            }
            $result->fill($payload)->save();
        } elseif ($existing) {
            // Sudah ada (indeks sama) → perbarui, jangan buat baris baru.
            $existing->fill($payload)->save();
            $result = $existing;
        } else {
            $result = LbaAssessmentResult::create($payload + [
                'examinations_id' => $examination->id,
            ]);
        }

        $result->load(['assessment', 'itemPemeriksaan', 'staffUser']);

        return response()->json([
            'ok'     => true,
            'result' => [
                'id'                  => $result->id,
                'assessments_id'      => $result->assessments_id,
                'examinations_id'     => $result->examinations_id,
                'item_pemeriksaans_id' => $result->item_pemeriksaans_id,
                'item_pemeriksaan_name' => optional($result->itemPemeriksaan)->name,
                'result'              => $result->result,
                'rate'                => (int) $result->rate,
                'rate_by'             => $result->rate_by,
                'rate_by_name'        => $this->rateByName($result->rate_by),
                'rate_date'           => optional($result->rate_date)->format('d/m/Y H:i'),
                'note'                => $result->note,
                'staff_user_id'       => $result->staff_user_id,
                'staff_user_name'     => optional($result->staffUser)->name,
                'created_at'          => optional($result->created_at)->format('d/m/Y H:i'),
            ],
        ]);
    }

    /** Hapus hasil indikator (lba_assessments_results) pada sebuah pemeriksaan. */
    public function destroyResult($examination, $result)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $result = LbaAssessmentResult::where('examinations_id', $examination->id)
            ->findOrFail($result);

        $result->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Tandai hasil indikator sebagai "sudah dinilai".
     *
     * Set rate=1, rate_by=user yang login, dan rate_date=now().
     */
    public function rateResult($examination, $result)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $result = LbaAssessmentResult::where('examinations_id', $examination->id)
            ->findOrFail($result);

        $result->fill([
            'rate'      => 1,
            'rate_by'   => (string) (auth()->id() ?? 0),
            'rate_date' => now(),
        ])->save();

        return response()->json([
            'ok'   => true,
            'rate' => (int) $result->rate,
            'rate_by'      => $result->rate_by,
            'rate_by_name' => $this->rateByName($result->rate_by),
            'rate_date'    => optional($result->rate_date)->format('d/m/Y H:i'),
        ]);
    }

    /** Nama user yang menilai berdasarkan rate_by (user id). */
    private function rateByName($rateBy): string
    {
        if (blank($rateBy) || $rateBy === '0') {
            return '-';
        }
        return optional(\Modules\User\Models\User::find($rateBy))->name ?: '-';
    }

    /**
     * Simpan Fase Program & Merek (brand) pada asesmen pemeriksaan.
     *
     * Fase program bersumber dari tabel `phase_programs`, sedangkan merek
     * bersumber dari relasi mitra → `mitra_brands` (brands). Nilai disimpan ke
     * asesmen terbaru (`lba_assessments.program_phase` & `brand_id`); bila belum
     * ada asesmen, dibuatkan asesmen draf baru.
     */
    public function saveProgramPhase(Request $request, $examination)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $data = $request->validate([
            'program_phase' => ['nullable', 'string', 'max:255'],
            'brand_id'      => ['nullable', 'string', 'max:255'],
        ]);

        $assessment = LbaAssessment::where('examination_id', $examination->id)
            ->latest('created_at')
            ->first();

        if ($assessment) {
            $assessment->fill([
                'program_phase' => $data['program_phase'] ?: 'not_specified',
                'brand_id'      => $data['brand_id'] ?: null,
                'last_saved_at' => now(),
            ])->save();
        } else {
            LbaAssessment::create([
                'examination_id'  => $examination->id,
                'catalog_version' => 'default',
                'mode'            => $examination->mode ?: 'manual',
                'status'          => 'draft',
                'program_phase'   => $data['program_phase'] ?: 'not_specified',
                'brand_id'        => $data['brand_id'] ?: null,
                'assessed_by'     => auth()->id(),
                'last_saved_at'   => now(),
                'created_by'      => auth()->id(),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Jalankan analisis AI (SINA) atas data Ruang Kerja pemeriksaan.
     *
     * Berperilaku sama persis dengan /admin/sina/chat: memakai konfigurasi
     * penyedia SINA milik mitra (admin/sina) dan sesi akun berbasis email user
     * yang login (auto-register), lalu memotong kredit SINA milik mitra.
     *
     * Prompt/datanya dibangun dari tab "Observasi Mikroskop" (kolom observasi
     * pada lba_examinations) dan tab "Hasil Asesmen Indikator"
     * (lba_assessments_results).
     */
    public function generateAiAnalysis(Request $request, $examination, SinaAssistantService $assistant)
    {
        $this->authorizeAbility('view');

        $examination = LbaExamination::with(['patient', 'branch'])->findOrFail($examination);

        $mitra = $this->currentMitra();
        if (! $mitra) {
            return response()->json(['ok' => false, 'error' => __('lba.ws_ai_no_mitra')], 422);
        }

        $data = $request->validate([
            'model' => ['nullable', 'string', 'max:255'],
        ]);

        $results = LbaAssessmentResult::with(['itemPemeriksaan'])
            ->where('examinations_id', $examination->id)
            ->orderByDesc('created_at')
            ->get();

        $messages = $this->buildAiPrompt($examination, $results);

        $result = $assistant->analyze($mitra, auth()->user(), $messages, $data['model'] ?? null, 'sina-analysis');

        if (! $result['ok']) {
            return response()->json(
                ['ok' => false, 'error' => $result['error']],
                $result['status'] >= 400 ? min(502, $result['status']) : 502
            );
        }

        // Simpan hasil generate AI agar tetap tampil di tab Analisis AI.
        $record = LbaExaminationAi::create([
            'examination_id' => $examination->id,
            'patient_id'     => $examination->patient_id,
            'provider'       => 'sina',
            'model_name'     => $result['model'],
            'prompt'         => collect($messages)->pluck('content')->implode("\n\n"),
            'content'        => $result['content'],
            'usage'          => $result['usage'],
            'credits'        => $result['billing']['credits'] ?? null,
            'balance_after'  => $result['billing']['balance'] ?? null,
            'requested_by'   => auth()->id(),
        ]);

        return response()->json([
            'ok'      => true,
            'id'      => $record->id,
            'content' => $result['content'],
            'usage'   => $result['usage'],
            'model'   => $result['model'],
            'billing' => $result['billing'],
            'created_at' => optional($record->created_at)->format('d/m/Y H:i'),
            'requested_by_name' => optional(auth()->user())->name,
        ]);
    }

    /**
     * Simpan hasil percakapan SINA (tab Analisis AI) ke `lba_examinations_ai`.
     *
     * Dipakai oleh widget chat SINA pada Ruang Kerja: setiap balasan SINA
     * dimasukkan ke riwayat Analisis AI pemeriksaan ini.
     */
    public function saveAiChat(Request $request, $examination)
    {
        $this->authorizeAbility('view');

        $examination = LbaExamination::findOrFail($examination);

        $data = $request->validate([
            'model'   => ['nullable', 'string', 'max:255'],
            'prompt'  => ['nullable', 'string', 'max:20000'],
            'content' => ['required', 'string'],
            'usage'   => ['nullable', 'array'],
            'credits' => ['nullable', 'integer'],
            'balance' => ['nullable', 'integer'],
        ]);

        $record = LbaExaminationAi::create([
            'examination_id' => $examination->id,
            'patient_id'     => $examination->patient_id,
            'provider'       => 'sina',
            'model_name'     => $data['model'] ?? null,
            'prompt'         => $data['prompt'] ?? null,
            'content'        => $data['content'],
            'usage'          => $data['usage'] ?? null,
            'credits'        => $data['credits'] ?? null,
            'balance_after'  => $data['balance'] ?? null,
            'requested_by'   => auth()->id(),
        ]);

        return response()->json([
            'ok'     => true,
            'record' => [
                'id'                => $record->id,
                'model_name'        => $record->model_name,
                'content'           => $record->content,
                'credits'           => $record->credits,
                'balance_after'     => $record->balance_after,
                'created_at'        => optional($record->created_at)->format('d/m/Y H:i'),
                'requested_by_name' => optional(auth()->user())->name,
            ],
        ]);
    }

    /**
     * Bangun pesan (system + user) untuk analisis AI berdasarkan data tab
     * "Observasi Mikroskop" dan "Hasil Asesmen Indikator".
     *
     * @param  \Illuminate\Support\Collection<int, LbaAssessmentResult>  $results
     * @return array<int, array{role:string, content:string}>
     */
    protected function buildAiPrompt(LbaExamination $examination, $results): array
    {
        $context = [
            __('lba.ws_id_examination') => $examination->no_urut ?: $examination->id,
            __('lba.patient')           => optional($examination->patient)->name ?: '-',
            __('lba.branch')            => optional($examination->branch)->name ?: '-',
            __('lba.instrument')        => $examination->instrument ?: '-',
            __('lba.magnification')     => $examination->magnification ?: '-',
        ];
        $contextLines = [];
        foreach ($context as $label => $value) {
            $contextLines[] = '- ' . $label . ': ' . $value;
        }

        $observation = [
            __('lba.ws_observation_area')     => $examination->observation_area,
            __('lba.ws_rbc_visual')           => $examination->rbc_visual_description,
            __('lba.ws_cell_distribution')    => $examination->cell_distribution_description,
            __('lba.ws_visible_structure')    => $examination->visible_structure_description,
            __('lba.ws_motion_observation')   => $examination->motion_observation,
            __('lba.ws_operator_observation') => $examination->operator_observation,
        ];
        $observationLines = [];
        foreach ($observation as $label => $value) {
            $observationLines[] = '- ' . $label . ': ' . (filled($value) ? $value : '-');
        }

        $resultLines = [];
        foreach ($results as $r) {
            $resultLines[] = '- ' . (optional($r->itemPemeriksaan)->name ?: ('#' . $r->item_pemeriksaans_id))
                . ' | ' . __('lba.ws_results_result') . ': ' . ($r->result ?: '-')
                . ' | ' . __('lba.ws_results_note') . ': ' . ($r->note ?: '-');
        }
        if (empty($resultLines)) {
            $resultLines[] = '- (' . __('lba.ws_ai_empty_data') . ')';
        }

        $user = __('lba.ws_ai_prompt_intro') . "\n\n"
            . __('lba.ws_ai_section_context') . "\n" . implode("\n", $contextLines) . "\n\n"
            . __('lba.ws_ai_section_observation') . "\n" . implode("\n", $observationLines) . "\n\n"
            . __('lba.ws_ai_section_results') . "\n" . implode("\n", $resultLines);

        return [
            ['role' => 'system', 'content' => __('lba.ws_ai_system_prompt')],
            ['role' => 'user', 'content' => $user],
        ];
    }

    /**
     * Ruang Kerja Mikroskop LBA (clone halaman "workspace") untuk satu pemeriksaan.
     *
     * Menampilkan citra mikroskop dengan penggeseran/zoom, alat anotasi
     * (titik/persegi/poligon), penangkapan kamera langsung, serta panel metadata
     * gambar dan analisis AI. Data anotasi & deteksi dikirim sebagai JSON lalu
     * dirender oleh skrip pada view (tanpa Alpine.js — mengikuti tumpukan repo).
     */
    public function workspace($examination, SinaChatService $chatService)
    {
        $this->authorizeAbility('view');

        $examination = LbaExamination::with([
                'patient', 'branch', 'examinationStatus', 'operator',
                'appointment.patient', 'appointment.branch', 'appointment.serviceType',
                'appointment.staffUser', 'appointment.status', 'appointment.event',
            ])
            ->findOrFail($examination);

        $images = $examination->images()
            ->orderBy('created_at')
            ->get();

        $annotations = LbaAnnotation::where('examination_id', $examination->id)
            ->orderBy('created_at')
            ->get();

        $detections = LbaDetection::where('examination_id', $examination->id)
            ->orderByDesc('confidence')
            ->get();

        $jobs = LbaAnalysisJob::where('examination_id', $examination->id)
            ->orderByDesc('created_at')
            ->get();

        // Hasil analisis AI (SINA) yang tersimpan untuk pemeriksaan ini.
        $aiResults = LbaExaminationAi::with('requester')
            ->where('examination_id', $examination->id)
            ->orderByDesc('created_at')
            ->get();
        // Asesmen LBA untuk pemeriksaan ini (beserta relasi examination & brand).
        $assessments = LbaAssessment::with(['examination', 'brand'])
            ->where('examination_id', $examination->id)
            ->orderByDesc('created_at')
            ->get();

        // Daftar indikator (item pemeriksaan) untuk select2 pencarian.
        $itemPemeriksaans = ItemPemeriksaan::where('is_active', 1)
            ->orderBy('name')
            ->get();

        // Hasil indikator yang sudah dicatat untuk pemeriksaan ini.
        // Filtered by examinations_id, patient_id, and appointment_id (join to
        // lba_examinations karena lba_assessments_results hanya menyimpan
        // examinations_id).
        $results = LbaAssessmentResult::with(['assessment', 'itemPemeriksaan', 'staffUser'])
            ->join('lba_examinations', 'lba_assessments_results.examinations_id', '=', 'lba_examinations.id')
            ->where('lba_assessments_results.examinations_id', $examination->id)
            ->where('lba_examinations.patient_id', $examination->patient_id)
            ->where('lba_examinations.appointment_id', $examination->appointment_id)
            ->select('lba_assessments_results.*')
            ->orderByDesc('lba_assessments_results.created_at')
            ->get();

        // Asesmen terbaru (untuk nilai Fase Program & Merek saat ini).
        $currentAssessment = $assessments->first();

        // Daftar Fase Program (tabel phase_programs) untuk pilihan.
        $phasePrograms = PhaseProgram::where('is_active', 1)
            ->orderBy('name')
            ->get();

        // Merek milik mitra aktif (relasi mitra → mitra_brands → brands).
        $mitra = $this->currentMitra();
        // Konfigurasi penyedia SINA mitra (dipakai widget chat pada tab Analisis AI).
        $sinaConfig = $mitra ? $chatService->configFor($mitra) : null;
        $mitraBrands = $mitra
            ? $mitra->brands()->orderBy('name')->get()
            : collect();
        // Bila mitra belum punya merek terdaftar, tampilkan seluruh merek aktif.
        if ($mitraBrands->isEmpty()) {
            $mitraBrands = \Modules\Brand\Models\Brand::where('is_active', 1)
                ->orderBy('name')
                ->get();
        }

        // Data pengambilan sampel (lba_examinations_sample).
        $sample = LbaExaminationSample::where('examination_id', $examination->id)->first();

        // Lokasi pengambilan: admin_mitra/pemilik_mitra dapat memilih salah satu
        // cabang yang tersedia; role lain hanya mengikuti cabang yang login.
        $sampleBranches = $this->sampleBranchOptions();
        $sampleDefaultSite = $this->resolveSampleSite() ?: optional($examination->branch)->name;
        $sampleSite = $sampleBranches->isNotEmpty()
            ? (optional($sample)->collection_site ?: $sampleDefaultSite)
            : $sampleDefaultSite;

        // Status pemeriksaan: `lba_examinations.status` berelasi ke master
        // `lba_examinations_status` (default 1 = Terjadwal). Riwayat perubahan
        // tercatat di `lba_examination_events`.
        $statuses = LbaExaminationStatus::orderBy('id')->get();
        $statusNames = $statuses->pluck('name', 'id');
        $currentStatusId = (int) ($examination->status ?: LbaExamination::STATUS_SCHEDULED_ID);
        $statusEvents = LbaExaminationEvent::with('actor')
            ->where('examination_id', $examination->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();

        // Data yang dirender klien: gambar, anotasi (provenance=human) & deteksi (AI).
        $config = [
            'examinationId'   => $examination->id,
            'canAnnotate'     => $this->can('update'),
            'totalIndicators' => $itemPemeriksaans->count(),
            'csrf'            => csrf_token(),
            'urls'          => [
                'annotationStore'   => route($this->routeName . '.annotations.store', $examination->getRouteKey()),
                'annotationUpdate'  => route($this->routeName . '.annotations.update', [$examination->getRouteKey(), '__ID__']),
                'annotationDestroy' => route($this->routeName . '.annotations.destroy', [$examination->getRouteKey(), '__ID__']),
                'imageStore'        => route($this->routeName . '.images.store', $examination->getRouteKey()),
                'observationStore'  => route($this->routeName . '.observation.save', $examination->getRouteKey()),
                'sampleStore'       => route($this->routeName . '.sample.save', $examination->getRouteKey()),
                'resultStore'       => route($this->routeName . '.results.store', $examination->getRouteKey()),
                'resultDestroy'     => route($this->routeName . '.results.destroy', [$examination->getRouteKey(), '__ID__']),
                'resultRate'        => route($this->routeName . '.results.rate', [$examination->getRouteKey(), '__ID__']),
                'programStore'      => route($this->routeName . '.program.save', $examination->getRouteKey()),
                'aiGenerate'        => route($this->routeName . '.ai.generate', $examination->getRouteKey()),
                'aiChatSave'        => route($this->routeName . '.ai.chat.save', $examination->getRouteKey()),
                'statusStore'       => route($this->routeName . '.status.save', $examination->getRouteKey()),
            ],
            'observation' => [
                'observation_area'              => $examination->observation_area,
                'rbc_visual_description'        => $examination->rbc_visual_description,
                'cell_distribution_description' => $examination->cell_distribution_description,
                'visible_structure_description' => $examination->visible_structure_description,
                'motion_observation'            => $examination->motion_observation,
                'operator_observation'          => $examination->operator_observation,
            ],
            'sample' => [
                'sample_type'        => optional($sample)->sample_type ?? '',
                'collection_site'    => $sampleSite ?: (optional($sample)->collection_site ?? ''),
                'collected_at'       => optional(optional($sample)->collected_at)->format('Y-m-d') ?? '',
                'preparation_method' => optional($sample)->preparation_method ?? '',
                'notes'              => optional($sample)->notes ?? '',
            ],
            'status' => [
                'current' => $currentStatusId,
                'options' => $statuses->map(fn (LbaExaminationStatus $s) => [
                    'id'   => (int) $s->id,
                    'name' => $s->name,
                ])->values(),
            ],
            'labels' => [
                'sourceManual' => __('lba.source_manual_import'),
                'sourceCamera' => __('lba.source_camera'),
                'sourceUpload' => __('lba.source_upload'),
                'badgeAi'      => __('lba.ws_badge_ai'),
                'badgeHuman'   => __('lba.ws_badge_human'),
                'type'         => [
                    'point'     => __('lba.ws_tool_point'),
                    'rectangle' => __('lba.ws_tool_rectangle'),
                    'polygon'   => __('lba.ws_tool_polygon'),
                ],
                'annotationEmpty' => __('lba.ws_annotation_empty'),
                'aiEmpty'         => __('lba.ws_ai_suggestions_empty'),
                'aiJobsEmpty'     => __('lba.ws_ai_jobs_empty'),
                'selectedNone'    => __('lba.ws_selected_none'),
                'selectedEditing' => __('lba.ws_selected_editing'),
                'imageAlt'        => __('lba.ws_image_alt'),
                'captureDenied'   => __('lba.ws_capture_denied'),
                'captureNotFound' => __('lba.ws_capture_not_found'),
                'captureGeneric'  => __('lba.ws_capture_generic'),
                'uploading'       => __('lba.ws_uploading'),
                'instrumentFallback' => __('lba.instrument'),
                'uploadFileRequired' => __('lba.ws_upload_file_required'),
                'uploadError'        => __('lba.ws_upload_error'),
                'observation' => [
                    'title'        => __('lba.ws_observation_title'),
                    'hint'         => __('lba.ws_observation_hint'),
                    'area'         => __('lba.ws_observation_area'),
                    'rbc'          => __('lba.ws_rbc_visual'),
                    'distribution' => __('lba.ws_cell_distribution'),
                    'structure'    => __('lba.ws_visible_structure'),
                    'motion'       => __('lba.ws_motion_observation'),
                    'operator'     => __('lba.ws_operator_observation'),
                    'save'         => __('lba.ws_observation_save'),
                    'saved'        => __('lba.ws_observation_saved'),
                    'saveError'    => __('lba.ws_observation_save_error'),
                ],
                'sample' => [
                    'title'     => __('lba.ws_sample_title'),
                    'hint'      => __('lba.ws_sample_hint'),
                    'save'      => __('lba.ws_sample_save'),
                    'saved'     => __('lba.ws_sample_saved'),
                    'saveError' => __('lba.ws_sample_save_error'),
                ],
                'status' => [
                    'saved'       => __('lba.ws_status_saved'),
                    'saving'      => __('lba.ws_status_saving'),
                    'saveError'   => __('lba.ws_status_save_error'),
                    'noChange'    => __('lba.ws_status_no_change'),
                    'savedFrom'   => __('lba.ws_status_saved_from'),
                    'empty'       => __('lba.ws_status_events_empty'),
                    'actorSystem' => __('lba.ws_status_actor_system'),
                ],
                'resultIndicatorRequired' => __('lba.ws_results_indicator_required'),
                'resultColorRequired'     => __('lba.ws_results_color_required'),
                'resultSaved'             => __('lba.ws_results_saved'),
                'resultUpdated'           => __('lba.ws_results_updated'),
                'resultSaveError'         => __('lba.ws_results_save_error'),
                'resultEdit'              => __('lba.ws_results_edit'),
                'resultUpdate'            => __('lba.ws_results_update'),
                'resultDelete'            => __('lba.ws_results_delete'),
                'resultDeleted'           => __('lba.ws_results_deleted'),
                'resultDeleteError'       => __('lba.ws_results_delete_error'),
                'resultDeleteConfirm'     => __('lba.ws_results_delete_confirm'),
                'resultDeleteConfirmText' => __('lba.ws_results_delete_confirm_text'),
                'resultDeleteYes'         => __('lba.ws_results_delete_yes'),
                'resultDeleteNo'          => __('lba.ws_results_delete_no'),
                'resultEditing'           => __('lba.ws_results_editing'),
                'resultRate'              => __('lba.ws_results_rate'),
                'resultRated'             => __('lba.ws_results_rated'),
                'resultRateError'         => __('lba.ws_results_rate_error'),
                'resultRateConfirm'       => __('lba.ws_results_rate_confirm'),
                'resultRateConfirmText'   => __('lba.ws_results_rate_confirm_text'),
                'resultRateYes'           => __('lba.ws_results_rate_yes'),
                'resultRateNo'            => __('lba.ws_results_rate_no'),
                'resultRateBy'            => __('lba.ws_results_rate_by'),
                'resultNotYetRated'       => __('lba.ws_results_not_yet_rated'),
                'resultEmpty'             => __('lba.ws_results_empty'),
                'resultSummaryHijau'      => __('lba.ws_results_summary_hijau'),
                'resultSummaryKuning'     => __('lba.ws_results_summary_kuning'),
                'resultSummaryMerah'      => __('lba.ws_results_summary_merah'),
                'resultSummaryUnrated'    => __('lba.ws_results_summary_unrated'),
                'resultSummaryHint'       => __('lba.ws_results_summary_hint'),
                'programSaved'            => __('lba.ws_program_saved'),
                'programSaveError'        => __('lba.ws_program_save_error'),
                'aiGenerate'              => __('lba.ws_ai_generate'),
                'aiGenerating'            => __('lba.ws_ai_generating'),
                'aiResultTitle'           => __('lba.ws_ai_result_title'),
                'aiError'                 => __('lba.ws_ai_error'),
                'aiMeta'                  => __('lba.ws_ai_meta'),
            ],
            'images' => $images->map(fn (LbaImage $image) => $this->imagePayload($image))->values(),
            'annotations' => $annotations->map(fn (LbaAnnotation $a) => $this->annotationPayload($a))->values(),
            'detections' => $detections->map(fn (LbaDetection $d) => [
                'id'         => $d->id,
                'image_id'   => $d->image_id,
                'label'      => $d->label ?: '-',
                'confidence' => $d->confidence,
                'geometry'   => $d->geometry,
                'provenance' => $d->provenance,
                'model_name' => $d->model_name,
            ])->values(),
            'jobs' => $jobs->map(fn (LbaAnalysisJob $j) => [
                'id'         => $j->id,
                'image_id'   => $j->image_id,
                'status'     => $j->status,
                'provider'   => $j->provider,
                'model_name' => $j->model_name,
            ])->values(),
            'aiResults' => $aiResults->map(fn (LbaExaminationAi $a) => [
                'id'                => $a->id,
                'model_name'        => $a->model_name,
                'content'           => $a->content,
                'credits'           => $a->credits,
                'balance_after'     => $a->balance_after,
                'created_at'        => optional($a->created_at)->format('d/m/Y H:i'),
                'requested_by_name' => optional($a->requester)->name,
            ])->values(),
        ];

        return view($this->view . '.workspace', [
            'title'            => __('lba.workspace_title'),
            'routeName'        => $this->routeName,
            'examination'      => $examination,
            'patient'          => $examination->patient,
            'appointment'      => $examination->appointment,
            'modeLabels'       => ['manual' => __('lba.mode_manual'), 'ai' => __('lba.mode_ai'), 'hybrid' => __('lba.mode_hybrid')],
            'imageCount'       => $images->count(),
            'config'           => $config,
            'assessments'      => $assessments,
            'itemPemeriksaans' => $itemPemeriksaans,
            'results'          => $results,
            'currentAssessment' => $currentAssessment,
            'phasePrograms'    => $phasePrograms,
            'mitraBrands'      => $mitraBrands,
            'mitra'            => $mitra,
            'sinaConfig'       => $sinaConfig,
            'sampleBranches'   => $sampleBranches,
            'statuses'         => $statuses,
            'statusNames'      => $statusNames,
            'currentStatusId'  => $currentStatusId,
            'statusEvents'     => $statusEvents,
        ]);
    }

    /** Simpan anotasi baru (manual) pada sebuah gambar pemeriksaan. */
    public function storeAnnotation(Request $request, $examination)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $data = $request->validate([
            'image_id' => ['required', 'string'],
            'type'     => ['required', 'in:point,rectangle,polygon'],
            'geometry' => ['required', 'array'],
            'label'    => ['nullable', 'string', 'max:255'],
            'notes'    => ['nullable', 'string', 'max:5000'],
        ]);

        $image = LbaImage::where('examination_id', $examination->id)->findOrFail($data['image_id']);

        $annotation = LbaAnnotation::create([
            'examination_id' => $examination->id,
            'image_id'       => $image->id,
            'provenance'     => 'human',
            'type'           => $data['type'],
            'geometry'       => $data['geometry'],
            'label'          => $data['label'] ?? null,
            'notes'          => $data['notes'] ?? null,
            'actor_id'       => auth()->id(),
            'revision'       => 1,
        ]);

        return response()->json(['ok' => true, 'annotation' => $this->annotationPayload($annotation)]);
    }

    /** Perbarui label/catatan (dan opsional geometri) sebuah anotasi. */
    public function updateAnnotation(Request $request, $examination, $annotation)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);
        $annotation = LbaAnnotation::where('examination_id', $examination->id)->findOrFail($annotation);

        $data = $request->validate([
            'label'    => ['nullable', 'string', 'max:255'],
            'notes'    => ['nullable', 'string', 'max:5000'],
            'geometry' => ['nullable', 'array'],
        ]);

        $annotation->label = $data['label'] ?? null;
        $annotation->notes = $data['notes'] ?? null;
        if (! empty($data['geometry'])) {
            $annotation->geometry = $data['geometry'];
        }
        $annotation->actor_id = auth()->id();
        $annotation->revision = ((int) $annotation->revision) + 1;
        $annotation->save();

        return response()->json(['ok' => true, 'annotation' => $this->annotationPayload($annotation)]);
    }

    /** Hapus sebuah anotasi manual. */
    public function destroyAnnotation($examination, $annotation)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);
        $annotation = LbaAnnotation::where('examination_id', $examination->id)->findOrFail($annotation);
        $annotation->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Unggah gambar pemeriksaan (mis. tangkapan kamera langsung atau impor manual).
     * Mengikuti jalur intak privat yang sama: disimpan pada disk `public`, dihitung
     * checksum SHA-256 & dimensi, lalu dicatat ke `lba_images`.
     */
    public function storeImage(Request $request, $examination)
    {
        $this->authorizeAbility('update');

        $examination = LbaExamination::findOrFail($examination);

        $request->validate([
            'image'            => ['required', 'file', 'image', 'max:20480'],
            'source'           => ['nullable', 'in:manual_import,camera,upload'],
            'instrument_label' => ['nullable', 'string', 'max:255'],
            'magnification'    => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('image');
        $path = $file->store('lba/images/' . $examination->id, 'public');
        $absolute = Storage::disk('public')->path($path);

        $width = $height = null;
        if (is_file($absolute) && ($size = @getimagesize($absolute))) {
            $width = $size[0] ?? null;
            $height = $size[1] ?? null;
        }

        $image = LbaImage::create([
            'examination_id'   => $examination->id,
            'disk'             => 'public',
            'object_key'       => $path,
            'original_name'    => $file->getClientOriginalName(),
            'checksum'         => is_file($absolute) ? hash_file('sha256', $absolute) : hash('sha256', $path),
            'mime_type'        => $file->getClientMimeType() ?: 'image/jpeg',
            'width'            => $width,
            'height'           => $height,
            'size_bytes'       => $file->getSize(),
            'uploaded_by'      => auth()->id(),
            'source'           => $request->input('source', 'upload'),
            'captured_at'      => now(),
            'instrument_label' => $request->input('instrument_label') ?: $examination->instrument,
        ]);

        // Catat pembesaran pada pemeriksaan bila diberikan — ditampilkan pada
        // kartu "Pemeriksaan" ruang kerja mikroskop.
        if (! empty($request->input('magnification'))) {
            $examination->magnification = $request->input('magnification');
            $examination->save();
        }

        return response()->json([
            'ok'            => true,
            'image'         => $this->imagePayload($image),
            'magnification' => $examination->magnification,
        ]);
    }

    /** Sajikan berkas citra pemeriksaan dari disk penyimpanannya. */
    public function imageFile($image)
    {
        $this->authorizeAbility('view');

        $image = LbaImage::findOrFail($image);
        $disk = Storage::disk($image->disk ?: 'public');

        abort_unless($disk->exists($image->object_key), 404);

        return $disk->response($image->object_key, $image->original_name ?: 'image', [
            'Content-Type' => $image->mime_type ?: 'image/jpeg',
        ]);
    }

    /** Bentuk payload gambar untuk konsumsi klien. */
    protected function imagePayload(LbaImage $image): array
    {
        return [
            'id'               => $image->id,
            'url'              => route($this->routeName . '.image_file', $image->id),
            'width'            => $image->width ?: 1000,
            'height'           => $image->height ?: 1000,
            'source'           => $image->source ?: 'manual_import',
            'checksum'         => $image->checksum,
            'captured_at'      => optional($image->captured_at)->format('Y-m-d H:i'),
            'instrument_label' => $image->instrument_label,
        ];
    }

    /** Bentuk payload anotasi untuk konsumsi klien. */
    protected function annotationPayload(LbaAnnotation $annotation): array
    {
        return [
            'id'         => $annotation->id,
            'image_id'   => $annotation->image_id,
            'type'       => $annotation->type,
            'geometry'   => $annotation->geometry,
            'label'      => $annotation->label,
            'notes'      => $annotation->notes,
            'provenance' => $annotation->provenance ?: 'human',
            'revision'   => $annotation->revision,
        ];
    }

    /** Mitra aktif (binding `active_mitra`) atau mitra milik user yang login. */
    protected function currentMitra(): ?Mitra
    {
        if (app()->bound('active_mitra')) {
            return app('active_mitra');
        }

        $user = $this->user();

        return $user?->mitra_id ? Mitra::find($user->mitra_id) : null;
    }

    /** Apakah user boleh memilih cabang untuk lokasi pengambilan sampel. */
    protected function canPickSampleBranch(): bool
    {
        $user = $this->user();

        return $user && $user->hasAnyRole(['admin_mitra', 'pemilik_mitra']);
    }

    /** Daftar cabang yang boleh dipilih untuk lokasi pengambilan sampel. */
    protected function sampleBranchOptions()
    {
        if (! $this->canPickSampleBranch()) {
            return collect();
        }

        $query = Cabang::query()->orderBy('name');

        $user = $this->user();
        if ($user && ! $user->isPrincipal() && ($uuid = $this->currentMitra()?->uuid)) {
            $query->where('mitra_uuid', $uuid);
        }

        return $query->get();
    }

    /** Lokasi pengambilan sampel: nama cabang aktif (cabang yang sedang login). */
    protected function resolveSampleSite(): ?string
    {
        return optional($this->currentCabang())->name;
    }
}
