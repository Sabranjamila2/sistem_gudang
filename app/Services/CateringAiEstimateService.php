<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\JadwalCateringBahan;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class CateringAiEstimateService
{
    public function generate(JadwalCatering $jadwalCatering): Collection
    {
        $apiKey = (string) config('services.openai.api_key');
        $model = (string) config('services.openai.catering_estimate_model');

        if ($apiKey === '' || $model === '') {
            throw ValidationException::withMessages([
                'ai_estimate' => 'Konfigurasi OpenAI belum lengkap. Isi OPENAI_API_KEY dan OPENAI_CATERING_ESTIMATE_MODEL terlebih dahulu.',
            ]);
        }

        $jadwalCatering->loadMissing([
            'jadwalMenus.menu',
        ]);

        if ($jadwalCatering->jadwalMenus->isEmpty()) {
            throw ValidationException::withMessages([
                'ai_estimate' => 'Tambahkan minimal satu menu sebelum generate estimasi AI.',
            ]);
        }

        $masterBarangs = Barang::query()
            ->orderBy('kategori')
            ->orderBy('nama_barang')
            ->get(['id', 'kode_barang', 'nama_barang', 'kategori', 'satuan']);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(90)
                ->withToken($apiKey)
                ->post(rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/').'/responses', [
                    'model' => $model,
                    'input' => [
                        [
                            'role' => 'developer',
                            'content' => [
                                [
                                    'type' => 'input_text',
                                    'text' => $this->buildDeveloperPrompt(),
                                ],
                            ],
                        ],
                        [
                            'role' => 'user',
                            'content' => [
                                [
                                    'type' => 'input_text',
                                    'text' => $this->buildUserPrompt($jadwalCatering, $masterBarangs),
                                ],
                            ],
                        ],
                    ],
                    'text' => [
                        'format' => [
                            'type' => 'json_schema',
                            'name' => 'catering_estimate',
                            'strict' => true,
                            'schema' => $this->responseSchema(),
                        ],
                    ],
                ])
                ->throw();
        } catch (RequestException $exception) {
            $apiMessage = $exception->response?->json('error.message');

            throw ValidationException::withMessages([
                'ai_estimate' => $apiMessage ?: 'Gagal menghubungi layanan AI untuk estimasi bahan.',
            ]);
        }

        $payload = $response->json();
        $rawOutput = $this->extractOutputText($payload);

        if ($rawOutput === null) {
            throw ValidationException::withMessages([
                'ai_estimate' => 'Respons AI tidak berisi data estimasi yang bisa diproses.',
            ]);
        }

        $decoded = json_decode($rawOutput, true);

        if (! is_array($decoded) || ! isset($decoded['menus']) || ! is_array($decoded['menus'])) {
            throw ValidationException::withMessages([
                'ai_estimate' => 'Format respons AI tidak sesuai skema estimasi bahan.',
            ]);
        }

        return $this->normalizeResponse(
            collect($decoded['menus']),
            $jadwalCatering->jadwalMenus->pluck('id')->map(fn ($id) => (int) $id),
            $masterBarangs->keyBy('id'),
        );
    }

    private function buildDeveloperPrompt(): string
    {
        return implode("\n", [
            'Anda adalah asisten estimasi bahan catering untuk gudang.',
            'Tugas Anda hanya menghitung draft kebutuhan bahan mentah berdasarkan menu dan jumlah pax.',
            'Gunakan pengetahuan resep catering yang paling umum dan realistis berdasarkan nama menu yang diberikan.',
            'Prioritaskan bahan mentah, bumbu, kemasan, dan pelengkap yang realistis dibutuhkan produksi.',
            'Jika bahan yang setara ada di master barang, isi matched_barang_id dengan ID master tersebut.',
            'Jika tidak ada padanan yang jelas di master barang, isi matched_barang_id dengan 0.',
            'qty_estimasi harus berupa bilangan bulat minimal 1.',
            'Gunakan satuan yang paling masuk akal dan konsisten.',
            'Hindari menuliskan nama menu sebagai bahan.',
            'Jangan menambahkan penjelasan di luar JSON schema yang diminta.',
        ]);
    }

    private function buildUserPrompt(JadwalCatering $jadwalCatering, Collection $masterBarangs): string
    {
        $menus = $jadwalCatering->jadwalMenus->map(function ($jadwalMenu) {
            return [
                'jadwal_menu_id' => $jadwalMenu->id,
                'nama_menu' => $jadwalMenu->displayName(),
                'jumlah_pax' => (int) $jadwalMenu->jumlah_pax,
            ];
        })->values();

        $payload = [
            'jadwal' => [
                'id' => $jadwalCatering->id,
                'tanggal' => $jadwalCatering->tanggal?->toDateString(),
                'sesi' => $jadwalCatering->sesi,
                'lokasi_pengiriman' => $jadwalCatering->lokasi_pengiriman,
                'porsi_total' => (int) $jadwalCatering->porsi,
                'catatan' => $jadwalCatering->catatan,
            ],
            'menus' => $menus,
            'master_barang' => $masterBarangs
                ->map(fn (Barang $barang) => [
                    'id' => $barang->id,
                    'kode_barang' => $barang->kode_barang,
                    'nama_barang' => $barang->nama_barang,
                    'kategori' => $barang->kategori,
                    'satuan' => $barang->satuan,
                ])
                ->values(),
        ];

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function responseSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['menus'],
            'properties' => [
                'menus' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['jadwal_menu_id', 'ingredients'],
                        'properties' => [
                            'jadwal_menu_id' => [
                                'type' => 'integer',
                            ],
                            'ingredients' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'additionalProperties' => false,
                                    'required' => ['nama_bahan', 'matched_barang_id', 'qty_estimasi', 'satuan', 'catatan'],
                                    'properties' => [
                                        'nama_bahan' => [
                                            'type' => 'string',
                                        ],
                                        'matched_barang_id' => [
                                            'type' => 'integer',
                                        ],
                                        'qty_estimasi' => [
                                            'type' => 'integer',
                                        ],
                                        'satuan' => [
                                            'type' => 'string',
                                        ],
                                        'catatan' => [
                                            'type' => 'string',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function extractOutputText(array $payload): ?string
    {
        $textContent = collect($payload['output'] ?? [])
            ->flatMap(fn ($item) => $item['content'] ?? [])
            ->firstWhere('type', 'output_text');

        return is_array($textContent) ? ($textContent['text'] ?? null) : null;
    }

    private function normalizeResponse(
        Collection $menus,
        Collection $expectedMenuIds,
        Collection $masterBarangLookup
    ): Collection {
        $normalizedMenus = $menus
            ->map(function (array $menuData) use ($expectedMenuIds, $masterBarangLookup) {
                $jadwalMenuId = (int) ($menuData['jadwal_menu_id'] ?? 0);

                if (! $expectedMenuIds->contains($jadwalMenuId)) {
                    return null;
                }

                $ingredients = collect($menuData['ingredients'] ?? [])
                    ->map(function (array $ingredient) use ($masterBarangLookup) {
                        $matchedBarangId = max((int) ($ingredient['matched_barang_id'] ?? 0), 0);
                        $barang = $matchedBarangId > 0 ? $masterBarangLookup->get($matchedBarangId) : null;
                        $namaBahan = trim((string) ($ingredient['nama_bahan'] ?? ''));
                        $manualName = $barang ? null : ($namaBahan !== '' ? $namaBahan : null);
                        $materialKey = $barang
                            ? 'barang:'.$barang->id
                            : 'manual:'.(JadwalCateringBahan::normalizeManualName($manualName) ?? 'tanpa-nama');

                        return [
                            'material_key' => $materialKey,
                            'barang_id' => $barang?->id,
                            'nama_barang_manual' => $manualName,
                            'qty_estimasi' => max((int) ($ingredient['qty_estimasi'] ?? 0), 1),
                            'satuan' => trim((string) ($ingredient['satuan'] ?? '')) ?: ($barang?->satuan ?? null),
                            'catatan' => trim((string) ($ingredient['catatan'] ?? '')),
                        ];
                    })
                    ->filter(fn ($ingredient) => $ingredient['barang_id'] !== null || $ingredient['nama_barang_manual'] !== null)
                    ->groupBy('material_key')
                    ->map(function (Collection $groupedIngredients) {
                        $first = $groupedIngredients->first();

                        return [
                            'barang_id' => $first['barang_id'],
                            'nama_barang_manual' => $first['nama_barang_manual'],
                            'qty_estimasi' => (int) $groupedIngredients->sum('qty_estimasi'),
                            'satuan' => $groupedIngredients->pluck('satuan')->filter()->first(),
                            'catatan' => $groupedIngredients->pluck('catatan')->filter()->unique()->implode(' | '),
                        ];
                    })
                    ->values();

                return [
                    'jadwal_menu_id' => $jadwalMenuId,
                    'ingredients' => $ingredients,
                ];
            })
            ->filter()
            ->values();

        $returnedMenuIds = $normalizedMenus->pluck('jadwal_menu_id')->map(fn ($id) => (int) $id);
        $missingMenuIds = $expectedMenuIds->diff($returnedMenuIds)->values();

        if ($missingMenuIds->isNotEmpty()) {
            throw ValidationException::withMessages([
                'ai_estimate' => 'Respons AI tidak lengkap. Estimasi untuk beberapa menu belum terbentuk.',
            ]);
        }

        if ($normalizedMenus->contains(fn ($menu) => collect($menu['ingredients'])->isEmpty())) {
            throw ValidationException::withMessages([
                'ai_estimate' => 'Respons AI mengembalikan menu tanpa bahan. Ulangi proses generate estimasi.',
            ]);
        }

        return $normalizedMenus;
    }
}
