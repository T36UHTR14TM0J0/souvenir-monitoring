<?php

namespace App\Http\Controllers;

use App\Exports\LaporanKeuanganExport;
use App\Exports\RincianPembelanjaanClientExport;
use App\Models\KasMasuk;
use App\Models\Pengeluaran;
use App\Models\Transaksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;

class LaporanKeuanganController extends Controller
{
    private const VALID_TABS = [
        'keuangan',
        'penjualan',
        'laba-rugi',
        'pengeluaran',
        'kasbon',
    ];

    /**
     * Halaman utama laporan keuangan (multi-tab).
     */
    public function index(Request $request)
    {
        $tab = $this->resolveAuthorizedTab($request);
        $bulan = $request->get('bulan', 'all');   // 1-12 atau 'all'
        $alokasi = (string) $request->get('alokasi', 'all');
        $viewMode = (string) $request->get('view', 'buku-kas');
        if (! in_array($viewMode, ['buku-kas', 'rekap'], true)) {
            $viewMode = 'buku-kas';
        }
        $tahunList = $this->getTahunList();
        $tahun = $this->resolveDefaultYear($request, $tahunList);

        $data = $this->resolveTabData($tab, $bulan, $tahun, $alokasi);

        $bulanList = $this->getBulanList();

        return view('laporan.keuangan', array_merge($data, compact(
            'tab', 'bulan', 'tahun', 'tahunList', 'bulanList', 'viewMode'
        ), ['withChart' => true]));
    }

