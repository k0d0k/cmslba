@extends('layouts.admin')

@section('title', $title)

@php
    $fmtQty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
@endphp

@section('content')
    @include('commerce::reports.partials.filter', [
        'filterRoute' => route('admin.reports.low_stock'),
        'withMinStock' => true,
    ])

    <div class="appointment-report-wrapper">
        <article class="appointment-report-sheet appointment-report-page">
            @include('commerce::reports.partials.header')

            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>
                <p>
                    {{ __('commerce.report_stock_threshold') }}
                    {{ $threshold !== null ? $fmtQty($threshold) : __('commerce.report_stock_threshold_follow') }}
                </p>
                <p>{{ __('commerce.report_period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
            </div>

            @if($products->isEmpty())
                <div class="appointment-report-empty">{{ __('commerce.report_no_low_stock') }}</div>
            @else
                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th width="60">{{ __('commerce.col_no') }}</th>
                                <th>{{ __('commerce.report_sku') }}</th>
                                <th>{{ __('commerce.product_name') }}</th>
                                <th class="text-right">{{ __('commerce.report_current_stock') }}</th>
                                <th class="text-right">{{ __('commerce.report_min_stock') }}</th>
                                <th class="text-right">{{ __('commerce.report_diff') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $i => $product)
                                @php
                                    $min = (float) ($product->min_stock ?? 0);
                                    $diff = (float) $product->stock - $min;
                                    $diffClass = $diff < 0 ? 'text-red-600' : 'text-amber-600';
                                @endphp
                                <tr>
                                    <td class="appointment-report-number">{{ $i + 1 }}</td>
                                    <td>{{ $product->sku ?: '-' }}</td>
                                    <td>{{ $product->name }}</td>
                                    <td class="text-right font-semibold {{ $diffClass }}">{{ $fmtQty($product->stock) }}</td>
                                    <td class="text-right">{{ $fmtQty($min) }}</td>
                                    <td class="text-right {{ $diffClass }}">{{ $fmtQty($diff) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-3 text-xs text-slate-500">
                    {{ __('commerce.report_low_stock_total') }} <strong>{{ $products->count() }}</strong>
                </p>
            @endif

            <footer class="appointment-report-staff">
                <span>{{ __('commerce.report_created_by') }}</span>
                <strong>{{ $reportingUserName ? '(' . $reportingUserName . ')' : '—' }}</strong>
            </footer>
        </article>
    </div>
@endsection
