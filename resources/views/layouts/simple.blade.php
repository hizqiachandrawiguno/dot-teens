{{--
    Layout sederhana untuk halaman informasi (Kebijakan Privasi, Untuk Orang Tua).
    Variabel: $seoTitle, $seoDescription, $seoPath, $navActive; isi lewat @section('content')
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $seoTitle }}</title>
    @include('partials.seo', ['title' => $seoTitle, 'description' => $seoDescription, 'path' => $seoPath])
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>
    <style>
        body {
            background: radial-gradient(circle at 50% 0%, #13284A 0%, #0A1628 55%, #060D18 100%) fixed;
            color: #E2E8F0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            line-height: 1.75;
        }
        h1, h2, h3, h4 { font-family: 'Outfit', sans-serif; color: #FFFFFF; }
        .page-wrap { padding-top: 130px; padding-bottom: 60px; max-width: 820px; }
        .page-eyebrow { color: #38BDF8; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; font-size: .8rem; }
        .page-lead { color: #CBD5E1; font-size: 1.08rem; }
        .info-card {
            background: rgba(18, 35, 63, 0.75);
            border: 1px solid rgba(56, 189, 248, 0.18);
            border-radius: 20px;
            padding: 24px 26px;
            margin-bottom: 20px;
        }
        .info-card h2 { font-size: 1.3rem; margin-bottom: 12px; display: flex; align-items: center; gap: 10px; }
        .info-card h2 i { color: #38BDF8; font-size: 1.05rem; }
        .info-card ul { padding-left: 1.2rem; margin-bottom: 0; }
        .info-card li + li { margin-top: 6px; }
        .info-card p:last-child { margin-bottom: 0; }
        a { color: #38BDF8; }
        .muted { color: #94A3B8; }
        .btn-wa {
            background: #22C55E; color: #062A14 !important; font-weight: 700; border-radius: 9999px;
            padding: 12px 24px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
        }
        .draft-box { border: 2px dashed #F59E0B; background: rgba(245, 158, 11, 0.08); }
        .draft-badge { background: #F59E0B; color: #1F1300; font-weight: 800; border-radius: 6px; padding: 2px 8px; font-size: .75rem; }
        footer { border-top: 1px solid rgba(255,255,255,0.06); }
        footer a { color: #94A3B8; text-decoration: none; }
    </style>
</head>
<body>
    @include('partials.navbar', ['active' => $navActive ?? ''])

    <main id="konten" class="container page-wrap px-3 px-md-4">
        @yield('content')
    </main>

    <footer class="text-center py-4 small">
        <a href="/">DRP Outstanding Teens · GBI ERC Sawangan</a>
        <span class="muted mx-2">·</span><a href="/orang-tua">Untuk Orang Tua</a>
        <span class="muted mx-2">·</span><a href="/privasi">Kebijakan Privasi</a>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>
