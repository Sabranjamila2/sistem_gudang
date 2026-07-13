<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class StockMovement extends Model
{
    use HasFactory;

    private const SYSTEM_EXPIRY_PREFIX = 'Expired batch: ';

    protected $fillable = [
        'barang_id',
        'type',
        'quantity',
        'before_stock',
        'after_stock',
        'reference',
        'notes',
        'occurred_at',
        'created_by',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class)->withTrashed();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function incomingExpiryDate(): ?Carbon
    {
        $expiryLine = collect(preg_split('/\r\n|\r|\n/', (string) $this->notes))
            ->map(fn ($line) => trim((string) $line))
            ->first(fn ($line) => Str::startsWith($line, self::SYSTEM_EXPIRY_PREFIX));

        if (! $expiryLine) {
            return null;
        }

        $rawDate = trim(Str::after($expiryLine, self::SYSTEM_EXPIRY_PREFIX));

        try {
            return $rawDate !== '' ? Carbon::parse($rawDate)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function displayNotes(): ?string
    {
        $notes = collect(preg_split('/\r\n|\r|\n/', (string) $this->notes))
            ->map(fn ($line) => trim((string) $line))
            ->reject(fn ($line) => $line === '' || Str::startsWith($line, self::SYSTEM_EXPIRY_PREFIX))
            ->implode(PHP_EOL);

        return $notes !== '' ? $notes : null;
    }
}