    /**
     * Export PDF sesuai tab aktif.
     */
    public function exportPdf(Request $request)
    {
        $tab = $this->resolveAuthorizedTab($request);
        $bulan = $request->get('bulan', 'all');
        $alokasi = (string) $request->get('alokasi', 'all');
        $viewMode = (string) $request->get('view', 'buku-kas');
        if (! in_array($viewMode, ['buku-kas', 'rekap'], true)) {
            $viewMode = 'buku-kas';
        }
        $tahun = $this->resolveDefaultYear($request, $this->getTahunList());

        $data = $this->resolveTabData($tab, $bulan, $tahun, $alokasi);
        $bulanList = $this->getBulanList();

        $pdf = Pdf::loadView('laporan.keuangan-pdf', array_merge($data, compact(
            'tab', 'bulan', 'tahun', 'bulanList', 'viewMode'
        )));

        $pdf->setPaper('A4', in_array($tab, ['keuangan', 'laba-rugi', 'penjualan'], true) ? 'landscape' : 'portrait');

        $labelTab = $this->getTabFilenameLabel($tab);
        $filename = "Laporan-{$labelTab}-{$tahun}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Export Excel sesuai tab aktif.
     */
    public function exportExcel(Request $request)
    {
        $tab = $this->resolveAuthorizedTab($request);
        $bulan = $request->get('bulan', 'all');
        $alokasi = (string) $request->get('alokasi', 'all');
        $viewMode = (string) $request->get('view', 'buku-kas');
        $tahun = $this->resolveDefaultYear($request, $this->getTahunList());

        if ($tab === 'keuangan' && $viewMode === 'buku-kas') {
            return $this->exportExcelFormatKlien($request);
        }

        $data = $this->resolveTabData($tab, $bulan, $tahun, $alokasi);
        $rows = $this->transformToExcelRows($tab, $data);
        $bulanList = $this->getBulanList();

        $labelPeriode = $bulan === 'all'
            ? 'Semua Bulan '.$tahun
            : ($bulanList[(int) $bulan] ?? 'Bulan '.$bulan).' '.$tahun;

        $labelTab = $this->getTabFilenameLabel($tab);
        $filename = 'Laporan-'.$labelTab.'-'.str_replace(' ', '-', $labelPeriode).'.xlsx';

        return Excel::download(
            new LaporanKeuanganExport($rows, $tab, 'Laporan '.str_replace('-', ' ', $labelTab), $labelPeriode),
            $filename
        );
    }

    /**
     * Export Excel Buku Kas Rincian Pembelanjaan Toko (Format Asli Klien: Operasional vs Modal).
     */
    public function exportExcelFormatKlien(Request $request)
    {
        $bulan = $request->get('bulan', 'all');
        $tahun = $this->resolveDefaultYear($request, $this->getTahunList());
        $bulanList = $this->getBulanList();

        $labelPeriode = $bulan === 'all'
            ? 'Tahunan-'.$tahun
            : ($bulanList[(int) $bulan] ?? 'Bulan-'.$bulan).'-'.$tahun;

        $filename = 'Rincian-Pembelanjaan-Toko-'.str_replace(' ', '-', $labelPeriode).'.xlsx';

        return Excel::download(
            new RincianPembelanjaanClientExport($bulan, $tahun),
            $filename
        );
    }

    /**
     * Pastikan user memiliki permission untuk membuka tab laporan yang diminta.
     */
    private function resolveAuthorizedTab(Request $request): string
    {
        $user = $request->user();
        $requestedTab = $request->get('tab');

        if ($requestedTab !== null && in_array($requestedTab, self::VALID_TABS, true)) {
            $permName = $requestedTab === 'keuangan' ? 'laporan-laba-rugi' : "laporan-{$requestedTab}";
            $permExists = Permission::where('name', $permName)->exists();

            if ($permExists && (! $user || ! $user->can($permName))) {
                abort(403, 'Anda tidak memiliki hak akses untuk membuka menu laporan ini.');
            }

            return $requestedTab;
        }

        // Jika tidak ada parameter tab, arahkan ke tab pertama yang diizinkan untuk user tersebut
        foreach (self::VALID_TABS as $candidateTab) {
            $permName = $candidateTab === 'keuangan' ? 'laporan-laba-rugi' : "laporan-{$candidateTab}";
            $permExists = Permission::where('name', $permName)->exists();

            if (! $permExists || ($user && $user->can($permName))) {
                return $candidateTab;
            }
        }

        abort(403, 'Anda tidak memiliki hak akses ke modul laporan.');
    }

    /**
     * Resolve data array berdasarkan tab.
     */
    private function resolveTabData(string $tab, string|int $bulan, int $tahun, string $alokasi = 'all'): array
    {
        return match ($tab) {
            'penjualan' => $this->dataPenjualan($bulan, $tahun),
            'pengeluaran' => $this->dataPengeluaran($bulan, $tahun),
            'kasbon' => $this->dataKasbon($bulan, $tahun),
            'laba-rugi' => $this->dataLabaRugi($bulan, $tahun),
            default => $this->dataKeuangan($bulan, $tahun, $alokasi),
        };
    }

    /**
     * Scope helper untuk pesanan marketplace yang valid (bukan batal/retur).
     */
    private function validTransaksiQuery(): Builder
    {
        return Transaksi::query()->where(function (Builder $q) {
            $q->whereNull('status_pesanan')
                ->orWhereNotIn('status_pesanan', ['batal', 'retur']);
        });
    }

    // ============================================
    // DATA: LAPORAN KEUANGAN GABUNGAN (KAS MASUK + PESANAN VS KAS KELUAR)
    // ============================================
    private function dataKeuangan($bulan, int $tahun, string $alokasi = 'all'): array
    {
        if (! in_array($alokasi, ['all', 'bisnis', 'pribadi', 'kasbon'], true)) {
            $alokasi = 'all';
        }

        $bulanList = $this->getBulanList();
        $rows = [];

        if ($bulan === 'all') {
            foreach ($bulanList as $m => $namaBulan) {
                $rows[] = $this->buildKeuanganRow($namaBulan, $m, $tahun, $alokasi);
            }
            $activeRows = array_values(array_filter(
                $rows,
                fn (array $r): bool => $r['total_pemasukan'] > 0 || $r['total_kas_keluar'] > 0
            ));
            if (! empty($activeRows)) {
                $rows = $activeRows;
            }
        } else {
            $m = (int) $bulan;
            $rows[] = $this->buildKeuanganRow($bulanList[$m] ?? "Bulan {$m}", $m, $tahun, $alokasi);
        }

        $totalPenjualanBersih = (float) array_sum(array_column($rows, 'penjualan_bersih'));
        $totalKasMasukLain = (float) array_sum(array_column($rows, 'kas_masuk_lain'));
        $totalPemasukan = $totalPenjualanBersih + $totalKasMasukLain;
        $totalKasKeluarBahan = (float) array_sum(array_column($rows, 'kas_keluar_bahan'));
        $totalKasKeluarOperasional = (float) array_sum(array_column($rows, 'kas_keluar_operasional'));
        $totalKasKeluar = (float) array_sum(array_column($rows, 'total_kas_keluar'));
        $totalSisaKas = $totalPemasukan - $totalKasKeluar;

        // Rekap Kas Keluar per Kategori (sesuai filter alokasi)
        $pengQuery = Pengeluaran::query()->whereYear('tanggal', $tahun);
        if ($bulan !== 'all') {
            $pengQuery->whereMonth('tanggal', (int) $bulan);
        }
        if ($alokasi === 'bisnis') {
            $pengQuery->bisnis();
        } elseif ($alokasi === 'pribadi') {
            $pengQuery->pribadi();
        } elseif ($alokasi === 'kasbon') {
            $pengQuery->kasbon();
        }
        $pengeluarans = $pengQuery->get();
        $perKategori = $pengeluarans->groupBy('kategori')->map(function ($items, $kategori) use ($totalKasKeluar) {
            $jumlah = (float) $items->sum('jumlah');

            return [
                'kategori' => Pengeluaran::KATEGORI[$kategori] ?? ucfirst($kategori),
                'count' => $items->count(),
                'total' => $jumlah,
                'persen' => $totalKasKeluar > 0 ? round(($jumlah / $totalKasKeluar) * 100, 1) : 0,
            ];
        })->sortByDesc('total')->values();

        // Daftar Kas Masuk (Modal & Pendapatan Lain)
        $kasMasuks = collect();
        if (in_array($alokasi, ['all', 'bisnis'], true)) {
            $kmQuery = KasMasuk::query()->whereYear('tanggal', $tahun)->orderByDesc('tanggal');
            if ($bulan !== 'all') {
                $kmQuery->whereMonth('tanggal', (int) $bulan);
            }
            $kasMasuks = $kmQuery->get();
        }

        // Pencarian pada Rekap Bulanan
        $search = trim((string) request()->get('search', ''));
        if ($search !== '') {
            $qLower = mb_strtolower($search);
            $rows = array_values(array_filter(
                $rows,
                fn (array $r): bool => str_contains(mb_strtolower((string) $r['label']), $qLower)
            ));
        }

        $bukuKas = $this->buildBukuKasHarian($bulan, $tahun, $alokasi, $search);

        return [
            'alokasi' => $alokasi,
            'rows' => $rows,
            'buku_kas' => $bukuKas,
            'per_kategori' => $perKategori,
            'kas_masuks' => $kasMasuks,
            'total' => [
                'penjualan_bersih' => $totalPenjualanBersih,
                'kas_masuk_lain' => $totalKasMasukLain,
                'total_pemasukan' => $totalPemasukan,
                'kas_keluar_bahan' => $totalKasKeluarBahan,
                'kas_keluar_operasional' => $totalKasKeluarOperasional,
                'total_kas_keluar' => $totalKasKeluar,
                'sisa_kas' => $totalSisaKas,
            ],
            'chart' => [
                'labels' => array_column($rows, 'label'),
                'pemasukan' => array_column($rows, 'total_pemasukan'),
                'kas_keluar' => array_column($rows, 'total_kas_keluar'),
                'sisa_kas' => array_column($rows, 'sisa_kas'),
            ],
        ];
    }

    /**
     * Hitung satu baris periode Laporan Keuangan Gabungan.
     */
    private function buildKeuanganRow(string $label, int $bulan, int $tahun, string $alokasi = 'all'): array
    {
        $validTrx = $this->validTransaksiQuery()
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        $penjualanKotor = (float) (clone $validTrx)->sum('grand_total');
        $biayaAdmin = (float) (clone $validTrx)->sum('biaya_admin_marketplace');
        $penjualanBersih = $penjualanKotor - $biayaAdmin;

        $kasMasukLain = (float) KasMasuk::whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('jumlah');

        $totalPemasukan = $penjualanBersih + $kasMasukLain;

        $kasKeluarBahan = in_array($alokasi, ['all', 'bisnis'], true)
            ? (float) Pengeluaran::modalBahan()
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->sum('jumlah')
            : 0.0;

        $kasKeluarOperasional = in_array($alokasi, ['all', 'bisnis'], true)
            ? (float) Pengeluaran::operasionalMurni()
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->sum('jumlah')
            : 0.0;

        $pengQuery = Pengeluaran::whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        if ($alokasi !== 'all') {
            if ($alokasi === 'bisnis') {
                $pengQuery->bisnis();
            } elseif ($alokasi === 'pribadi') {
                $pengQuery->pribadi();
            } elseif ($alokasi === 'kasbon') {
                $pengQuery->kasbon();
            }
        }

        $totalKasKeluar = (float) $pengQuery->sum('jumlah');

        return [
            'label' => $label,
            'bulan' => $bulan,
            'penjualan_bersih' => $penjualanBersih,
            'kas_masuk_lain' => $kasMasukLain,
            'total_pemasukan' => $totalPemasukan,
            'kas_keluar_bahan' => $kasKeluarBahan,
            'kas_keluar_operasional' => $kasKeluarOperasional,
            'total_kas_keluar' => $totalKasKeluar,
            'sisa_kas' => $totalPemasukan - $totalKasKeluar,
        ];
    }

    /**
     * Bangun data Buku Kas Harian (Format Excel Asli Klien: Operasional, Modal, Penerimaan Debit, Keterangan, Saldo Total/Hari, Tanggal).
     */
    private function buildBukuKasHarian(string|int $bulan, int $tahun, string $alokasi = 'all', string $search = ''): array
    {
        $combined = collect();

        if (in_array($alokasi, ['all', 'bisnis'], true)) {
            $kmQuery = KasMasuk::query()->whereYear('tanggal', $tahun);
            if ($bulan !== 'all') {
                $kmQuery->whereMonth('tanggal', (int) $bulan);
            }

            foreach ($kmQuery->get() as $km) {
                $tanggalCarbon = $km->tanggal instanceof Carbon ? $km->tanggal : Carbon::parse($km->tanggal);
                $ket = $km->keterangan ?: ($km->tipe === 'modal_pemilik' ? 'MODAL PERHARI / SALDO' : 'PENDAPATAN LAIN');

                $combined->push([
                    'type' => 'kas_masuk',
                    'sort_order' => 0,
                    'id' => $km->id,
                    'kode' => $km->kode_transaksi,
                    'tanggal_key' => $tanggalCarbon->format('Y-m-d'),
                    'tanggal_display' => $tanggalCarbon->format('d/m/Y'),
                    'operasional' => null,
                    'modal' => null,
                    'penerimaan_debit' => (float) $km->jumlah,
                    'keterangan' => strtoupper($ket),
                    'kategori_label' => $km->tipe_label,
                    'tipe_alokasi' => 'kas_masuk',
                ]);
            }
        }

        $pgQuery = Pengeluaran::query()->whereYear('tanggal', $tahun);
        if ($bulan !== 'all') {
            $pgQuery->whereMonth('tanggal', (int) $bulan);
        }
        if ($alokasi === 'bisnis') {
            $pgQuery->bisnis();
        } elseif ($alokasi === 'pribadi') {
            $pgQuery->pribadi();
        } elseif ($alokasi === 'kasbon') {
            $pgQuery->kasbon();
        }

        foreach ($pgQuery->get() as $pg) {
            $tanggalCarbon = $pg->tanggal instanceof Carbon ? $pg->tanggal : Carbon::parse($pg->tanggal);
            $isModal = $pg->tipe_alokasi === 'bisnis'
                && in_array($pg->kategori, ['bahan_baku', 'jasa_produksi', 'perlengkapan'], true);

            $ket = trim((string) $pg->keterangan);
            if ($pg->tipe_alokasi === 'kasbon') {
                $nama = $pg->karyawan_nama ? strtoupper($pg->karyawan_nama).' [ KASBON ]' : 'KASBON KARYAWAN';
                $ket = ($ket !== '' && ! str_contains(strtoupper($ket), strtoupper($pg->karyawan_nama ?? 'KASBON')))
                    ? $nama.' - '.$ket
                    : $nama;
            } elseif ($pg->tipe_alokasi === 'pribadi') {
                $ket = str_starts_with(strtoupper($ket), '[ PRIVE ]')
                    ? $ket
                    : '[ PRIVE ] '.($ket !== '' ? $ket : $pg->kategori_label);
            } elseif ($ket === '') {
                $ket = $pg->kategori_label;
            }

            $nominal = (float) $pg->jumlah;

            $combined->push([
                'type' => 'pengeluaran',
                'sort_order' => 1,
                'id' => $pg->id,
                'kode' => $pg->kode_pengeluaran,
                'tanggal_key' => $tanggalCarbon->format('Y-m-d'),
                'tanggal_display' => $tanggalCarbon->format('d/m/Y'),
                'operasional' => $isModal ? null : $nominal,
                'modal' => $isModal ? $nominal : null,
                'penerimaan_debit' => null,
                'keterangan' => strtoupper($ket),
                'kategori_label' => $pg->kategori_label,
                'tipe_alokasi' => $pg->tipe_alokasi,
            ]);
        }

        if ($search !== '') {
            $qLower = mb_strtolower($search);
            $combined = $combined->filter(function (array $item) use ($qLower): bool {
                return str_contains(mb_strtolower($item['keterangan']), $qLower)
                    || str_contains(mb_strtolower((string) $item['kode']), $qLower)
                    || str_contains(mb_strtolower((string) $item['kategori_label']), $qLower)
                    || str_contains(mb_strtolower($item['tanggal_display']), $qLower);
            });
        }

        $sorted = $combined->sort(function (array $a, array $b): int {
            $cmp = strcmp($a['tanggal_key'], $b['tanggal_key']);
            if ($cmp !== 0) {
                return $cmp;
            }
            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }

            return $a['id'] <=> $b['id'];
        })->values();

        // Hitung total belanja per tanggal & running saldo kas
        $groupedByDate = $sorted->groupBy('tanggal_key');
        $dailySummary = [];
        $runningSaldo = 0.0;

        foreach ($groupedByDate as $dateKey => $items) {
            $dailyOperasional = (float) $items->sum(fn (array $i) => $i['operasional'] ?? 0);
            $dailyModal = (float) $items->sum(fn (array $i) => $i['modal'] ?? 0);
            $dailyPenerimaan = (float) $items->sum(fn (array $i) => $i['penerimaan_debit'] ?? 0);
            $dailyBelanja = $dailyOperasional + $dailyModal;
            $runningSaldo += ($dailyPenerimaan - $dailyBelanja);

            $dailySummary[$dateKey] = [
                'rowspan' => $items->count(),
                'total_belanja_harian' => $dailyBelanja,
                'sisa_saldo_harian' => $runningSaldo,
            ];
        }

        $rows = [];
        $seenDates = [];
        $no = 1;

        foreach ($sorted as $item) {
            $dateKey = $item['tanggal_key'];
            $isFirst = ! isset($seenDates[$dateKey]);
            $seenDates[$dateKey] = true;

            $rows[] = array_merge($item, [
                'no' => $no++,
                'is_first_in_date' => $isFirst,
                'date_rowspan' => $dailySummary[$dateKey]['rowspan'],
                'total_belanja_harian' => $dailySummary[$dateKey]['total_belanja_harian'],
                'sisa_saldo_harian' => $dailySummary[$dateKey]['sisa_saldo_harian'],
            ]);
        }

        $totalOperasional = (float) $sorted->sum(fn (array $i) => $i['operasional'] ?? 0);
        $totalModal = (float) $sorted->sum(fn (array $i) => $i['modal'] ?? 0);
        $totalPenerimaan = (float) $sorted->sum(fn (array $i) => $i['penerimaan_debit'] ?? 0);

        return [
            'rows' => $rows,
            'total_operasional' => $totalOperasional,
            'total_modal' => $totalModal,
            'total_penerimaan' => $totalPenerimaan,
            'total_belanja' => $totalOperasional + $totalModal,
            'saldo_akhir' => $totalPenerimaan - ($totalOperasional + $totalModal),
        ];
    }

