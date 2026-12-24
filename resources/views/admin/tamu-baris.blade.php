@php $cocok = \App\Support\FireCell::cocok($t->birth_year); @endphp
<li>
    <div>
        <p class="info">{{ $t->name }}</p>
        <p>Lahir {{ $t->birth_year }}@if ($cocok), Fire Cell: {{ $cocok }}@endif</p>
        @if ($t->invited_by)<p><strong>Diajak {{ $t->invited_by }}</strong></p>@endif
    </div>
    <div class="baris">
        <a class="tautan" href="https://wa.me/{{ $t->phone }}?text={{ rawurlencode("Halo {$t->name}, aku kakak dari DOT Teens. ") }}" target="_blank" rel="noopener">Chat +{{ $t->phone }}</a>
        @if (in_array(auth()->user()->role, ['super_admin', 'div_pastoral']))
            <form action="{{ route('admin.tamu.delete', $t) }}" method="POST" data-yakin="Hapus data {{ $t->name }}?">@csrf @method('DELETE')<button class="tautan" aria-label="Hapus {{ $t->name }}">Hapus</button></form>
        @endif
        <form action="{{ route('admin.tamu.toggle', $t) }}" method="POST">@csrf<button class="tombol {{ $t->arrived_at ? 'sudah' : '' }}" aria-pressed="{{ $t->arrived_at ? 'true' : 'false' }}">{{ $t->arrived_at ? 'Sudah datang' : 'Tandai datang' }}</button></form>
    </div>
</li>
