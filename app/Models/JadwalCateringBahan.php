<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JadwalCateringBahan extends Model
{
    use HasFactory;

    protected $table = 'jadwal_catering_bahan';

    protected $fillable = [
        'jadwal_catering_menu_id',
        'barang_id',
        'nama_barang_manual',
        'qty_estimasi',
        'qty_realisasi',
        'satuan',
        'catatan',
        'is_approved',
    ];

    public function jadwalCateringMenu()
    {
        return $this->belongsTo(JadwalCateringMenu::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class)->withTrashed();
    }

    public static function normalizeManualName(?string $value): ?string
    {
        $normalized = Str::of((string) $value)->squish()->lower()->value();

        return $normalized !== '' ? $normalized : null;
    }

    public function usesMasterBarang(): bool
    {
        return $this->barang_id !== null;
    }

    public function isManualItem(): bool
    {
        return ! $this->usesMasterBarang() && $this->normalizedManualName() !== null;
    }

    public function normalizedManualName(): ?string
    {
        return self::normalizeManualName($this->nama_barang_manual);
    }

    public function materialKey(): string
    {
        if ($this->usesMasterBarang()) {
            return 'barang:'.$this->barang_id;
        }

        return 'manual:'.($this->normalizedManualName() ?? 'tanpa-nama-'.$this->id);
    }

    public function materialCode(): string
    {
        if ($this->usesMasterBarang()) {
            return $this->barang?->kode_barang ?? '-';
        }

        return 'MANUAL';
    }

    public function materialName(): string
    {
        if ($this->usesMasterBarang()) {
            return $this->barang?->nama_barang ?? 'Barang terarsip';
        }

        return trim((string) $this->nama_barang_manual) ?: 'Bahan manual';
    }

    public function materialLabel(): string
    {
        return trim($this->materialCode().' - '.$this->materialName());
    }
}