    // ============================================
    // DATA: LABA/RUGI (MURNI OPERASIONAL BISNIS)
    // ============================================
    private function dataLabaRugi($bulan, int $tahun): array
    {
        if ($bulan === 'all') {
            $rows = [];
            for ($i = 1; $i <= 12; $i++) {
                $rows[] = $this->buildLabaRugiRow(
                    Carbon::create(null, $i, 1)->translatedFormat('F'),
                    $i,
                    $tahun
                );
            }
        } else {
            $bulanInt = (int) $bulan;
            $bulanNama = $this->getBulanList()[$bulanInt] ?? 'Bulan Ini';
            $rows = [
                $this->buildLabaRugiRow("Ringkasan {$bulanNama} {$tahun}", $bulanInt, $tahun),
            ];
        }

        $totalPenjualan = (float) array_sum(array_column($rows, 'penjualan'));
        $totalBiayaAdmin = (float) array_sum(array_column($rows, 'biaya_admin'));
        $totalPenghasilanBersih = (float) array_sum(array_column($rows, 'penghasilan_bersih'));
        $totalPendapatanLain = (float) array_sum(array_column($rows, 'pendapatan_lain'));
        $totalPembelian = (float) array_sum(array_column($rows, 'pembelian'));
        $totalLabaKotor = (float) array_sum(array_column($rows, 'laba_kotor'));
        $totalPengeluaran = (float) array_sum(array_column($rows, 'pengeluaran'));
        $totalBiayaIklan = (float) array_sum(array_column($rows, 'biaya_iklan'));
        $totalLabaBersih = (float) array_sum(array_column($rows, 'laba_bersih'));
        $totalPrive = (float) array_sum(array_column($rows, 'prive'));
        $totalBatalRetur = (float) array_sum(array_column($rows, 'omzet_batal_retur'));
        $countBatalRetur = (int) array_sum(array_column($rows, 'count_batal_retur'));

        $marginBersih = $totalPenjualan > 0
            ? round(($totalLabaBersih / $totalPenjualan) * 100, 1)
            : 0.0;

        $search = trim((string) request()->get('search', ''));
        $filteredRows = $rows;
        if ($search !== '') {
            $qLower = mb_strtolower($search);
            $filteredRows = array_values(array_filter($rows, fn (array $r) => str_contains(mb_strtolower((string) $r['label']), $qLower)));
        }

        return [
            'rows' => $filteredRows,
            'total' => [
                'penjualan' => $totalPenjualan,
                'biaya_admin' => $totalBiayaAdmin,
                'penghasilan_bersih' => $totalPenghasilanBersih,
                'pendapatan_lain' => $totalPendapatanLain,
                'pembelian' => $totalPembelian,
                'laba_kotor' => $totalLabaKotor,
                'pengeluaran' => $totalPengeluaran,
                'biaya_iklan' => $totalBiayaIklan,
                'laba_bersih' => $totalLabaBersih,
                'margin_bersih' => $marginBersih,
                'prive' => $totalPrive,
                'omzet_batal_retur' => $totalBatalRetur,
                'count_batal_retur' => $countBatalRetur,
            ],
            'chart' => [
                'labels' => array_column($rows, 'label'),
                'penjualan' => array_column($rows, 'penghasilan_bersih'),
                'pembelian' => array_column($rows, 'pembelian'),
                'pengeluaran' => array_column($rows, 'pengeluaran'),
                'laba_bersih' => array_column($rows, 'laba_bersih'),
            ],
        ];
    }

