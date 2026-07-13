<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_ORDERED = 'ordered';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_ORDERED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public const SOURCE_DRAFT_SHORTAGE = 'draft_shortage';
    public const SOURCE_ADJUSTMENT_SHORTAGE = 'adjustment_shortage';
    public const SOURCE_MANUAL = 'manual';

    public const SOURCES = [
        self::SOURCE_DRAFT_SHORTAGE,
        self::SOURCE_ADJUSTMENT_SHORTAGE,
        self::SOURCE_MANUAL,
    ];

    protected $fillable = [
        'nomor_pr',
        'jadwal_catering_id',
        'requested_by',
        'status',
        'source_context',
        'judul',
        'needed_at',
        'notes',
        'total_items',
        'total_shortage_qty',
    ];

    protected $casts = [
        'needed_at' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $purchaseRequest): void {
            $purchaseRequest->active_source_context = $purchaseRequest->status === self::STATUS_CANCELLED
                ? null
                : $purchaseRequest->source_context;
        });
    }

    public function jadwalCatering()
    {
        return $this->belongsTo(JadwalCatering::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items()
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'Open',
            self::STATUS_ORDERED => 'Ordered',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
            default => ucfirst((string) $this->status),
        };
    }

    public function sourceLabel(): string
    {
        return match ($this->source_context) {
            self::SOURCE_DRAFT_SHORTAGE => 'Kekurangan stok sebelum konfirmasi jadwal',
            self::SOURCE_ADJUSTMENT_SHORTAGE => 'Kekurangan stok untuk penyesuaian realisasi',
            self::SOURCE_MANUAL => 'Purchase order manual',
            default => 'Purchase request',
        };
    }
}
