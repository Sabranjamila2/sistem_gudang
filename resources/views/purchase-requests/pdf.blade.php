<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $purchaseRequest->nomor_pr ?: 'Purchase Order' }}</title>
    <style>
        body { color: #111827; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        h1, h2, h3, p { margin: 0; }
        .header { border-bottom: 2px solid #059669; margin-bottom: 16px; padding-bottom: 12px; }
        .brand { color: #047857; font-size: 18px; font-weight: bold; }
        .title { font-size: 22px; font-weight: bold; margin-top: 4px; }
        .meta { margin-top: 10px; width: 100%; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta .label { color: #6b7280; width: 120px; }
        .category { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 13px; font-weight: bold; margin-top: 14px; padding: 7px 8px; }
        table.items { border-collapse: collapse; margin-top: 0; width: 100%; }
        table.items th, table.items td { border: 1px solid #d1d5db; padding: 6px; text-align: left; vertical-align: top; }
        table.items th { background: #f3f4f6; color: #374151; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
        .muted { color: #6b7280; }
        .summary { margin: 10px 0 4px; width: 100%; }
        .summary td { border: 1px solid #d1d5db; padding: 6px; }
        .summary .label { background: #f9fafb; color: #374151; font-weight: bold; width: 160px; }
        .footer { border-top: 1px solid #d1d5db; color: #6b7280; font-size: 10px; margin-top: 18px; padding-top: 8px; }
    </style>
</head>
<body>
    @php
        $money = static fn ($value) => $value !== null && $value !== '' ? 'Rp ' . number_format((float) $value, 0, ',', '.') : '-';
        $estimatedTotal = $purchaseRequest->items->sum(fn ($item) => $item->estimated_unit_price !== null ? (float) $item->estimated_unit_price * (int) $item->qty_requested : 0);
        $actualTotal = $purchaseRequest->items->sum(fn ($item) => $item->actual_unit_price !== null ? (float) $item->actual_unit_price * (int) ($item->qty_received ?? $item->qty_requested) : 0);
    @endphp

    <div class="header">
        <div class="brand">{{ config('app.name', 'STOKKU') }}</div>
        <div class="title">Daftar Belanja / Purchase Order</div>
        <table class="meta">
            <tr>
                <td class="label">Nomor</td>
                <td>{{ $purchaseRequest->nomor_pr ?: 'Draft' }}</td>
                <td class="label">Status</td>
                <td>{{ $purchaseRequest->statusLabel() }}</td>
            </tr>
            <tr>
                <td class="label">Judul</td>
                <td>{{ $purchaseRequest->judul }}</td>
                <td class="label">Dibutuhkan</td>
                <td>{{ $purchaseRequest->needed_at?->format('d M Y') ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Requester</td>
                <td>{{ $purchaseRequest->requester?->name ?: '-' }}</td>
                <td class="label">Dicetak</td>
                <td>{{ now()->format('d M Y H:i') }}</td>
            </tr>
            @if ($purchaseRequest->jadwalCatering)
                <tr>
                    <td class="label">Jadwal</td>
                    <td colspan="3">
                        {{ $purchaseRequest->jadwalCatering->tanggal?->format('d M Y') }}
                        - {{ $purchaseRequest->jadwalCatering->sesi }}
                        @if ($purchaseRequest->jadwalCatering->lokasi_pengiriman)
                            ({{ $purchaseRequest->jadwalCatering->lokasi_pengiriman }})
                        @endif
                    </td>
                </tr>
            @endif
            @if ($purchaseRequest->notes)
                <tr>
                    <td class="label">Catatan</td>
                    <td colspan="3">{{ $purchaseRequest->notes }}</td>
                </tr>
            @endif
        </table>
        <table class="summary">
            <tr>
                <td class="label">Total Estimasi</td>
                <td>{{ $money($estimatedTotal) }}</td>
                <td class="label">Total Sebenarnya</td>
                <td>{{ $money($actualTotal) }}</td>
            </tr>
        </table>
    </div>

    @forelse ($groupedItems as $category => $items)
        <div class="category">{{ $category }}</div>
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 15%;">Kode</th>
                    <th>Nama Barang</th>
                    <th style="width: 13%;">Qty Diminta</th>
                    <th style="width: 13%;">Qty Diterima</th>
                    <th style="width: 8%;">Satuan</th>
                    <th style="width: 12%;">Harga Est.</th>
                    <th style="width: 12%;">Harga Aktual</th>
                    <th style="width: 16%;">Alasan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $item->itemCode() }}</td>
                        <td>
                            {{ $item->itemName() }}
                            @if ($item->isManualItem())
                                <div class="muted">Belum terhubung ke master barang</div>
                            @endif
                        </td>
                        <td class="right">{{ $item->qty_requested }}</td>
                        <td class="right">{{ $item->qty_received !== null ? $item->qty_received : '-' }}</td>
                        <td>{{ $item->satuan ?: '-' }}</td>
                        <td class="right">
                            {{ $money($item->estimated_unit_price) }}
                            @if ($item->estimated_unit_price !== null)
                                <div class="muted">Total: {{ $money((float) $item->estimated_unit_price * (int) $item->qty_requested) }}</div>
                            @endif
                        </td>
                        <td class="right">
                            {{ $money($item->actual_unit_price) }}
                            @if ($item->actual_unit_price !== null)
                                <div class="muted">Total: {{ $money((float) $item->actual_unit_price * (int) ($item->qty_received ?? $item->qty_requested)) }}</div>
                            @endif
                        </td>
                        <td>{{ $item->reason ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p class="muted">Tidak ada item PO.</p>
    @endforelse

    <div class="footer">
        Dokumen ini dikelompokkan berdasarkan kategori barang untuk memudahkan proses belanja.
    </div>
</body>
</html>
