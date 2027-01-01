@php
    /**
     * Riwayat percakapan SINA AI per pasien (bersumber dari ai_usage_records:
     * kolom `prompt` = pertanyaan pengguna, `content` = jawaban SINA).
     *
     * Parameter @include:
     *  - $history (Collection<int, AiUsageRecord>)
     */
    $history = collect($history ?? []);
@endphp

<div class="mt-4">
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-slate-700">{{ __('sina.history_title') }}</h2>
        <span class="text-xs text-slate-400">{{ __('sina.history_count', ['count' => $history->count()]) }}</span>
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <div class="max-h-[28rem] overflow-y-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-40 px-3 py-2 text-left">{{ __('sina.th_time') }}</th>
                        <th class="px-3 py-2 text-left">{{ __('sina.th_prompt') }}</th>
                        <th class="px-3 py-2 text-left">{{ __('sina.th_answer') }}</th>
                        <th class="w-32 px-3 py-2 text-left">{{ __('sina.th_model') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $row)
                        <tr class="border-t border-slate-100 align-top">
                            <td class="px-3 py-2 text-xs text-slate-500">
                                {{ optional($row->recorded_at)->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-3 py-2 whitespace-pre-wrap text-slate-700">{{ $row->prompt ?: '-' }}</td>
                            <td class="px-3 py-2 whitespace-pre-wrap text-slate-700">{{ $row->content ?: '-' }}</td>
                            <td class="px-3 py-2 text-xs text-slate-500">{{ $row->model_name ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-6 text-center text-slate-400">{{ __('sina.history_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
