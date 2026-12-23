{{-- TAB KEUANGAN GABUNGAN: BUKU KAS HARIAN (FORMAT EXCEL) & REKAP BULANAN --}}

@php
    $activeAlokasi = $alokasi ?? 'all';
    $activeView = $viewMode ?? 'buku-kas';
    $alokasiTabs = [
        'all' => ['label' => 'Semua Alokasi', 'icon' => 'fas fa-layer-group'],
        'bisnis' => ['label' => 'Bisnis (Toko)', 'icon' => 'fas fa-store'],
        'pribadi' => ['label' => 'Pribadi (Prive)', 'icon' => 'fas fa-user'],
        'kasbon' => ['label' => 'Kasbon Karyawan', 'icon' => 'fas fa-hand-holding-dollar'],
    ];
    $bukuKasRows = $buku_kas['rows'] ?? [];
@endphp

<div class="card card-modern bg-white mb-0">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-column gap-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 34px; height: 34px; background: #eef2ff; color: #26476f;">
                    <i class="fas {{ $activeView === 'buku-kas' ? 'fa-book-open' : 'fa-scale-balanced' }}"></i>
                </span>
                <div>
                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">
                        @if($activeView === 'buku-kas')
                            Rincian Pembelanjaan &amp; Buku Kas Harian (Format Excel)
                        @else
                            Rekap Arus Keuangan Bulanan (Kas Masuk &amp; Pesanan vs Kas Keluar)
                        @endif
                    </h6>
                    <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">
                        @if($activeView === 'buku-kas')
                            Pengeluaran dipisah menjadi <strong>Operasional</strong> &amp; <strong>Modal (Bahan/Jasa)</strong> vs <strong>Penerimaan Debit (Kas Masuk)</strong> per tanggal.
                        @else
                            Penjualan Bersih dari <strong>Laporan Pesanan</strong> digabung dengan <strong>Kas Masuk (Modal/Lainnya)</strong> lalu dikurangi <strong>Kas Keluar</strong>.
                        @endif
                    </div>
                </div>
            </div>

            {{-- Sub-tab Switcher: Buku Kas Harian (Format Excel) vs Rekap Bulanan --}}
            <div class="btn-group btn-group-sm shadow-sm" role="group" aria-label="Mode Tampilan Keuangan">
                <a href="{{ route('laporan.keuangan', ['tab' => 'keuangan', 'view' => 'buku-kas', 'bulan' => $bulan, 'tahun' => $tahun, 'alokasi' => $activeAlokasi, 'search' => request('search')]) }}"
                   class="btn px-3 py-1.5 fw-semibold {{ $activeView === 'buku-kas' ? 'btn-primary' : 'btn-outline-secondary' }}"
                   style="font-size: 0.76rem;">
                    <i class="fas fa-table-list me-1"></i> Buku Kas Harian
                </a>
                <a href="{{ route('laporan.keuangan', ['tab' => 'keuangan', 'view' => 'rekap', 'bulan' => $bulan, 'tahun' => $tahun, 'alokasi' => $activeAlokasi, 'search' => request('search')]) }}"
                   class="btn px-3 py-1.5 fw-semibold {{ $activeView === 'rekap' ? 'btn-primary' : 'btn-outline-secondary' }}"
                   style="font-size: 0.76rem;">
                    <i class="fas fa-calendar-alt me-1"></i> Rekap Bulanan
                </a>
            </div>
        </div>

        {{-- Tabs Pemisah Alokasi Keuangan (Semua, Bisnis, Pribadi, Kasbon) --}}
        <div class="d-flex flex-wrap align-items-center gap-1.5 pt-2 border-top" role="tablist" aria-label="Filter Alokasi Keuangan">
            <span class="small text-muted fw-semibold me-1" style="font-size: 0.73rem;">Alokasi:</span>
            @foreach($alokasiTabs as $key => $meta)
                @php
                    $isActive = $activeAlokasi === $key;
                @endphp
                <a href="{{ route('laporan.keuangan', ['tab' => 'keuangan', 'view' => $activeView, 'bulan' => $bulan, 'tahun' => $tahun, 'alokasi' => $key, 'search' => request('search')]) }}"
                   class="btn btn-sm rounded-pill px-3 py-1 fw-semibold {{ $isActive ? 'btn-dark shadow-sm' : 'btn-outline-secondary' }}"
                   style="font-size: 0.74rem;">
                    <i class="{{ $meta['icon'] }} me-1"></i>
                    <span>{{ $meta['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="card-body p-0">
        @if($activeView === 'buku-kas')
            <div class="table-responsive">
                <table class="table table-bordered table-produk align-middle mb-0">
                    <thead>
                        <tr>
                            <th rowspan="2" class="text-center align-middle" style="width: 56px; background: #1e3a5f !important;">NO</th>
                            <th colspan="2" class="text-center align-middle" style="background: #334155 !important;">PENGELUARAN</th>
                            <th rowspan="2" class="text-end align-middle" style="min-width: 145px; background: #26476f !important;">PENERIMAAN DEBIT</th>
                            <th rowspan="2" class="text-start align-middle" style="min-width: 240px; background: #1e3a5f !important;">KETERANGAN</th>
                            <th rowspan="2" class="text-end align-middle" style="min-width: 165px; background: #26476f !important;">SALDO TOTAL/HARI</th>
                            <th rowspan="2" class="text-center align-middle" style="width: 110px; background: #1a304d !important;">TANGGAL</th>
                        </tr>
                        <tr>
                            <th class="text-end" style="min-width: 130px; background: #26476f !important;">OPERASIONAL</th>
                            <th class="text-end" style="min-width: 130px; background: #26476f !important;">MODAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bukuKasRows as $row)
                            <tr>
                                <td class="text-center fw-semibold text-muted">{{ $row['no'] }}</td>
                                <td class="text-end font-monospace {{ $row['operasional'] ? 'text-danger' : 'text-muted' }}">
                                    {{ $row['operasional'] ? 'Rp ' . number_format($row['operasional'], 0, ',', '.') : '' }}
                                </td>
                                <td class="text-end font-monospace {{ $row['modal'] ? 'text-primary' : 'text-muted' }}">
                                    {{ $row['modal'] ? 'Rp ' . number_format($row['modal'], 0, ',', '.') : '' }}
                                </td>
                                <td class="text-end font-monospace fw-semibold {{ $row['penerimaan_debit'] ? 'text-success' : 'text-muted' }}">
                                    {{ $row['penerimaan_debit'] ? 'Rp ' . number_format($row['penerimaan_debit'], 0, ',', '.') : '' }}
                                </td>
                                <td class="text-start">
                                    <div class="fw-semibold text-dark">{{ $row['keterangan'] }}</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">
                                        <span class="font-monospace">{{ $row['kode'] }}</span>
                                        &middot; {{ $row['kategori_label'] }}
                                    </div>
                                </td>
                                @if($row['is_first_in_date'])
                                    <td rowspan="{{ $row['date_rowspan'] }}" class="text-end align-middle font-monospace" style="background-color: #f8fafc;">
                                        <div class="fw-bold text-dark">
                                            Rp {{ number_format($row['total_belanja_harian'], 0, ',', '.') }}
                                        </div>
                                        <div class="{{ $row['sisa_saldo_harian'] >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 0.69rem; font-weight: 600;">
                                            Sisa Kas: {{ $row['sisa_saldo_harian'] >= 0 ? '' : '-' }}Rp {{ number_format(abs($row['sisa_saldo_harian']), 0, ',', '.') }}
                                        </div>
                                    </td>
                                    <td rowspan="{{ $row['date_rowspan'] }}" class="text-center align-middle fw-semibold" style="background-color: #eff6ff; color: #1e3a5f;">
                                        {{ $row['tanggal_display'] }}
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                                    Belum ada transaksi Kas Masuk atau Pengeluaran pada periode dan filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(count($bukuKasRows) > 0)
                        <tfoot>
                            <tr style="background-color: #fef9c3;">
                                <td class="text-center fw-bold text-dark">TOTAL:</td>
                                <td class="text-end font-monospace fw-bold text-danger">
                                    Rp {{ number_format($buku_kas['total_operasional'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="text-end font-monospace fw-bold text-primary">
                                    Rp {{ number_format($buku_kas['total_modal'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="text-end font-monospace fw-bold text-success">
                                    Rp {{ number_format($buku_kas['total_penerimaan'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="text-start fw-bold text-dark">
                                    Total Belanja: Rp {{ number_format($buku_kas['total_belanja'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="text-end font-monospace fw-bold {{ ($buku_kas['saldo_akhir'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                    Sisa: {{ ($buku_kas['saldo_akhir'] ?? 0) >= 0 ? '' : '-' }}Rp {{ number_format(abs($buku_kas['saldo_akhir'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="text-center text-muted">-</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover table-produk align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4 py-2.5">Bulan</th>
                            <th class="text-end py-2.5">Penjualan Bersih (Pesanan)</th>
                            <th class="text-end py-2.5">Kas Masuk (Modal &amp; Lain)</th>
                            <th class="text-end py-2.5">Total Pemasukan</th>
                            <th class="text-end py-2.5">
                                Kas Keluar ({{ $alokasiTabs[$activeAlokasi]['label'] ?? 'Semua' }})
                            </th>
                            <th class="text-end pe-4 py-2.5">Sisa Kas / Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            @php
                                $hasActivity = ($row['total_pemasukan'] > 0) || ($row['total_kas_keluar'] > 0);
                            @endphp
                            <tr class="{{ ! $hasActivity ? 'opacity-50' : '' }}">
                                <td class="ps-4 py-2.5 fw-semibold text-dark">{{ $row['label'] }}</td>
                                <td class="text-end py-2.5 font-monospace text-primary">Rp {{ number_format($row['penjualan_bersih'], 0, ',', '.') }}</td>
                                <td class="text-end py-2.5 font-monospace text-info">Rp {{ number_format($row['kas_masuk_lain'], 0, ',', '.') }}</td>
                                <td class="text-end py-2.5 font-monospace fw-semibold text-success">Rp {{ number_format($row['total_pemasukan'], 0, ',', '.') }}</td>
                                <td class="text-end py-2.5 font-monospace text-danger">Rp {{ number_format($row['total_kas_keluar'], 0, ',', '.') }}</td>
                                <td class="text-end pe-4 py-2.5 font-monospace fw-bold {{ $row['sisa_kas'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $row['sisa_kas'] >= 0 ? '' : '-' }}Rp {{ number_format(abs($row['sisa_kas']), 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td class="ps-4 py-2.5 text-uppercase">TOTAL</td>
                            <td class="text-end py-2.5 font-monospace text-primary">Rp {{ number_format($total['penjualan_bersih'], 0, ',', '.') }}</td>
                            <td class="text-end py-2.5 font-monospace text-info">Rp {{ number_format($total['kas_masuk_lain'], 0, ',', '.') }}</td>
                            <td class="text-end py-2.5 font-monospace text-success">Rp {{ number_format($total['total_pemasukan'], 0, ',', '.') }}</td>
                            <td class="text-end py-2.5 font-monospace text-danger">Rp {{ number_format($total['total_kas_keluar'], 0, ',', '.') }}</td>
                            <td class="text-end pe-4 py-2.5 font-monospace {{ $total['sisa_kas'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $total['sisa_kas'] >= 0 ? '' : '-' }}Rp {{ number_format(abs($total['sisa_kas']), 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
