<?php

namespace App\Support;

class BarangCategory
{
    public const DAGING_LAUK = 'Daging & Lauk';
    public const SAYUR_BUAH_BUMBU = 'Sayuran, Buah, Bumbu';
    public const GROCERIES = 'Groceries';
    public const PERLENGKAPAN = 'Perlengkapan';

    public static function options(): array
    {
        return [
            self::DAGING_LAUK,
            self::SAYUR_BUAH_BUMBU,
            self::GROCERIES,
            self::PERLENGKAPAN,
        ];
    }

    public static function normalize(?string $category, ?string $itemName = null): ?string
    {
        $category = is_string($category) ? trim($category) : null;

        if ($category !== null && $category !== '') {
            $normalized = self::normalizeLegacyCategory($category);

            if ($normalized !== null) {
                return $normalized;
            }
        }

        return self::guessFromName($itemName);
    }

    public static function guessFromName(?string $itemName): ?string
    {
        $name = self::clean($itemName);

        if ($name === '') {
            return null;
        }

        if (self::containsAny($name, [
            'box', 'dus', 'mika', 'plastik', 'kantong', 'paper bag', 'kertas', 'nasi box',
            'sendok', 'garpu', 'sumpit', 'sedotan', 'gelas', 'cup', 'piring', 'mangkuk',
            'tisu', 'tissue', 'serbet', 'label', 'stiker', 'lakban', 'isolasi', 'foil',
            'aluminium foil', 'sarung tangan', 'masker', 'apron', 'topi', 'wadah', 'tray',
            'container', 'kemasan', 'tusuk', 'tusukan', 'staples', 'spidol', 'pulpen',
            'sabun', 'detergen', 'deterjen', 'spons',
        ])) {
            return self::PERLENGKAPAN;
        }

        if (self::containsAny($name, [
            'ayam', 'daging', 'sapi', 'kambing', 'bebek', 'ikan', 'udang', 'cumi', 'seafood',
            'telur', 'puyuh', 'bakso', 'sosis', 'nugget', 'fillet', 'dada', 'paha', 'ati',
            'ampela', 'hati', 'tempe', 'tahu', 'abon', 'kornet', 'rendang', 'tongkol',
            'tuna', 'lele', 'gurame', 'nila', 'bawal', 'patin',
        ])) {
            return self::DAGING_LAUK;
        }

        if (self::containsAny($name, [
            'sayur', 'sayuran', 'buah', 'bayam', 'kangkung', 'sawi', 'kol', 'kubis',
            'wortel', 'kentang', 'buncis', 'kacang panjang', 'tauge', 'toge', 'timun',
            'mentimun', 'tomat', 'cabai', 'cabe', 'rawit', 'paprika', 'brokoli', 'terong',
            'labu', 'jagung', 'daun', 'bawang', 'serai', 'sereh', 'jahe', 'kunyit',
            'lengkuas', 'laos', 'ketumbar', 'merica', 'lada', 'pala', 'kemiri', 'jinten',
            'kayu manis', 'cengkeh', 'kapulaga', 'asam', 'jeruk', 'lemon', 'salam',
            'pandan', 'bumbu', 'saus', 'saos', 'sambal', 'kecap', 'garam', 'kaldu',
            'penyedap', 'msg', 'royco', 'masako', 'apel', 'pisang', 'melon', 'semangka',
            'pepaya', 'nanas', 'mangga', 'anggur', 'stroberi', 'strawberry',
        ])) {
            return self::SAYUR_BUAH_BUMBU;
        }

        if (self::containsAny($name, [
            'beras', 'nasi', 'minyak', 'gula', 'tepung', 'terigu', 'maizena', 'tapioka',
            'sagu', 'mie', 'mi ', 'bihun', 'kwetiau', 'pasta', 'makaroni', 'roti',
            'santan', 'susu', 'krimer', 'creamer', 'keju', 'margarin', 'mentega',
            'butter', 'mayones', 'mayonnaise', 'oat', 'sereal', 'cereal', 'kacang',
            'kerupuk', 'emping', 'abon', 'selai', 'sirup', 'teh', 'kopi', 'air mineral',
        ])) {
            return self::GROCERIES;
        }

        return null;
    }

    private static function normalizeLegacyCategory(string $category): ?string
    {
        $clean = self::clean($category);

        return match ($clean) {
            self::clean(self::DAGING_LAUK), 'daging', 'lauk', 'protein', 'frozen' => self::DAGING_LAUK,
            self::clean(self::SAYUR_BUAH_BUMBU), 'sayur', 'sayuran', 'buah', 'bumbu' => self::SAYUR_BUAH_BUMBU,
            self::clean(self::GROCERIES), 'grocery', 'sembako', 'bahan pokok', 'dry goods' => self::GROCERIES,
            self::clean(self::PERLENGKAPAN), 'alat', 'peralatan', 'kemasan', 'packaging' => self::PERLENGKAPAN,
            default => null,
        };
    }

    private static function clean(?string $value): string
    {
        $value = strtolower(trim((string) $value));

        return preg_replace('/\s+/', ' ', $value) ?: '';
    }

    private static function containsAny(string $value, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($value, $needle)) {
                return true;
            }
        }

        return false;
    }
}