    /**
     * Hitung satu baris periode Laba/Rugi.
     */
    private function buildLabaRugiRow(string $label, int $bulan, int $tahun): array
    {
        $validTrx = $this->validTransaksiQuery()
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        $penjualanKotor = (float) (clone $validTrx)->sum('grand_total');
        $biayaAdmin = (float) (clone $validTrx)->sum('biaya_admin_marketplace');
        $penghasilanBersih = $penjualanKotor - $biayaAdmin;

        $batalReturQuery = Transaksi::query()
            ->whereIn('status_pesanan', ['batal', 'retur'])
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        $omzetBatalRetur = (float) (clone $batalReturQuery)->sum('grand_total');
        $countBatalRetur = (int) (clone $batalReturQuery)->count();

        $pendapatanLain = (float) KasMasuk::where('tipe', 'pendapatan_lain')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('jumlah');

        $pembelian = (float) Pengeluaran::modalBahan()
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('jumlah');

        $pengeluaran = (float) Pengeluaran::operasionalMurni()
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('jumlah');

        $biayaIklan = (float) Pengeluaran::bisnis()
            ->where('kategori', 'iklan')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('jumlah');

        $prive = (float) Pengeluaran::pribadi()
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('jumlah');

        $labaKotor = ($penghasilanBersih + $pendapatanLain) - $pembelian;
        $labaBersih = $labaKotor - $pengeluaran;

        return [
            'label' => $label,
            'bulan' => $bulan,
            'penjualan' => $penjualanKotor,
            'biaya_admin' => $biayaAdmin,
            'penghasilan_bersih' => $penghasilanBersih,
            'pendapatan_lain' => $pendapatanLain,
            'pembelian' => $pembelian,
            'laba_kotor' => $labaKotor,
            'pengeluaran' => $pengeluaran,
            'biaya_iklan' => $biayaIklan,
            'laba_bersih' => $labaBersih,
            'prive' => $prive,
            'omzet_batal_retur' => $omzetBatalRetur,
            'count_batal_retur' => $countBatalRetur,
        ];
    }

