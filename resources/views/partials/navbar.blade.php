{{--
    Navbar bersama untuk semua halaman publik.
    Parameter:
      $active  : 'home' | 'about' | 'events' | 'cells' | 'gallery' | 'faq' | 'parents'
      $onHome  : true di beranda (link jadi anchor #section agar scroll halus)
      $ctaHref : opsional, tujuan tombol 'Gabung Sekarang'
--}}
@php
    $onHome = $onHome ?? false;
    $active = $active ?? '';
    $navItems = [
        ['key' => 'home',    'label' => 'Beranda',   'home' => '#home',    'page' => '/'],
        ['key' => 'about',   'label' => 'Tentang',   'home' => '#about',   'page' => '/about'],
        ['key' => 'events',  'label' => 'Acara',     'home' => '#events',  'page' => '/#events'],
        ['key' => 'cells',   'label' => 'Fire Cell', 'home' => '#cells',   'page' => '/cells'],
        ['key' => 'gallery', 'label' => 'Galeri',    'home' => '#gallery', 'page' => '/gallery'],
        ['key' => 'faq',     'label' => 'FAQ',       'home' => '#faq',     'page' => '/#faq'],
        ['key' => 'parents', 'label' => 'Orang Tua', 'home' => '/orang-tua', 'page' => '/orang-tua'],
    ];
@endphp
<style>
    #navbarMain.dot-nav {
        background: rgba(10, 22, 40, 0.92);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(56, 189, 248, 0.18);
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.4);
        z-index: 1050;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    #navbarMain.dot-nav .dot-nav-logo { height: 52px; object-fit: contain; }
    #navbarMain.dot-nav .nav-link {
        color: #E2E8F0 !important;
        font-weight: 600;
        font-size: 0.94rem;
        padding: 8px 14px !important;
        border-radius: 9999px;
        border: 1px solid transparent;
        opacity: 0.9;
        transition: all 0.2s ease;
    }
    #navbarMain.dot-nav .nav-link:hover { opacity: 1; color: #38BDF8 !important; background: rgba(56, 189, 248, 0.10); }
    #navbarMain.dot-nav .nav-link.active {
        opacity: 1;
        color: #FFFFFF !important;
        background: linear-gradient(135deg, rgba(2, 132, 199, 0.4), rgba(37, 99, 235, 0.5));
        border-color: rgba(56, 189, 248, 0.3);
        font-weight: 700;
    }
    #navbarMain.dot-nav .dot-nav-cta {
        background: linear-gradient(135deg, #0284C7 0%, #2563EB 100%);
        color: #FFFFFF !important;
        font-weight: 700;
        border: none;
        border-radius: 9999px;
        padding: 10px 22px;
        box-shadow: 0 8px 25px rgba(2, 132, 199, 0.35);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    #navbarMain.dot-nav .navbar-toggler { width: 44px; height: 44px; }
    /* Matikan garis bawah dari gaya navbar lama di beberapa halaman */
    #navbarMain.dot-nav .nav-link::after { display: none !important; }
    @media (max-width: 991.98px) {
        #navbarMain.dot-nav .navbar-collapse { padding: 12px 0 8px; }
        #navbarMain.dot-nav .nav-link { padding: 12px 16px !important; }
        #navbarMain.dot-nav .dot-nav-logo { height: 46px; }
    }
</style>
<nav id="navbarMain" class="navbar navbar-expand-lg navbar-dark dot-nav fixed-top py-2" aria-label="Menu utama">
    <div class="container px-3 px-md-4">
        <a class="navbar-brand d-flex align-items-center" href="{{ $onHome ? '#home' : '/' }}">
            <img src="{{ asset('images/logo.png') }}" alt="DOT Teens - Beranda" class="dot-nav-logo" width="52" height="52">
        </a>

        <button class="navbar-toggler border-0 shadow-none px-2 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Buka menu">
            <i class="fa-solid fa-bars fs-2 text-white" aria-hidden="true"></i>
        </button>

        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav gap-1 align-items-lg-center">
                @foreach ($navItems as $item)
                    <li class="nav-item">
                        <a class="nav-link {{ $active === $item['key'] ? 'active' : '' }}"
                           href="{{ $onHome ? $item['home'] : $item['page'] }}"
                           @if ($active === $item['key']) aria-current="page" @endif>{{ $item['label'] }}</a>
                    </li>
                @endforeach

                @auth
                    <li class="nav-item mt-2 mt-lg-0 ms-lg-2">
                        <a class="dot-nav-cta" href="/admin/dashboard">
                            <i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item mt-2 mt-lg-0">
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3" title="Keluar" aria-label="Keluar">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            </button>
                        </form>
                    </li>
                @else
                    <li class="nav-item mt-3 mt-lg-0 ms-lg-2">
                        <a class="dot-nav-cta" href="{{ $ctaHref ?? ($onHome ? '#join' : '/#join') }}">Gabung Sekarang</a>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
