<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashExpense;
use App\Models\CashInflow;
use App\Models\CashPayment;
use App\Models\CashPeriod;
use App\Models\CashSetting;
use App\Models\CashVolunteer;
use App\Models\Member;
use App\Support\Csv;
use App\Support\Uang;
use App\Support\Unggah;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kas DOT Teens: buku kas, uang kas per anak, dan pengaturannya. */
class CashController extends Controller
{
    private const METODE = 'cash,transfer,qris';

    /**
     * Memastikan tabel-tabel kas sudah tersedia otomatis di database
     */
    public static function ensureTablesExist(): void
    {
        if (!Schema::hasTable('cash_volunteers')) {
            Schema::create('cash_volunteers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
                $table->string('name');
                $table->string('phone', 30);
                $table->string('division', 100)->default('Remaja DOT Teens');
                $table->unsignedInteger('monthly_due')->default(20000); // 4 mgg x 5.000
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        } elseif (!Schema::hasColumn('cash_volunteers', 'member_id')) {
            Schema::table('cash_volunteers', function (Blueprint $table) {
                $table->foreignId('member_id')->nullable()->after('user_id')->constrained('members')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('cash_periods')) {
            Schema::create('cash_periods', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->unsignedTinyInteger('weeks_count')->default(4); // 4 atau 5 minggu
                $table->unsignedInteger('amount')->default(20000);     // 4 mgg = 20.000, 5 mgg = 25.000
                $table->date('due_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('description')->nullable();
                $table->timestamps();
            });
        } elseif (!Schema::hasColumn('cash_periods', 'weeks_count')) {
            Schema::table('cash_periods', function (Blueprint $table) {
                $table->unsignedTinyInteger('weeks_count')->default(4)->after('amount');
            });
        }

        if (!Schema::hasTable('cash_payments')) {
            Schema::create('cash_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cash_volunteer_id')->constrained('cash_volunteers')->cascadeOnDelete();
                $table->foreignId('cash_period_id')->constrained('cash_periods')->cascadeOnDelete();
                $table->unsignedInteger('amount_paid');
                $table->date('paid_at');
                $table->string('payment_method', 30)->default('cash');
                $table->string('proof_image')->nullable();
                $table->text('notes')->nullable();
                $table->string('recorded_by')->default('Bendahara');
                $table->timestamps();

                $table->unique(['cash_volunteer_id', 'cash_period_id']);
            });
        }

        if (!Schema::hasTable('cash_expenses')) {
            Schema::create('cash_expenses', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->unsignedInteger('amount');
                $table->date('expense_date');
                $table->string('category', 100)->default('Operasional');
                $table->text('notes')->nullable();
                $table->string('receipt_image')->nullable();
                $table->string('recorded_by')->default('Bendahara');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cash_inflows')) {
            Schema::create('cash_inflows', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('category', 50)->default('dana_usaha'); // dana_usaha, janji_iman, donatur, lain_lain
                $table->unsignedBigInteger('amount');
                $table->date('received_date');
                $table->string('payer_name')->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('payment_method', 30)->default('transfer'); // transfer, cash, qris
                $table->text('notes')->nullable();
                $table->string('proof_image')->nullable();
                $table->string('recorded_by')->default('Bendahara');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cash_settings')) {
            Schema::create('cash_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
    }

    /** Halaman 1: saldo dan semua uang masuk dan keluar. */
    public function index(Request $request)
    {
        self::ensureTablesExist();
        $saring = $this->saringan($request, ['jenis', 'bulan', 'cari']);

        $buku = $this->buku();
        $bulanIni = $buku->filter(fn ($b) => str_starts_with($b->tanggal, now()->format('Y-m')));
        $cocok = $buku->reverse()
            ->when($saring['jenis'], fn ($c, $j) => $c->filter(fn ($b) => $j === ($b->masuk ? 'masuk' : 'keluar') || $j === $b->jenis))
            ->when($saring['bulan'], fn ($c, $j) => $c->filter(fn ($b) => str_starts_with($b->tanggal, $j)))
            ->when($saring['cari'], fn ($c, $j) => $c->filter(fn ($b) => mb_stripos("{$b->judul} {$b->orang} {$b->catatan}", $j) !== false))
            ->values();

        $kini = LengthAwarePaginator::resolveCurrentPage();

        return view('admin.kas.index', [
            'saring' => $saring,
            'disaring' => (bool) array_filter($saring),
            'saldo' => $buku->last()->saldo ?? 0,
            'bulanMasuk' => $bulanIni->where('masuk', true)->sum('jumlah'),
            'bulanKeluar' => $bulanIni->where('masuk', false)->sum('jumlah'),
            'sumber' => $buku->groupBy('masuk')->map(fn ($c) => $c->groupBy('kategori')->map->sum('jumlah')->sortDesc()),
            'jenisAda' => $buku->unique('jenis')->sortBy('kategori')->groupBy('masuk'),
            'cocokMasuk' => $cocok->where('masuk', true)->sum('jumlah'),
            'cocokKeluar' => $cocok->where('masuk', false)->sum('jumlah'),
            'baris' => (new LengthAwarePaginator($cocok->forPage($kini, 40), $cocok->count(), 40, $kini, ['path' => $request->url()]))->withQueryString(),
            'rekening' => CashSetting::rekening(),
        ]);
    }

    /** Halaman 2: siapa yang sudah dan belum bayar uang kas. */
    public function anak(Request $request)
    {
        self::ensureTablesExist();
        $saring = $this->saringan($request, ['status', 'kelompok', 'cari']);

        $periode = $this->periodeAktif();
        $semua = CashVolunteer::with('payments')->orderBy('name')->get()->each(function ($v) use ($periode) {
            $v->sisa = $v->getTotalTunggakan($periode);
            $v->keadaan = $v->sisa === 0 ? 'lunas' : ($v->payments->where('amount_paid', '>', 0)->isNotEmpty() ? 'sebagian' : 'belum');
            $v->belum = $v->getUnpaidPeriods($periode)->map(function ($p) use ($v) {
                $bayar = $v->getPeriodDetail($p)->amount_paid;

                return $p->name . ($bayar ? ' baru ' . Uang::rp($bayar) : '');
            })->join(', ');
        });
        $aktif = $semua->where('is_active', true);

        return view('admin.kas.anak', [
            'saring' => $saring,
            'disaring' => (bool) array_filter($saring),
            'periode' => $periode,
            'aktif' => $aktif,
            'orang' => ($saring['status'] === 'nonaktif' ? $semua->where('is_active', false) : $aktif)
                ->when(in_array($saring['status'], ['sebagian', 'lunas']), fn ($c) => $c->where('keadaan', $saring['status']))
                ->when($saring['status'] === 'belum', fn ($c) => $c->where('sisa', '>', 0))
                ->when($saring['kelompok'], fn ($c, $k) => $c->where('division', $k))
                ->when($saring['cari'], fn ($c, $j) => $c->filter(fn ($v) => mb_stripos("{$v->name} {$v->phone}", $j) !== false)),
            'kelompok' => $semua->pluck('division')->filter()->unique()->sort()->values(),
        ]);
    }

    /** Halaman 3: bulan yang ditagih, rekening, dan riwayat perubahan. */
    public function atur()
    {
        self::ensureTablesExist();
        ActivityLog::ensureTableExists();

        return view('admin.kas.atur', [
            'periode' => $this->periodeAktif()->loadSum('payments', 'amount_paid'),
            'rekening' => CashSetting::rekening(),
            'riwayat' => ActivityLog::where('action', 'like', '%KAS%')->orWhere('action', 'like', '%CASHFLOW%')->latest()->latest('id')->take(30)->get(),
        ]);
    }

    /** Isian saringan dari alamat halaman. Yang bukan teks dianggap kosong. */
    private function saringan(Request $request, array $nama): array
    {
        return array_map(fn ($isi) => is_string($isi) ? trim($isi) : '', array_merge(array_fill_keys($nama, ''), $request->only($nama)));
    }

    /** Bulan yang ditagih, dari yang paling lama. Kalau belum ada sama sekali, mulai dari Oktober 2026. */
    private function periodeAktif(): Collection
    {
        if (! CashPeriod::exists()) {
            foreach ([['Oktober', 4, '2026-10-31'], ['November', 5, '2026-11-30']] as [$bulan, $minggu, $batas]) {
                CashPeriod::create(['name' => "Kas {$bulan} 2026", 'weeks_count' => $minggu, 'amount' => $minggu * CashPeriod::PER_MINGGU, 'due_date' => $batas, 'is_active' => true]);
            }
        }

        return CashPeriod::where('is_active', true)->orderBy('id')->get();
    }

    /** Semua uang masuk dan keluar dari yang paling lama, lengkap dengan saldo sesudahnya. */
    private function buku(): Collection
    {
        $kas = CashPayment::with(['volunteer', 'period'])->get()->map(fn ($p) => (object) [
            'masuk' => true, 'jenis' => 'kas', 'kategori' => 'Uang kas', 'tanggal' => $p->paid_at->format('Y-m-d'),
            'judul' => ($p->period->name ?? 'Kas') . ', ' . ($p->volunteer->name ?? 'tanpa nama'), 'orang' => $p->volunteer->name ?? '',
            'jumlah' => $p->amount_paid, 'metode' => $p->payment_method, 'catatan' => $p->notes, 'bukti' => $p->proof_url,
            'oleh' => $p->recorded_by, 'hapus' => route('admin.kas.payment.delete', $p->id), 'dibuat' => $p->created_at, 'id' => $p->id,
        ]);
        $masuk = CashInflow::all()->map(fn ($m) => (object) [
            'masuk' => true, 'jenis' => $m->category, 'kategori' => $m->kategori, 'tanggal' => $m->received_date->format('Y-m-d'),
            'judul' => $m->title, 'orang' => trim("{$m->payer_name} {$m->phone}"),
            'jumlah' => $m->amount, 'metode' => $m->payment_method, 'catatan' => $m->notes, 'bukti' => $m->proof_url,
            'oleh' => $m->recorded_by, 'hapus' => route('admin.kas.inflow.delete', $m->id), 'dibuat' => $m->created_at, 'id' => $m->id,
        ]);
        $keluar = CashExpense::all()->map(fn ($k) => (object) [
            'masuk' => false, 'jenis' => "keluar:{$k->category}", 'kategori' => $k->category ?: 'Lainnya', 'tanggal' => $k->expense_date->format('Y-m-d'),
            'judul' => $k->title, 'orang' => '',
            'jumlah' => $k->amount, 'metode' => 'cash', 'catatan' => $k->notes, 'bukti' => $k->receipt_url,
            'oleh' => $k->recorded_by, 'hapus' => route('admin.kas.expense.delete', $k->id), 'dibuat' => $k->created_at, 'id' => $k->id,
        ]);

        $saldo = 0;

        return $kas->concat($masuk)->concat($keluar)
            ->sortBy([['tanggal', 'asc'], ['dibuat', 'asc'], ['id', 'asc']])->values()
            ->each(function ($b) use (&$saldo) {
                $b->saldo = $saldo += $b->masuk ? $b->jumlah : -$b->jumlah;
            });
    }

    /** Aturan jumlah uang: boleh ditulis 20000, 20.000, atau Rp 20.000. */
    private function periksa(Request $request, array $aturan): array
    {
        $request->merge(['amount' => Uang::angka($request->input('amount'))]);

        return $request->validate($aturan + ['amount' => 'required|integer|min:1|max:4000000000'], [
            'amount.required' => 'Jumlah uangnya belum diisi.',
            'amount.min' => 'Jumlah uangnya belum diisi.',
            'before_or_equal' => 'Tanggalnya belum lewat. Pilih hari ini atau sebelumnya.',
            'image' => 'Buktinya harus berupa foto JPG, PNG, atau WEBP.',
            'mimes' => 'Buktinya harus berupa foto JPG, PNG, atau WEBP.',
            'uploaded' => 'Fotonya terlalu besar untuk server. Paling besar ' . Unggah::batasMb() . ' MB.',
            'proof_image.max' => 'Fotonya terlalu besar. Paling besar ' . Unggah::batasMb() . ' MB.',
            'receipt_image.max' => 'Fotonya terlalu besar. Paling besar ' . Unggah::batasMb() . ' MB.',
            'amount.max' => 'Jumlah uangnya terlalu besar. Cek lagi nolnya.',
        ]);
    }

    private function aturanFoto(): string
    {
        return 'nullable|image|mimes:jpeg,png,jpg,webp|max:' . Unggah::batasMb() * 1024;
    }

    private function simpanFoto(Request $request, string $isian, string $folder): ?string
    {
        if (! $request->hasFile($isian)) return null;
        $nama = bin2hex(random_bytes(12)) . '.' . $request->file($isian)->extension();
        $request->file($isian)->move(public_path("uploads/{$folder}"), $nama);

        return "uploads/{$folder}/{$nama}";
    }

    private function hapusFoto(?string $alamat): void
    {
        if ($alamat && str_starts_with($alamat, 'uploads/') && is_file(public_path($alamat))) {
            @unlink(public_path($alamat));
        }
    }

    /** Uang masuk selain uang kas: dana usaha, janji iman, donatur, lainnya. */
    public function storeInflow(Request $request)
    {
        $isi = $this->periksa($request, [
            'title' => 'required|string|max:255',
            'category' => 'required|in:' . implode(',', array_keys(CashInflow::KATEGORI)),
            'received_date' => 'required|date|before_or_equal:today',
            'payer_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'payment_method' => 'required|in:' . self::METODE,
            'notes' => 'nullable|string|max:2000',
            'proof_image' => $this->aturanFoto(),
        ]);
        $isi['proof_image'] = $this->simpanFoto($request, 'proof_image', 'cash_inflows');
        $m = CashInflow::create($isi + ['recorded_by' => $request->user()->name]);
        ActivityLog::catat('CATAT PEMASUKAN CASHFLOW', "mencatat uang masuk " . Uang::rp($m->amount) . " ({$m->kategori}): {$m->title}");

        return back()->with('success', 'Uang masuk ' . Uang::rp($m->amount) . ' sudah dicatat.');
    }

    public function deleteInflow($id)
    {
        $m = CashInflow::findOrFail($id);
        $m->delete();
        $this->hapusFoto($m->proof_image);
        ActivityLog::catat('HAPUS PEMASUKAN CASHFLOW', 'menghapus uang masuk ' . Uang::rp($m->amount) . " tanggal {$m->received_date->format('d/m/Y')}: {$m->title}");

        return back()->with('success', 'Catatan uang masuk sudah dihapus.');
    }

    public function storeExpense(Request $request)
    {
        $isi = $this->periksa($request, [
            'title' => 'required|string|max:255',
            'expense_date' => 'required|date|before_or_equal:today',
            'category' => 'required|string|max:100',
            'notes' => 'nullable|string|max:2000',
            'receipt_image' => $this->aturanFoto(),
        ]);
        $isi['receipt_image'] = $this->simpanFoto($request, 'receipt_image', 'cash_receipts');
        $k = CashExpense::create($isi + ['recorded_by' => $request->user()->name]);
        ActivityLog::catat('CATAT PENGELUARAN CASHFLOW', 'mencatat uang keluar ' . Uang::rp($k->amount) . " ({$k->category}): {$k->title}");

        return back()->with('success', 'Uang keluar ' . Uang::rp($k->amount) . ' sudah dicatat.');
    }

    public function deleteExpense($id)
    {
        $k = CashExpense::findOrFail($id);
        $k->delete();
        $this->hapusFoto($k->receipt_image);
        ActivityLog::catat('HAPUS PENGELUARAN CASHFLOW', 'menghapus uang keluar ' . Uang::rp($k->amount) . " tanggal {$k->expense_date->format('d/m/Y')}: {$k->title}");

        return back()->with('success', 'Catatan uang keluar sudah dihapus.');
    }

    /** Uang kas satu anak. Tanpa pilihan bulan, uangnya melunasi bulan yang paling lama dulu. */
    public function storePayment(Request $request)
    {
        $isi = $this->periksa($request, [
            'cash_volunteer_id' => 'required|exists:cash_volunteers,id',
            'period_id' => 'nullable|exists:cash_periods,id',
            'paid_at' => 'required|date|before_or_equal:today',
            'payment_method' => 'required|in:' . self::METODE,
            'notes' => 'nullable|string|max:500',
            'proof_image' => $this->aturanFoto(),
        ]);

        [$anak, $sisa, $bulan] = DB::transaction(function () use ($request, $isi) {
            // Dikunci supaya dua catatan yang masuk bersamaan tidak saling menimpa
            $anak = CashVolunteer::with('payments')->lockForUpdate()->findOrFail($isi['cash_volunteer_id']);
            $periode = $this->periodeAktif()->when($isi['period_id'] ?? null, fn ($c, $id) => $c->where('id', (int) $id));
            $sisa = $anak->getTotalTunggakan($periode);
            if ($isi['amount'] > $sisa) return [$anak, $sisa, null];

            $foto = $this->simpanFoto($request, 'proof_image', 'cash_proofs');
            $uang = (int) $isi['amount'];
            $bulan = [];
            foreach ($anak->getUnpaidPeriods($periode) as $p) {
                if ($uang === 0) break;
                $detail = $anak->getPeriodDetail($p);
                $bayar = min($uang, $detail->remaining);
                $uang -= $bayar;
                $bulan[] = $p->name;
                $lama = $detail->payment;
                $catatan = date('d/m/Y', strtotime($isi['paid_at'])) . ' ' . Uang::rp($bayar) . (($isi['notes'] ?? null) ? " ({$isi['notes']})" : '');
                CashPayment::updateOrCreate(['cash_volunteer_id' => $anak->id, 'cash_period_id' => $p->id], [
                    'amount_paid' => $detail->amount_paid + $bayar,
                    'paid_at' => $isi['paid_at'],
                    'payment_method' => $isi['payment_method'],
                    'proof_image' => $foto ?? $lama?->proof_image,
                    'notes' => $lama?->notes ? "{$lama->notes}; {$catatan}" : $catatan,
                    'recorded_by' => $request->user()->name,
                ]);
            }

            return [$anak, $sisa, implode(', ', $bulan)];
        });

        if ($bulan === null) {
            return back()->withInput()->with('error', $sisa === 0
                ? "Uang kas {$anak->name} sudah lunas. Buka bulan baru dulu kalau mau mencatat untuk bulan berikutnya."
                : "Belum dicatat: sisa uang kas {$anak->name} hanya " . Uang::rp($sisa) . '. Buka bulan baru dulu kalau uangnya untuk bulan berikutnya.');
        }
        ActivityLog::catat('CATAT PEMBAYARAN KAS', 'mencatat uang kas ' . Uang::rp($isi['amount']) . " dari {$anak->name} ({$bulan})");

        return back()->with('success', 'Uang kas ' . Uang::rp($isi['amount']) . " dari {$anak->name} sudah dicatat ({$bulan}).");
    }

    public function deletePayment($id)
    {
        $p = CashPayment::with(['volunteer', 'period'])->findOrFail($id);
        $p->delete();
        if (! CashPayment::where('proof_image', $p->proof_image)->exists()) $this->hapusFoto($p->proof_image); // satu foto bisa untuk beberapa bulan
        ActivityLog::catat('HAPUS PEMBAYARAN KAS', 'menghapus uang kas ' . Uang::rp($p->amount_paid) . ' dari ' . ($p->volunteer->name ?? '-') . ' (' . ($p->period->name ?? '-') . ')');

        return back()->with('success', 'Catatan uang kas sudah dihapus.');
    }

    /** Catat di riwayat, lalu buka chat WhatsApp yang pesannya sudah terisi. */
    public function sendWaReminder($id)
    {
        $anak = CashVolunteer::with('payments')->findOrFail($id);
        $belum = $anak->getUnpaidPeriods($this->periodeAktif());
        if ($belum->isEmpty()) return redirect()->route('admin.kas.anak')->with('success', "Uang kas {$anak->name} sudah lunas.");
        if (! $anak->punya_nomor) return redirect()->route('admin.kas.anak')->with('error', "Nomor WhatsApp {$anak->name} belum ada. Isi dulu lewat Ubah.");

        ActivityLog::catat('KIRIM WA KAS', "mengingatkan uang kas {$anak->name} lewat WhatsApp (sisa " . Uang::rp($anak->getTotalTunggakan($belum)) . ')');

        return redirect()->away($anak->generateWaLink($belum, CashSetting::rekening()));
    }

    private function isiAnak(Request $request): array
    {
        $isi = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'division' => 'required|string|max:100',
            'is_active' => 'sometimes|boolean',
            'notes' => 'nullable|string|max:2000',
        ]);

        return ['phone' => (string) ($isi['phone'] ?? '')] + $isi;
    }

    public function storeVolunteer(Request $request)
    {
        $anak = CashVolunteer::create($this->isiAnak($request) + ['monthly_due' => 4 * CashPeriod::PER_MINGGU, 'is_active' => true]);
        ActivityLog::catat('TAMBAH ANAK KAS', "menambahkan {$anak->name} ke daftar uang kas");

        return back()->with('success', "{$anak->name} sudah masuk daftar uang kas.");
    }

    public function updateVolunteer(Request $request, $id)
    {
        $anak = CashVolunteer::findOrFail($id);
        $anak->update($this->isiAnak($request));
        if ($anak->wasChanged('is_active')) ActivityLog::catat('UBAH ANAK KAS', ($anak->is_active ? 'mengaktifkan lagi' : 'menonaktifkan') . " {$anak->name} di daftar uang kas");

        return back()->with('success', "Data {$anak->name} sudah diubah.");
    }

    /** Yang pernah bayar tidak bisa dihapus, karena saldo kas ikut berkurang. */
    public function deleteVolunteer($id)
    {
        $anak = CashVolunteer::findOrFail($id);
        if ($anak->payments()->where('amount_paid', '>', 0)->exists()) {
            return back()->with('error', "{$anak->name} pernah bayar uang kas. Kalau dihapus, saldonya ikut berkurang. Pilih Ubah, lalu jadikan tidak aktif.");
        }
        $anak->delete();
        ActivityLog::catat('HAPUS ANAK KAS', "menghapus {$anak->name} dari daftar uang kas");

        return back()->with('success', "{$anak->name} sudah dihapus dari daftar uang kas.");
    }

    /** Masukkan semua nama di data jemaat yang belum ada di daftar uang kas. */
    public function syncFromMembers()
    {
        $baru = 0;
        foreach (Member::all()->whereNull('inactive_at') as $m) {
            $nomor = $m->phone_number === '-' ? '' : (string) $m->phone_number;
            $kelompok = $m->fire_cell ?: ($m->school ?: 'Remaja DOT');
            // Nama yang sama hanya disambungkan kalau belum milik jemaat lain
            $anak = CashVolunteer::firstWhere('member_id', $m->id) ?? CashVolunteer::whereNull('member_id')->firstWhere('name', $m->name);
            if (! $anak) {
                CashVolunteer::create(['member_id' => $m->id, 'name' => $m->name, 'phone' => mb_substr($nomor, 0, 30), 'division' => mb_substr($kelompok, 0, 100), 'monthly_due' => 4 * CashPeriod::PER_MINGGU, 'is_active' => true]);
                $baru++;
                continue;
            }
            $anak->member_id = $m->id;
            if (! $anak->punya_nomor) $anak->phone = mb_substr($nomor, 0, 30);
            if (! $anak->division) $anak->division = mb_substr($kelompok, 0, 100);
            $anak->save();
        }
        ActivityLog::catat('SINKRONISASI KAS ANAK', "mengambil {$baru} nama dari data jemaat ke daftar uang kas");

        return back()->with('success', $baru ? "{$baru} nama dari data jemaat sudah masuk." : 'Semua nama di data jemaat sudah ada di daftar ini.');
    }

    public function storePeriod(Request $request)
    {
        $isi = $request->validate([
            'name' => 'required|string|max:100|unique:cash_periods,name',
            'weeks_count' => 'required|integer|in:4,5',
            'due_date' => 'nullable|date',
        ], ['name.unique' => 'Bulan itu sudah dibuka.']);
        $p = CashPeriod::create($isi + ['amount' => $isi['weeks_count'] * CashPeriod::PER_MINGGU, 'is_active' => true]);
        ActivityLog::catat('BUAT PERIODE KAS', "membuka {$p->name} ({$p->weeks_count} minggu, " . Uang::rp($p->amount) . ')');

        return back()->with('success', "{$p->name} sudah dibuka. Setiap anak ditagih " . Uang::rp($p->amount) . '.');
    }

    /** Untuk bulan yang salah dibuat. Kalau sudah ada yang bayar, tidak bisa dihapus. */
    public function deletePeriod($id)
    {
        $p = CashPeriod::findOrFail($id);
        if ($p->payments()->where('amount_paid', '>', 0)->exists()) return back()->with('error', "Sudah ada yang bayar {$p->name}, jadi tidak bisa dihapus.");
        $p->delete();
        ActivityLog::catat('HAPUS PERIODE KAS', "menghapus {$p->name}");

        return back()->with('success', "{$p->name} sudah dihapus.");
    }

    public function updateSettings(Request $request)
    {
        $baru = $request->validate(['bank_info' => 'required|string|max:255'])['bank_info'];
        $lama = CashSetting::rekening();
        CashSetting::set('bank_info', $baru);
        if ($baru !== $lama) ActivityLog::catat('UBAH REKENING KAS', "mengganti rekening kas dari \"{$lama}\" menjadi \"{$baru}\"");

        return back()->with('success', 'Rekening kas sudah disimpan.');
    }

    /** Rekap uang kas per anak untuk Excel. */
    public function exportCsv()
    {
        self::ensureTablesExist();
        $periode = $this->periodeAktif();
        $anak = CashVolunteer::with('payments')->where('is_active', true)->orderBy('name')->get();

        return Csv::unduh('Rekap_Kas_Anak_DOT_' . date('Y_m_d') . '.csv', [
            ['No', 'Nama', 'Kelompok', 'WhatsApp', 'Status', 'Belum dibayar (Rp)', ...$periode->map(fn ($p) => "{$p->name} (dari " . Uang::rp($p->amount) . ')')],
            ...$anak->map(function ($v, $i) use ($periode) {
                $sisa = $v->getTotalTunggakan($periode);
                $status = $sisa === 0 ? 'Lunas' : ($v->payments->where('amount_paid', '>', 0)->isNotEmpty() ? 'Sebagian' : 'Belum bayar');

                return [$i + 1, $v->name, $v->division, $v->punya_nomor ? $v->phone : '', $status, $sisa, ...$periode->map(fn ($p) => $v->getPeriodDetail($p)->amount_paid)];
            }),
        ]);
    }

    /** Seluruh buku kas untuk Excel. */
    public function exportCashflowCsv()
    {
        self::ensureTablesExist();
        $buku = $this->buku();
        $masuk = $buku->where('masuk', true)->sum('jumlah');
        $keluar = $buku->where('masuk', false)->sum('jumlah');

        return Csv::unduh('Buku_Kas_DOT_Teens_' . date('Y_m_d_His') . '.csv', [
            ['BUKU KAS DOT TEENS'],
            ['Diunduh', now()->format('d/m/Y H:i')],
            [],
            ['No', 'Tanggal', 'Masuk atau keluar', 'Kategori', 'Keterangan', 'Dari', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo (Rp)', 'Cara bayar', 'Dicatat oleh', 'Catatan'],
            ...$buku->map(fn ($b, $i) => [
                $i + 1, $b->tanggal, $b->masuk ? 'Masuk' : 'Keluar', $b->kategori, $b->judul, $b->orang,
                $b->masuk ? $b->jumlah : '', $b->masuk ? '' : $b->jumlah, $b->saldo, strtoupper($b->metode), $b->oleh, $b->catatan,
            ]),
            [],
            ['', '', '', '', 'TOTAL', '', $masuk, $keluar, $masuk - $keluar],
        ]);
    }
}
