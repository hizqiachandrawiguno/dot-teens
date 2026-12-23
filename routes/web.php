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
                
    return view('welcome', compact('events', 'featuredEvent', 'cellSchedules', 'galleries', 'isJoinFormActive')); 
});

Route::get('/about', [PublicController::class, 'about']);
Route::post('/join-us', [PublicController::class, 'storeMember'])->name('join.submit');
Route::post('/register-member', [PublicController::class, 'storeMember']); // Alias route untuk backward compatibility
Route::get('/twibbon', function () { return view('twibbon'); })->name('twibbon');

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

// Route Pemulihan Password Admin (Dilindungi: hanya aktif di local atau dengan token darurat)
Route::get('/reset-admin-password', function (\Illuminate\Http\Request $request) {
    $secret = env('RESET_ADMIN_SECRET', 'dot-emergency-reset-2026');
    if (!app()->environment('local') && $request->query('token') !== $secret) {
        abort(403, 'Akses ditolak. Fitur reset password admin dilindungi token otorisasi khusus.');
    }

    $user = \App\Models\User::firstOrNew(['email' => 'admin@dotsawangan.com']);
    $user->name = 'Super Admin DOT';
    $user->role = 'super_admin';
    $user->status = 'approved';
    $user->password = \Illuminate\Support\Facades\Hash::make('admin123');
    $user->save();
    
    return "<div style='font-family:sans-serif; text-align:center; padding:50px; background:#0F172A; color:#F3F4F6; min-height:100vh; display:flex; flex-direction:column; justify-content:center; align-items:center;'>
        <div style='background:rgba(255,255,255,0.05); padding:40px; border-radius:24px; border:1px solid rgba(255,255,255,0.1); max-width:450px;'>
            <div style='font-size:48px; margin-bottom:15px;'>✅</div>
            <h2 style='color:#10B981; margin-bottom:20px;'>Password Berhasil Direset!</h2>
            <div style='background:rgba(0,0,0,0.3); padding:15px; border-radius:12px; text-align:left; margin-bottom:25px;'>
                <p style='margin:5px 0; color:#94A3B8;'>Email: <strong style='color:#fff;'>admin@dotsawangan.com</strong></p>
                <p style='margin:5px 0; color:#94A3B8;'>Password Baru: <strong style='color:#60A5FA; font-size:18px;'>admin123</strong></p>
                <p style='margin:5px 0; color:#94A3B8;'>Role: <span style='color:#10B981; font-weight:bold;'>Super Admin (Approved)</span></p>
            </div>
            <a href='/login' style='display:inline-block; padding:12px 30px; background:linear-gradient(90deg, #60A5FA, #8B5CF6); color:#fff; text-decoration:none; border-radius:50px; font-weight:bold;'>Masuk ke Halaman Login</a>
        </div>
    </div>";
});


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

// Setup otomatis Akun Volunteer / Usher untuk Scanner
Route::get('/setup-volunteer', function () {
    try {
        $user = \App\Models\User::firstOrNew(['email' => 'volunteer@dotteens.com']);
        $user->name = 'Volunteer / Usher DOT';
        $user->role = 'volunteer';
        $user->password = \Illuminate\Support\Facades\Hash::make('volunteer123');
        $user->status = 'approved';
        $user->save();

        return "<div style='font-family:sans-serif; text-align:center; padding:50px; background:#0F172A; color:#F3F4F6; min-height:100vh; display:flex; flex-direction:column; justify-content:center; align-items:center;'>
            <div style='background:rgba(255,255,255,0.05); padding:40px; border-radius:24px; border:1px solid rgba(56,189,248,0.3); max-width:520px; box-shadow:0 20px 40px rgba(0,0,0,0.5);'>
                <div style='font-size:48px; margin-bottom:15px;'>🎫</div>
                <h2 style='color:#38BDF8; margin-bottom:10px;'>Akun Volunteer Siap Digunakan!</h2>
                <p style='color:#94A3B8; font-size:14px; margin-bottom:20px;'>Gunakan kredensial berikut untuk login ke sistem scanner kehadiran:</p>
                <div style='background:rgba(0,0,0,0.4); padding:20px; border-radius:16px; margin:20px 0; text-align:left; font-size:15px; border-left:4px solid #38BDF8;'>
                    <div style='margin-bottom:8px;'><strong>Email:</strong> <code style='color:#7DD3FC; font-size:16px;'>volunteer@dotteens.com</code></div>
                    <div style='margin-bottom:8px;'><strong>Password:</strong> <code style='color:#FBBF24; font-size:16px;'>volunteer123</code></div>
                    <div style='margin-bottom:8px;'><strong>Role:</strong> <span style='color:#34D399; font-weight:600;'>Volunteer / Usher</span></div>
                    <div><strong>Status:</strong> <span style='color:#34D399; font-weight:bold;'>Approved ✅</span></div>
                </div>
                <div style='display:flex; gap:12px; justify-content:center; flex-wrap:wrap;'>
                    <a href='/login' style='display:inline-block; padding:12px 24px; background:linear-gradient(135deg, #0284C7, #2563EB); color:#fff; text-decoration:none; border-radius:12px; font-weight:600;'>Login Sekarang</a>
                    <a href='/scanner' style='display:inline-block; padding:12px 24px; background:rgba(255,255,255,0.1); color:#fff; text-decoration:none; border-radius:12px; font-weight:600;'>Buka Scanner</a>
                </div>
            </div>
        </div>";
    } catch (\Throwable $e) {
        return "<h2 style='color:red;'>Gagal: " . htmlspecialchars($e->getMessage()) . "</h2>";
    }
});

