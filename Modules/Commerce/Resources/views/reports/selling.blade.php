@extends('layouts.admin')

@section('title', $title)

@php
    $fmtMoney = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '-';
    $fmtQty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $channelLabels = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qr' => 'QRIS'];
@endphp

@section('content')
    @include('commerce::reports.partials.filter', ['filterRoute' => route('admin.reports.selling')])

    <div class="appointment-report-wrapper">
        <article class="appointment-report-sheet appointment-report-page">
            @include('commerce::reports.partials.header')

            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>
                <p>Periode: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
            </div>

            @if(empty($lines))
                <div class="appointment-report-empty">Tidak ada data penjualan pada periode ini.</div>
            @else
                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No. Invoice</th>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Produk</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Subtotal</th>
                                <th class="text-right">Diskon</th>
                                <th class="text-right">PPN</th>
                                <th class="text-right">Ongkir</th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Dibayar</th>
                                <th>Metode Bayar</th>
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
                                    <td class="text-right font-semibold">{{ $fmtMoney($row['total']) }}</td>
                                    <td class="text-right">{{ $fmtMoney($row['paid']) }}</td>
                                    <td>{{ $channelLabels[$row['payment_channel']] ?? ($row['payment_channel'] ?: '-') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="appointment-report-subtotal">
                                <td colspan="5">TOTAL</td>
                                <td class="text-right font-semibold">{{ $fmtQty($totalQty) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalSubtotal) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalDiscount) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalTax) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalShipping) }}</td>
                                <td class="text-right font-semibold">{{ $fmtMoney($totalNet) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalPaid) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif

            <footer class="appointment-report-staff">
                <span>Pembuat Laporan</span>
                <strong>{{ $reportingUserName ? '(' . $reportingUserName . ')' : '—' }}</strong>
            </footer>
        </article>
    </div>
@endsection
