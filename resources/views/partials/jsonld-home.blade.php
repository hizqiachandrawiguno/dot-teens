{{-- Structured data (schema.org) untuk beranda: organisasi, event mendatang, dan FAQ. --}}
@php
    $base = 'https://dotsawangan.com';
    $place = [
        '@type' => 'Place',
        'name' => 'GBI ERC Sawangan',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => \App\Support\Alamat::JALAN,
            'postalCode' => \App\Support\Alamat::KODE_POS,
            'addressLocality' => 'Depok',
            'addressRegion' => 'Jawa Barat',
            'addressCountry' => 'ID',
        ],
        'hasMap' => \App\Support\Alamat::PETA,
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
            'hasMap' => $place['hasMap'],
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

    $graph[] = [
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $faqs),
    ];
@endphp
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
