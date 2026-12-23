<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan {{ ucfirst($tab) }} - {{ $tahun }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9.5px;
            color: #1f2937;
            padding: 18px;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #26476f;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            font-size: 15px;
            color: #26476f;
            margin-bottom: 3px;
            font-weight: bold;
        }
        .header .subtitle {
            font-size: 10px;
            color: #4b5563;
            margin-bottom: 2px;
        }
        .header .periode {
            font-size: 11px;
            font-weight: bold;
            color: #26476f;
            margin-top: 5px;
            padding: 3px 10px;
            background-color: #f3f4f6;
            border-radius: 4px;
            display: inline-block;
        }
        .meta {
            width: 100%;
            margin-bottom: 12px;
            font-size: 8.5px;
            color: #6b7280;
            border-collapse: collapse;
        }
        .meta td { padding: 0; vertical-align: top; }
        .meta .meta-left  { text-align: left; }
        .meta .meta-right { text-align: right; }
        .summary-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 5px;
            margin-bottom: 12px;
        }
        .summary-grid td {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 5px;
            padding: 8px 10px;
            width: 25%;
            vertical-align: top;
        }
        .summary-label {
            font-size: 7.5px;
            font-weight: bold;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .summary-value {
            font-size: 10.5px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 2px;
        }
        .summary-value.green { color: #059669; }
        .summary-value.red   { color: #dc2626; }
        .summary-value.blue  { color: #0284c7; }
        .summary-value.amber { color: #d97706; }
        .summary-value.navy  { color: #26476f; }
        .summary-sub { font-size: 7.5px; color: #6b7280; }
        .section-title {
            font-size: 9.5px;
            font-weight: bold;
            color: #26476f;
            margin-bottom: 5px;
            padding-bottom: 3px;
            border-bottom: 2px solid #26476f;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.5px;
        }
        table.data-table thead th {
            background-color: #26476f;
            color: #ffffff;
            padding: 5px 6px;
            text-align: center;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #1a304d;
        }
        table.data-table tbody td {
            padding: 4px 6px;
            border-bottom: 1px solid #e5e7eb;
            text-align: right;
            color: #374151;
            vertical-align: middle;
        }
        table.data-table tbody td:first-child {
            text-align: left;
            font-weight: 600;
            color: #1f2937;
        }
        table.data-table tbody td.text-center { text-align: center; }
        table.data-table tbody td.text-left { text-align: left; }
        table.data-table tbody tr:nth-child(even) td { background-color: #f9fafb; }
        table.data-table tfoot td {
            padding: 6px;
            background-color: #e5e7eb;
            border-top: 2px solid #9ca3af;
            font-weight: bold;
            font-size: 8.5px;
            text-align: right;
            color: #111827;
        }
        table.data-table tfoot td:first-child { text-align: left; }
        .text-green { color: #059669; font-weight: bold; }
        .text-red   { color: #dc2626; font-weight: bold; }
        .text-amber { color: #d97706; font-weight: bold; }
        .text-navy  { color: #26476f; font-weight: bold; }
        .badge {
            display: inline-block;
            font-size: 7.5px;
            font-weight: bold;
            padding: 1px 5px;
            border-radius: 6px;
            background-color: #f3f4f6;
            color: #374151;
            border: 1px solid #d1d5db;
        }
        .footer {
            margin-top: 20px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
            font-size: 7.5px;
            color: #9ca3af;
            text-align: center;
        }
        .footer-signature {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }
        .footer-signature .sign-box {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 20px;
        }
        .footer-signature .sign-label { font-size: 9px; color: #6b7280; }
        .footer-signature .sign-space { height: 50px; }
        .footer-signature .sign-line {
            border-top: 1px solid #374151;
            padding-top: 5px;
            font-size: 9px;
            font-weight: bold;
            color: #1f2937;
            width: 160px;
            margin: 0 auto;
        }
        .empty-row {
            text-align: center !important;
            padding: 16px !important;
            color: #9ca3af;
            font-style: italic;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>LAPORAN KEUANGAN & OPERASIONAL TOKO SOUVENIR JIBRANIME</h1>
        <div class="subtitle">Sistem Monitoring Multi-Marketplace, Produksi & Gudang</div>
        <div class="periode">
            @php
                $labelTab = [
                    'keuangan'     => 'Keuangan (Kas Masuk & Kas Keluar)',
                    'laba-rugi'    => 'Laba/Rugi Bisnis',
                    'penjualan'    => 'Laporan Pesanan',
                    'pembelian'    => 'Pembelian Bahan Baku',
                    'pengeluaran'  => 'Biaya Operasional & Ads',
                    'produksi'     => 'Produksi & QC Gudang',
                    'pribadi'      => 'Keuangan Pribadi (Prive)',
                    'rekonsiliasi' => 'Rekonsiliasi Kas & Modal',
                    'kasbon'       => 'Buku Kasbon Tim',
                ][$tab] ?? 'Laporan';

                $labelPeriode = ($bulan === 'all')
                    ? 'Semua Bulan ' . $tahun
                    : ($bulanList[(int) $bulan] ?? '') . ' ' . $tahun;
            @endphp
            Laporan {{ $labelTab }} — {{ $labelPeriode }}
        </div>
    </div>

    <table class="meta">
        <tr>
            <td class="meta-left"><strong>Dicetak:</strong> {{ now()->translatedFormat('d F Y, H:i') }} WIB</td>
            <td class="meta-right"><strong>Oleh:</strong> {{ auth()->user()->name ?? '-' }}</td>
        </tr>
    </table>

    @if($tab === 'keuangan')
        @php
            $alokasiPdfLabel = [
                'all' => 'Semua Alokasi',
                'bisnis' => 'Bisnis (Toko)',
                'pribadi' => 'Pribadi (Prive)',
                'kasbon' => 'Kasbon Karyawan',
            ][$alokasi ?? 'all'] ?? 'Semua Alokasi';
        @endphp
        <table class="summary-grid">
            <tr>
                <td>
                    <div class="summary-label">Penjualan Bersih (Pesanan)</div>
                    <div class="summary-value blue">Rp {{ number_format($total['penjualan_bersih'], 0, ',', '.') }}</div>
                    <div class="summary-sub">Dana bersih marketplace</div>
                </td>
                <td>
                    <div class="summary-label">Total Pemasukan</div>
                    <div class="summary-value green">Rp {{ number_format($total['total_pemasukan'], 0, ',', '.') }}</div>
                    <div class="summary-sub">Modal &amp; Lain: Rp {{ number_format($total['kas_masuk_lain'], 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Kas Keluar ({{ $alokasiPdfLabel }})</div>
                    <div class="summary-value red">Rp {{ number_format($total['total_kas_keluar'], 0, ',', '.') }}</div>
                    <div class="summary-sub">Bahan: Rp {{ number_format($total['kas_keluar_bahan'], 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Sisa Kas / Selisih</div>
                    <div class="summary-value {{ $total['sisa_kas'] >= 0 ? 'green' : 'red' }}">
                        {{ $total['sisa_kas'] >= 0 ? '' : '-' }}Rp {{ number_format(abs($total['sisa_kas']), 0, ',', '.') }}
                    </div>
                    <div class="summary-sub">Total Pemasukan - Kas Keluar</div>
                </td>
            </tr>
        </table>

        @if(($viewMode ?? 'buku-kas') === 'buku-kas')
            @php
                $bukuKasRowsPdf = $buku_kas['rows'] ?? [];
            @endphp
            <div class="section-title">Rincian Pembelanjaan &amp; Buku Kas Harian &mdash; Alokasi: {{ $alokasiPdfLabel }}</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 5%; text-align: center;">NO</th>
                        <th colspan="2" style="text-align: center;">PENGELUARAN</th>
                        <th rowspan="2" style="width: 15%; text-align: right;">PENERIMAAN DEBIT</th>
                        <th rowspan="2" style="width: 28%; text-align: left;">KETERANGAN</th>
                        <th rowspan="2" style="width: 16%; text-align: right;">SALDO TOTAL/HARI</th>
                        <th rowspan="2" style="width: 10%; text-align: center;">TANGGAL</th>
                    </tr>
                    <tr>
                        <th style="width: 13%; text-align: right;">OPERASIONAL</th>
                        <th style="width: 13%; text-align: right;">MODAL</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bukuKasRowsPdf as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-red">{{ $row['operasional'] ? 'Rp ' . number_format($row['operasional'], 0, ',', '.') : '' }}</td>
                            <td class="text-navy">{{ $row['modal'] ? 'Rp ' . number_format($row['modal'], 0, ',', '.') : '' }}</td>
                            <td class="text-green">{{ $row['penerimaan_debit'] ? 'Rp ' . number_format($row['penerimaan_debit'], 0, ',', '.') : '' }}</td>
                            <td class="text-left">{{ $row['keterangan'] }}</td>
                            @if($row['is_first_in_date'])
                                <td rowspan="{{ $row['date_rowspan'] }}" style="background-color: #f3f4f6; font-weight: bold;">
                                    Rp {{ number_format($row['total_belanja_harian'], 0, ',', '.') }}
                                </td>
                                <td rowspan="{{ $row['date_rowspan'] }}" class="text-center" style="background-color: #eff6ff;">
                                    {{ $row['tanggal_display'] }}
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-row">Belum ada transaksi Kas Masuk atau Pengeluaran pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($bukuKasRowsPdf) > 0)
                    <tfoot>
                        <tr>
                            <td class="text-center">TOTAL</td>
                            <td class="text-red">Rp {{ number_format($buku_kas['total_operasional'] ?? 0, 0, ',', '.') }}</td>
                            <td class="text-navy">Rp {{ number_format($buku_kas['total_modal'] ?? 0, 0, ',', '.') }}</td>
                            <td class="text-green">Rp {{ number_format($buku_kas['total_penerimaan'] ?? 0, 0, ',', '.') }}</td>
                            <td class="text-left">Total Belanja: Rp {{ number_format($buku_kas['total_belanja'] ?? 0, 0, ',', '.') }}</td>
                            <td class="{{ ($buku_kas['saldo_akhir'] ?? 0) >= 0 ? 'text-green' : 'text-red' }}">
                                Sisa: {{ ($buku_kas['saldo_akhir'] ?? 0) >= 0 ? '' : '-' }}Rp {{ number_format(abs($buku_kas['saldo_akhir'] ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="text-center">-</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        @else
            <div class="section-title">Rekap Arus Keuangan Bulanan &mdash; Alokasi: {{ $alokasiPdfLabel }}</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 18%; text-align: left;">Bulan</th>
                        <th style="text-align: right;">Penjualan Bersih (Pesanan)</th>
                        <th style="text-align: right;">Kas Masuk (Modal &amp; Lain)</th>
                        <th style="text-align: right;">Total Pemasukan</th>
                        <th style="text-align: right;">Total Kas Keluar</th>
                        <th style="text-align: right;">Sisa Kas / Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td>Rp {{ number_format($row['penjualan_bersih'], 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($row['kas_masuk_lain'], 0, ',', '.') }}</td>
                            <td class="text-green">Rp {{ number_format($row['total_pemasukan'], 0, ',', '.') }}</td>
                            <td class="text-red">Rp {{ number_format($row['total_kas_keluar'], 0, ',', '.') }}</td>
                            <td class="{{ $row['sisa_kas'] >= 0 ? 'text-green' : 'text-red' }}">
                                {{ $row['sisa_kas'] >= 0 ? '' : '-' }}Rp {{ number_format(abs($row['sisa_kas']), 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-row">Belum ada data arus keuangan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td>TOTAL</td>
                        <td>Rp {{ number_format($total['penjualan_bersih'], 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($total['kas_masuk_lain'], 0, ',', '.') }}</td>
                        <td class="text-green">Rp {{ number_format($total['total_pemasukan'], 0, ',', '.') }}</td>
                        <td class="text-red">Rp {{ number_format($total['total_kas_keluar'], 0, ',', '.') }}</td>
                        <td class="{{ $total['sisa_kas'] >= 0 ? 'text-green' : 'text-red' }}">
                            {{ $total['sisa_kas'] >= 0 ? '' : '-' }}Rp {{ number_format(abs($total['sisa_kas']), 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        @endif
    @endif

    @if($tab === 'laba-rugi')
        <table class="summary-grid">
            <tr>
                <td>
                    <div class="summary-label">Penghasilan Bersih MP</div>
                    <div class="summary-value green">Rp {{ number_format($total['penghasilan_bersih'] ?? $total['penjualan'], 0, ',', '.') }}</div>
                    <div class="summary-sub">Omzet Kotor: Rp {{ number_format($total['penjualan'], 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Belanja Bahan (HPP)</div>
                    <div class="summary-value blue">Rp {{ number_format($total['pembelian'], 0, ',', '.') }}</div>
                    <div class="summary-sub">Laba Kotor: Rp {{ number_format($total['laba_kotor'], 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Biaya Bisnis & Ads</div>
                    <div class="summary-value amber">Rp {{ number_format($total['pengeluaran'], 0, ',', '.') }}</div>
                    <div class="summary-sub">Iklan: Rp {{ number_format($total['biaya_iklan'] ?? 0, 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Laba Bersih</div>
                    <div class="summary-value {{ $total['laba_bersih'] >= 0 ? 'green' : 'red' }}">
                        Rp {{ number_format($total['laba_bersih'], 0, ',', '.') }}
                    </div>
                    <div class="summary-sub">Margin: {{ $total['margin_bersih'] ?? 0 }}%</div>
                </td>
            </tr>
        </table>

        <div class="section-title">RINCIAN LABA/RUGI OPERASIONAL</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Omzet Kotor</th>
                    <th>Potongan Admin</th>
                    <th>Penghasilan Bersih</th>
                    <th>Pembelian Bahan</th>
                    <th>Laba Kotor</th>
                    <th>Biaya Bisnis</th>
                    <th>Laba Bersih</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>{{ $row['penjualan'] > 0 ? 'Rp ' . number_format($row['penjualan'], 0, ',', '.') : '-' }}</td>
                        <td class="text-red">{{ ($row['biaya_admin'] ?? 0) > 0 ? '-Rp ' . number_format($row['biaya_admin'], 0, ',', '.') : '-' }}</td>
                        <td class="text-green">{{ ($row['penghasilan_bersih'] ?? 0) > 0 ? 'Rp ' . number_format($row['penghasilan_bersih'], 0, ',', '.') : '-' }}</td>
                        <td class="text-navy">{{ $row['pembelian'] > 0 ? 'Rp ' . number_format($row['pembelian'], 0, ',', '.') : '-' }}</td>
                        <td class="{{ $row['laba_kotor'] >= 0 ? 'text-green' : 'text-red' }}">
                            {{ $row['laba_kotor'] != 0 ? 'Rp ' . number_format($row['laba_kotor'], 0, ',', '.') : '-' }}
                        </td>
                        <td class="text-amber">{{ $row['pengeluaran'] > 0 ? 'Rp ' . number_format($row['pengeluaran'], 0, ',', '.') : '-' }}</td>
                        <td class="{{ $row['laba_bersih'] >= 0 ? 'text-green' : 'text-red' }}">
                            {{ $row['laba_bersih'] != 0 ? 'Rp ' . number_format($row['laba_bersih'], 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>TOTAL</td>
                    <td>Rp {{ number_format($total['penjualan'], 0, ',', '.') }}</td>
                    <td class="text-red">-Rp {{ number_format($total['biaya_admin'] ?? 0, 0, ',', '.') }}</td>
                    <td class="text-green">Rp {{ number_format($total['penghasilan_bersih'] ?? $total['penjualan'], 0, ',', '.') }}</td>
                    <td class="text-navy">Rp {{ number_format($total['pembelian'], 0, ',', '.') }}</td>
                    <td class="{{ $total['laba_kotor'] >= 0 ? 'text-green' : 'text-red' }}">Rp {{ number_format($total['laba_kotor'], 0, ',', '.') }}</td>
                    <td class="text-amber">Rp {{ number_format($total['pengeluaran'], 0, ',', '.') }}</td>
                    <td class="{{ $total['laba_bersih'] >= 0 ? 'text-green' : 'text-red' }}">Rp {{ number_format($total['laba_bersih'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    @if($tab === 'penjualan')
        <table class="summary-grid">
            <tr>
                <td>
                    <div class="summary-label">Omzet Kotor Valid</div>
                    <div class="summary-value navy">Rp {{ number_format($total['penjualan'], 0, ',', '.') }}</div>
                    <div class="summary-sub">{{ number_format($total['transaksi'], 0, ',', '.') }} pesanan</div>
                </td>
                <td>
                    <div class="summary-label">Potongan Admin MP</div>
                    <div class="summary-value red">Rp {{ number_format($total['biaya_admin'] ?? 0, 0, ',', '.') }}</div>
                    <div class="summary-sub">Diskon: Rp {{ number_format($total['diskon'], 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Penghasilan Bersih</div>
                    <div class="summary-value green">Rp {{ number_format($total['penghasilan_bersih'] ?? $total['penjualan'], 0, ',', '.') }}</div>
                    <div class="summary-sub">Dana bersih seller</div>
                </td>
                <td>
                    <div class="summary-label">Item Terjual</div>
                    <div class="summary-value">{{ number_format($total['item'], 0, ',', '.') }} pcs</div>
                    <div class="summary-sub">Unit produk souvenir</div>
                </td>
            </tr>
        </table>

        <div class="section-title">DETAIL PESANAN MARKETPLACE ({{ $rows->count() }} transaksi)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Channel</th>
                    <th>Pelanggan</th>
                    <th>Status</th>
                    <th>Qty</th>
                    <th>Omzet Kotor</th>
                    <th>Fee Admin</th>
                    <th>Dana Bersih</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $trx)
                    <tr>
                        <td>{{ $trx->kode_transaksi }}</td>
                        <td class="text-center">{{ $trx->tanggal->format('d/m/Y') }}</td>
                        <td class="text-center">{{ strtoupper($trx->channel ?? 'SHOPEE') }}</td>
                        <td class="text-left">{{ $trx->nama_pelanggan ?? '-' }}</td>
                        <td class="text-center">{{ $trx->status_pesanan_label }}</td>
                        <td class="text-center">{{ $trx->details->sum('qty') }}</td>
                        <td>Rp {{ number_format($trx->grand_total, 0, ',', '.') }}</td>
                        <td class="text-red">{{ $trx->biaya_admin_marketplace > 0 ? '-Rp ' . number_format($trx->biaya_admin_marketplace, 0, ',', '.') : '-' }}</td>
                        <td class="text-green">Rp {{ number_format((float) $trx->grand_total - (float) $trx->biaya_admin_marketplace, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">Tidak ada data transaksi</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">TOTAL PESANAN VALID</td>
                    <td class="text-center">{{ number_format($total['item'], 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($total['penjualan'], 0, ',', '.') }}</td>
                    <td class="text-red">-Rp {{ number_format($total['biaya_admin'] ?? 0, 0, ',', '.') }}</td>
                    <td class="text-green">Rp {{ number_format($total['penghasilan_bersih'] ?? $total['penjualan'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    @if($tab === 'pengeluaran')
        <div class="section-title">DETAIL PENGELUARAN & BELANJA BAHAN ({{ $rows->count() }} data)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $pgl)
                    <tr>
                        <td>{{ $pgl->kode_pengeluaran }}</td>
                        <td class="text-center">{{ $pgl->tanggal->format('d/m/Y') }}</td>
                        <td class="text-left">{{ $pgl->kategori_label }}</td>
                        <td class="text-left">{{ $pgl->keterangan }}</td>
                        <td class="text-red">Rp {{ number_format($pgl->jumlah, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">Tidak ada data pengeluaran</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">TOTAL</td>
                    <td class="text-red">Rp {{ number_format($total['pengeluaran'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    @if($tab === 'kasbon')
        <div class="section-title">DETAIL TRANSAKSI KASBON ({{ $rows->count() }} data)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Nama Karyawan</th>
                    <th>Keterangan</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $kb)
                    <tr>
                        <td>{{ $kb->kode_pengeluaran }}</td>
                        <td class="text-center">{{ $kb->tanggal->format('d/m/Y') }}</td>
                        <td class="text-left">{{ $kb->karyawan_nama ?? '-' }}</td>
                        <td class="text-left">{{ $kb->keterangan }}</td>
                        <td class="text-navy">Rp {{ number_format($kb->jumlah, 0, ',', '.') }}</td>
                        <td class="text-center">{{ $kb->status_kasbon === 'lunas' ? 'LUNAS' : 'BELUM LUNAS' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Tidak ada data kasbon pada periode ini</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">TOTAL</td>
                    <td class="text-navy">Rp {{ number_format($total['total_kasbon'], 0, ',', '.') }}</td>
                    <td class="text-center">Sisa: Rp {{ number_format($total['total_belum_lunas'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <table class="footer-signature">
        <tr>
            <td class="sign-box">
                <div class="sign-label">Dibuat oleh,</div>
                <div class="sign-space"></div>
                <div class="sign-line">{{ auth()->user()->name ?? 'Admin' }}</div>
            </td>
            <td class="sign-box">
                <div class="sign-label">Disetujui oleh,</div>
                <div class="sign-space"></div>
                <div class="sign-line">Pemilik Toko</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        <div>Laporan ini digenerate secara otomatis oleh Sistem Monitoring Keuangan Toko Souvenir Jibranime</div>
        <div>Dicetak pada: {{ now()->translatedFormat('d F Y, H:i:s') }} WIB</div>
    </div>

</body>
</html>
