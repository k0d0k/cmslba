@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $action = $record ? route($routeName . '.update', $record->getRouteKey()) : route($routeName . '.store');
    @endphp

    <div class="card w-full">
        <div class="card-header">{{ $record ? __('common.edit') : __('common.add') }} {{ $title }}</div>

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="card-body space-y-5">
            @csrf
            @if($record)
                @method('PUT')
            @endif

            {{-- Field bersama untuk semua bahasa --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="form-label">{{ __('product_knowledge.brand') }}</label>
                    <select name="brand_id" class="form-control">
                        <option value="">-</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((string) old('brand_id', optional($record)->brand_id) === (string) $brand->id)>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('brand_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label">{{ __('product_knowledge.attachment') }}</label>
                    @if($record && $record->attachment)
                        <div class="mb-2 text-sm">
                            <a href="{{ \Illuminate\Support\Facades\Storage::url($record->attachment) }}" target="_blank"
                               class="inline-flex items-center gap-1 text-teal-600 hover:underline">
                                <i data-lucide="paperclip"></i> {{ __('common.download') }}
                            </a>
                        </div>
                    @endif
                    <input type="file" name="attachment" class="form-control">
                    @error('attachment')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label">{{ __('product_knowledge.is_active') }}</label>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="is_active" value="1" class="form-check"
                               @checked(old('is_active', optional($record)->is_active ?? true))>
                        {{ __('common.active') }}
                    </label>
                </div>
            </div>

            {{-- Konten 3 bahasa --}}
            <div class="border-t border-slate-100 pt-4 space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-700">{{ __('product_knowledge.language') }}</h3>
                    <p class="text-xs text-slate-400 mt-1">{{ __('product_knowledge.content_multilingual_hint') }}</p>
                </div>

                @foreach($locales as $code => $loc)
                    @php $row = $group[$code] ?? null; @endphp
                    <div class="rounded-lg border border-slate-200 p-4 space-y-4">
                        <div class="flex items-center gap-2">
                            <span class="badge badge-secondary">{{ $loc['flag'] }}</span>
                            <span class="text-sm font-semibold text-slate-700">{{ $loc['label'] }}</span>
                        </div>

                        <div>
                            <label class="form-label">{{ __('product_knowledge.question') }}</label>
                            <input type="text" name="content[{{ $code }}][question]"
                                   value="{{ old("content.$code.question", optional($row)->question) }}" class="form-control">
                            @error("content.$code.question")
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="form-label">{{ __('product_knowledge.answer') }}</label>
                            <textarea name="content[{{ $code }}][answer]" rows="10"
                                      class="form-control js-richtext">{{ old("content.$code.answer", optional($row)->answer) }}</textarea>
                            @error("content.$code.answer")
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                @unless($record)
                    <button type="submit" name="_create_other" value="1" class="btn btn-secondary"><i data-lucide="plus"></i> {{ __('common.save_create_other') }}</button>
                @endunless
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
