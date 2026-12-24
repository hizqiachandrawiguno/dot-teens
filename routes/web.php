<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\HadirController;
use App\Http\Controllers\PintuController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\PengurusController;
use App\Http\Controllers\JemaatController;
use App\Http\Controllers\DoaController;
use App\Http\Controllers\StatistikController;
use App\Support\Kalender;

// ==========================================
// RUTE HALAMAN DEPAN (PUBLIC)
// ==========================================

Route::get('/', function () { 
    $events = \App\Models\Event::where('event_date', '>=', now()->toDateString())->orderBy('event_date', 'asc')->get();
    $cellSchedules = \App\Models\CellSchedule::where('meeting_date', '>=', now()->toDateString())->orderBy('meeting_date', 'asc')->get();
    $galleries = \App\Models\Gallery::orderBy('created_at', 'desc')->take(6)->get(); 
    
    // Ambil event yang dipilih Admin sebagai Pop Up Banner Beranda (HANYA jika is_popup = true)
    $featuredEvent = null;
    try {
        \App\Models\Event::ensureIsPopupColumnExists();
        if (\Illuminate\Support\Facades\Schema::hasColumn('events', 'is_popup')) {
            $featuredEvent = \App\Models\Event::where('is_popup', true)->first();
        }
    } catch (\Throwable $e) {
        $featuredEvent = null;
    }

    // Cek status saklar dari file
    $path = storage_path('app/form_status.txt');
    $isJoinFormActive = file_exists($path) ? file_get_contents($path) : '1';
                
    // FAQ diambil dari satu file: resources/data/faq.php
    $faqs = require resource_path('data/faq.php');

    return view('welcome', compact('events', 'featuredEvent', 'cellSchedules', 'galleries', 'isJoinFormActive', 'faqs')); 
});

Route::get('/about', [PublicController::class, 'about']);
Route::post('/join-us', [PublicController::class, 'storeMember'])->name('join.submit');
Route::post('/register-member', [PublicController::class, 'storeMember']); // Alias route untuk backward compatibility
Route::get('/twibbon', function () { return view('twibbon'); })->name('twibbon');
Route::view('/privasi', 'privasi')->name('privacy');
Route::view('/orang-tua', 'orang-tua')->name('parents');

// "Pertama kali datang?" untuk tamu baru
Route::get('/datang', [VisitorController::class, 'create'])->name('datang');
Route::post('/datang', [VisitorController::class, 'store']);
Route::prefix('hadir')->controller(HadirController::class)->group(function () {
    Route::get('/{kode?}', 'scan')->name('hadir');
    Route::get('/{kode}/isi', 'form')->name('hadir.isi');
    Route::post('/{kode}/isi', 'simpan');
    Route::get('/{kode}/cari', 'cari')->name('hadir.cari');
    Route::post('/{kode}/cari', 'cocokkan');
    Route::post('/{kode}/saya', 'saya')->name('hadir.saya');
    Route::get('/{kode}/sudah', 'sudah')->name('hadir.sudah');
});
Route::get('/ajak', [VisitorController::class, 'ajak'])->name('ajak');

// Berkas "Simpan ke kalender"
$kirimKalender = fn (array $k) => response(Kalender::ics($k), 200, [
    'Content-Type' => 'text/calendar; charset=UTF-8',
    'Content-Disposition' => 'inline; filename="dot-teens.ics"',
    'X-Robots-Tag' => 'noindex',
]);
Route::get('/kalender/ibadah', fn () => $kirimKalender(Kalender::ibadah()))->name('kalender.ibadah');
Route::get('/kalender/acara/{event}', fn (\App\Models\Event $event) => $kirimKalender(Kalender::acara($event)))->name('kalender.acara')->whereNumber('event');

Route::get('/gallery', function () { 
    $galleries = \App\Models\Gallery::orderBy('created_at', 'desc')->get();
    return view('gallery', compact('galleries')); 
});

