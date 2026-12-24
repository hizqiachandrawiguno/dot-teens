<nav class="baris" style="margin: 12px 0 8px; gap: 4px 14px" aria-label="Ruang pastoral">
    @foreach (['admin.absen' => 'Absen', 'admin.sapa' => 'Perlu disapa', 'admin.rekap' => 'Rekap', 'admin.jemaat' => 'Data jemaat'] as $rute => $nama)
        <a class="tautan" href="{{ route($rute) }}" @if (request()->routeIs($rute)) aria-current="page" @endif>{{ $nama }}</a>
    @endforeach
</nav>
