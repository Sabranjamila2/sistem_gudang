<?php

namespace App\Http\Controllers;

use App\Models\JadwalCatering;
use App\Models\JadwalCateringMenu;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JadwalCateringMenuController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:manage-catering');
    }

    public function create(JadwalCatering $jadwalCatering)
    {
        $this->ensureDraft($jadwalCatering);

        return view('jadwal-catering.menu-create', compact('jadwalCatering'));
    }

    public function store(Request $request, JadwalCatering $jadwalCatering)
    {
        $this->ensureDraft($jadwalCatering);

        $validatedData = $this->validateMenuInput($request, $jadwalCatering);

        DB::transaction(function () use ($jadwalCatering, $validatedData): void {
            $jadwalMenu = $jadwalCatering->jadwalMenus()->create($validatedData);

            if ($jadwalMenu->usesMasterMenu()) {
                $jadwalMenu->syncBahansFromTemplate(true);
            }
        });

        $message = 'Menu berhasil ditambahkan ke jadwal. Jika perlu, buka halaman estimasi untuk generate atau review bahan yang akan dipakai.';

        return redirect()->route('jadwal-catering.show', $jadwalCatering)->with('success', $message);
    }

    public function edit(JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu)
    {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureDraft($jadwalCatering);

        return view('jadwal-catering.menu-edit', compact('jadwalCatering', 'jadwalCateringMenu'));
    }

    public function update(Request $request, JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu)
    {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureDraft($jadwalCatering);

        $validatedData = $this->validateMenuInput($request, $jadwalCatering, $jadwalCateringMenu);
        $request->validate([
            'sync_bahan' => ['nullable', 'boolean'],
        ]);
        $syncBahan = $request->boolean('sync_bahan');

        DB::transaction(function () use ($jadwalCatering, $jadwalCateringMenu, $validatedData, $syncBahan): void {
            $jadwalCateringMenu->update($validatedData);

            if ($jadwalCateringMenu->usesMasterMenu() && ($syncBahan || $jadwalCateringMenu->bahans()->count() === 0)) {
                $jadwalCateringMenu->syncBahansFromTemplate(true);
            }
        });

        return redirect()->route('jadwal-catering.show', $jadwalCatering)->with('success', 'Menu pada jadwal berhasil diperbarui. Generate ulang AI dari halaman estimasi jika kebutuhan bahan perlu disusun ulang.');
    }

    public function destroy(JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu)
    {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureDraft($jadwalCatering);

        $jadwalCateringMenu->delete();

        return redirect()->route('jadwal-catering.show', $jadwalCatering)->with('success', 'Menu catering berhasil dihapus dari jadwal.');
    }

    private function ensureBelongsToSchedule(JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu): void
    {
        abort_unless($jadwalCateringMenu->jadwal_catering_id === $jadwalCatering->id, 404);
    }

    private function ensureDraft(JadwalCatering $jadwalCatering): void
    {
        abort_unless($jadwalCatering->isDraft(), 422, 'Jadwal yang sudah dikonfirmasi tidak dapat mengubah susunan menu.');
    }

    private function validateMenuInput(
        Request $request,
        JadwalCatering $jadwalCatering,
        ?JadwalCateringMenu $currentJadwalMenu = null
    ): array {
        $validated = $request->validate([
            'menu_name' => ['nullable', 'string', 'max:150'],
            'menu_id' => ['nullable', 'integer', Rule::exists('menus', 'id')],
            'jumlah_pax' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string'],
        ]);

        $menuId = isset($validated['menu_id']) && $validated['menu_id'] !== ''
            ? (int) $validated['menu_id']
            : null;
        $typedMenuName = trim((string) ($validated['menu_name'] ?? ''));
        $normalizedTypedName = $this->normalizeMenuName($typedMenuName);
        $matchedMenu = $menuId !== null
            ? Menu::query()->whereKey($menuId)->first()
            : $this->resolveMasterMenuByName($normalizedTypedName);

        if ($matchedMenu === null && $normalizedTypedName === null) {
            throw ValidationException::withMessages([
                'menu_name' => 'Isi nama menu terlebih dahulu.',
            ]);
        }

        $duplicateExists = $jadwalCatering->jadwalMenus()
            ->when($currentJadwalMenu !== null, fn ($query) => $query->whereKeyNot($currentJadwalMenu->id))
            ->get(['id', 'menu_id', 'nama_menu_manual'])
            ->contains(function (JadwalCateringMenu $existingMenu) use ($matchedMenu, $normalizedTypedName) {
                if ($matchedMenu !== null) {
                    return (int) $existingMenu->menu_id === (int) $matchedMenu->id;
                }

                return $existingMenu->menu_id === null
                    && $existingMenu->normalizedManualName() === $normalizedTypedName;
            });

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'menu_name' => 'Menu yang sama sudah ada pada jadwal ini.',
            ]);
        }

        return [
            'menu_id' => $matchedMenu?->id,
            'nama_menu_manual' => $matchedMenu ? null : $typedMenuName,
            'jumlah_pax' => (int) $validated['jumlah_pax'],
            'catatan' => $validated['catatan'] ?? null,
        ];
    }

    private function resolveMasterMenuByName(?string $normalizedName): ?Menu
    {
        if ($normalizedName === null) {
            return null;
        }

        $matches = Menu::query()
            ->orderBy('id')
            ->get(['id', 'nama_menu'])
            ->filter(fn (Menu $menu) => $this->normalizeMenuName($menu->nama_menu) === $normalizedName)
            ->values();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    private function normalizeMenuName(?string $value): ?string
    {
        $normalized = Str::of((string) $value)->squish()->lower()->value();

        return $normalized !== '' ? $normalized : null;
    }
}
