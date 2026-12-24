<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pastoral Dashboard - DOT Teens</title>
    
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background-color: #0A1628;
            color: #E2E8F0;
            font-family: 'Poppins', sans-serif;
            background-image: radial-gradient(circle at 10% 10%, rgba(56, 189, 248, 0.07), transparent 40%),
                              radial-gradient(circle at 90% 80%, rgba(37, 99, 235, 0.06), transparent 40%);
            min-height: 100vh;
        }
        .navbar-custom {
            background: #0D1C33;
            border-bottom: 1px solid rgba(56, 189, 248, 0.18);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
        }
        .text-gradient { 
            background: linear-gradient(90deg, #38BDF8, #60A5FA); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
        }
        .glass-card { 
            background: #112340; 
            border: 1px solid rgba(56, 189, 248, 0.18); 
            border-radius: 20px; 
            padding: 25px; 
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }
        .text-white {
            color: #FFFFFF !important;
        }
        .text-secondary, .text-muted {
            color: #94A3B8 !important;
        }
        .btn-gradient { 
            background: linear-gradient(135deg, #0284C7, #2563EB); 
            border: none; color: white; font-weight: 600; 
        }
        .btn-gradient:hover { background: linear-gradient(135deg, #38BDF8, #1D4ED8); color: white; }
        .table { 
            color: #E2E8F0; 
            --bs-table-bg: transparent;
            --bs-table-color: #E2E8F0;
            --bs-table-hover-bg: rgba(56, 189, 248, 0.08);
            --bs-table-hover-color: #FFFFFF;
        }
        .table th { color: #38BDF8; border-bottom: 1px solid rgba(56, 189, 248, 0.18); background: #0D1C33; }
        .table td { border-bottom: 1px solid rgba(56, 189, 248, 0.1); background: transparent; vertical-align: middle; color: #CBD5E1; }
        .form-control, .form-control:focus {
            background: #0B182B;
            border: 1px solid rgba(56, 189, 248, 0.22);
            color: #FFFFFF;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom py-3">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="/"><i class="fa-solid fa-arrow-left me-2 text-secondary"></i>Kembali ke Web</a>
            <div class="d-flex align-items-center gap-3">
                <span class="text-secondary">Halo, <strong class="text-white">{{ $user->name }}</strong> (Pastoral)</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <h2 class="fw-bold mb-4">Pastoral <span class="text-gradient">Dashboard</span></h2>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="glass-card text-center h-100" style="border-left: 4px solid #60A5FA;">
                    <h6 class="text-secondary text-uppercase tracking-wider">Total Jemaat Terdaftar</h6>
                    <h1 class="text-white fw-bold display-4 mb-0">{{ $members->count() }}</h1>
                    <small class="text-secondary">Terdaftar di database</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-card text-center h-100" style="border-left: 4px solid #EF4444;">
                    <h6 class="text-secondary text-uppercase tracking-wider">Perlu Dikunjungi (> 3 Minggu)</h6>
                    <h1 class="text-danger fw-bold display-4 mb-0">{{ $needsVisitation->count() }}</h1>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 mt-1" data-bs-toggle="modal" data-bs-target="#modalVisitation">
                        <i class="fa-solid fa-list-check me-1"></i>Lihat Jemaat Absen
                    </button>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-card text-center h-100" style="border-left: 4px solid #F59E0B;">
                    <h6 class="text-secondary text-uppercase tracking-wider">Ulang Tahun Pekan Ini 🎂</h6>
                    <h1 class="text-warning fw-bold display-4 mb-0">{{ $upcomingBirthdays->count() }}</h1>
                    <small class="text-secondary">Dalam 7 hari ke depan</small>
                </div>
            </div>
        </div>

        <!-- WIDGET ULANG TAHUN PEKAN INI -->
        <div class="glass-card mb-4" style="border-left: 4px solid #F59E0B; background: linear-gradient(135deg, rgba(245, 158, 11, 0.06), rgba(17, 35, 64, 0.95));">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-white mb-0">
                    <i class="fa-solid fa-cake-candles text-warning me-2"></i>Ulang Tahun Pekan Ini (Pastoral Birthday Care)
                </h5>
                <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold">{{ $upcomingBirthdays->count() }} Jemaat</span>
            </div>
            @if($upcomingBirthdays->isNotEmpty())
                <div class="row g-3">
                    @foreach($upcomingBirthdays as $bdayMember)
                        @php
                            $bday = \Carbon\Carbon::parse($bdayMember->birth_date);
                            $age = \Carbon\Carbon::parse($bdayMember->birth_date)->age + 1;
                            $cleanPhone = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $bdayMember->phone_number ?? ''));
                            $waMessage = "Halo " . $bdayMember->name . "! 🎉 Selamat ulang tahun yang ke-" . $age . " ya! Kami dari keluarga besar DOT Teens GBI ERC Sawangan mengucap syukur buat pertambahan usiamu. Kiranya Tuhan Yesus memberkati selalu, diberi hikmat, sukacita, dan menjadi terang di mana pun kamu berada. Have a blessed birthday! 🔥🎂";
                        @endphp
                        <div class="col-md-6 col-lg-4">
                            <div class="p-3 rounded-3" style="background: rgba(0,0,0,0.25); border: 1px solid rgba(245, 158, 11, 0.25);">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="fw-bold text-white mb-1">{{ $bdayMember->name }}</h6>
                                        <p class="small text-secondary mb-1">
                                            <i class="fa-regular fa-calendar text-warning me-1"></i>{{ $bday->translatedFormat('d F') }} (Menuju {{ $age }} Thn)
                                        </p>
                                        @if($bdayMember->fire_cell)
                                            <span class="badge bg-secondary small mb-2">{{ $bdayMember->fire_cell }}</span>
                                        @endif
                                    </div>
                                    @if($cleanPhone)
                                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode($waMessage) }}" target="_blank" class="btn btn-sm btn-success rounded-pill px-3" title="Kirim Ucapan WA">
                                            <i class="fa-brands fa-whatsapp me-1"></i>Ucapan
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-secondary small mb-0">
                    <i class="fa-solid fa-circle-info me-1 text-info"></i>Tidak ada jemaat yang berulang tahun dalam 7 hari ke depan. Tetap pantau secara berkala!
                </p>
            @endif
        </div>

        <!-- MODAL JEMAAT PERLU DIKUNJUNGI (VISITATION) -->
        <div class="modal fade text-start" id="modalVisitation" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content rounded-4 shadow-lg" style="background: #112340; border: 1px solid rgba(239, 68, 68, 0.35);">
                    <div class="modal-header border-bottom pb-3 pt-4 px-4" style="border-color: rgba(239, 68, 68, 0.2) !important;">
                        <div>
                            <span class="badge bg-danger rounded-pill px-3 py-1 mb-1">Shepherding Alert</span>
                            <h5 class="modal-title fw-bold text-white">
                                <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Daftar Jemaat Perlu Dikunjungi (> 3 Minggu Absen)
                            </h5>
                        </div>
                        <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        @if($needsVisitation->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nama</th>
                                            <th>Cell</th>
                                            <th>Kehadiran Terakhir</th>
                                            <th>Kontak WhatsApp</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($needsVisitation as $nv)
                                            @php
                                                $cleanNvPhone = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $nv->phone_number ?? ''));
                                                $lastAtt = $nv->attendances->first();
                                                $visitationMsg = "Halo " . $nv->name . "! Kami dari Tim Pastoral DOT Teens rindu dan kangen banget sama kamu. Gimana kabarnya? Semoga semuanya baik-baik saja ya. Minggu ini ada ibadah seru di DOT, kami tunggu kehadiranmu ya! 🤗❤️";
                                            @endphp
                                            <tr>
                                                <td class="fw-bold text-white">{{ $nv->name }}</td>
                                                <td><span class="badge bg-secondary">{{ $nv->fire_cell ?: 'Belum Ada' }}</span></td>
                                                <td class="text-danger small">
                                                    {{ $lastAtt ? date('d M Y', strtotime($lastAtt->attendance_date)) : 'Belum Pernah Absen' }}
                                                </td>
                                                <td>
                                                    @if($cleanNvPhone)
                                                        <a href="https://wa.me/{{ $cleanNvPhone }}?text={{ urlencode($visitationMsg) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                                            <i class="fa-brands fa-whatsapp me-1"></i>Sapa Jemaat
                                                        </a>
                                                    @else
                                                        <span class="text-secondary small">Tidak ada nomor</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-4">
                                <i class="fa-solid fa-circle-check text-success fs-1 mb-2"></i>
                                <h6 class="text-white fw-bold">Semua Jemaat Aktif!</h6>
                                <p class="text-secondary small mb-0">Tidak ada jemaat yang absen lebih dari 3 minggu berturut-turut saat ini.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @php
            $path = storage_path('app/form_status.txt');
            $formStatus = file_exists($path) ? file_get_contents($path) : '1';
        @endphp
        <div class="glass-card mb-4" style="border-left: 4px solid {{ $formStatus == '1' ? '#10B981' : '#EF4444' }};">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h5 class="text-white mb-1"><i class="fa-solid fa-power-off me-2 text-{{ $formStatus == '1' ? 'success' : 'danger' }}"></i>Status Form Jemaat Baru</h5>
                    <p class="text-secondary small mb-0">Atur kemunculan form pendaftaran di halaman depan. Saat ini form: <span class="badge bg-{{ $formStatus == '1' ? 'success' : 'danger' }}">{{ $formStatus == '1' ? 'OPEN (DIBUKA)' : 'CLOSED (DITUTUP)' }}</span></p>
                </div>
                <form action="/admin/toggle-form" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-{{ $formStatus == '1' ? 'outline-danger' : 'success' }} rounded-pill px-4 shadow">
                        <i class="fa-solid fa-{{ $formStatus == '1' ? 'lock' : 'lock-open' }} me-2"></i>{{ $formStatus == '1' ? 'Matikan Form (Tutup)' : 'Aktifkan Form (Buka)' }}
                    </button>
                </form>
            </div>
        </div>

        <div class="glass-card mb-4" style="border-left: 4px solid #10B981;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h5 class="text-white mb-1"><i class="fa-solid fa-file-csv me-2 text-success"></i>Import Data Spreadsheet</h5>
                    <p class="text-secondary small mb-0">Upload file CSV (Comma Separated Values) untuk memasukkan ratusan jemaat sekaligus.</p>
                </div>
                <form action="/admin/pastoral/import" method="POST" enctype="multipart/form-data" class="d-flex gap-2">
                    @csrf
                    <input type="file" name="csv_file" class="form-control" accept=".csv" required style="max-width: 250px;">
                    <button type="submit" class="btn btn-success rounded-pill px-4">Import</button>
                </form>
            </div>
        </div>

        <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="text-white mb-0"><i class="fa-solid fa-clipboard-user me-2 text-gradient"></i>Absensi Ibadah Mingguan</h5>
            <a href="{{ route('admin.tamu') }}" class="btn btn-outline-info rounded-pill px-4 ms-auto me-2">Tamu baru</a>
            <a href="/admin/pastoral/recap" class="btn btn-outline-info rounded-pill px-4">
                <i class="fa-solid fa-history me-2"></i>Lihat Rekap Absensi
            </a>
        </div>
                <form action="/admin/pastoral" method="GET" class="mb-4">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control bg-dark text-white border-secondary rounded-start-pill px-4" placeholder="Cari nama jemaat..." value="{{ request('search') }}">
                            <button class="btn btn-info rounded-end-pill px-4" type="submit">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </button>
                    </div>
                </form>
                
                <form action="/admin/pastoral/attendance" method="POST">
                    @csrf
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nama Jemaat</th>
                                    <th>No. Handphone</th>
                                    <th>Alamat Lengkap</th> <th>Kehadiran Terakhir</th>
                                    <th>Aksi</th>
                                    <th>Absen Hadir</th>
                                </tr>
                            </thead>
                            <tbody>
    @forelse($members as $m)
    <tr>
        <td>
            <span class="fw-bold text-white">{{ $m->name }}</span>
            @if(isset($m->needs_visitation) && $m->needs_visitation)
                <span class="badge bg-danger ms-2 rounded-pill"><i class="fa-solid fa-triangle-exclamation me-1"></i>Visitation</span>
            @endif
        </td>
        <td class="text-white">{{ $m->phone_number ?? '-' }}</td>
        
        <td>
            <span class="small text-secondary">{{ $m->address ? $m->address : 'Belum ada data' }}</span>
        </td>
        <td>
            @if(isset($m->attendances) && $m->attendances->isNotEmpty())
                {{ date('d M Y', strtotime($m->attendances->last()->attendance_date)) }}
            @else
                <span class="text-secondary fst-italic">Belum ada data</span>
            @endif
        </td>
        
        <td class="text-center">
            <div class="d-inline-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-info rounded-circle" data-bs-toggle="modal" data-bs-target="#detailPastoral{{ $m->id }}" title="Lihat Profil Lengkap">
                    <i class="fa-solid fa-eye"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-info rounded-circle" onclick="copyMemberWa(this)" title="Salin Data ke Format WhatsApp"
                    data-name="{{ e($m->name) }}"
                    data-phone="{{ e($m->phone_number) }}"
                    data-birth="{{ $m->birth_date ? date('d F Y', strtotime($m->birth_date)) . ' (' . \Carbon\Carbon::parse($m->birth_date)->age . ' Tahun)' : '-' }}"
                    data-email="{{ e($m->email ?: '-') }}"
                    data-ig="{{ e($m->instagram ?: '-') }}"
                    data-hobby="{{ e($m->hobby ?: '-') }}"
                    data-address="{{ e($m->address ?: '-') }}"
                    data-school="{{ e($m->school ?: '-') }}"
                    data-cell="{{ e($m->fire_cell ?: 'Belum Terdaftar') }}"
                    data-parent="{{ e($m->parent_name ?: '-') }}"
                    data-parent-phone="{{ e($m->parent_phone ?: '-') }}"
                    data-registered="{{ date('d M Y, H:i', strtotime($m->created_at)) }} WIB">
                    <i class="fa-regular fa-copy"></i>
                </button>
                <form action="/admin/pastoral/member/delete/{{ $m->id }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus jemaat bernama {{ $m->name }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Hapus Jemaat">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </form>
            </div>

            <!-- MODAL DETAIL JEMAAT PASTORAL -->
            <div class="modal fade text-start" id="detailPastoral{{ $m->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content rounded-4 shadow-lg" style="background: #112340; border: 1px solid rgba(56, 189, 248, 0.25);">
                        <div class="modal-header border-bottom pb-3 pt-4 px-4" style="border-color: rgba(56, 189, 248, 0.15) !important;">
                            <div>
                                <span class="badge rounded-pill px-3 py-1 mb-1" style="background: rgba(56, 189, 248, 0.15); color: #38BDF8; border: 1px solid rgba(56, 189, 248, 0.3);">
                                    Profil Lengkap Jemaat
                                </span>
                                <h5 class="modal-title fw-bold mb-0 text-white">
                                    <i class="fa-solid fa-user me-2" style="color: #38BDF8;"></i> {{ $m->name }}
                                </h5>
                            </div>
                            <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-4">
                                <div class="col-12">
                                    <h6 class="text-info fw-bold mb-3 border-bottom border-secondary border-opacity-25 pb-2">
                                        <i class="fa-solid fa-id-card me-2"></i> Data Pribadi
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">Nama Lengkap</small>
                                            <span class="text-white fw-semibold fs-6">{{ $m->name }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">No. WhatsApp</small>
                                            @if($m->phone_number)
                                                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $m->phone_number)) }}" target="_blank" class="text-success fw-bold text-decoration-none">
                                                    <i class="fa-brands fa-whatsapp me-1"></i> {{ $m->phone_number }}
                                                </a>
                                            @else
                                                <span class="text-secondary">-</span>
                                            @endif
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">Tanggal Lahir</small>
                                            <span class="text-white">{{ $m->birth_date ? date('d F Y', strtotime($m->birth_date)) : '-' }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">Email</small>
                                            <span class="text-white">{{ $m->email ?: '-' }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">Instagram</small>
                                            @if($m->instagram)
                                                <a href="https://instagram.com/{{ ltrim($m->instagram, '@') }}" target="_blank" class="text-info text-decoration-none">
                                                    <i class="fa-brands fa-instagram me-1"></i> {{ $m->instagram }}
                                                </a>
                                            @else
                                                <span class="text-secondary">-</span>
                                            @endif
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">Hobi / Minat</small>
                                            <span class="text-white">{{ $m->hobby ?: '-' }}</span>
                                        </div>
                                        <div class="col-12">
                                            <small class="text-secondary d-block">Alamat Lengkap</small>
                                            <span class="text-white">{{ $m->address ?: '-' }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <h6 class="text-warning fw-bold mb-3 border-bottom border-secondary border-opacity-25 pb-2">
                                        <i class="fa-solid fa-circle-info me-2"></i> Data Tambahan & Keluarga
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">Asal Sekolah</small>
                                            <span class="text-white">{{ $m->school ?: '-' }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">Fire Cell Terdaftar</small>
                                            <span class="text-white">{{ $m->fire_cell ?: 'Belum Terdaftar' }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">Nama Orang Tua</small>
                                            <span class="text-white">{{ $m->parent_name ?: '-' }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-secondary d-block">No. Telp Orang Tua</small>
                                            @if($m->parent_phone)
                                                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $m->parent_phone)) }}" target="_blank" class="text-success text-decoration-none">
                                                    <i class="fa-brands fa-whatsapp me-1"></i> {{ $m->parent_phone }}
                                                </a>
                                            @else
                                                <span class="text-secondary">-</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-top border-secondary border-opacity-25 p-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex gap-2 flex-wrap">
                                @if($m->phone_number)
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $m->phone_number)) }}" target="_blank" class="btn btn-success rounded-pill px-4 fw-bold">
                                        <i class="fa-brands fa-whatsapp me-2"></i> Chat WhatsApp
                                    </a>
                                @endif
                                <button type="button" class="btn btn-outline-info rounded-pill px-4 fw-bold" onclick="copyMemberWa(this)"
                                    data-name="{{ e($m->name) }}"
                                    data-phone="{{ e($m->phone_number) }}"
                                    data-birth="{{ $m->birth_date ? date('d F Y', strtotime($m->birth_date)) . ' (' . \Carbon\Carbon::parse($m->birth_date)->age . ' Tahun)' : '-' }}"
                                    data-email="{{ e($m->email ?: '-') }}"
                                    data-ig="{{ e($m->instagram ?: '-') }}"
                                    data-hobby="{{ e($m->hobby ?: '-') }}"
                                    data-address="{{ e($m->address ?: '-') }}"
                                    data-school="{{ e($m->school ?: '-') }}"
                                    data-cell="{{ e($m->fire_cell ?: 'Belum Terdaftar') }}"
                                    data-parent="{{ e($m->parent_name ?: '-') }}"
                                    data-parent-phone="{{ e($m->parent_phone ?: '-') }}"
                                    data-registered="{{ date('d M Y, H:i', strtotime($m->created_at)) }} WIB">
                                    <i class="fa-regular fa-copy me-2"></i> Salin Data (WA)
                                </button>
                            </div>
                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </td>
        <td class="text-center">
            <div class="form-check form-switch d-flex justify-content-center">
                <input class="form-check-input" type="checkbox" name="attendance[]" value="{{ $m->id }}" style="transform: scale(1.5); cursor: pointer;">
            </div>
        </td>
    </tr>
    @empty
    <tr>
        <td colspan="6" class="text-center py-4 text-secondary">Data jemaat masih kosong. Silakan Import file CSV di atas.</td>
    </tr>
    @endforelse
