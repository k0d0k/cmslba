@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="card max-w-4xl">
        <div class="card-header flex items-center justify-between">
            <span>{{ $title }}</span>
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.templates') }}"><i data-lucide="arrow-left"></i> {{ __('common.back') }}</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.assessments.templates.store') }}" class="space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label" for="category_id">{{ __('assessment.category') }}</label>
                        <select class="form-control" id="category_id" name="category_id" required>
                            <option value="">{{ __('assessment.category') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="code">{{ __('assessment.code') }}</label>
                        <input class="form-control" id="code" name="code" type="text" maxlength="50" required value="{{ old('code') }}" placeholder="GENERAL-MCU">
                    </div>
                </div>
                <div>
                    <label class="form-label" for="name">{{ __('assessment.name') }}</label>
                    <input class="form-control" id="name" name="name" type="text" maxlength="200" required value="{{ old('name') }}">
                </div>
                <div>
                    <label class="form-label" for="description">{{ __('assessment.description') }}</label>
                    <textarea class="form-control" id="description" name="description" rows="2">{{ old('description') }}</textarea>
                </div>
                <div>
                    <label class="form-label" for="definition">{{ __('assessment.definition') }}</label>
                    <textarea class="form-control font-mono text-xs" id="definition" name="definition" rows="18" required>{{ old('definition', __('assessment.definition_sample')) }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">{{ __('assessment.definition_hint') }}</p>
                </div>
                @if($errors->any())
                    <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
                @endif
                <div class="flex justify-end">
                    <button class="btn btn-primary" type="submit"><i data-lucide="check"></i> {{ __('assessment.create_template') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
