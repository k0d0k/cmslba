@extends('layouts.admin')

@section('title', $title)

@php
    $fmtMoney = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '-';
    $fmtQty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
@endphp

@section('content')
    @include('commerce::reports.partials.filter', ['filterRoute' => route('admin.reports.profit_loss')])

    <div class="appointment-report-wrapper">
        <article class="appointment-report-sheet appointment-report-page">
            @include('commerce::reports.partials.header')

            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>
                <p>{{ __('commerce.report_period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
            </div>

            @if(empty($lines))
                <div class="appointment-report-empty">{{ __('commerce.report_no_selling') }}</div>
            @else
                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th>{{ __('commerce.col_no') }}</th>
                                <th>{{ __('commerce.invoice_number') }}</th>
                                <th>{{ __('commerce.transaction_date') }}</th>
                                <th>{{ __('commerce.customer') }}</th>
                                <th>{{ __('commerce.product') }}</th>
                                <th class="text-right">{{ __('commerce.qty') }}</th>
                                <th class="text-right">{{ __('commerce.subtotal') }}</th>
                                <th class="text-right">{{ __('commerce.discount') }}</th>
                                <th class="text-right">{{ __('commerce.ppn') }}</th>
                                <th class="text-right">{{ __('commerce.ongkir') }}</th>
                                <th class="text-right">{{ __('commerce.total') }}</th>
                                <th class="text-right">{{ __('commerce.report_harga_beli') }}</th>
                                <th class="text-right">{{ __('commerce.report_total_beli') }}</th>
                                <th class="text-right">{{ __('commerce.report_profit') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lines as $row)
                                <tr>
                                    <td class="appointment-report-number">{{ $row['no'] }}</td>
                                    <td>{{ $row['invoice_number'] }}</td>
                                    <td>{{ $fmtDate($row['transaction_date']) }}</td>
                                    <td>{{ $row['customer'] }}</td>
                                    <td>{{ $row['product'] }}</td>
                                    <td class="text-right">{{ $fmtQty($row['qty']) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row['subtotal']) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row['discount']) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row['tax']) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row['shipping']) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row['total']) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row['cost_price']) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row['total_cost']) }}</td>
                                    <td class="text-right font-semibold {{ $row['profit'] < 0 ? 'text-red-600' : 'text-green-700' }}">
                                        {{ $fmtMoney($row['profit']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="appointment-report-subtotal">
                                <td colspan="5">{{ __('commerce.report_total') }}</td>
                                <td class="text-right font-semibold">{{ $fmtQty($totalQty) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalSubtotal) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalDiscount) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalTax) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalShipping) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalNet) }}</td>
                                <td class="text-right"></td>
                                <td class="text-right font-semibold">{{ $fmtMoney($totalCost) }}</td>
                                <td class="text-right font-semibold {{ $totalProfit < 0 ? 'text-red-600' : 'text-green-700' }}">
                                    {{ $fmtMoney($totalProfit) }}
                                </td>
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
