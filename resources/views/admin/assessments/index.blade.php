@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="card">
        <div class="card-header flex flex-wrap items-center justify-between gap-3">
            <span>{{ $title }}</span>
            <div class="flex gap-2">
                @if($canManageTemplates)
                    <a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.templates') }}"><i data-lucide="layers-3"></i> {{ __('assessment.manage_templates') }}</a>
                @endif
                @if($canCreate)
                    <a class="btn btn-primary btn-sm" href="{{ route('admin.assessments.create') }}"><i data-lucide="plus"></i> {{ __('assessment.new_assessment') }}</a>
                @endif
            </div>
        </div>
        <div class="card-body !p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b bg-slate-50 text-left text-slate-600">
                            <th class="p-3">{{ __('assessment.number') }}</th>
                            <th class="p-3">{{ __('assessment.patient') }}</th>
                            <th class="p-3">{{ __('assessment.template') }}</th>
                            <th class="p-3">{{ __('assessment.date') }}</th>
                            <th class="p-3">{{ __('common.status') }}</th>
                            <th class="p-3">{{ __('common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assessments as $assessment)
                            <tr class="border-b">
                                <td class="p-3 font-medium">{{ $assessment->assessment_number }}</td>
                                <td class="p-3">{{ optional($assessment->pelanggan)->name ?: optional($assessment->template)->name ?: '-' }}</td>
                                <td class="p-3">{{ optional($assessment->template)->name ?: '-' }}</td>
                                <td class="p-3">{{ optional($assessment->assessment_date)->format('d/m/Y H:i') ?: '-' }}</td>
                                <td class="p-3"><span class="badge badge-secondary">{{ $assessment->status }}</span></td>
                                <td class="p-3"><a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.show', $assessment->getRouteKey()) }}"><i data-lucide="eye"></i> {{ __('common.view') }}</a></td>
                            </tr>
                        @empty
                            <tr><td class="p-8 text-center text-slate-400" colspan="6">{{ __('assessment.empty_assessments') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $assessments->links() }}</div>
        </div>
    </div>
@endsection
