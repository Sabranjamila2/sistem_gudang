<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class JadwalCatering extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_DONE = 'done';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING_APPROVAL,
        self::STATUS_APPROVED,
        self::STATUS_CONFIRMED,
        self::STATUS_DONE,
    ];

    protected $fillable = [
        'tanggal',
        'sesi',
        'lokasi_pengiriman',
        'status',
        'porsi',
        'catatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function jadwalMenus()
    {
        return $this->hasMany(JadwalCateringMenu::class);
    }

    public function bahans()
    {
        return $this->hasManyThrough(
            JadwalCateringBahan::class,
            JadwalCateringMenu::class,
            'jadwal_catering_id',
            'jadwal_catering_menu_id',
            'id',
            'id'
        );
    }

    public function purchaseRequests()
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isPendingApproval(): bool
    {
        return $this->status === self::STATUS_PENDING_APPROVAL;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    public function getMenuSummaryAttribute(): string
    {
        $menuLines = $this->relationLoaded('jadwalMenus')
            ? $this->jadwalMenus->loadMissing('menu:id,nama_menu')
            : $this->jadwalMenus()->with('menu:id,nama_menu')->get();

        return $this->buildMenuSummary($menuLines) ?? 'Belum ada menu';
    }

    public function getBahanSummaryAttribute(): ?string
    {
        $approvedOnly = $this->isApproved() || $this->isConfirmed() || $this->isDone();
        $bahanLines = $this->relationLoaded('bahans')
            ? $this->bahans->loadMissing('barang:id,nama_barang,satuan')
            : $this->bahans()->with('barang:id,nama_barang,satuan')->get();

        if ($approvedOnly) {
            $bahanLines = $bahanLines->filter(fn ($bahan) => (bool) $bahan->is_approved)->values();
        }

        return $this->buildBahanSummary($bahanLines);
    }

    private function buildMenuSummary(Collection $menuLines): ?string
    {
        $menuNames = $menuLines
            ->map(fn ($menuLine) => $menuLine->displayName())
            ->filter()
            ->values();

        if ($menuNames->isEmpty()) {
            return null;
        }

        $visibleNames = $menuNames->take(3)->implode(', ');
        $remaining = $menuNames->count() - 3;

        return $remaining > 0
            ? $visibleNames.', +'.$remaining.' menu'
            : $visibleNames;
    }

    private function buildBahanSummary(Collection $bahanLines): ?string
    {
        $bahanSummary = $bahanLines
            ->groupBy(fn ($bahan) => $bahan->materialKey())
            ->map(function ($rows) {
                $first = $rows->first();
                $barangName = $first?->materialName() ?? 'Bahan';
                $satuan = $rows->pluck('satuan')->filter()->first() ?: ($first?->barang?->satuan ?? null);
                $qty = (int) $rows->sum('qty_estimasi');

                return trim($barangName.' '.$qty.($satuan ? ' '.$satuan : ''));
            })
            ->filter()
            ->values();

        if ($bahanSummary->isEmpty()) {
            return null;
        }

        $visible = $bahanSummary->take(4)->implode(', ');
        $remaining = $bahanSummary->count() - 4;

        return $remaining > 0
            ? $visible.', +'.$remaining.' bahan'
            : $visible;
    }
}