    // ============================================
    // DATA: PENJUALAN MARKETPLACE
    // ============================================
    private function dataPenjualan($bulan, int $tahun): array
    {
        $query = Transaksi::with('details')->whereYear('tanggal', $tahun);

        if ($bulan !== 'all') {
            $query->whereMonth('tanggal', (int) $bulan);
        }

        $search = trim((string) request()->get('search', ''));

        $transaksis = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();

        if ($search !== '') {
            $qLower = mb_strtolower($search);
            $transaksis = $transaksis->filter(fn (Transaksi $t) => str_contains(mb_strtolower((string) $t->kode_transaksi), $qLower)
                || str_contains(mb_strtolower((string) $t->no_pesanan_marketplace), $qLower)
                || str_contains(mb_strtolower((string) $t->nama_pelanggan), $qLower)
                || str_contains(mb_strtolower((string) $t->channel), $qLower)
                || str_contains(mb_strtolower((string) $t->kurir), $qLower)
                || str_contains(mb_strtolower((string) $t->no_resi), $qLower)
            )->values();
        }

        // Pisahkan transaksi valid vs batal/retur untuk akurasi omzet
        $validTransaksis = $transaksis->filter(fn (Transaksi $t) => ! in_array($t->status_pesanan, ['batal', 'retur'], true));
        $batalReturTransaksis = $transaksis->filter(fn (Transaksi $t) => in_array($t->status_pesanan, ['batal', 'retur'], true));

        $totalPenjualan = (float) $validTransaksis->sum('grand_total');
        $totalBiayaAdmin = (float) $validTransaksis->sum('biaya_admin_marketplace');
        $totalBersih = $totalPenjualan - $totalBiayaAdmin;
        $totalDiskon = (float) $validTransaksis->sum('total_diskon');
        $totalItem = (int) $validTransaksis->sum(fn ($t) => $t->details->sum('qty'));
        $totalTransaksi = $validTransaksis->count();

        $totalBatalRetur = (float) $batalReturTransaksis->sum('grand_total');
        $countBatalRetur = $batalReturTransaksis->count();

        // Breakdown per Marketplace Channel (Shopee, Lazada, TikTok Shop)
        $channels = [
            'shopee' => ['label' => 'Shopee', 'badge' => 'warning', 'icon' => 'fa-bag-shopping'],
            'lazada' => ['label' => 'Lazada', 'badge' => 'primary', 'icon' => 'fa-cart-shopping'],
            'tiktok' => ['label' => 'TikTok Shop', 'badge' => 'dark', 'icon' => 'fa-brands fa-tiktok'],
        ];

        $perChannel = collect($channels)->map(function (array $meta, string $key) use ($validTransaksis, $totalPenjualan) {
            $items = $validTransaksis->where('channel', $key);
            $omzetKotor = (float) $items->sum('grand_total');
            $adminFee = (float) $items->sum('biaya_admin_marketplace');
            $bersih = $omzetKotor - $adminFee;

            return [
                'channel' => $key,
                'label' => $meta['label'],
                'badge' => $meta['badge'],
                'icon' => $meta['icon'],
                'transaksi' => $items->count(),
                'item' => (int) $items->sum(fn ($t) => $t->details->sum('qty')),
                'omzet_kotor' => $omzetKotor,
                'biaya_admin' => $adminFee,
                'penghasilan_bersih' => $bersih,
                'persen_omzet' => $totalPenjualan > 0 ? round(($omzetKotor / $totalPenjualan) * 100, 1) : 0,
            ];
        })->values();

        // Chart per bulan / per hari (Pesanan Valid)
        if ($bulan === 'all') {
            $labels = [];
            $values = [];
            for ($i = 1; $i <= 12; $i++) {
                $labels[] = Carbon::create(null, $i, 1)->translatedFormat('M');
                $values[] = (float) $this->validTransaksiQuery()
                    ->whereMonth('tanggal', $i)
                    ->whereYear('tanggal', $tahun)
                    ->sum('grand_total');
            }
        } else {
            $daysInMonth = Carbon::create($tahun, (int) $bulan, 1)->daysInMonth;
            $labels = [];
            $values = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $labels[] = $d;
                $values[] = (float) $this->validTransaksiQuery()
                    ->whereDate('tanggal', Carbon::create($tahun, (int) $bulan, $d)->format('Y-m-d'))
                    ->sum('grand_total');
            }
        }

