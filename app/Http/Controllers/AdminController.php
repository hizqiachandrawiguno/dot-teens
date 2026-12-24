<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Member;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\User;
use App\Models\CellSchedule;
use App\Models\ActivityLog; // [BARU] Import Model CCTV
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class AdminController extends Controller
{
    // --- FUNGSI SUPER ADMIN: APPROVE / REJECT AKUN ---
    public function approveUser($id) {
        if (auth()->user()->role !== 'super_admin') {
            abort(403, 'Hanya Super Admin yang berhak menyetujui akun pengurus.');
        }

        $user = User::findOrFail($id);
        $user->status = 'approved';
        $user->save();
        return back()->with('success', "Akun {$user->name} berhasil disetujui!");
    }

    public function rejectUser($id) {
        if (auth()->user()->role !== 'super_admin') {
            abort(403, 'Hanya Super Admin yang berhak menolak akun pengurus.');
        }

        User::findOrFail($id)->delete(); // Langsung hapus akun yang ditolak
        return back()->with('success', 'Akun berhasil ditolak dan dihapus!');
    }

    // --- FUNGSI SUPER ADMIN: HAPUS AKUN PENGURUS ---
    public function destroyUser($id)
    {
        if (auth()->user()->role !== 'super_admin') {
            abort(403, 'Hanya Super Admin yang berhak menghapus akun pengurus.');
        }

        $targetUser = User::findOrFail($id);
        
        // Proteksi tambahan: Pastikan tidak menghapus diri sendiri
        if (auth()->id() == $targetUser->id) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri!');
        }

        // 🎥 CCTV REKAM JEJAK
        ActivityLog::create([
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'HAPUS AKUN',
            'description' => auth()->user()->name . ' mencabut akses akun pengurus bernama: ' . $targetUser->name
        ]);

        $targetUser->delete();

        return back()->with('success', 'Akses akun pengurus berhasil dicabut!');
    }

    // --- FUNGSI SUPER ADMIN: UBAH ROLE / DIVISI PENGURUS ---
    public function updateUserRole(Request $request, $id)
    {
        if (auth()->user()->role !== 'super_admin') {
            abort(403, 'Hanya Super Admin yang berhak mengubah jabatan/role pengurus.');
        }

        $request->validate([
            'role' => 'required|string|in:super_admin,bendahara,volunteer,div_cell,div_acara,div_sosmed,div_musik,div_prayer,div_pastoral'
        ]);

        $targetUser = User::findOrFail($id);
        $oldRole = $targetUser->role;
        $targetUser->role = $request->role;
        $targetUser->save();

        // 🎥 CCTV REKAM JEJAK
        ActivityLog::create([
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'UBAH ROLE PENGURUS',
            'description' => auth()->user()->name . " mengubah peran {$targetUser->name} dari '{$oldRole}' menjadi '{$request->role}'"
        ]);

        return back()->with('success', "Peran {$targetUser->name} berhasil diubah menjadi " . ucwords(str_replace('_', ' ', $request->role)) . "!");
    }

    // --- FUNGSI DIVISI CELL: UPDATE STATUS JEMAAT ---
    public function updateStatus($id)
    {
        $member = Member::findOrFail($id);
        $member->is_joined = !$member->is_joined;
        $member->save();

        return redirect()->back()->with('success', 'Status grup Cell berhasil diubah!');
    }

    // --- FUNGSI DIVISI SOSMED: UPLOAD FOTO ---
    public function storeGallery(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:10240', // Maksimal 10 MB
            'drive_link' => 'nullable|url', 
        ], [
            'image.max' => 'Ukuran file foto galeri terlalu besar, maksimal 10 MB.',
            'image.image' => 'File yang diunggah harus berupa file gambar.',
            'image.mimes' => 'Format gambar yang didukung: JPEG, PNG, JPG, atau WEBP.',
        ]);

        // Kolom ini tidak pernah dibuat oleh migrasi, jadi dipastikan ada sebelum menyimpan
        if (! Schema::hasColumn('galleries', 'drive_link')) {
            Schema::table('galleries', fn ($table) => $table->string('drive_link')->nullable());
        }

        $imageName = time().'.'.$request->image->extension();  
        $request->image->move(public_path('uploads/gallery'), $imageName);

        Gallery::create([
            'title' => $request->title,
            'image' => $imageName,
            'drive_link' => $request->drive_link, 
        ]);

        return back()->with('success', 'Foto dan Link Google Drive berhasil diunggah!');
    }

    // --- FUNGSI DIVISI SOSMED: HAPUS FOTO ---
    public function deleteGallery($id)
    {
        $gallery = Gallery::findOrFail($id);
        $title = $gallery->title;
        
        // Hapus file fisik dari dalam folder (jika ada)
        $imagePath = public_path('uploads/gallery/' . $gallery->image);
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }

        // 🎥 CCTV REKAM JEJAK
        ActivityLog::create([
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'HAPUS FOTO',
            'description' => auth()->user()->name . ' menghapus foto dari galeri berjudul: ' . $title
        ]);

        // Hapus data dari database
        $gallery->delete();

        return back()->with('success', 'Foto berhasil dihapus dari Galeri!');
    }

    // --- FUNGSI DIVISI SOSMED: UPLOAD FRAME TWIBBON RESMI ---
    public function uploadTwibbonFrame(Request $request)
    {
        $request->validate([
            'frame_image' => 'required|image|mimes:png,webp|max:10240',
        ], [
            'frame_image.required' => 'Pilih file gambar frame PNG transparan terlebih dahulu.',
            'frame_image.mimes'    => 'File frame wajib berformat PNG transparan atau WEBP.',
            'frame_image.max'      => 'Ukuran file frame maksimal 10 MB.',
        ]);

        $uploadDir = public_path('uploads/twibbon');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = 'active_frame.png';
        $request->file('frame_image')->move($uploadDir, $fileName);

        // 🎥 CCTV REKAM JEJAK
        ActivityLog::create([
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'UPDATE FRAME TWIBBON',
            'description' => auth()->user()->name . ' memperbarui template frame twibbon resmi DOT Teens.'
        ]);

        return back()->with('success', 'Template Frame Twibbon resmi berhasil diperbarui! Jemaat sekarang akan otomatis melihat template baru ini.');
    }

    // --- FUNGSI DIVISI SOSMED: RESET FRAME TWIBBON KE DEFAULT ---
    public function resetTwibbonFrame()
    {
        $filePath = public_path('uploads/twibbon/active_frame.png');
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // 🎥 CCTV REKAM JEJAK
        ActivityLog::create([
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'RESET FRAME TWIBBON',
            'description' => auth()->user()->name . ' mereset frame twibbon ke template default bawaan sistem.'
        ]);

        return back()->with('success', 'Frame Twibbon berhasil di-reset ke template bawaan!');
    }

    // --- FUNGSI DIVISI CELL: JADWAL ---
    public function storeCellSchedule(Request $request) {
        CellSchedule::create($this->isiJadwalCell($request));
        return back()->with('success', 'Jadwal Cell berhasil dipublikasikan!');
    }

    public function updateCellSchedule(Request $request, $id) {
        $schedule = CellSchedule::findOrFail($id);
        $schedule->update($this->isiJadwalCell($request));
        return redirect('/admin/jadwal-cell')->with('success', 'Jadwal Cell berhasil diperbarui!');
    }

    private function isiJadwalCell(Request $request): array
    {
        return $request->validate([
            'cell_group_name' => 'required|string|max:255',
            'meeting_date' => 'required|date',
            'meeting_time' => 'required|date_format:H:i',
            'location' => 'required|string|max:255',
            'leader_phone' => 'nullable|string|max:20',
        ], [
            'required' => 'Nama Fire Cell, tanggal, jam, dan tempat harus diisi.',
            'meeting_date.date' => 'Tanggalnya belum benar.',
            'meeting_time.date_format' => 'Jamnya belum benar.',
        ]);
    }

    public function deleteCellSchedule($id) {
        $schedule = CellSchedule::findOrFail($id);
        $name = $schedule->cell_group_name;

        // 🎥 CCTV REKAM JEJAK
        ActivityLog::create([
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'HAPUS JADWAL CELL',
            'description' => auth()->user()->name . ' menghapus jadwal cell: ' . $name
        ]);

        $schedule->delete();
        return back()->with('success', 'Jadwal Cell berhasil dihapus!');
    }

    // --- FUNGSI UNTUK JEMAAT KIRIM DOA DARI HALAMAN DEPAN ---
    public function storePrayerPublic(Request $request)
    {
        $request->validate([
            'topic' => 'required|string|max:1000',
        ]);

        \App\Models\PrayerRequest::create([
            'name' => $request->name ?? 'Hamba Tuhan', // Jika nama kosong, otomatis "Hamba Tuhan"
            'topic' => $request->topic,
            'status' => 'menunggu'
        ]);

        return back()->with('prayer_success', 'Pokok doa Anda sudah kami terima. Tim Prayer DOT akan segera mendoakan pergumulan Anda.');
    }

    // --- FUNGSI DIVISI CELL: KIRIM UNDANGAN VIA WA ---
    public function sendInvitationWA($id)
    {
        $member = Member::findOrFail($id);
        
        // 1. Ubah status menjadi "Sudah Diundang"
        $member->is_invited = true;
        $member->save();

        // 2. 🎥 CCTV REKAM JEJAK
        ActivityLog::create([
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'KIRIM UNDANGAN CELL',
            'description' => auth()->user()->name . ' mengirimkan undangan WA ke jemaat baru bernama: ' . $member->name
        ]);

        // 3. Format Nomor Telepon (Ubah 0 di depan jadi 62)
        $phone = \App\Support\Wa::nomor($member->phone_number);

        // 4. Siapkan Pesan WA Otomatis
        $pesan = "Shalom {$member->name}! 👋\n\nKami dari *Divisi Cell DOT Sawangan* melihat kamu baru bergabung. Kami ingin mengundang kamu untuk ikut berkomunitas, seru-seruan, dan bertumbuh bareng di Cell DOT!\n\nApakah kamu bersedia untuk ikut bergabung di grup Cell kami? 😊";
        
        // 5. Arahkan ke WhatsApp Web/App
        $url = "https://wa.me/{$phone}?text=" . urlencode($pesan);

        return redirect()->away($url);
    }
}