<?php

namespace App\Imports;

use App\Models\Barang;
use App\Models\StockMovement;
use App\Support\BarangCategory;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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

    public function __construct(
        private readonly ?int $createdBy = null,
    ) {
    }

    public function model(array $row)
    {
        $this->total++;

        $code = strtoupper(trim((string) Arr::get($row, 'kode_barang', '')));
        $name = trim((string) Arr::get($row, 'name', Arr::get($row, 'nama_barang', '')));

        if ($code === '' || $name === '') {
            return null;
        }

        $data = [
            'kode_barang' => $code,
            'nama_barang' => $name,
            'kategori' => BarangCategory::normalize(
                Arr::get($row, 'category', Arr::get($row, 'kategori')),
                $name,
            ),
            'satuan' => Arr::get($row, 'unit', Arr::get($row, 'satuan')) ?: null,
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

        DB::transaction(function () use ($code, $data): void {
            $existing = Barang::withTrashed()
                ->lockForUpdate()
                ->where('kode_barang', $code)
                ->first();

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $before = (int) $existing->stok;
                $existing->fill($data);
                $existing->save();
                $after = (int) $existing->stok;

                if (array_key_exists('stok', $data) && $after !== $before) {
                    StockMovement::create([
                        'barang_id' => $existing->id,
                        'type' => 'adjustment',
                        'quantity' => abs($after - $before),
                        'before_stock' => $before,
                        'after_stock' => $after,
                        'reference' => 'Import Excel',
                        'notes' => 'Penyesuaian stok lewat impor',
                        'occurred_at' => now(),
                        'created_by' => $this->createdBy,
                    ]);
                }

                $this->updated++;

                return;
            }

            $data['stok'] = (int) ($data['stok'] ?? 0);
            $created = Barang::create($data);

            if ($data['stok'] > 0) {
                StockMovement::create([
                    'barang_id' => $created->id,
                    'type' => 'in',
                    'quantity' => $data['stok'],
                    'before_stock' => 0,
                    'after_stock' => $data['stok'],
                    'reference' => 'Import Excel',
                    'notes' => 'Saldo awal dari impor',
                    'occurred_at' => now(),
                    'created_by' => $this->createdBy,
                ]);
            }

            $this->created++;
        });

        return null;
    }

    public function rules(): array
    {
        return [
            '*.kode_barang' => ['required', 'string', 'max:50'],
            '*.name' => ['nullable', 'string', 'max:150'],
            '*.nama_barang' => ['nullable', 'string', 'max:150'],
            '*.category' => ['nullable', 'string', 'max:50'],
            '*.kategori' => ['nullable', 'string', 'max:50'],
            '*.unit' => ['nullable', 'string', 'max:30'],
            '*.satuan' => ['nullable', 'string', 'max:30'],
            '*.min_stock' => ['nullable', 'integer', 'min:0'],
            '*.current_stock' => ['nullable', 'integer', 'min:0'],
            '*.expiry_date' => ['nullable', 'date'],
        ];
    }
}
