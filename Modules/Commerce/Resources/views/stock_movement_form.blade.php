@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="card w-full">
        <div class="card-header">{{ __('common.add') }} {{ $title }}</div>

        <form method="POST" action="{{ route($routeName . '.store') }}" class="card-body space-y-4">
            @csrf

            <div>
                <label class="form-label">{{ __('commerce.product') }}</label>
                <select name="product_id" class="form-control js-select2" data-placeholder="{{ __('commerce.search_product') }}" required>
                    <option value="">-</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>
                            {{ $product->name }}@if($product->sku) — {{ $product->sku }}@endif
                        </option>
                    @endforeach
                </select>
                @error('product_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label">{{ __('commerce.movement_type_full') }}</label>
                <select name="movement_type" class="form-control" required>
                    <option value="in" @selected(old('movement_type', 'in') === 'in')>{{ __('commerce.movement_in') }}</option>
                    <option value="out" @selected(old('movement_type') === 'out')>{{ __('commerce.movement_out') }}</option>
                </select>
                @error('movement_type')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label">{{ __('commerce.branch') }}</label>
                <select name="cabang_id" class="form-control">
                    <option value="">-</option>
                    @foreach($cabangs as $cabangId => $cabangName)
                        <option value="{{ $cabangId }}" @selected((string) old('cabang_id', $defaultCabangId ?? null) === (string) $cabangId)>{{ $cabangName }}</option>
                    @endforeach
                </select>
                @error('cabang_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label">{{ __('commerce.qty') }}</label>
                <input type="number" step="0.01" min="0.01" name="qty" value="{{ old('qty') }}" class="form-control" required>
                @error('qty')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label">{{ __('commerce.unit_price') }}</label>
                <input type="number" step="0.01" min="0" name="unit_cost" value="{{ old('unit_cost', 0) }}" class="form-control">
                <p class="text-slate-400 text-xs mt-1">{{ __('commerce.unit_cost_hint') }}</p>
                @error('unit_cost')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label">{{ __('commerce.notes') }}</label>
                <textarea name="notes" rows="3" class="form-control">{{ old('notes') }}</textarea>
                @error('notes')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                <button type="submit" name="_create_other" value="1" class="btn btn-secondary"><i data-lucide="plus"></i> {{ __('common.save_create_other') }}</button>
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