Route::get('/cells', function () { 
    $cellSchedules = \App\Models\CellSchedule::where('meeting_date', '>=', now()->toDateString())
                    ->orderBy('meeting_date', 'asc')
                    ->get();
    return view('cells', compact('cellSchedules')); 
});

// File kunci IndexNow (Bing) — isinya harus sama dengan INDEXNOW_KEY
Route::get('/indexnow-key.txt', function () {
    $key = \App\Services\IndexNow::key();
    abort_unless($key, 404);
    return response($key, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
});

// Sitemap dinamis: <lastmod> mengikuti data terbaru di database
Route::get('/sitemap.xml', function () {
    $latest = function ($model) {
        try { return $model::max('updated_at'); } catch (\Throwable $e) { return null; }
    };
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->toAtomString() : null;
    $gallery = $latest(\App\Models\Gallery::class);
    $cells = $latest(\App\Models\CellSchedule::class);
    $events = $latest(\App\Models\Event::class);
    $home = collect([$gallery, $cells, $events])->filter()->max();

    $urls = [
        ['/', $fmt($home), 'weekly', '1.0'],
        ['/cells', $fmt($cells), 'weekly', '0.9'],
        ['/gallery', $fmt($gallery), 'weekly', '0.8'],
        ['/about', null, 'monthly', '0.7'],
        ['/twibbon', null, 'monthly', '0.5'],
        ['/datang', null, 'monthly', '0.8'],
        ['/ajak', null, 'monthly', '0.5'],
        ['/orang-tua', null, 'monthly', '0.6'],
        ['/privasi', null, 'yearly', '0.3'],
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as [$path, $lastmod, $freq, $prio]) {
        $xml .= "  <url>\n    <loc>https://dotsawangan.com{$path}</loc>\n";
        if ($lastmod) $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>{$freq}</changefreq>\n    <priority>{$prio}</priority>\n  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
});

Route::post('/prayer/submit', [AdminController::class, 'storePrayerPublic'])->name('prayer.submit');

// Pendaftaran Event & E-Ticket Publik
Route::post('/event/register', [EventRegistrationController::class, 'register'])->name('event.register');
Route::post('/event/check-name', [EventRegistrationController::class, 'checkName'])->name('event.check-name');
Route::get('/event/ticket/{ticket_code}', [EventRegistrationController::class, 'showTicket'])->name('event.ticket');

// ==========================================
// RUTE AUTHENTICATION (LOGIN & REGISTER)
// ==========================================
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister']);
Route::post('/register', [AuthController::class, 'register']);
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');



// ==========================================
// INSTALASI DATABASE (CCTV, UNDANGAN & EVENT REVIVAL)
// ==========================================
Route::get('/install-cctv', function () {
    if (!Schema::hasTable('activity_logs')) {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_name');
            $table->string('role');
            $table->string('action');
            $table->text('description');
            $table->timestamps();
        });
        return "<h1 style='color:green;'>CCTV Berhasil Terpasang! ✅</h1>";
    }
    return "CCTV Sudah Ada.";
});

Route::get('/install-undangan', function () {
    if (!Schema::hasColumn('members', 'is_invited')) {
        Schema::table('members', function (Blueprint $table) {
            $table->boolean('is_invited')->default(false)->after('is_joined');
        });
        return "<h1 style='color:green;'>Fitur Status Undangan Berhasil Dipasang! ✅</h1>";
    }
    return "Fitur sudah terpasang bang, aman!";
});