</tbody>
                        </table>
                    </div>
                    
                    @if($members->count() > 0)
                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-gradient rounded-pill px-5 py-2 fs-5"><i class="fa-solid fa-floppy-disk me-2"></i>Simpan Absensi</button>
                    </div>
                    @endif
                </form> </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // FUNGSI COPY DATA JEMAAT KE FORMAT WHATSAPP
        function copyMemberWa(btn) {
            const d = btn.dataset;
            const text = 
`📋 *DATA PENDAFTARAN JEMAAT - DOT TEENS*
━━━━━━━━━━━━━━━━━━━━
👤 *Nama Lengkap:* ${d.name}
📱 *No. WhatsApp:* ${d.phone}
🎂 *Tanggal Lahir:* ${d.birth}
📧 *Email:* ${d.email}
📸 *Instagram:* ${d.ig}
🎨 *Hobi / Minat:* ${d.hobby}
🏠 *Alamat:* ${d.address}

*Data Tambahan & Komunitas:*
🏫 *Asal Sekolah:* ${d.school}
🔥 *Status Cell/Cool:* ${d.cell}
👨‍👩‍👦 *Nama Orang Tua:* ${d.parent}
📞 *No. Telp Orang Tua:* ${d.parentPhone}
⏰ *Waktu Terdaftar:* ${d.registered}
━━━━━━━━━━━━━━━━━━━━
_Tuhan Yesus Memberkati_ 🙏`;

            copyTextToClipboard(text, btn);
        }

        function copyTextToClipboard(text, btn) {
            const originalHtml = btn.innerHTML;
            const originalClass = btn.className;

            function showSuccess() {
                btn.innerHTML = '<i class="fa-solid fa-check me-1 text-success"></i> Berhasil Disalin!';
                btn.classList.add('border-success', 'text-success');
                
                let toast = document.getElementById('copyToast');
                if (!toast) {
                    toast = document.createElement('div');
                    toast.id = 'copyToast';
                    toast.style.position = 'fixed';
                    toast.style.bottom = '30px';
                    toast.style.right = '30px';
                    toast.style.background = '#0F172A';
                    toast.style.color = '#38BDF8';
                    toast.style.border = '1px solid rgba(56, 189, 248, 0.4)';
                    toast.style.padding = '12px 20px';
                    toast.style.borderRadius = '30px';
                    toast.style.boxShadow = '0 10px 25px rgba(0,0,0,0.5)';
                    toast.style.zIndex = '9999';
                    toast.style.fontSize = '14px';
                    toast.style.fontWeight = '600';
                    toast.style.transition = 'all 0.3s ease';
                    document.body.appendChild(toast);
                }
                toast.innerHTML = '<i class="fa-solid fa-circle-check text-success me-2"></i> Data jemaat berhasil disalin! Siap dishare ke WhatsApp Group.';
                toast.style.opacity = '1';
                toast.style.transform = 'translateY(0)';

                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.className = originalClass;
                }, 2500);

                setTimeout(() => {
                    if (toast) {
                        toast.style.opacity = '0';
                        toast.style.transform = 'translateY(10px)';
                    }
                }, 3500);
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(showSuccess).catch(err => {
                    fallbackCopy(text, showSuccess);
                });
            } else {
                fallbackCopy(text, showSuccess);
            }
        }

        function fallbackCopy(text, onSuccess) {
            const textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";
            textArea.style.left = "-999999px";
            textArea.style.top = "-999999px";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                document.execCommand('copy');
                if (onSuccess) onSuccess();
            } catch (err) {
                console.error('Fallback copy error', err);
                prompt("Salin data berikut untuk WhatsApp:", text);
            }
            textArea.remove();
        }
    </script>
</body>
</html>