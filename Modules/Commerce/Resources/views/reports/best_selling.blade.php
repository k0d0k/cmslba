@extends('layouts.admin')

@section('title', $title)

@php
    $fmtMoney = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $fmtQty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
@endphp

@section('content')
    @include('commerce::reports.partials.filter', ['filterRoute' => route('admin.reports.best_selling')])

    <div class="appointment-report-wrapper">
        <article class="appointment-report-sheet appointment-report-page">
            @include('commerce::reports.partials.header')

            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>
                <p>{{ __('commerce.report_period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
            </div>

            @if($rows->isEmpty())
                <div class="appointment-report-empty">{{ __('commerce.report_no_selling') }}</div>
            @else
                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th width="60">{{ __('commerce.report_rank') }}</th>
                                <th>{{ __('commerce.report_sku') }}</th>
                                <th>{{ __('commerce.product_name') }}</th>
                                <th class="text-right">{{ __('commerce.report_total_qty_sold') }}</th>
                                <th class="text-right">{{ __('commerce.report_total_sales_value') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $i => $row)
                                <tr>
                                    <td class="appointment-report-number">{{ $i + 1 }}</td>
                                    <td>{{ $row->sku ?: '-' }}</td>
                                    <td>{{ $row->name }}</td>
                                    <td class="text-right font-semibold">{{ $fmtQty($row->total_qty) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row->total_subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="appointment-report-subtotal">
                                <td colspan="3">{{ __('commerce.report_total') }}</td>
                                <td class="text-right font-semibold">{{ $fmtQty($totalQty) }}</td>
                                <td class="text-right font-semibold">{{ $fmtMoney($totalSubtotal) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif

            <footer class="appointment-report-staff">
                <span>{{ __('commerce.report_created_by') }}</span>
                <strong>{{ $reportingUserName ? '(' . $reportingUserName . ')' : '—' }}</strong>
            </footer>
        </article>
    </div>
@endsection
