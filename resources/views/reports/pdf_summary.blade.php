<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h1,h2,h3 { margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #ddd; padding: 6px; }
        th { background: #f2f2f2; }
        .muted { color: #666; }
    </style>
    <title>Laporan Stok</title>
}</head>
<body>
    <h2>Laporan Stok - Ringkasan</h2>
    <p class="muted">Total Item: {{ $totalItems }} | Hampir Kadaluarsa (≤ {{ $nearDays }} hari): {{ $nearExpiries->count() }}</p>

    <h3>Stok Di Bawah Minimum</h3>
    <table>
        <thead>
            <tr>
                <th>Nama Barang</th>
                <th>Stok</th>
                <th>Min Stok</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lowStocks as $b)
            <tr>
                <td>{{ $b->nama_barang }}</td>
                <td>{{ $b->stok }}</td>
                <td>{{ $b->min_stock }}</td>
            </tr>
            @empty
            <tr><td colspan="3" class="muted" style="text-align:center">Tidak ada data</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>Hampir Kadaluarsa (≤ {{ $nearDays }} hari)</h3>
    <table>
        <thead>
            <tr>
                <th>Nama Barang</th>
                <th>Kadaluarsa</th>
                <th>Stok</th>
            </tr>
        </thead>
        <tbody>
            @forelse($nearExpiries as $b)
            <tr>
                <td>{{ $b->nama_barang }}</td>
                <td>{{ \Illuminate\Support\Carbon::parse($b->expiry_date)->format('d M Y') }}</td>
                <td>{{ $b->stok }}</td>
            </tr>
            @empty
            <tr><td colspan="3" class="muted" style="text-align:center">Tidak ada data</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

