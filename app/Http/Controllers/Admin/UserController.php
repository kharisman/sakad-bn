<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Prodi;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Check if user is superadmin, redirect if not
     */
    private function authorizeSuperAdmin(): void
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(response()->view('errors.403', ['message' => 'Hanya superadmin yang dapat mengelola user.'], 403));
        }
    }

    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();
        
        $query = User::with(['mahasiswa.prodi', 'dosen.prodi']);

        // Search
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($role = $request->get('role')) {
            $query->where('role', $role);
        }

        $users = $query->orderBy('name')->paginate(config('siakad.pagination', 15))->withQueryString();
        $prodiList = Prodi::orderBy('nama')->get();

        return view('admin.users.index', compact('users', 'prodiList'));
    }

    public function store(Request $request)
    {
        $this->authorizeSuperAdmin();
        
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', Password::min(8)],
            'role'     => 'required|in:superadmin,admin_keuangan,baak,dosen,kaprodi,mahasiswa',
            // Polymorphic validation
            'nim'      => 'required_if:role,mahasiswa|nullable|unique:mahasiswa,nim',
            'nidn'     => 'required_if:role,dosen,kaprodi|nullable|unique:dosen,nidn',
            'prodi_id' => 'required_if:role,mahasiswa,dosen,kaprodi|nullable|exists:prodi,id',
            'angkatan' => 'required_if:role,mahasiswa|nullable|numeric',
        ]);

        try {
            $user = $this->userService->createUser($validated);
            
            if ($request->expectsJson()) {
                return response()->json(['message' => 'User created', 'data' => $user], 201);
            }
            
            return back()->with('success', 'User berhasil ditambahkan.');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 400);
            }
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeSuperAdmin();
        
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', 'string', Password::min(8)],
            'role'     => 'required|in:superadmin,admin_keuangan,baak,dosen,kaprodi,mahasiswa',
            'nim'      => 'required_if:role,mahasiswa|nullable|unique:mahasiswa,nim,' . ($user->mahasiswa?->id ?? 'NULL') . ',id',
            'nidn'     => 'required_if:role,dosen,kaprodi|nullable|unique:dosen,nidn,' . ($user->dosen?->id ?? 'NULL') . ',id',
            'prodi_id' => 'required_if:role,mahasiswa,dosen,kaprodi|nullable|exists:prodi,id',
            'angkatan' => 'required_if:role,mahasiswa|nullable|numeric',
        ]);

        \DB::transaction(function () use ($user, $validated) {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
            ]);

            if (!empty($validated['password'])) {
                $user->update(['password' => Hash::make($validated['password'])]);
            }

            if (in_array($validated['role'], ['dosen', 'kaprodi'], true)) {
                $user->mahasiswa?->delete();
                $user->dosen()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nidn' => $validated['nidn'],
                        'prodi_id' => $validated['prodi_id'],
                    ]
                );
            } elseif ($validated['role'] === 'mahasiswa') {
                $user->dosen?->delete();
                $user->mahasiswa()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nim' => $validated['nim'],
                        'prodi_id' => $validated['prodi_id'],
                        'angkatan' => $validated['angkatan'],
                        'status' => $user->mahasiswa?->status ?? 'aktif',
                        'saldo' => $user->mahasiswa?->saldo ?? 0,
                        'biaya_semester' => $user->mahasiswa?->biaya_semester ?? 0,
                    ]
                );
            } else {
                $user->dosen?->delete();
                $user->mahasiswa?->delete();
            }
        });

        return back()->with('success', 'User berhasil diupdate.');
    }

    public function destroy(User $user)
    {
        $this->authorizeSuperAdmin();
        
        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'Tidak dapat menghapus akun sendiri.']);
        }

        // Prevent deletion of last superadmin
        if ($user->role === 'superadmin') {
            $superadminCount = User::where('role', 'superadmin')->count();
            if ($superadminCount <= 1) {
                return back()->withErrors(['error' => 'Tidak dapat menghapus superadmin terakhir.']);
            }
        }

        // Delete related records
        if ($user->mahasiswa) {
            $user->mahasiswa->delete();
        }
        if ($user->dosen) {
            $user->dosen->delete();
        }

        $user->delete();

        return back()->with('success', 'User berhasil dihapus.');
    }
}