// ==========================================
// RESET / SETUP AKUN (DIKUNCI)
// ==========================================
// Halaman hasil reset: menampilkan password acak baru SATU KALI.
$accountResetPage = function (string $title, string $email, string $role, string $password, string $color) {
    $e = fn ($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    return response("<div style='font-family:sans-serif; text-align:center; padding:50px; background:#0F172A; color:#F3F4F6; min-height:100vh; display:flex; flex-direction:column; justify-content:center; align-items:center;'>
        <div style='background:rgba(255,255,255,0.05); padding:40px; border-radius:24px; border:1px solid rgba(255,255,255,0.1); max-width:520px;'>
            <h2 style='color:{$color}; margin-bottom:10px;'>{$e($title)}</h2>
            <p style='color:#94A3B8; font-size:14px;'>Password baru dibuat acak dan hanya ditampilkan sekali ini. Simpan sekarang.</p>
            <div style='background:rgba(0,0,0,0.4); padding:20px; border-radius:16px; margin:20px 0; text-align:left; font-size:15px; border-left:4px solid {$color};'>
                <div style='margin-bottom:8px;'><strong>Email:</strong> <code>{$e($email)}</code></div>
                <div style='margin-bottom:8px;'><strong>Password:</strong> <code style='color:#FBBF24; font-size:16px;'>{$e($password)}</code></div>
                <div><strong>Role:</strong> {$e($role)}</div>
            </div>
            <a href='/login' style='display:inline-block; padding:12px 24px; background:{$color}; color:#fff; text-decoration:none; border-radius:12px; font-weight:600;'>Ke Halaman Login</a>
        </div>
    </div>")->header('Cache-Control', 'no-store');
};

// Pemulihan password Super Admin (darurat, saat tidak ada yang bisa login).
// Hanya aktif jika RESET_ADMIN_SECRET diisi di .env dan ?token=... cocok. Tanpa nilai default.
Route::get('/reset-admin-password', function (\Illuminate\Http\Request $request) use ($accountResetPage) {
    $secret = (string) config('app.reset_admin_secret');
    $token = (string) $request->query('token', '');
    if ($secret === '' || !hash_equals($secret, $token)) {
        abort(404);
    }

    $password = \Illuminate\Support\Str::password(14, symbols: false);
    $user = \App\Models\User::firstOrNew(['email' => 'admin@dotsawangan.com']);
    $user->name = $user->name ?: 'Super Admin DOT';
    $user->role = 'super_admin';
    $user->status = 'approved';
    $user->password = \Illuminate\Support\Facades\Hash::make($password);
    $user->save();

    return $accountResetPage('Password Super Admin Direset', $user->email, 'Super Admin', $password, '#10B981');
})->middleware('throttle:5,1');

// Reset akun Volunteer & Bendahara: hanya Super Admin yang sudah login.
Route::middleware('auth')->group(function () use ($accountResetPage) {
    $resetRoleAccount = function (string $email, string $name, string $role, string $label, string $color) use ($accountResetPage) {
        abort_unless(auth()->user()->role === 'super_admin', 403, 'Hanya Super Admin yang boleh mereset akun ini.');

        $password = \Illuminate\Support\Str::password(12, symbols: false);
        $user = \App\Models\User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: $name;
        $user->role = $role;
        $user->status = 'approved';
        $user->password = \Illuminate\Support\Facades\Hash::make($password);
        $user->save();

        return $accountResetPage("Akun {$label} Siap Digunakan", $email, $label, $password, $color);
    };

    Route::get('/setup-volunteer', fn () => $resetRoleAccount('volunteer@dotteens.com', 'Volunteer / Usher DOT', 'volunteer', 'Volunteer / Usher', '#0284C7'));
    Route::get('/setup-bendahara', fn () => $resetRoleAccount('bendahara@dotteens.com', 'Bendahara DOT Teens', 'bendahara', 'Bendahara / Keuangan', '#10B981'));
});

// Setup otomatis Event Disciples Revival Night (10 Oktober) & Tabel Registrasi/Scan
Route::get('/install-event-revival', function () {
    if (!Schema::hasTable('events')) {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description'); 
            $table->date('event_date');
            $table->string('event_waktu')->nullable();
            $table->string('location');
            $table->string('image')->nullable();
            $table->timestamps();
        });
    } else {
        if (!Schema::hasColumn('events', 'event_waktu')) {
            Schema::table('events', function (Blueprint $table) {
                $table->string('event_waktu')->nullable()->after('event_date');
            });
        }
    }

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

    // Buat/pastikan Event Disciples Revival Night (10 Oktober 2026) tersedia
    $event = \App\Models\Event::where('title', 'like', '%Revival%')->first();
    if (!$event) {
        $event = new \App\Models\Event();
    }
    $event->title = 'Disciples Revival Night';
    $event->description = 'Malam Kebangunan Rohani & Revival DRP Outstanding Teens (DOT)! Saatnya generasi muda mengalami perjumpaan pribadi dengan Roh Kudus, dipulihkan, dan dibangkitkan menjadi murid Kristus yang berani bersinar di sekolah dan keluarga.';
    $event->event_date = '2026-10-10';
    $event->event_waktu = '17:30';
    $event->location = 'Main Sanctuary GBI ERC Sawangan';
    $event->image = 'drn.jpeg';
    $event->save();

    return "<div style='font-family:sans-serif; text-align:center; padding:50px; background:#0F172A; color:#F3F4F6; min-height:100vh; display:flex; flex-direction:column; justify-content:center; align-items:center;'>
        <div style='background:rgba(255,255,255,0.05); padding:40px; border-radius:24px; border:1px solid rgba(56,189,248,0.2); max-width:550px;'>
            <div style='font-size:52px; margin-bottom:15px;'>🔥</div>
            <h2 style='color:#38BDF8; margin-bottom:15px;'>Event Disciples Revival Night Siap!</h2>
            <p style='color:#94A3B8; font-size:15px; line-height:1.6; margin-bottom:25px;'>
                Tabel database <code>event_registrations</code> aktif dan Event <strong>10 Oktober 2026</strong> telah tercatat di sistem. Banner pop-up & scanner kehadiran sudah siap digunakan!
            </p>
            <div style='display:flex; gap:12px; justify-content:center; flex-wrap:wrap;'>
                <a href='/' style='display:inline-block; padding:12px 24px; background:linear-gradient(135deg, #0284C7, #2563EB); color:#fff; text-decoration:none; border-radius:12px; font-weight:600;'>Lihat Halaman Depan</a>
                <a href='/admin/events/scan' style='display:inline-block; padding:12px 24px; background:rgba(255,255,255,0.1); color:#fff; text-decoration:none; border-radius:12px; font-weight:600;'>Buka Scanner Panitia</a>
            </div>
        </div>
    </div>";
});


