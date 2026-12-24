<?php

namespace App\Support;

use App\Models\Event;
use Carbon\CarbonImmutable;

/**
 * Isi tombol "Simpan ke kalender" untuk ibadah Minggu dan acara.
 * Android dan laptop memakai Google Calendar, iPhone/Mac memakai berkas .ics.
 */
class Kalender
{
    public const ZONA = 'Asia/Jakarta';

    /** Jam mulai ibadah Minggu. */
    public const JAM_IBADAH = 12;

    /** Data acara tidak punya jam selesai, jadi di kalender dicatat 2 jam. */
    private const LAMA_JAM = 2;

    private const TEMPAT = 'GBI ERC Sawangan, Jl. Raya Muchtar, Sawangan Baru, Kec. Sawangan, Kota Depok';

    /** Ibadah Minggu berikutnya. Hari Minggu dihitung "hari ini" sampai satu jam setelah mulai. */
    public static function mingguIni(): CarbonImmutable
    {
        $kini = CarbonImmutable::now(self::ZONA);
        $hari = $kini->isSunday() && $kini->hour <= self::JAM_IBADAH ? $kini : $kini->next('Sunday');

        return $hari->setTime(self::JAM_IBADAH, 0);
    }

    public static function ibadah(): array
    {
        return [
            'uid' => 'ibadah-minggu@dotsawangan.com',
            'judul' => 'Ibadah DOT Teens',
            'mulai' => self::mingguIni(),
            'tempat' => self::TEMPAT,
            'ket' => 'Ibadah anak SMP dan SMA, tiap Minggu jam 12.00. https://dotsawangan.com',
            'ulang' => 'FREQ=WEEKLY;BYDAY=SU',
            'berkas' => route('kalender.ibadah'),
        ];
    }

    public static function acara(Event $event): array
    {
        return [
            'uid' => "acara-{$event->id}@dotsawangan.com",
            'judul' => $event->title,
            'mulai' => CarbonImmutable::parse(date('Y-m-d', strtotime($event->event_date)) . ' ' . $event->time_formatted, self::ZONA),
            'tempat' => $event->location,
            'ket' => 'Acara DOT Teens. https://dotsawangan.com',
            'ulang' => null,
            'berkas' => route('kalender.acara', $event),
        ];
    }

    public static function google(array $k): string
    {
        return 'https://calendar.google.com/calendar/render?' . http_build_query(array_filter([
            'action' => 'TEMPLATE',
            'text' => $k['judul'],
            'dates' => $k['mulai']->format('Ymd\THis') . '/' . $k['mulai']->addHours(self::LAMA_JAM)->format('Ymd\THis'),
            'ctz' => self::ZONA,
            'location' => $k['tempat'],
            'details' => $k['ket'],
            'recur' => $k['ulang'] ? 'RRULE:' . $k['ulang'] : null,
        ]));
    }

    public static function ics(array $k): string
    {
        // Baris baru, koma, dan titik koma punya arti khusus di format iCalendar
        $teks = fn ($s) => preg_replace('/\R/u', '\\n', addcslashes((string) $s, '\\;,'));
        $utc = fn ($t) => $t->utc()->format('Ymd\THis\Z');

        $baris = array_filter([
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//DOT Teens//dotsawangan.com//ID',
            'BEGIN:VEVENT',
            'UID:' . $k['uid'],
            'DTSTAMP:' . $utc(CarbonImmutable::now()),
            'DTSTART:' . $utc($k['mulai']),
            'DTEND:' . $utc($k['mulai']->addHours(self::LAMA_JAM)),
            $k['ulang'] ? 'RRULE:' . $k['ulang'] : null,
            'SUMMARY:' . $teks($k['judul']),
            'LOCATION:' . $teks($k['tempat']),
            'DESCRIPTION:' . $teks($k['ket']),
            'BEGIN:VALARM',
            'ACTION:DISPLAY',
            'DESCRIPTION:' . $teks($k['judul']),
            'TRIGGER:-PT3H',
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        // Satu baris paling panjang 75 byte; sisanya dilanjutkan dengan spasi di depan
        return implode('', array_map(function ($b) {
            $hasil = '';
            while (strlen($b) > 73) {
                $potong = mb_strcut($b, 0, 73, 'UTF-8');
                $hasil .= $potong . "\r\n ";
                $b = substr($b, strlen($potong));
            }

            return $hasil . $b . "\r\n";
        }, $baris));
    }
}
