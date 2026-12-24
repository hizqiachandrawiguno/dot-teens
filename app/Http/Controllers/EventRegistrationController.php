<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Member;
use App\Models\Attendance;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Barryvdh\DomPDF\Facade\Pdf;

class EventRegistrationController extends Controller
{
    /**
     * Pastikan tabel event_registrations tersedia di database server live
     */
    private function ensureTableExists()
    {
        if (!Schema::hasTable('event_registrations')) {
            Schema::create('event_registrations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
                $table->string('ticket_code', 30)->unique()->index();
                $table->string('name');
                $table->string('phone');
                $table->string('email')->nullable();
                $table->string('category')->default('SMP');
                $table->string('origin')->nullable();
                $table->string('status', 20)->default('registered');
                $table->timestamp('attended_at')->nullable();
                $table->string('scanned_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Cek apakah nama sudah terdaftar secara real-time saat mengisi form
     */
    public function checkName(Request $request)
    {
        $this->ensureTableExists();

        $eventId = $request->event_id;
        $name = trim($request->name ?? '');

        if (!$eventId || mb_strlen($name) < 2) {
            return response()->json(['exists' => false]);
        }

        $existing = EventRegistration::where('event_id', $eventId)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->first();

        if ($existing) {
            return response()->json([
                'exists' => true,
                'message' => 'Nama sudah terdaftar',
            ]);
        }

        return response()->json(['exists' => false]);
    }

    /**
     * Pendaftaran Peserta Event (Public via Website)
     */
    public function register(Request $request)
    {
        $this->ensureTableExists();

        $request->validate([
            'event_id' => 'required|exists:events,id',
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:150',
            'category' => 'required|string|max:50',
            'origin' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'category.required' => 'Kategori (SMP/SMA/Umum) wajib dipilih.',
        ]);

        // Normalisasi format nomor WhatsApp agar konsisten berawalan +62
        $digits = preg_replace('/[^0-9]/', '', $request->phone);
        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        $formattedPhone = '+62' . $digits;
        $normalizedName = trim($request->name);

        // 1. Cek apakah NAMA sudah pernah terdaftar di event yang sama
        $existingByName = EventRegistration::where('event_id', $request->event_id)
            ->whereRaw('LOWER(name) = ?', [strtolower($normalizedName)])
            ->first();

        if ($existingByName) {
            $msg = 'Nama sudah terdaftar';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'status' => 'already_registered',
                    'field' => 'name',
                    'message' => $msg,
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors(['name' => $msg]);
        }

        // 2. Cek apakah NOMOR WHATSAPP sudah terdaftar di event yang sama
        $existingByPhone = EventRegistration::where('event_id', $request->event_id)
            ->where(function($q) use ($formattedPhone, $digits) {
                $q->where('phone', $formattedPhone)
                  ->orWhere('phone', 'like', '%' . substr($digits, -8));
            })->first();

        if ($existingByPhone) {
            $msg = 'Nomor WhatsApp sudah terdaftar';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'status' => 'already_registered',
                    'field' => 'phone',
                    'message' => $msg,
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors(['phone' => $msg]);
        }

        // Generate kode tiket unik format: DRN-XXXXX
        $prefix = 'DRN-';
        do {
            $code = $prefix . strtoupper(Str::random(5));
        } while (EventRegistration::where('ticket_code', $code)->exists());

        $registration = EventRegistration::create([
            'event_id' => $request->event_id,
            'ticket_code' => $code,
            'name' => trim($request->name),
            'phone' => $formattedPhone,
            'email' => $request->email ? trim($request->email) : null,
            'category' => $request->category,
            'origin' => $request->origin ? trim($request->origin) : 'Umum',
            'notes' => $request->notes ?? null,
            'status' => 'registered',
        ]);

        $event = $registration->event;

        $ticketData = [
            'id' => $registration->id,
            'ticket_code' => $registration->ticket_code,
            'name' => $registration->name,
            'phone' => $registration->phone,
            'category' => $registration->category,
            'origin' => $registration->origin,
            'status' => $registration->status,
            'attended_at' => null,
            'event_title' => $event->title,
            'event_date' => \Carbon\Carbon::parse($event->event_date)->locale('id')->translatedFormat('d M Y'),
            'event_time' => ($event->event_waktu ?? $event->event_time ?? '17:30') . ' WIB',
            'event_location' => $event->location,
            'ticket_url' => url('/event/ticket/' . $registration->ticket_code),
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pendaftaran Berhasil! Simpan dan tunjukkan E-Tiket ini saat tiba di acara.',
                'ticket' => $ticketData,
            ]);
        }

        return redirect()->route('event.ticket', $registration->ticket_code)
            ->with('success', 'Pendaftaran berhasil! Simpan E-Tiket ini.');
    }

    /**
     * Tampilan E-Ticket Publik
     */
    public function showTicket($ticket_code)
    {
        $this->ensureTableExists();

        $registration = EventRegistration::with('event')
            ->where('ticket_code', $ticket_code)
            ->firstOrFail();

        return view('events.ticket', compact('registration'));
    }

    /**
     * Halaman Scanner Kehadiran Panitia / Usher (Admin)
     */
    public function scannerPage(Request $request, $event_id = null)
    {
        $this->ensureTableExists();

        $events = Event::orderBy('event_date', 'desc')->get();

        if (!$event_id) {
            // Pilih event mendatang terdekat atau event aktif terbaru
            $selectedEvent = Event::where('event_date', '>=', now()->toDateString())
                ->orderBy('event_date', 'asc')
                ->first() ?? $events->first();
        } else {
            $selectedEvent = Event::findOrFail($event_id);
        }

        if (!$selectedEvent) {
            // Dashboard volunteer mengarah ke halaman ini lagi, jadi volunteer dikirim ke daftar tamu
            return redirect(auth()->user()->role === 'volunteer' ? '/admin/tamu' : '/admin/dashboard')->with('error', 'Belum ada data event di sistem.');
        }

        $peserta = EventRegistration::where('event_id', $selectedEvent->id)->orderBy('name')->get();

        return view('admin.events.scan', [
            'events' => $events,
            'event' => $selectedEvent,
            'peserta' => $peserta,
            'hadir' => $peserta->where('status', 'attended')->sortByDesc('attended_at'),
        ]);
    }

    /**
     * API Proses Scan QR Code Kehadiran
     */
    public function processScan(Request $request)
    {
        $this->ensureTableExists();
        $isi = $request->validate(['ticket_code' => 'required|string|max:500', 'event_id' => 'nullable|integer']);

        // QR lama berisi alamat tiket lengkap, yang baru hanya kodenya
        $kode = trim($isi['ticket_code']);
        if (preg_match('/ticket\/([A-Za-z0-9\-]+)/', $kode, $cocok)) $kode = $cocok[1];
        $kode = strtoupper($kode);

        $peserta = EventRegistration::with('event')->where('ticket_code', $kode)->first();
        if (! $peserta) {
            return response()->json(['success' => false, 'status' => 'not_found', 'message' => 'Tiket ini tidak terdaftar. Coba cari namanya di bawah.'], 404);
        }
        if (! empty($isi['event_id']) && $peserta->event_id !== (int) $isi['event_id']) {
            return response()->json(['success' => false, 'status' => 'wrong_event', 'message' => "Tiket {$peserta->name} untuk acara lain: " . ($peserta->event?->title ?? '-') . '.'], 404);
        }

        // Disaring di database, supaya dua panitia yang memindai bersamaan tidak sama-sama berhasil
        $baru = EventRegistration::whereKey($peserta->id)->where('status', '!=', 'attended')->update([
            'status' => 'attended', 'attended_at' => now(), 'scanned_by' => $request->user()->name,
        ]);
        $peserta->refresh();
        if ($baru) ActivityLog::catat('SCAN KEHADIRAN', "mencatat {$peserta->name} ({$peserta->ticket_code}) hadir di " . ($peserta->event?->title ?? '-'));

        return response()->json([
            'success' => (bool) $baru,
            'status' => $baru ? 'success' : 'already_attended',
            'message' => $baru ? 'Selamat datang!' : 'Sudah masuk' . ($peserta->attended_at ? ' jam ' . $peserta->attended_at->format('H.i') : '') . ', dicatat ' . ($peserta->scanned_by ?? 'panitia') . '.',
            'participant' => [
                'id' => $peserta->id, 'name' => $peserta->name, 'ticket_code' => $peserta->ticket_code,
                'category' => $peserta->category, 'origin' => $peserta->origin, 'attended_at' => $peserta->attended_at?->format('H.i'),
            ],
        ]);
    }

    /**
     * Halaman Rekap & Kelola Seluruh Peserta Event
     */
    public function participantsList(Request $request, $event_id)
    {
        $this->ensureTableExists();

        $event = Event::findOrFail($event_id);
        
        $query = EventRegistration::where('event_id', $event_id);

        if ($request->has('search') && $request->search != '') {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('ticket_code', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('origin', 'like', "%{$s}%");
            });
        }

        if ($request->has('status') && in_array($request->status, ['registered', 'attended'])) {
            $query->where('status', $request->status);
        }

        if ($request->has('category') && $request->category != '') {
            $query->where('category', $request->category);
        }

        $participants = $query->orderBy('created_at', 'desc')->paginate(30)->withQueryString();

        $totalRegistered = EventRegistration::where('event_id', $event_id)->count();
        $totalAttended = EventRegistration::where('event_id', $event_id)->where('status', 'attended')->count();
        $totalPending = $totalRegistered - $totalAttended;

        $kategori = EventRegistration::where('event_id', $event_id)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return view('admin.events.participants', compact(
            'event', 
            'kategori',
            'participants', 
            'totalRegistered', 
            'totalAttended', 
            'totalPending'
        ));
    }

    /**
     * Manual Check-in / Cancel Check-in Toggle oleh Admin / Panitia
     */
    public function toggleAttendance(Request $request, $id)
    {
        $registration = EventRegistration::findOrFail($id);

        if ($registration->status === 'attended') {
            $registration->update([
                'status' => 'registered',
                'attended_at' => null,
                'scanned_by' => null,
            ]);
            $msg = "Status kehadiran {$registration->name} dibatalkan (Belum Hadir).";
            $newStatus = 'registered';
        } else {
            $registration->update([
                'status' => 'attended',
                'attended_at' => now('Asia/Jakarta'),
                'scanned_by' => auth()->user()->name ?? 'Panitia Scanner',
            ]);
            $msg = "Status kehadiran {$registration->name} berhasil diubah menjadi HADIR.";
            $newStatus = 'attended';
        }

        // Hitung ulang statistik
        $totalRegistered = EventRegistration::where('event_id', $registration->event_id)->count();
        $totalAttended = EventRegistration::where('event_id', $registration->event_id)->where('status', 'attended')->count();
        $totalPending = $totalRegistered - $totalAttended;

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'status' => $newStatus,
                'participant' => [
                    'id' => $registration->id,
                    'name' => $registration->name,
                    'status' => $registration->status,
                    'attended_at' => $registration->attended_at ? $registration->attended_at->timezone('Asia/Jakarta')->format('d M, H:i') . ' WIB' : '-',
                    'scanned_by' => $registration->scanned_by ?? '-',
                ],
                'stats' => [
                    'total_registered' => $totalRegistered,
                    'total_attended' => $totalAttended,
                    'total_pending' => $totalPending,
                    'percent' => $totalRegistered > 0 ? round(($totalAttended / $totalRegistered) * 100) : 0,
                ]
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Hapus Data Peserta
     */
    public function destroyParticipant($id)
    {
        $registration = EventRegistration::findOrFail($id);
        $name = $registration->name;
        ActivityLog::catat('HAPUS PESERTA', "menghapus peserta {$name} dari acara " . ($registration->event?->title ?? '-'));
        $registration->delete();

        return back()->with('success', "Data peserta {$name} berhasil dihapus.");
    }

    /**
     * Ekspor Data Peserta ke Format CSV
     */
    public function exportCsv($event_id)
    {
        $this->ensureTableExists();

        $event = Event::findOrFail($event_id);
        $participants = EventRegistration::where('event_id', $event_id)
            ->orderBy('created_at', 'asc')
            ->get();

        $wib = fn ($waktu, $bentuk) => $waktu ? $waktu->timezone('Asia/Jakarta')->format($bentuk) : '-';

        return \App\Support\Csv::unduh('Peserta_' . Str::slug($event->title) . '_' . date('Ymd_His') . '.csv', [
            ['No', 'Kode Tiket', 'Nama Lengkap', 'WhatsApp', 'Email', 'Kategori', 'Asal Sekolah/Cool', 'Status Kehadiran', 'Waktu Hadir', 'Petugas Scan', 'Catatan / Doa', 'Tanggal Daftar'],
            ...$participants->map(fn ($p, $i) => [
                $i + 1, $p->ticket_code, $p->name, $p->phone, $p->email ?? '-', $p->category, $p->origin ?? '-',
                $p->status === 'attended' ? 'HADIR' : 'BELUM HADIR', $wib($p->attended_at, 'd/m/Y H:i:s'),
                $p->scanned_by ?? '-', $p->notes ?? '-', $wib($p->created_at, 'd/m/Y H:i'),
            ]),
        ]);
    }

    /**
     * Ekspor Data Peserta ke Format PDF (Keseluruhan atau Per Bagian)
     */
    public function exportPdf(Request $request, $event_id)
    {
        $this->ensureTableExists();

        $event = Event::findOrFail($event_id);
        $query = EventRegistration::where('event_id', $event_id);

        $scope = $request->get('scope', 'all');
        $scopeTitle = 'Seluruh Peserta Terdaftar';

        // Filter berdasarkan scope status
        if ($scope === 'attended') {
            $query->where('status', 'attended');
            $scopeTitle = 'Daftar Peserta SUDAH HADIR (Check-in)';
        } elseif ($scope === 'registered') {
            $query->where('status', 'registered');
            $scopeTitle = 'Daftar Peserta BELUM HADIR';
        }

        // Filter kategori jika diberikan
        if ($request->filled('category')) {
            $query->where('category', $request->category);
            $scopeTitle .= ' • Kategori ' . $request->category;
        }

        // Filter search jika ada
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('ticket_code', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('origin', 'like', "%{$s}%");
            });
            $scopeTitle .= " • Pencarian \"{$s}\"";
        }

        $participants = $query->orderBy('name', 'asc')->get();

        $totalAll = EventRegistration::where('event_id', $event_id)->count();
        $totalAttended = EventRegistration::where('event_id', $event_id)->where('status', 'attended')->count();
        $totalPending = $totalAll - $totalAttended;
        $printedCount = $participants->count();

        $data = compact(
            'event',
            'participants',
            'scope',
            'scopeTitle',
            'totalAll',
            'totalAttended',
            'totalPending',
            'printedCount'
        );

        // Jika request secara eksplisit meminta tampilan HTML / Cetak Browser langsung
        if ($request->has('print') || $request->has('html')) {
            return view('admin.events.pdf', array_merge($data, ['autoPrint' => true]));
        }

        // Jika paket DomPDF terinstall di server, buat file PDF menggunakan DomPDF
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.events.pdf', $data)->setPaper('a4', 'landscape');

            $cleanTitle = Str::slug($event->title);
            $cleanScope = Str::slug($scopeTitle);
            $filename = 'Laporan_Peserta_' . $cleanTitle . '_' . ($cleanScope ?: 'Semua') . '_' . date('Ymd_His') . '.pdf';

            if ($request->has('stream')) {
                return $pdf->stream($filename);
            }

            return $pdf->download($filename);
        }

