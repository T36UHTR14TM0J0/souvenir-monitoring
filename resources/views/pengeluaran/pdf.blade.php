<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Kas Keluar - {{ now()->format('d M Y') }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 9px; color: #1f2937; padding: 16px; line-height: 1.4; }
        .header { text-align: center; border-bottom: 3px double #26476f; padding-bottom: 10px; margin-bottom: 12px; }
        .header h1 { font-size: 14px; color: #26476f; margin-bottom: 3px; font-weight: bold; }
        .header .subtitle { font-size: 9.5px; color: #4b5563; }
        table.data-table { width: 100%; border-collapse: collapse; font-size: 8px; }
        table.data-table thead th { background-color: #26476f; color: #ffffff; padding: 5px 6px; text-align: left; font-size: 7.5px; text-transform: uppercase; border: 1px solid #1a304d; }
        table.data-table tbody td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
        table.data-table tbody tr:nth-child(even) td { background-color: #f9fafb; }
        table.data-table tfoot td { padding: 6px; background-color: #e5e7eb; border-top: 2px solid #9ca3af; font-weight: bold; font-size: 8.5px; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .text-red { color: #dc2626; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>DAFTAR KAS KELUAR — TOKO SOUVENIR JIBRANIME</h1>
        <div class="subtitle">Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB &bull; Oleh: {{ auth()->user()->name ?? '-' }}</div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 15%;">Kode</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 14%;">Alokasi</th>
                <th style="width: 18%;">Kategori</th>
                <th>Keterangan</th>
                <th class="text-right" style="width: 14%;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pengeluarans as $idx => $pgl)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $pgl->kode_pengeluaran }}</td>
                    <td>{{ $pgl->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $pgl->tipe_alokasi_label }}</td>
                    <td>{{ $pgl->kategori_label }}</td>
                    <td>{{ $pgl->keterangan ?? '-' }}</td>
                    <td class="text-right text-red">Rp {{ number_format($pgl->jumlah, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 14px; color: #9ca3af;">Belum ada data kas keluar.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6">TOTAL KAS KELUAR ({{ count($pengeluarans) }} transaksi)</td>
                <td class="text-right text-red">Rp {{ number_format($totalFiltered, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