// Setup otomatis Akun Bendahara untuk Pengelolaan Uang Kas & Cashflow
Route::get('/setup-bendahara', function () {
    try {
        $user = \App\Models\User::firstOrNew(['email' => 'bendahara@dotteens.com']);
        $user->name = 'Bendahara DOT Teens';
        $user->role = 'bendahara';
        $user->password = \Illuminate\Support\Facades\Hash::make('bendahara123');
        $user->status = 'approved';
        $user->save();

        return "<div style='font-family:sans-serif; text-align:center; padding:50px; background:#0F172A; color:#F3F4F6; min-height:100vh; display:flex; flex-direction:column; justify-content:center; align-items:center;'>
            <div style='background:rgba(255,255,255,0.05); padding:40px; border-radius:24px; border:1px solid rgba(16,185,129,0.3); max-width:520px; box-shadow:0 20px 40px rgba(0,0,0,0.5);'>
                <div style='font-size:48px; margin-bottom:15px;'>💰</div>
                <h2 style='color:#10B981; margin-bottom:10px;'>Akun Bendahara Siap Digunakan!</h2>
                <p style='color:#94A3B8; font-size:14px; margin-bottom:20px;'>Gunakan kredensial berikut untuk login ke sistem pengelolaan kas & cashflow:</p>
                <div style='background:rgba(0,0,0,0.4); padding:20px; border-radius:16px; margin:20px 0; text-align:left; font-size:15px; border-left:4px solid #10B981;'>
                    <div style='margin-bottom:8px;'><strong>Email:</strong> <code style='color:#6EE7B7; font-size:16px;'>bendahara@dotteens.com</code></div>
                    <div style='margin-bottom:8px;'><strong>Password:</strong> <code style='color:#FBBF24; font-size:16px;'>bendahara123</code></div>
                    <div style='margin-bottom:8px;'><strong>Role:</strong> <span style='color:#34D399; font-weight:600;'>Bendahara / Keuangan</span></div>
                    <div><strong>Status:</strong> <span style='color:#34D399; font-weight:bold;'>Approved ✅</span></div>
                </div>
                <div style='display:flex; gap:12px; justify-content:center; flex-wrap:wrap;'>
                    <a href='/login' style='display:inline-block; padding:12px 24px; background:linear-gradient(135deg, #10B981, #059669); color:#fff; text-decoration:none; border-radius:12px; font-weight:600;'>Login Sekarang</a>
                    <a href='/admin/kas' style='display:inline-block; padding:12px 24px; background:rgba(255,255,255,0.1); color:#fff; text-decoration:none; border-radius:12px; font-weight:600;'>Buka Panel Kas</a>
                </div>
            </div>
        </div>";
    } catch (\Throwable $e) {
        return "<h2 style='color:red;'>Gagal: " . htmlspecialchars($e->getMessage()) . "</h2>";
    }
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
    
    // Halaman Utama Dashboard Admin
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    
    // Fitur Super Admin (Persetujuan & Peran Akun)
    Route::post('/admin/user/approve/{id}', [AdminController::class, 'approveUser']);
    Route::post('/admin/user/reject/{id}', [AdminController::class, 'rejectUser']);
    Route::post('/admin/user/delete/{id}', [App\Http\Controllers\AdminController::class, 'destroyUser']);
    Route::post('/admin/user/role/{id}', [AdminController::class, 'updateUserRole']);

    // Fitur Divisi Cell
    Route::get('/admin/member/invite/{id}', [AdminController::class, 'sendInvitationWA']); // <-- BARU: Fitur Kirim WA
    Route::post('/admin/update-status/{id}', [AdminController::class, 'updateStatus']);
    Route::post('/admin/cell-schedule/add', [AdminController::class, 'storeCellSchedule']);
    Route::get('/admin/cell-schedule/edit/{id}', [AdminController::class, 'editCellSchedule']);
    Route::post('/admin/cell-schedule/update/{id}', [AdminController::class, 'updateCellSchedule']);
    Route::post('/admin/cell-schedule/delete/{id}', [AdminController::class, 'deleteCellSchedule']);

    // Fitur Divisi Acara
    Route::post('/admin/event/add', [AdminController::class, 'storeEvent']);
    Route::get('/admin/event/edit/{id}', [AdminController::class, 'editEvent']);
    Route::post('/admin/event/update/{id}', [AdminController::class, 'updateEvent']);
    Route::post('/admin/event/delete/{id}', [AdminController::class, 'deleteEvent']);

    // Fitur Divisi Sosmed
    Route::post('/admin/gallery/add', [AdminController::class, 'storeGallery']);
    Route::post('/admin/gallery/delete/{id}', [AdminController::class, 'deleteGallery']);
    Route::post('/admin/twibbon/upload', [AdminController::class, 'uploadTwibbonFrame'])->name('admin.twibbon.upload');
    Route::post('/admin/twibbon/reset', [AdminController::class, 'resetTwibbonFrame'])->name('admin.twibbon.reset');

    // Fitur Divisi Pastoral
    Route::get('/admin/pastoral', [AdminController::class, 'pastoralDashboard']);
    Route::post('/admin/pastoral/import', [AdminController::class, 'importCsv']);
    Route::post('/admin/pastoral/attendance', [AdminController::class, 'saveAttendance']);
    Route::get('/admin/pastoral/recap', [AdminController::class, 'attendanceRecap']);
    Route::post('/admin/pastoral/recap/reset', [AdminController::class, 'resetAttendance']);
    Route::post('/admin/toggle-form', [AdminController::class, 'toggleJoinForm']);
    Route::match(['delete', 'post', 'get'], '/admin/pastoral/member/delete/{id}', [AdminController::class, 'deleteMember'])->name('admin.pastoral.member.delete');

    // Fitur Divisi Prayer
    Route::get('/admin/prayer', [AdminController::class, 'prayerDashboard']);
    Route::match(['get', 'post'], '/admin/prayer/status/{id}/{status}', [AdminController::class, 'updatePrayerStatus']);
    Route::get('/admin/prayer/download', [AdminController::class, 'downloadPrayer']);
    Route::post('/admin/prayer/reset', [AdminController::class, 'resetPrayer']);

    // Fitur Scanner Kehadiran QR & Kelola Peserta Event (Didefinisikan SEBELUM resource admin/events)
    Route::get('/scanner/{event_id?}', [EventRegistrationController::class, 'scannerPage'])->name('scanner');
    Route::get('/admin/events/scan/{event_id?}', [EventRegistrationController::class, 'scannerPage'])->name('admin.events.scan');
    Route::post('/admin/events/scan-process', [EventRegistrationController::class, 'processScan'])->name('admin.events.scan.process');
    Route::get('/admin/events/{event_id}/participants', [EventRegistrationController::class, 'participantsList'])->name('admin.events.participants')->whereNumber('event_id');
    Route::post('/admin/events/{event_id}/participants/manual', [EventRegistrationController::class, 'storeManualAttendance'])->name('admin.events.participants.manual')->whereNumber('event_id');
    Route::post('/admin/events/{event_id}/participants/sync-pastoral', [EventRegistrationController::class, 'syncToPastoral'])->name('admin.events.participants.sync_pastoral')->whereNumber('event_id');
    Route::post('/admin/events/participants/{id}/toggle', [EventRegistrationController::class, 'toggleAttendance'])->name('admin.events.participants.toggle')->whereNumber('id');
    Route::delete('/admin/events/participants/{id}', [EventRegistrationController::class, 'destroyParticipant'])->name('admin.events.participants.delete')->whereNumber('id');
    Route::get('/admin/events/{event_id}/export', [EventRegistrationController::class, 'exportCsv'])->name('admin.events.export')->whereNumber('event_id');
    Route::get('/admin/events/{event_id}/export-pdf', [EventRegistrationController::class, 'exportPdf'])->name('admin.events.export_pdf')->whereNumber('event_id');

    // Fitur Toggle Pop Up Banner Beranda
    Route::post('/admin/events/{id}/toggle-popup', [EventController::class, 'togglePopup'])->name('admin.events.toggle_popup')->whereNumber('id');

    // Fitur Divisi Keuangan / Bendahara (Kas Volunteer)
    Route::get('/admin/kas', [CashController::class, 'index'])->name('admin.kas');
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
    Route::post('/admin/kas/sync-users', [CashController::class, 'syncFromUsers'])->name('admin.kas.sync');
    Route::post('/admin/kas/sync-members', [CashController::class, 'syncFromMembers'])->name('admin.kas.sync_members');
    Route::post('/admin/kas/period/store', [CashController::class, 'storePeriod'])->name('admin.kas.period.store');
    Route::post('/admin/kas/settings', [CashController::class, 'updateSettings'])->name('admin.kas.settings.update');
    Route::get('/admin/kas/export-csv', [CashController::class, 'exportCsv'])->name('admin.kas.export');
    Route::get('/admin/kas/export-cashflow', [CashController::class, 'exportCashflowCsv'])->name('admin.kas.export_cashflow');

    // Fitur Admin Event Kalender
    Route::resource('admin/events', EventController::class)->whereNumber('event');
});