// Setup otomatis Tabel Kas & Keuangan Volunteer
Route::get('/install-kas', function () {
    try {
        \App\Http\Controllers\CashController::ensureTablesExist();
        return "<div style='font-family:sans-serif; text-align:center; padding:50px; background:#0F172A; color:#F3F4F6; min-height:100vh; display:flex; flex-direction:column; justify-content:center; align-items:center;'>
            <div style='background:rgba(255,255,255,0.05); padding:40px; border-radius:24px; border:1px solid rgba(16,185,129,0.3); max-width:520px; box-shadow: 0 20px 40px rgba(0,0,0,0.5);'>
                <div style='font-size:52px; margin-bottom:15px;'>💰</div>
                <h2 style='color:#10B981; margin-bottom:15px;'>Tabel Kas & Cashflow Berhasil Dipasang! ✅</h2>
                <p style='color:#94A3B8; font-size:15px; line-height:1.6; margin-bottom:25px;'>
                    Tabel <code>cash_inflows</code> (Dana Usaha, Janji Iman, Donatur), <code>cash_expenses</code> (Pengeluaran & Nota), <code>cash_volunteers</code>, <code>cash_periods</code>, <code>cash_payments</code>, dan <code>cash_settings</code> sudah siap digunakan!
                </p>
                <div style='display:flex; gap:12px; justify-content:center;'>
                    <a href='/admin/kas' style='padding:12px 24px; background:linear-gradient(135deg, #10B981, #059669); color:#fff; text-decoration:none; border-radius:12px; font-weight:600;'>Buka Dashboard Cashflow</a>
                </div>
            </div>
        </div>";
    } catch (\Throwable $e) {
        return "<h2 style='color:red;'>Gagal: " . htmlspecialchars($e->getMessage()) . "</h2>";
    }
});

