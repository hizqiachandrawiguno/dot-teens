<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\Hadir;

/** Meja usher: QR absen dan daftar yang sudah datang. */
class PintuController extends Controller
{
    public function qr()
    {
        return view('admin.pintu.qr', ['alamat' => route('hadir', Hadir::kode())]);
    }

    public function gantiQr()
    {
        if (! Hadir::gantiKode()) return back()->with('error', 'QR belum terganti karena server tidak bisa menyimpan. Coba lagi.');
        ActivityLog::catat('GANTI QR ABSEN', 'mengganti QR absen. Cetakan lama tidak berlaku lagi');

        return back()->with('success', 'QR sudah diganti. Cetak yang baru dan lepas cetakan lama.');
    }
}
