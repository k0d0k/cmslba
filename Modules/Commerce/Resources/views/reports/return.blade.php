@extends('layouts.admin')

@section('title', $title)

@php
    $fmtMoney = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '-';
    $statusLabels = ['draft' => __('commerce.status_draft'), 'posted' => __('commerce.status_posted'), 'cancelled' => __('commerce.status_cancelled')];
    $payLabels = ['unpaid' => __('commerce.pay_unpaid'), 'partial' => __('commerce.pay_partial'), 'paid' => __('commerce.pay_paid')];
    $channelLabels = ['cash' => __('commerce.channel_cash'), 'transfer' => __('commerce.channel_transfer'), 'qr' => __('commerce.channel_qr')];
@endphp

@section('content')
    @include('commerce::reports.partials.filter', ['filterRoute' => route('admin.reports.return'), 'withInvoiceDetail' => true])

    <div class="appointment-report-wrapper">
        <article class="appointment-report-sheet appointment-report-page">
            @include('commerce::reports.partials.header')

            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>
                <p>{{ __('commerce.report_period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
            </div>

            @if($headers->isEmpty())
                <div class="appointment-report-empty">{{ __('commerce.report_no_return') }}</div>
            @else
                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th>{{ __('commerce.col_no') }}</th>
                                <th>{{ __('commerce.invoice_number') }}</th>
                                <th>{{ __('commerce.transaction_date') }}</th>
                                <th>{{ __('commerce.customer') }}</th>
                                <th>{{ __('commerce.supplier') }}</th>
                                <th>{{ __('commerce.subtotal') }}</th>
                                <th>{{ __('commerce.discount') }}</th>
                                <th>{{ __('commerce.ppn') }}</th>
                                <th>{{ __('commerce.total') }}</th>
                                <th>{{ __('commerce.paid_amount') }}</th>
                                <th>{{ __('commerce.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($headers as $i => $header)
                                <tr>
                                    <td class="appointment-report-number">{{ $i + 1 }}</td>
                                    <td>{{ $header->invoice_number }}</td>
                                    <td>{{ $fmtDate($header->transaction_date) }}</td>
                                    <td>{{ optional($header->customer)->name ?? __('commerce.general') }}</td>
                                    <td>{{ optional($header->supplier)->name ?? '-' }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->subtotal) }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->discount) }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->tax) }}</td>
                                    <td class="text-right font-semibold">{{ $fmtMoney($header->grand_total) }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->paid_amount) }}</td>
                                    <td>{{ $statusLabels[$header->status] ?? $header->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="appointment-report-subtotal">
                                <td colspan="5">{{ __('commerce.report_total') }}</td>
                                <td class="text-right">{{ $fmtMoney($headers->sum('subtotal')) }}</td>
                                <td class="text-right">{{ $fmtMoney($headers->sum('discount')) }}</td>
                                <td class="text-right">{{ $fmtMoney($headers->sum('tax')) }}</td>
                                <td class="text-right font-semibold">{{ $fmtMoney($grandTotal) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalPaid) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Rincian barang per retur --}}
                @if(!empty($filters['with_invoice_detail']))
                <div class="mt-6">
                    @foreach($headers as $header)
                        <section class="appointment-report-branch">
                            <div class="appointment-report-branch-title">
                                <span>{{ __('commerce.report_invoice') }}</span>
                                <strong>: {{ $header->invoice_number }} ({{ $fmtDate($header->transaction_date) }})</strong>
                            </div>
                            <div class="appointment-report-table-wrap">
                                <table class="appointment-report-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('commerce.col_no') }}</th>
                                            <th>{{ __('commerce.product') }}</th>
                                            <th class="text-right">{{ __('commerce.qty') }}</th>
                                            <th class="text-right">{{ __('commerce.report_harga') }}</th>
                                            <th class="text-right">{{ __('commerce.discount') }}</th>
                                            <th class="text-right">{{ __('commerce.subtotal') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($header->returns as $j => $row)
                                            <tr>
                                                <td class="appointment-report-number">{{ $j + 1 }}</td>
                                                <td>{{ optional($row->product)->name ?? '#' . $row->product_id }}</td>
                                                <td class="text-right">{{ $row->qty }}</td>
                                                <td class="text-right">{{ $fmtMoney($row->price) }}</td>
                                                <td class="text-right">{{ $fmtMoney($row->discount) }}</td>
                                                <td class="text-right">{{ $fmtMoney($row->subtotal) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="appointment-report-empty">{{ __('commerce.report_no_detail') }}</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endforeach
                </div>
                @endif
            @endif

            <footer class="appointment-report-staff">
                <span>{{ __('commerce.report_created_by') }}</span>
                <strong>{{ $reportingUserName ? '(' . $reportingUserName . ')' : '—' }}</strong>
            </footer>
        </article>
    </div>
@endsection
