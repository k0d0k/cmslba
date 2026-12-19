@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="card">
        <div class="card-header flex items-center justify-between gap-3">
            <span>{{ $title }}</span>
            <div class="flex gap-2">
                <a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.index') }}"><i data-lucide="arrow-left"></i> {{ __('common.back') }}</a>
                @if($canCreate)
                    <a class="btn btn-primary btn-sm" href="{{ route('admin.assessments.templates.create') }}"><i data-lucide="plus"></i> {{ __('assessment.create_template') }}</a>
                @endif
            </div>
        </div>
        <div class="card-body space-y-4">
            @forelse($categories as $category)
                <section class="rounded-lg border border-slate-200">
                    <header class="flex items-center gap-2 border-b bg-slate-50 px-4 py-3 font-semibold">
                        @if($category->icon)<i data-lucide="{{ $category->icon }}"></i>@endif
                        {{ $category->name }} <span class="text-sm font-normal text-slate-500">({{ $category->code }})</span>
                    </header>
                    <div class="divide-y">
                        @forelse($category->templates as $template)
                            <article class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 class="font-medium">{{ $template->name }}</h2>
                                        <p class="text-sm text-slate-500">{{ $template->code }} · {{ $template->description ?: '-' }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="badge {{ $template->status === 'published' ? 'badge-success' : 'badge-secondary' }}">{{ $template->status }}</span>
                                        @if($canUpdate)
                                            <a class="btn btn-warning btn-sm" href="{{ route('admin.assessments.templates.edit', $template->id) }}"><i data-lucide="pencil"></i> {{ __('assessment.edit') }}</a>
                                        @endif
                                    </div>
                                </div>
                                @foreach($template->versions as $version)
                                    <div class="mt-3 rounded-md bg-slate-50 p-3">
                                        <div class="mb-2 text-sm font-medium">{{ __('assessment.version') }} {{ $version->version }} · {{ $version->status }}</div>
                                        <div class="space-y-3">
                                            @foreach($version->sections as $section)
                                                <div>
                                                    <div class="text-sm font-semibold">{{ $section->sort_order }}. {{ $section->translatedName() }}</div>
                                                    <ul class="ml-4 mt-1 list-disc text-sm text-slate-600">
                                                        @foreach($section->questions as $question)
                                                            <li>{{ $question->translatedLabel() }} <span class="text-xs text-slate-400">({{ $question->input_type }}{{ $question->is_required ? ', wajib' : '' }})</span></li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </article>
                        @empty
                            <p class="p-4 text-sm text-slate-400">{{ __('assessment.no_published_template') }}</p>
                        @endforelse
                    </div>
                </section>
            @empty
                <p class="text-sm text-slate-400">{{ __('assessment.no_published_template') }}</p>
            @endforelse
        </div>
    </div>
@endsection
