<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Pergerakan Stok</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background: #f5f5f5; }
    </style>
</head>
<body>
    <h3>Laporan Pergerakan Stok ({{ $type === 'both' ? 'Masuk & Keluar' : strtoupper($type) }})</h3>
    <table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Barang</th>
                <th>Jenis</th>
                <th>Qty</th>
                <th>Before -> After</th>
                <th>Expired Batch</th>
                <th>Referensi</th>
                <th>Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movements as $m)
            <tr>
                <td>{{ optional($m->occurred_at)->format('d M Y H:i') }}</td>
                <td>{{ $m->barang->nama_barang ?? '-' }}</td>
                <td>{{ $m->type }}</td>
                <td>{{ $m->quantity }}</td>
                <td>{{ $m->before_stock }} -> {{ $m->after_stock }}</td>
                <td>{{ $m->incomingExpiryDate()?->format('d M Y') ?: '-' }}</td>
                <td>{{ $m->reference ?: '-' }}</td>
                <td>{{ $m->creator->name ?? '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="8" style="text-align:center">Tidak ada data</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
