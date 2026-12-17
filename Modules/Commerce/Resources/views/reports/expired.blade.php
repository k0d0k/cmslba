@extends('layouts.admin')

@section('title', $title)

@php
    $fmtMoney = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $fmtQty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $fmtDate = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : '-';
@endphp

@section('content')
    @include('commerce::reports.partials.filter', [
        'filterRoute' => route('admin.reports.expired'),
        'withDateRange' => false,
        'withExpiredDays' => true,
    ])

    <div class="appointment-report-wrapper">
        <article class="appointment-report-sheet appointment-report-page">
            @include('commerce::reports.partials.header')

            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>
                <p>{{ __('commerce.report_expired_interval', ['days' => $days]) }}</p>
                <p>{{ __('commerce.report_period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
            </div>

            @if($rows->isEmpty())
                <div class="appointment-report-empty">{{ __('commerce.report_no_expired') }}</div>
            @else
                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th width="60">{{ __('commerce.report_rank') }}</th>
                                <th>{{ __('commerce.report_sku') }}</th>
                                <th>{{ __('commerce.product_name') }}</th>
                                <th>{{ __('commerce.report_expiry_date') }}</th>
                                <th class="text-right">{{ __('commerce.qty') }}</th>
                                <th class="text-right">{{ __('commerce.report_total_value') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $i => $row)
                                <tr>
                                    <td class="appointment-report-number">{{ $i + 1 }}</td>
                                    <td>{{ $row->sku ?: '-' }}</td>
                                    <td>{{ $row->name }}</td>
                                    <td>{{ $fmtDate($row->expired_date) }}</td>
                                    <td class="text-right font-semibold">{{ $fmtQty($row->qty) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="appointment-report-subtotal">
                                <td colspan="4">{{ __('commerce.report_total') }}</td>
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