        // Fallback jika paket DomPDF belum terinstall di server (misal belum composer install di hosting)
        // Langsung tampilkan preview cetak HTML dengan auto-trigger Print ke PDF browser agar tidak terjadi Error 500
        return view('admin.events.pdf', array_merge($data, ['autoPrint' => true]));
    }

    /**
     * Tambah Kehadiran Manual / Walk-in Peserta di Tempat (OTS) ke Database Event
     */
    public function storeManualAttendance(Request $request, $event_id)
    {
        $this->ensureTableExists();
        $event = Event::findOrFail($event_id);

        $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'category' => 'nullable|string|max:50',
            'origin' => 'nullable|string|max:150',
            'status' => 'required|in:attended,registered',
            'notes' => 'nullable|string|max:500',
        ]);

        $ticketCode = 'EVT-' . strtoupper(Str::random(5));
        while (EventRegistration::where('ticket_code', $ticketCode)->exists()) {
            $ticketCode = 'EVT-' . strtoupper(Str::random(5));
        }

        $digits = preg_replace('/[^0-9]/', '', $request->phone ?? '');
        $formattedPhone = $digits ? '+62' . ltrim(ltrim($digits, '62'), '0') : '08123456789';

        $attendedAt = $request->status === 'attended' ? now('Asia/Jakarta') : null;
        $scannedBy = $request->status === 'attended' ? (auth()->user()->name ?? 'Admin') : null;

        $participant = EventRegistration::create([
            'event_id' => $event->id,
            'ticket_code' => $ticketCode,
            'name' => trim($request->name),
            'phone' => $formattedPhone,
            'category' => $request->category ?: 'Remaja DOT',
            'origin' => $request->origin ?: 'Hadir di Tempat (OTS)',
            'status' => $request->status,
            'attended_at' => $attendedAt,
            'scanned_by' => $scannedBy,
            'notes' => $request->notes ?: 'Dicatat manual oleh panitia',
        ]);

        if (Schema::hasTable('activity_logs') && auth()->check()) {
            ActivityLog::create([
                'user_name' => auth()->user()->name,
                'role' => auth()->user()->role,
                'action' => 'CATAT KEHADIRAN EVENT',
                'description' => auth()->user()->name . " mencatat kehadiran manual: {$participant->name} di event {$event->title}",
            ]);
        }

        return back()->with('success', "Kehadiran peserta '{$participant->name}' berhasil dicatat ke database event!");
    }

    /**
     * Sinkronisasi data kehadiran event ke database jemaat & absensi pastoral
     */
    public function syncToPastoral(Request $request, $event_id)
    {
        $event = Event::findOrFail($event_id);
        $attendedList = EventRegistration::where('event_id', $event_id)
            ->where('status', 'attended')
            ->get();

        if ($attendedList->isEmpty()) {
            return back()->with('error', 'Belum ada peserta yang berstatus HADIR pada event ini untuk disinkronkan.');
        }

        $syncedMembersCount = 0;
        $syncedAttendancesCount = 0;

        foreach ($attendedList as $reg) {
            // Cek di tabel members
            $member = Member::where('name', $reg->name)->first();
            if (!$member && $reg->phone && $reg->phone !== '08123456789') {
                $cleanPhone = preg_replace('/[^0-9]/', '', $reg->phone);
                $member = Member::where('phone_number', 'like', "%{$cleanPhone}%")
                    ->orWhere('phone', 'like', "%{$cleanPhone}%")
                    ->first();
            }

            if (!$member) {
                $member = Member::create([
                    'name' => $reg->name,
                    'phone_number' => $reg->phone,
                    'birth_date' => Member::TANGGAL_KOSONG, // form tiket tidak menanyakan tanggal lahir
                    'school' => $reg->origin ?: 'Remaja DOT',
                    'category' => $reg->category ?: 'Remaja',
                    'status' => 'aktif',
                    'is_joined' => true,
                ]);
                $syncedMembersCount++;
            }

            // Catat ke tabel attendances jika ada tabel attendances
            if (Schema::hasTable('attendances')) {
                $alreadyAttended = Attendance::where('member_id', $member->id)
                    ->where('attendance_date', $event->event_date)
                    ->first();

                if (!$alreadyAttended) {
                    Attendance::create([
                        'member_id' => $member->id,
                        'attendance_date' => $event->event_date,
                        'status' => 'hadir',
                    ]);
                    $syncedAttendancesCount++;
                }
            }
        }

        if (Schema::hasTable('activity_logs') && auth()->check()) {
            ActivityLog::create([
                'user_name' => auth()->user()->name,
                'role' => auth()->user()->role,
                'action' => 'SINKRONISASI KEHADIRAN EVENT',
                'description' => auth()->user()->name . " mensinkronkan {$attendedList->count()} kehadiran event {$event->title} ke database jemaat & pastoral.",
            ]);
        }

        return back()->with('success', "Berhasil mensinkronkan {$attendedList->count()} kehadiran event ke database jemaat ({$syncedMembersCount} anak baru terdata, {$syncedAttendancesCount} absensi tercatat).");
    }
}