// ==========================================
// RUTE ADMIN DASHBOARD (DILINDUNGI MIDDLEWARE)
// ==========================================
Route::middleware('auth')->group(function () {
    
    // Halaman Utama Dashboard Admin (tiap divisi diarahkan ke ruangnya)
    Route::get('/admin/dashboard', [PengurusController::class, 'beranda'])->name('dashboard');

    // Super Admin: akun pengurus dan catatan aktivitas (CCTV)
    Route::middleware('peran')->group(function () {
        Route::get('/admin/pengurus', [PengurusController::class, 'akun'])->name('admin.pengurus');
        Route::get('/admin/aktivitas', [PengurusController::class, 'aktivitas'])->name('admin.aktivitas');
        Route::post('/admin/user/approve/{id}', [AdminController::class, 'approveUser']);
        Route::post('/admin/user/reject/{id}', [AdminController::class, 'rejectUser']);
        Route::post('/admin/user/delete/{id}', [AdminController::class, 'destroyUser']);
        Route::post('/admin/user/role/{id}', [AdminController::class, 'updateUserRole']);
        Route::get('/admin/pastoral/kosongkan', [JemaatController::class, 'kosongkan'])->name('admin.kosongkan');
        Route::delete('/admin/pastoral/kosongkan', [JemaatController::class, 'hapusSemua']);
        Route::get('/admin/pastoral/cadangan/{jenis}', [JemaatController::class, 'cadangan'])->name('admin.cadangan')->whereIn('jenis', ['jemaat', 'absen']);
        Route::post('/admin/pintu/qr/ganti', [PintuController::class, 'gantiQr'])->name('admin.pintu.qr.ganti');
    });

    // Divisi Cell: anggota baru dan jadwal Fire Cell
    Route::middleware('peran:div_cell')->group(function () {
        Route::get('/admin/anggota', [PengurusController::class, 'anggota'])->name('admin.anggota');
        Route::post('/admin/anggota/{member}/cell', [PengurusController::class, 'pilihCell'])->name('admin.anggota.cell')->whereNumber('member');
        Route::get('/admin/member/invite/{id}', [AdminController::class, 'sendInvitationWA']); // Kirim WA
        Route::post('/admin/update-status/{id}', [AdminController::class, 'updateStatus']);
        Route::get('/admin/jadwal-cell', [PengurusController::class, 'jadwal'])->name('admin.jadwal');
        Route::post('/admin/cell-schedule/add', [AdminController::class, 'storeCellSchedule']);
        Route::get('/admin/cell-schedule/edit/{id}', [PengurusController::class, 'jadwal'])->whereNumber('id');
        Route::post('/admin/cell-schedule/update/{id}', [AdminController::class, 'updateCellSchedule']);
        Route::post('/admin/cell-schedule/delete/{id}', [AdminController::class, 'deleteCellSchedule']);
    });

    // Divisi Sosmed: foto, twibbon, statistik website
    Route::middleware('peran:div_sosmed')->group(function () {
        Route::get('/admin/foto', [PengurusController::class, 'foto'])->name('admin.foto');
        Route::post('/admin/gallery/add', [AdminController::class, 'storeGallery']);
        Route::post('/admin/gallery/delete/{id}', [AdminController::class, 'deleteGallery']);
        Route::post('/admin/twibbon/upload', [AdminController::class, 'uploadTwibbonFrame'])->name('admin.twibbon.upload');
        Route::post('/admin/twibbon/reset', [AdminController::class, 'resetTwibbonFrame'])->name('admin.twibbon.reset');
        Route::get('/admin/statistik', [StatistikController::class, 'index'])->name('admin.statistik');
    });

    // Tamu baru dari halaman "Pertama kali datang?"
    Route::middleware('peran:volunteer,div_pastoral,div_cell')->group(function () {
        Route::get('/admin/tamu', [VisitorController::class, 'index'])->name('admin.tamu');
        Route::post('/admin/tamu/{visitor}/datang', [VisitorController::class, 'toggle'])->name('admin.tamu.toggle')->whereNumber('visitor');
    });
    Route::delete('/admin/tamu/{visitor}', [VisitorController::class, 'destroy'])->name('admin.tamu.delete')->whereNumber('visitor')->middleware('peran:div_pastoral');

    // Absen QR: semua pengurus bisa mencetak QR, usher mencatat yang tidak bawa HP
    Route::get('/admin/pintu/qr', [PintuController::class, 'qr'])->name('admin.pintu.qr');
    Route::middleware('peran:volunteer,div_pastoral')->group(function () {
        Route::get('/admin/pintu', [PintuController::class, 'index'])->name('admin.pintu');
        Route::post('/admin/pintu/{member}', [PintuController::class, 'catat'])->name('admin.pintu.hadir')->whereNumber('member');
    });

    // Divisi Pastoral: absen, siapa yang perlu disapa, rekap, data jemaat
    Route::middleware('peran:div_pastoral')->group(function () {
        Route::get('/admin/pastoral', [JemaatController::class, 'absen'])->name('admin.absen');
        Route::post('/admin/pastoral/attendance', [JemaatController::class, 'simpanAbsen']);
        Route::get('/admin/pastoral/sapa', [JemaatController::class, 'sapa'])->name('admin.sapa');
        Route::get('/admin/pastoral/recap', [JemaatController::class, 'rekap'])->name('admin.rekap');
        Route::post('/admin/pastoral/recap/reset', [JemaatController::class, 'hapusRekap']);
        Route::get('/admin/pastoral/jemaat', [JemaatController::class, 'data'])->name('admin.jemaat');
        Route::get('/admin/pastoral/jemaat/unduh', [JemaatController::class, 'unduh'])->name('admin.jemaat.unduh');
        Route::get('/admin/pastoral/jemaat/{member}', [JemaatController::class, 'ubah'])->name('admin.jemaat.ubah')->whereNumber('member');
        Route::put('/admin/pastoral/jemaat/{member}', [JemaatController::class, 'simpanUbah'])->whereNumber('member');
        Route::post('/admin/pastoral/jemaat/{member}/aksi', [JemaatController::class, 'aksi'])->name('admin.jemaat.aksi')->whereNumber('member');
        Route::post('/admin/pastoral/import', [JemaatController::class, 'import']);
        Route::post('/admin/toggle-form', [JemaatController::class, 'ubahForm']);
        Route::delete('/admin/pastoral/member/delete/{id}', [JemaatController::class, 'hapus'])->name('admin.pastoral.member.delete');
    });

    // Divisi Prayer
    Route::middleware('peran:div_prayer')->group(function () {
        Route::get('/admin/prayer', [DoaController::class, 'index'])->name('admin.doa');
        Route::post('/admin/prayer/status/{id}/{status}', [DoaController::class, 'status'])->name('admin.doa.status')
            ->whereNumber('id')->whereIn('status', array_keys(DoaController::STATUS));
        Route::get('/admin/prayer/download', [DoaController::class, 'unduh']);
        Route::post('/admin/prayer/reset', [DoaController::class, 'hapusSemua']);
    });

    // Fitur Scanner Kehadiran QR & Kelola Peserta Event (Didefinisikan SEBELUM resource admin/events)
    Route::get('/scanner/{event_id?}', [EventRegistrationController::class, 'scannerPage'])->name('scanner');
    Route::get('/admin/events/scan/{event_id?}', [EventRegistrationController::class, 'scannerPage'])->name('admin.events.scan');
    Route::post('/admin/events/scan-process', [EventRegistrationController::class, 'processScan'])->name('admin.events.scan.process');
    Route::get('/admin/events/{event_id}/participants', [EventRegistrationController::class, 'participantsList'])->name('admin.events.participants')->whereNumber('event_id');
    Route::post('/admin/events/{event_id}/participants/manual', [EventRegistrationController::class, 'storeManualAttendance'])->name('admin.events.participants.manual')->whereNumber('event_id');
    Route::post('/admin/events/{event_id}/participants/sync-pastoral', [EventRegistrationController::class, 'syncToPastoral'])->name('admin.events.participants.sync_pastoral')->whereNumber('event_id')->middleware('peran:div_acara,div_pastoral');
    Route::post('/admin/events/participants/{id}/toggle', [EventRegistrationController::class, 'toggleAttendance'])->name('admin.events.participants.toggle')->whereNumber('id');
    Route::delete('/admin/events/participants/{id}', [EventRegistrationController::class, 'destroyParticipant'])->name('admin.events.participants.delete')->whereNumber('id')->middleware('peran:div_acara');
    Route::get('/admin/events/{event_id}/export', [EventRegistrationController::class, 'exportCsv'])->name('admin.events.export')->whereNumber('event_id');
    Route::get('/admin/events/{event_id}/export-pdf', [EventRegistrationController::class, 'exportPdf'])->name('admin.events.export_pdf')->whereNumber('event_id');

    // Fitur Toggle Pop Up Banner Beranda
    Route::middleware('peran:div_acara')->group(function () {
        Route::post('/admin/events/{id}/toggle-popup', [EventController::class, 'togglePopup'])->name('admin.events.toggle_popup')->whereNumber('id');
    });

    // Fitur Divisi Keuangan / Bendahara (Kas Volunteer)
    Route::middleware('peran:bendahara,admin')->group(function () {
        Route::get('/admin/kas', [CashController::class, 'index'])->name('admin.kas');
        Route::get('/admin/kas/anak', [CashController::class, 'anak'])->name('admin.kas.anak');
        Route::get('/admin/kas/atur', [CashController::class, 'atur'])->name('admin.kas.atur');
        Route::get('/admin/kas/send-wa/{id}', [CashController::class, 'sendWaReminder'])->name('admin.kas.send_wa');
        Route::post('/admin/kas/payment/store', [CashController::class, 'storePayment'])->name('admin.kas.payment.store');
        Route::post('/admin/kas/payment/delete/{id}', [CashController::class, 'deletePayment'])->name('admin.kas.payment.delete');
        Route::post('/admin/kas/expense/store', [CashController::class, 'storeExpense'])->name('admin.kas.expense.store');
        Route::post('/admin/kas/expense/delete/{id}', [CashController::class, 'deleteExpense'])->name('admin.kas.expense.delete');
        Route::post('/admin/kas/inflow/store', [CashController::class, 'storeInflow'])->name('admin.kas.inflow.store');
        Route::post('/admin/kas/inflow/delete/{id}', [CashController::class, 'deleteInflow'])->name('admin.kas.inflow.delete');
        Route::post('/admin/kas/volunteer/store', [CashController::class, 'storeVolunteer'])->name('admin.kas.volunteer.store');
        Route::post('/admin/kas/volunteer/update/{id}', [CashController::class, 'updateVolunteer'])->name('admin.kas.volunteer.update');
        Route::post('/admin/kas/volunteer/delete/{id}', [CashController::class, 'deleteVolunteer'])->name('admin.kas.volunteer.delete');
        Route::post('/admin/kas/sync-members', [CashController::class, 'syncFromMembers'])->name('admin.kas.sync_members');
        Route::post('/admin/kas/period/store', [CashController::class, 'storePeriod'])->name('admin.kas.period.store');
        Route::post('/admin/kas/period/delete/{id}', [CashController::class, 'deletePeriod'])->name('admin.kas.period.delete');
        Route::post('/admin/kas/settings', [CashController::class, 'updateSettings'])->name('admin.kas.settings.update');
        Route::get('/admin/kas/export-csv', [CashController::class, 'exportCsv'])->name('admin.kas.export');
        Route::get('/admin/kas/export-cashflow', [CashController::class, 'exportCashflowCsv'])->name('admin.kas.export_cashflow');
    });

    // Fitur Admin Event Kalender
    Route::middleware('peran:div_acara')->group(function () {
        Route::resource('admin/events', EventController::class)->whereNumber('event');
    });
});