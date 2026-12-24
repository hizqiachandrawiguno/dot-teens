<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\FormJemaat;
use App\Models\User;
use App\Models\Member;

class PublicController extends Controller
{
    // Fungsi untuk menampilkan halaman About Us
    public function about()
    {
        // 1. Ambil data dari database dulu (hanya Super Admin dan Divisi Cell)
        $team = \App\Models\User::whereIn('role', ['super_admin', 'div_cell'])->get();

        // 2. Urutkan datanya menggunakan fitur Collection PHP
        // (Super Admin dikasih prioritas angka 1 agar muncul paling atas)
        $team = $team->sortBy(function ($user) {
            return $user->role === 'super_admin' ? 1 : 2;
        });

        // 3. Kirim data tim ke file tampilan 'about.blade.php'
        return view('about', compact('team'));
    }

    public function storeMember(Request $request)
    {
        Member::pastikanKolom();

        // Satpam Pengecek Status Form
        $path = storage_path('app/form_status.txt');
        $status = file_exists($path) ? file_get_contents($path) : '1';
        
        if ($status == '0') {
            return back()->with('error', 'Mohon maaf, pendaftaran jemaat baru saat ini sedang ditutup. Silakan hubungi admin.');
        }

        $data = FormJemaat::periksa($request);

        // Yang sudah terdaftar tidak dibuat dua kali. Hanya isian yang kosong yang dilengkapi, dan pesannya sama saja, supaya form ini tidak bisa dipakai mengintip
        FormJemaat::bergiliran($data['phone_number'], function () use ($data) {
            $kembar = FormJemaat::kembar($data);
            if (! $kembar || ! FormJemaat::namaSama($kembar, $data)) FormJemaat::simpan($data);
            elseif (FormJemaat::nomorSama($kembar, $data['phone_number'])) FormJemaat::lengkapi($kembar, $data);
        });

        return back()->with('join_success', 'Yey! Pendaftaran berhasil. Tim Pastoral DOT akan segera menghubungi kamu. Welcome to the family!');
    }
}