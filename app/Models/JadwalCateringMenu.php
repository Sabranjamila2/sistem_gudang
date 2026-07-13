<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JadwalCateringMenu extends Model
{
    use HasFactory;

    protected $fillable = [
        'jadwal_catering_id',
        'menu_id',
        'nama_menu_manual',
        'jumlah_pax',
        'catatan',
    ];

    public function jadwalCatering()
    {
        return $this->belongsTo(JadwalCatering::class);
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function bahans()
    {
        return $this->hasMany(JadwalCateringBahan::class);
    }

    public function usesMasterMenu(): bool
    {
        return $this->menu_id !== null;
    }

    public function normalizedManualName(): ?string
    {
        $normalized = Str::of((string) $this->nama_menu_manual)->squish()->lower()->value();

        return $normalized !== '' ? $normalized : null;
    }

    public function displayName(): string
    {
        if ($this->usesMasterMenu()) {
            return $this->menu?->nama_menu ?? 'Menu terarsip';
        }

        return trim((string) $this->nama_menu_manual) ?: 'Menu manual';
    }

    public function displayCategory(): ?string
    {
        return $this->menu?->kategori ?: null;
    }

    public function syncBahansFromTemplate(bool $replaceExisting = true): void
    {
        $this->loadMissing('menu.menuBahans', 'jadwalCatering');

        if ($replaceExisting) {
            $this->bahans()->delete();
        }

        if (! $this->usesMasterMenu()) {
            return;
        }

        $templateBahans = $this->menu?->menuBahans ?? collect();
        if ($templateBahans->isEmpty()) {
            return;
        }

        $basePax = max((int) ($this->menu?->base_pax ?? 1), 1);
        $actualPax = max((int) $this->jumlah_pax, 1);
        $multiplier = $actualPax / $basePax;

        foreach ($templateBahans as $templateBahan) {
            $scaledQty = max((int) ceil($templateBahan->qty * $multiplier), 1);

            $this->bahans()->create([
                'barang_id' => $templateBahan->barang_id,
                'qty_estimasi' => $scaledQty,
                'satuan' => $templateBahan->satuan,
                'catatan' => $templateBahan->catatan,
            ]);
        }
    }
}