        $perPage = 15;
        $currentPage = Paginator::resolveCurrentPage();
        $paginatedRows = (new LengthAwarePaginator(
            $transaksis->forPage($currentPage, $perPage)->values(),
            $transaksis->count(),
            $perPage,
            $currentPage,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();

        return [
            'rows' => $transaksis,
            'paginatedRows' => $paginatedRows,
            'per_channel' => $perChannel,
            'total' => [
                'penjualan' => $totalPenjualan,
                'biaya_admin' => $totalBiayaAdmin,
                'penghasilan_bersih' => $totalBersih,
                'diskon' => $totalDiskon,
                'item' => $totalItem,
                'transaksi' => $totalTransaksi,
                'batal_retur_nominal' => $totalBatalRetur,
                'batal_retur_count' => $countBatalRetur,
            ],
            'chart' => [
                'labels' => $labels,
                'values' => $values,
            ],
        ];
    }

    // ============================================
    // DATA: PENGELUARAN TOKO (MURNI BISNIS & ADS)
    // ============================================
    private function dataPengeluaran($bulan, int $tahun): array
    {
        $query = Pengeluaran::bisnis()->whereYear('tanggal', $tahun);

        if ($bulan !== 'all') {
            $query->whereMonth('tanggal', (int) $bulan);
        }

        $search = trim((string) request()->get('search', ''));

        $pengeluarans = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();

        if ($search !== '') {
            $qLower = mb_strtolower($search);
            $pengeluarans = $pengeluarans->filter(fn (Pengeluaran $p) => str_contains(mb_strtolower((string) $p->kode_pengeluaran), $qLower)
                || str_contains(mb_strtolower((string) $p->keterangan), $qLower)
                || str_contains(mb_strtolower((string) $p->kategori_label), $qLower)
            )->values();
        }

        $totalPengeluaran = (float) $pengeluarans->sum('jumlah');
        $totalIklan = (float) $pengeluarans->where('kategori', 'iklan')->sum('jumlah');
        $totalPacking = (float) $pengeluarans->where('kategori', 'packing')->sum('jumlah');
        $totalOperasionalLain = $totalPengeluaran - $totalIklan - $totalPacking;
        $totalTransaksi = $pengeluarans->count();

        // Pengeluaran per kategori bisnis
        $perKategori = $pengeluarans->groupBy('kategori')->map(function ($items, $kategori) {
            return [
                'kategori_key' => $kategori,
                'kategori' => Pengeluaran::KATEGORI[$kategori] ?? ucfirst($kategori),
                'total' => (float) $items->sum('jumlah'),
                'count' => $items->count(),
            ];
        })->sortByDesc('total')->values();

        if ($bulan === 'all') {
            $labels = [];
            $values = [];
            for ($i = 1; $i <= 12; $i++) {
                $labels[] = Carbon::create(null, $i, 1)->translatedFormat('M');
                $values[] = (float) Pengeluaran::bisnis()->whereMonth('tanggal', $i)
                    ->whereYear('tanggal', $tahun)->sum('jumlah');
            }
        } else {
            $daysInMonth = Carbon::create($tahun, (int) $bulan, 1)->daysInMonth;
            $labels = [];
            $values = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $labels[] = $d;
                $values[] = (float) Pengeluaran::bisnis()->whereDate('tanggal', Carbon::create($tahun, (int) $bulan, $d)->format('Y-m-d'))
                    ->sum('jumlah');
            }
        }

        return [
            'rows' => $pengeluarans,
            'total' => [
                'pengeluaran' => $totalPengeluaran,
                'bisnis' => $totalPengeluaran,
                'iklan' => $totalIklan,
                'packing' => $totalPacking,
                'operasional_lain' => $totalOperasionalLain,
                'transaksi' => $totalTransaksi,
                'per_kategori' => $perKategori,
            ],
            'chart' => [
                'labels' => $labels,
                'values' => $values,
            ],
        ];
    }

