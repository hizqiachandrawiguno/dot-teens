{{-- Jadwal kumpul Fire Cell dari admin. Perlu $cellSchedules. --}}
<ul class="jadwal">
    @foreach ($cellSchedules as $schedule)
        <li>
            <strong>{{ $schedule->cell_group_name }}</strong><br>
            {{ \Carbon\Carbon::parse($schedule->meeting_date)->locale('id')->translatedFormat('l, d M') }}, jam {{ date('H.i', strtotime($schedule->meeting_time)) }}<br>
            {{ $schedule->location }}
            @if (! empty($schedule->leader_phone))
                <br><a href="https://wa.me/{{ preg_replace(['/\D/', '/^0/'], ['', '62'], $schedule->leader_phone) }}?text={{ rawurlencode('Halo kak, aku mau tanya jadwal Fire Cell ' . $schedule->cell_group_name) }}" target="_blank" rel="noopener">Tanya kakaknya</a>
            @endif
        </li>
    @endforeach
</ul>
