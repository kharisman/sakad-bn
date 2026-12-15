<?php
namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthPmbController extends Controller
{
    public function showRegister()
    {
        return view('pmb.auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed'
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'pmb'
        ]);
        // Pendaftar membuat password sendiri, jadi tidak perlu dipaksa ganti.
        $user->forceFill(['must_change_password' => false])->save();

        Auth::login($user);

        return redirect()->route('pmb.dashboard');
    }

    public function showLogin()
    {
        return view('pmb.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (Auth::user()->role !== 'pmb') {
                Auth::logout();

                return back()->with('error', 'Akun ini bukan akun PMB.');
            }

            return redirect()->route('pmb.dashboard');
        }

        return back()->with('error', 'Login gagal');
    }

    public function logout()
    {
        Auth::logout();

        return redirect()->route('pmb.login');
    }
}