    // ============================================
    // DATA: BUKU KASBON KARYAWAN
    // ============================================
    private function dataKasbon($bulan, int $tahun): array
    {
        $query = Pengeluaran::kasbon()->whereYear('tanggal', $tahun);

        if ($bulan !== 'all') {
            $query->whereMonth('tanggal', (int) $bulan);
        }

        $search = trim((string) request()->get('search', ''));

        $kasbons = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();

        if ($search !== '') {
            $qLower = mb_strtolower($search);
            $kasbons = $kasbons->filter(fn (Pengeluaran $p) => str_contains(mb_strtolower((string) $p->kode_pengeluaran), $qLower)
                || str_contains(mb_strtolower((string) $p->karyawan_nama), $qLower)
                || str_contains(mb_strtolower((string) $p->keterangan), $qLower)
            )->values();
        }

        $totalKasbon = (float) $kasbons->sum('jumlah');
        $totalLunas = (float) $kasbons->where('status_kasbon', 'lunas')->sum('jumlah');
        $totalBelumLunas = (float) $kasbons->where('status_kasbon', '!=', 'lunas')->sum('jumlah');

        $perKaryawan = $kasbons->groupBy('karyawan_nama')->map(function ($items, $nama) {
            $namaClean = $nama ?: 'Tanpa Nama';
            $total = (float) $items->sum('jumlah');
            $lunas = (float) $items->where('status_kasbon', 'lunas')->sum('jumlah');
            $sisa = $total - $lunas;

            return [
                'nama' => $namaClean,
                'total' => $total,
                'lunas' => $lunas,
                'sisa' => $sisa,
                'count' => $items->count(),
            ];
        })->sortByDesc('sisa')->values();

        return [
            'rows' => $kasbons,
            'per_karyawan' => $perKaryawan,
            'total' => [
                'total_kasbon' => $totalKasbon,
                'total_lunas' => $totalLunas,
                'total_belum_lunas' => $totalBelumLunas,
                'transaksi' => $kasbons->count(),
            ],
            'chart' => [
                'labels' => $perKaryawan->pluck('nama')->toArray(),
                'values' => $perKaryawan->pluck('sisa')->toArray(),
            ],
        ];
    }

