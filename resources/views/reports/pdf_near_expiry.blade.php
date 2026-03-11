<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Mendekati Kedaluwarsa</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background: #f5f5f5; }
    </style>
    </head>
<body>
    <h3>Laporan Barang Mendekati Kedaluwarsa (&le; {{ $nearDays }} hari)</h3>
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Kedaluwarsa</th>
                <th>Stok</th>
                <th>Satuan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($nearExpiries as $b)
            <tr>
                <td>{{ $b->nama_barang }}</td>
                <td>{{ $b->kategori }}</td>
                <td>{{ \Illuminate\Support\Carbon::parse($b->expiry_date)->format('d M Y') }}</td>
                <td>{{ $b->stok }}</td>
                <td>{{ $b->satuan }}</td>
            </tr>
            @empty
            <tr><td colspan="5" style="text-align:center">Tidak ada data</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

