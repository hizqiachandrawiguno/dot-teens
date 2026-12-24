<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    // Tampilkan Halaman Login
    public function showLogin() { 
        return view('auth.login'); 
    }

    // Tampilkan Halaman Register
    public function showRegister() { 
        return view('auth.register'); 
    }

    // Proses Pendaftaran Admin/Ketua Divisi
    public function register(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|string|in:super_admin,bendahara,volunteer,div_cell,div_acara,div_sosmed,div_musik,div_prayer,div_pastoral',
        ], [
            'name.*' => 'Isi nama lengkapmu.',
            'email.unique' => 'Email ini sudah punya akun. Coba masuk, atau pakai email lain.',
            'email.*' => 'Isi alamat email yang benar.',
            'password.*' => 'Password minimal 6 karakter.',
            'role.*' => 'Pilih kamu melayani di mana.',
        ]);

        // Akun pertama yang daftar otomatis jadi Approved (untuk kamu sbg Super Admin)
        $isFirstUser = User::count() == 0;
        
        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'status' => $isFirstUser ? 'approved' : 'pending' // Selain akun pertama, harus nunggu di-approve
        ]);

        return redirect('/login')->with('success', $isFirstUser
            ? 'Akunmu sudah jadi. Silakan masuk.'
            : 'Pendaftaran terkirim. Tunggu disetujui Super Admin dulu, baru kamu bisa masuk.');
    }

    public function login(Request $request) {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required'], [
            'email.*' => 'Isi alamat email yang benar.',
            'password.*' => 'Isi password-mu.',
        ]);
        $remember = $request->boolean('remember', true);

        // Auto-provision default akun volunteer agar langsung aktif tanpa perlu approval manual
        if ($request->email === 'volunteer@dotteens.com' && $request->password === 'volunteer123') {
            try {
                $volunteer = User::where('email', 'volunteer@dotteens.com')->first();
                if (!$volunteer) {
                    User::create([
                        'name' => 'Volunteer / Usher DOT',
                        'email' => 'volunteer@dotteens.com',
                        'password' => Hash::make('volunteer123'),
                        'role' => 'volunteer',
                        'status' => 'approved'
                    ]);
                } elseif ($volunteer->status !== 'approved' || $volunteer->role !== 'volunteer') {
                    $volunteer->update(['status' => 'approved', 'role' => 'volunteer']);
                }
            } catch (\Throwable $e) {
                // Ignore DB error if connection is temporarily unavailable
            }
        }

        // Auto-provision default akun bendahara agar langsung aktif tanpa perlu approval manual
        if ($request->email === 'bendahara@dotteens.com' && $request->password === 'bendahara123') {
            try {
                $bendahara = User::where('email', 'bendahara@dotteens.com')->first();
                if (!$bendahara) {
                    User::create([
                        'name' => 'Bendahara DOT Teens',
                        'email' => 'bendahara@dotteens.com',
                        'password' => Hash::make('bendahara123'),
                        'role' => 'bendahara',
                        'status' => 'approved'
                    ]);
                } elseif ($bendahara->status !== 'approved' || $bendahara->role !== 'bendahara') {
                    $bendahara->update(['status' => 'approved', 'role' => 'bendahara']);
                }
            } catch (\Throwable $e) {
                // Ignore DB error if connection is temporarily unavailable
            }
        }

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();
            // Cek apakah akun sudah di-approve
            if ($user->status !== 'approved') {
                Auth::logout();
                return back()->withErrors(['email' => 'Akunmu belum disetujui Super Admin. Hubungi mereka kalau sudah lama menunggu.'])->onlyInput('email');
            }
            $request->session()->regenerate();
            return redirect()->intended('/admin/dashboard');
        }
        return back()->withErrors(['email' => 'Email atau password-nya belum cocok. Coba lagi.'])->onlyInput('email');
    }

    // Proses Logout
    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login')->with('success', 'Kamu sudah keluar.');
    }
}