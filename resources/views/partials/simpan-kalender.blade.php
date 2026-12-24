{{-- Tombol "Simpan ke kalender". Parameter: $kalender dari App\Support\Kalender --}}
<a class="tautan" href="{{ \App\Support\Kalender::google($kalender) }}" data-ics="{{ $kalender['berkas'] }}" target="_blank" rel="noopener">Simpan ke kalender</a>
@once
    @push('akhir')
    <script>
    // iPhone, iPad, dan Mac memakai aplikasi Kalender bawaan. Browser di dalam Instagram,
    // Facebook, dan TikTok tidak bisa membukanya, jadi di sana tetap Google Calendar.
    if (/iPhone|iPad|Macintosh/.test(navigator.userAgent) && !/Instagram|FBAN|FBAV|TikTok|musical_ly/i.test(navigator.userAgent)) {
        document.querySelectorAll('[data-ics]').forEach((a) => { a.href = a.dataset.ics; a.removeAttribute('target'); });
    }
    </script>
    @endpush
@endonce
