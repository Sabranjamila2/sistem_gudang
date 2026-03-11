<?php

namespace App\Imports;

use App\Models\Barang;
use App\Models\StockMovement;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\WithValidation;

class ItemsImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnFailure
{
    use SkipsFailures;

    public int $total = 0;
    public int $created = 0;
    public int $updated = 0;

    public function model(array $row)
    {
        $this->total++;

        $name = trim((string) Arr::get($row, 'name', ''));
        if ($name === '') {
            return null;
        }

        $data = [
            'nama_barang' => $name,
            'kategori' => Arr::get($row, 'category') ?: null,
            'satuan' => Arr::get($row, 'unit') ?: null,
        ];

        // Optional numeric fields
        if (($val = Arr::get($row, 'min_stock')) !== null && $val !== '') {
            $data['min_stock'] = (int) $val;
        }
        if (($val = Arr::get($row, 'current_stock')) !== null && $val !== '') {
            $data['stok'] = (int) $val;
        }
        if (($val = Arr::get($row, 'expiry_date')) !== null && $val !== '') {
            try {
                $data['expiry_date'] = Carbon::parse($val)->toDateString();
            } catch (\Throwable $e) {
                // ignore parse error, validation should catch typical errors
            }
        }

        $existing = Barang::where('nama_barang', $name)->first();
        if ($existing) {
            $before = (int) $existing->stok;
            $existing->fill($data);
            $existing->save();
            $after = (int) $existing->stok;
            if ($after !== $before) {
                StockMovement::create([
                    'barang_id' => $existing->id,
                    'type' => 'adjustment',
                    'quantity' => abs($after - $before),
                    'before_stock' => $before,
                    'after_stock' => $after,
                    'reference' => 'Import Excel',
                    'notes' => 'Penyesuaian stok lewat impor',
                    'occurred_at' => now(),
                    'created_by' => Auth::id(),
                ]);
            }
            $this->updated++;
            return null;
        }

        // New item
        $created = Barang::create($data);
        // Create opening stock movement if stok set
        $stock = (int) ($data['stok'] ?? 0);
        if ($stock > 0) {
            StockMovement::create([
                'barang_id' => $created->id,
                'type' => 'in',
                'quantity' => $stock,
                'before_stock' => 0,
                'after_stock' => $stock,
                'reference' => 'Import Excel',
                'notes' => 'Saldo awal dari impor',
                'occurred_at' => now(),
                'created_by' => Auth::id(),
            ]);
        }
        $this->created++;
        return $created;
    }

    public function rules(): array
    {
        return [
            '*.name' => ['required', 'string', 'max:150'],
            '*.category' => ['nullable', 'string', 'max:50'],
            '*.unit' => ['nullable', 'string', 'max:30'],
            '*.min_stock' => ['nullable', 'integer', 'min:0'],
            '*.current_stock' => ['nullable', 'integer', 'min:0'],
            '*.expiry_date' => ['nullable', 'date'],
        ];
    }
}

