@extends('layouts.admin')

@section('title', $title)

@php
    $fmtMoney = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '-';
    $statusLabels = ['draft' => 'Draft', 'posted' => 'Diposting', 'cancelled' => 'Dibatalkan'];
    $payLabels = ['unpaid' => 'Belum Bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas'];
    $channelLabels = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qr' => 'QRIS'];
@endphp

@section('content')
    @include('admin.commerce.reports.partials.filter', ['filterRoute' => route('admin.reports.selling'), 'withInvoiceDetail' => true])

    <div class="appointment-report-wrapper">
        <article class="appointment-report-sheet appointment-report-page">
            @include('admin.commerce.reports.partials.header')

            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>
                <p>Periode: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
            </div>

            @if($headers->isEmpty())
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
                                <th>Subtotal</th>
                                <th>Diskon</th>
                                <th>PPN</th>
                                <th>Ongkir</th>
                                <th>Total</th>
                                <th>Dibayar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($headers as $i => $header)
                                <tr>
                                    <td class="appointment-report-number">{{ $i + 1 }}</td>
                                    <td>{{ $header->invoice_number }}</td>
                                    <td>{{ $fmtDate($header->transaction_date) }}</td>
                                    <td>{{ optional($header->customer)->name ?? 'Umum' }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->subtotal) }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->discount) }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->tax) }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->shipping_cost) }}</td>
                                    <td class="text-right font-semibold">{{ $fmtMoney($header->grand_total) }}</td>
                                    <td class="text-right">{{ $fmtMoney($header->paid_amount) }}</td>
                                    <td>{{ $statusLabels[$header->status] ?? $header->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="appointment-report-subtotal">
                                <td colspan="4">TOTAL</td>
                                <td class="text-right">{{ $fmtMoney($headers->sum('subtotal')) }}</td>
                                <td class="text-right">{{ $fmtMoney($headers->sum('discount')) }}</td>
                                <td class="text-right">{{ $fmtMoney($headers->sum('tax')) }}</td>
                                <td class="text-right">{{ $fmtMoney($headers->sum('shipping_cost')) }}</td>
                                <td class="text-right font-semibold">{{ $fmtMoney($grandTotal) }}</td>
                                <td class="text-right">{{ $fmtMoney($totalPaid) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Rincian barang per invoice --}}
                @if(!empty($filters['with_invoice_detail']))
                <div class="mt-6">
                    @foreach($headers as $header)
                        <section class="appointment-report-branch">
                            <div class="appointment-report-branch-title">
                                <span>Invoice</span>
                                <strong>: {{ $header->invoice_number }} ({{ $fmtDate($header->transaction_date) }})</strong>
                            </div>
                            <div class="appointment-report-table-wrap">
                                <table class="appointment-report-table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Produk</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Harga</th>
                                            <th class="text-right">Diskon</th>
                                            <th class="text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($header->sellings as $j => $row)
                                            <tr>
                                                <td class="appointment-report-number">{{ $j + 1 }}</td>
                                                <td>{{ optional($row->product)->name ?? '#' . $row->product_id }}</td>
                                                <td class="text-right">{{ $row->qty }}</td>
                                                <td class="text-right">{{ $fmtMoney($row->price) }}</td>
                                                <td class="text-right">{{ $fmtMoney($row->discount) }}</td>
                                                <td class="text-right">{{ $fmtMoney($row->subtotal) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="appointment-report-empty">Tidak ada rincian.</td></tr>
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
                <span>Pembuat Laporan</span>
                <strong>{{ $reportingUserName ? '(' . $reportingUserName . ')' : '—' }}</strong>
            </footer>
        </article>
    </div>
@endsection
