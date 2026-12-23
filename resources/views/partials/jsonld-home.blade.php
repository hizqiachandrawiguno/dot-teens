{{-- Structured data (schema.org) untuk beranda: organisasi, event mendatang, dan FAQ. --}}
@php
    $base = 'https://dotsawangan.com';
    $place = [
        '@type' => 'Place',
        'name' => 'GBI ERC Sawangan',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Jl. Raya Muchtar, Sawangan Baru',
            'addressLocality' => 'Depok',
            'addressRegion' => 'Jawa Barat',
            'addressCountry' => 'ID',
        ],
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => -6.405873, 'longitude' => 106.741118],
    ];

    $graph = [
        [
            '@type' => 'Church',
            '@id' => $base . '/#org',
            'name' => 'DOT Teens - DRP Outstanding Teens GBI ERC Sawangan',
            'alternateName' => ['DOT Teens', 'DOT Sawangan'],
            'url' => $base . '/',
            'logo' => $base . '/images/logo.png',
            'image' => $base . '/images/og-image.jpg',
            'description' => 'Komunitas anak muda SMP-SMA DRP Outstanding Teens (DOT) GBI ERC Sawangan. Ibadah setiap Minggu pukul 12.00 WIB.',
            'telephone' => '+6285173280626',
            'address' => $place['address'],
            'geo' => $place['geo'],
            'sameAs' => ['https://instagram.com/dot_teens', 'https://tiktok.com/@dot_teens'],
        ],
        [
            '@type' => 'WebSite',
            '@id' => $base . '/#website',
            'url' => $base . '/',
            'name' => 'DOT Teens Sawangan',
            'inLanguage' => 'id-ID',
            'publisher' => ['@id' => $base . '/#org'],
        ],
    ];

    foreach (($events ?? []) as $ev) {
        $img = $ev->image && file_exists(public_path('uploads/events/' . $ev->image))
            ? $base . '/uploads/events/' . $ev->image
            : $base . '/images/og-image.jpg';
        $graph[] = [
            '@type' => 'Event',
            'name' => $ev->title,
            'description' => \Illuminate\Support\Str::limit(strip_tags($ev->description), 300),
            'startDate' => date('Y-m-d', strtotime($ev->event_date)) . 'T' . $ev->time_formatted . ':00+07:00',
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => array_merge($place, ['name' => $ev->location ?: 'GBI ERC Sawangan']),
            'image' => [$img],
            'organizer' => ['@id' => $base . '/#org'],
            'isAccessibleForFree' => true,
        ];
    }

    $faqs = [
        ['Pakai pakaian apa untuk ibadah Teens?', 'Bebas, rapi, dan sopan. Kebanyakan dari kami memakai kaos santai, flannel, hoodie, atau kemeja kasual dengan celana panjang dan sneakers. Yang terpenting kamu merasa nyaman!'],
        ['Kalau datang sendirian canggung nggak ya?', 'Sama sekali tidak! Tim penyambut tamu (usher) kami akan langsung menyambutmu di pintu, membantu mencarikan tempat duduk, dan mengenalkan ke teman-teman seumuranmu.'],
        ['Batas usia Teens di DOT berapa tahun?', 'Ibadah ini dikhususkan untuk anak usia SMP hingga SMA (rentang 12 sampai 18 tahun).'],
        ['Apa bedanya Ibadah Raya dan Cell Group?', 'Ibadah Raya adalah perayaan ibadah bersama seluruh jemaat Teens di hari Minggu. Sedangkan Cell Group adalah kelompok kecil sebaya yang bertemu mingguan untuk diskusi santai, makan bersama, dan saling mendoakan.'],
    ];
    $graph[] = [
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
        ], $faqs),
    ];
@endphp
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
