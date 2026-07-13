<?php

namespace App\Http\Controllers;

use App\Models\User; // <-- PENTING
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash; // <-- PENTING
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Terapkan Gate 'manage-users' ke SEMUA fungsi di controller ini.
     * Ini adalah Langkah 3.1 dari instruksi "Manajer".
     */
    public function __construct()
    {
        $this->middleware('can:manage-users');
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Ambil semua data user, paginasi 10 per halaman
        $users = User::latest()->paginate(10);

        // Kirim data ke view 'users.index'
        return view('users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('users.create', [
            'availableRoles' => auth()->user()->allowedManagedRoles(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $allowedRoles = auth()->user()->allowedManagedRoles();

        // Validasi data yang masuk
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            // Peran dibatasi sesuai actor: admin bebas, manajer hanya 'petugas'
            'role' => ['required', 'string', Rule::in($allowedRoles)],
        ]);

        // Buat user baru di database
        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Enkripsi password
            // Pastikan manajer hanya bisa membuat 'petugas'
            'role' => auth()->user()->role === User::ROLE_ADMIN ? $request->role : User::ROLE_STAFF,
        ]);

        // Redirect kembali ke halaman index user dengan pesan sukses
        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan!');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        // Biarkan kosong
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $this->ensureManageableTarget($user);

        return view('users.edit', [
            'user' => $user,
            'availableRoles' => auth()->user()->allowedManagedRoles(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $this->ensureManageableTarget($user);
        $allowedRoles = auth()->user()->allowedManagedRoles();

        // Validasi data
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class.',email,'.$user->id],
            // Batasi role sesuai actor
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()], // Password boleh kosong
        ]);

        // Siapkan data untuk diupdate
        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => auth()->user()->role === User::ROLE_ADMIN ? $request->role : User::ROLE_STAFF,
        ];

        // Jika user mengisi password baru, update passwordnya
        if (!empty($request->password)) {
            $data['password'] = Hash::make($request->password);
        }

        // Update data user
        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        $this->ensureManageableTarget($user);

        // Hapus user
        $user->delete();

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus!');
    }

    private function ensureManageableTarget(User $user): void
    {
        if (! auth()->user()->canManageUser($user)) {
            abort(403);
        }
    }
}