    // ============================================
    // HELPER: Daftar Tahun & Bulan
    // ============================================
    private function getBulanList(): array
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April',   5 => 'Mei',      6 => 'Juni',
            7 => 'Juli',    8 => 'Agustus',  9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
    }

    private function getTabFilenameLabel(string $tab): string
    {
        return match ($tab) {
            'keuangan' => 'Keuangan-Kas-Masuk-Dan-Keluar',
            'penjualan' => 'Laporan-Pesanan',
            'pengeluaran' => 'Biaya-Operasional-Dan-Bahan',
            'kasbon' => 'Kasbon-Tim',
            default => 'Laba-Rugi',
        };
    }

    /**
     * Tentukan tahun default: gunakan tahun dari request jika ada,
     * atau tahun berjalan jika tersedia datanya, jika tidak gunakan tahun terbaru di database.
     */
    private function resolveDefaultYear(Request $request, Collection $tahunList): int
    {
        if ($request->filled('tahun')) {
            return (int) $request->get('tahun');
        }

        if ($tahunList->contains((int) now()->year)) {
            return (int) now()->year;
        }

        return (int) ($tahunList->first() ?? now()->year);
    }

    private function getTahunList()
    {
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $yearExpr = $isSqlite ? "strftime('%Y', tanggal) as tahun" : 'YEAR(tanggal) as tahun';

        $tahunTransaksi = Transaksi::select(DB::raw($yearExpr))->distinct()->pluck('tahun');
        $tahunPengeluaran = Pengeluaran::select(DB::raw($yearExpr))->distinct()->pluck('tahun');
        $tahunKasMasuk = KasMasuk::select(DB::raw($yearExpr))->distinct()->pluck('tahun');

        $tahunList = collect()
            ->merge($tahunTransaksi)
            ->merge($tahunPengeluaran)
            ->merge($tahunKasMasuk)
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        if ($tahunList->isEmpty()) {
            $tahunList = collect([now()->year]);
        }

        return $tahunList;
    }

    /**
     * Transform data per tab ke bentuk array Excel.
     */
    private function transformToExcelRows(string $tab, array $data): array
    {
        $rows = [];

        switch ($tab) {
            case 'keuangan':
                foreach ($data['rows'] as $row) {
                    $rows[] = [
                        $row['label'],
                        $row['penjualan_bersih'],
                        $row['kas_masuk_lain'],
                        $row['total_pemasukan'],
                        $row['kas_keluar_bahan'],
                        $row['kas_keluar_operasional'],
                        $row['total_kas_keluar'],
                        $row['sisa_kas'],
                    ];
                }
                $rows[] = [
                    'TOTAL',
                    $data['total']['penjualan_bersih'],
                    $data['total']['kas_masuk_lain'],
                    $data['total']['total_pemasukan'],
                    $data['total']['kas_keluar_bahan'],
                    $data['total']['kas_keluar_operasional'],
                    $data['total']['total_kas_keluar'],
                    $data['total']['sisa_kas'],
                ];
                break;

            case 'laba-rugi':
                foreach ($data['rows'] as $row) {
                    $rows[] = [
                        $row['label'],
                        $row['penjualan'],
                        $row['biaya_admin'],
                        $row['penghasilan_bersih'],
                        $row['pembelian'],
                        $row['laba_kotor'],
                        $row['pengeluaran'],
                        $row['laba_bersih'],
                    ];
                }
                $rows[] = [
                    'TOTAL',
                    $data['total']['penjualan'],
                    $data['total']['biaya_admin'],
                    $data['total']['penghasilan_bersih'],
                    $data['total']['pembelian'],
                    $data['total']['laba_kotor'],
                    $data['total']['pengeluaran'],
                    $data['total']['laba_bersih'],
                ];
                break;

            case 'penjualan':
                foreach ($data['rows'] as $trx) {
                    $omzet = (float) $trx->grand_total;
                    $admin = (float) $trx->biaya_admin_marketplace;
                    $rows[] = [
                        $trx->kode_transaksi,
                        $trx->tanggal->format('d/m/Y'),
                        strtoupper($trx->channel ?? 'OFFLINE'),
                        $trx->nama_pelanggan ?? '-',
                        $trx->status_pesanan_label,
                        (int) $trx->details->sum('qty'),
                        $omzet,
                        $admin,
                        $omzet - $admin,
                    ];
                }
                $rows[] = [
                    'TOTAL (PESANAN VALID)',
                    '',
                    '',
                    '',
                    '',
                    $data['total']['item'],
                    $data['total']['penjualan'],
                    $data['total']['biaya_admin'],
                    $data['total']['penghasilan_bersih'],
                ];
                break;

            case 'pengeluaran':
                foreach ($data['rows'] as $pgl) {
                    $rows[] = [
                        $pgl->kode_pengeluaran,
                        $pgl->tanggal->format('d/m/Y'),
                        $pgl->kategori_label,
                        $pgl->keterangan,
                        (float) $pgl->jumlah,
                    ];
                }
                $rows[] = [
                    'TOTAL',
                    '',
                    '',
                    '',
                    $data['total']['pengeluaran'],
                ];
                break;

            case 'kasbon':
                foreach ($data['rows'] as $kb) {
                    $rows[] = [
                        $kb->kode_pengeluaran,
                        $kb->tanggal->format('d/m/Y'),
                        $kb->karyawan_nama ?? '-',
                        $kb->keterangan,
                        (float) $kb->jumlah,
                        ucfirst(str_replace('_', ' ', $kb->status_kasbon ?? 'belum_lunas')),
                    ];
                }
                $rows[] = [
                    'TOTAL',
                    '',
                    '',
                    '',
                    $data['total']['total_kasbon'],
                    'Sisa Belum Lunas: '.$data['total']['total_belum_lunas'],
                ];
                break;
        }

        return $rows;
    }
}
