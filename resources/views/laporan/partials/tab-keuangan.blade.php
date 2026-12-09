{{-- TAB KEUANGAN GABUNGAN: PEMASUKAN (PESANAN + KAS MASUK) VS KAS KELUAR --}}

@php
    $activeAlokasi = $alokasi ?? 'all';
    $alokasiTabs = [
        'all' => ['label' => 'Semua Alokasi', 'icon' => 'fas fa-layer-group'],
        'bisnis' => ['label' => 'Bisnis (Toko)', 'icon' => 'fas fa-store'],
        'pribadi' => ['label' => 'Pribadi (Prive)', 'icon' => 'fas fa-user'],
        'kasbon' => ['label' => 'Kasbon Karyawan', 'icon' => 'fas fa-hand-holding-dollar'],
    ];
@endphp

{{-- 1. REKAP BULANAN RINGKAS + SUB-TAB ALOKASI KEUANGAN --}}
<div class="card card-modern bg-white mb-0">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 34px; height: 34px; background: #eef2ff; color: #26476f;">
                <i class="fas fa-scale-balanced"></i>
            </span>
            <div>
                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Rekap Arus Keuangan (Kas Masuk &amp; Pesanan vs Kas Keluar)</h6>
                <div class="text-muted" style="font-size: 0.73rem; margin-top: 2px;">
                    Penjualan Bersih dari <strong>Laporan Pesanan</strong> digabung dengan <strong>Kas Masuk (Modal/Lainnya)</strong> lalu dikurangi <strong>Kas Keluar</strong>.
                </div>
            </div>
        </div>

        {{-- Tabs Pemisah Alokasi Keuangan (Semua, Bisnis, Pribadi, Kasbon) --}}
        <div class="d-flex flex-wrap align-items-center gap-1.5" role="tablist" aria-label="Filter Alokasi Keuangan">
            @foreach($alokasiTabs as $key => $meta)
                @php
                    $isActive = $activeAlokasi === $key;
                @endphp
                <a href="{{ route('laporan.keuangan', ['tab' => 'keuangan', 'bulan' => $bulan, 'tahun' => $tahun, 'alokasi' => $key, 'search' => request('search')]) }}"
                   class="btn btn-sm rounded-pill px-3 py-1.5 fw-semibold {{ $isActive ? 'btn-primary shadow-sm' : 'btn-outline-secondary' }}"
                   style="font-size: 0.76rem;">
                    <i class="{{ $meta['icon'] }} me-1"></i>
                    <span>{{ $meta['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="card-body p-0">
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
    </div>
</div>
