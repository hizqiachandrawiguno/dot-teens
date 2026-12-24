@extends('layouts.pengurus', ['seoTitle' => 'Anggota baru | DOT Teens'])

@push('gaya')
    <style>
        .anggota details { flex: 1 0 100%; }
        .anggota summary { cursor: pointer; font-weight: 700; text-decoration: underline; text-underline-offset: 5px; padding: 8px 0; width: fit-content; }
        .anggota dl { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px 30px; margin: 8px 0 12px; }
        .anggota dt { font-size: 15px; }
        .anggota dd { margin: 0; font-weight: 700; overflow-wrap: anywhere; }
    </style>
@endpush

@section('isi')
<h1 class="judul merah">Anggota baru</h1>
<p class="tulis">ajak mereka ke Fire Cell yang pas</p>
<div class="baris" style="margin: 12px 0 8px">
    @foreach (['belum' => 'Belum diajak', 'sudah' => 'Sudah diajak', 'masuk' => 'Sudah masuk'] as $kunci => $nama)
        <a class="tautan" href="?status={{ $kunci }}" @if ($pilih === $kunci) aria-current="page" @endif>{{ $nama }} ({{ $daftar[$kunci]->count() }})</a>
    @endforeach
</div>

@if ($anggota->isEmpty())
    <p>{{ ['belum' => 'Semua anggota baru sudah diajak.', 'sudah' => 'Belum ada yang menunggu jawaban.', 'masuk' => 'Belum ada yang ditandai masuk Fire Cell.'][$pilih] }}</p>
@else
<ul class="daftar anggota">
    @foreach ($anggota as $m)
        @php
            $lahir = $m->birth_date ? \Carbon\Carbon::parse($m->birth_date)->locale('id') : null;
            $cocok = $lahir ? \App\Support\FireCell::cocok($lahir->year) : '';
            $data = [
                'Nama' => $m->name,
                'WhatsApp' => $m->phone_number,
                'Tanggal lahir' => $lahir ? $lahir->translatedFormat('j F Y') . " ({$lahir->age} tahun)" : null,
                'Email' => $m->email,
                'Instagram' => $m->instagram,
                'Hobi' => $m->hobby,
                'Alamat' => $m->address,
                'Sekolah' => $m->school,
                'Fire Cell' => $m->fire_cell,
                'Orang tua' => $m->parent_name,
                'WhatsApp orang tua' => $m->parent_phone,
                'Mendaftar' => $m->created_at?->locale('id')->translatedFormat('j F Y, H.i'),
            ];
        @endphp
        <li>
            <div>
                <p class="info">{{ $m->name }}</p>
                <p>@if ($lahir)Lahir {{ $lahir->year }}. @endif @if ($m->fire_cell)Fire Cell: {{ $m->fire_cell }}@elseif ($cocok)Cocok: {{ $cocok }}@endif</p>
            </div>
            <div class="baris">
                <form action="/admin/update-status/{{ $m->id }}" method="POST">@csrf<button class="tautan" aria-label="{{ $m->is_joined ? 'Batalkan sudah masuk' : 'Tandai sudah masuk' }}: {{ $m->name }}">{{ $m->is_joined ? 'Batalkan' : 'Sudah masuk' }}</button></form>
                @if ($m->is_joined)
                    <a class="tombol" href="https://wa.me/{{ \App\Support\Wa::nomor($m->phone_number) }}" target="_blank" rel="noopener">Chat WhatsApp</a>
                @else
                    {{-- Alamat ini mencatat "sudah diajak", lalu membuka WhatsApp dengan pesan undangan --}}
                    <a class="tombol" href="/admin/member/invite/{{ $m->id }}" target="_blank" rel="noopener nofollow" data-ajak>{{ $m->is_invited ? 'Ajak lagi' : 'Ajak di WhatsApp' }}</a>
                @endif
            </div>
            <details>
                <summary>Lihat data</summary>
                <dl>
                    @foreach ($data as $nama => $isi)
                        <div><dt>{{ $nama }}</dt><dd>
                            @if ($isi && str_starts_with($nama, 'WhatsApp'))<a href="https://wa.me/{{ \App\Support\Wa::nomor($isi) }}" target="_blank" rel="noopener">{{ $isi }}</a>
                            @elseif ($isi && $nama === 'Instagram')<a href="https://instagram.com/{{ rawurlencode(ltrim(trim($isi), '@')) }}" target="_blank" rel="noopener">{{ $isi }}</a>
                            @else{{ $isi ?: '-' }}@endif
                        </dd></div>
                    @endforeach
                </dl>
                <button type="button" class="tautan" data-salin="{{ "*Data anggota baru DOT Teens*\n" . collect($data)->map(fn ($isi, $nama) => "{$nama}: " . ($isi ?: '-'))->join("\n") }}">Salin data untuk WhatsApp</button>
            </details>
        </li>
    @endforeach
</ul>
@endif
@endsection

@push('akhir')
<script>
document.querySelectorAll('[data-salin]').forEach((b) => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.salin); b.textContent = 'Sudah disalin'; }
    catch { prompt('Salin data ini:', b.dataset.salin); }
}));
// Setelah kembali dari WhatsApp, orang yang baru diajak pindah ke "Sudah diajak"
let diajak = false;
document.querySelectorAll('[data-ajak]').forEach((a) => a.addEventListener('click', () => { diajak = true; }));
document.addEventListener('visibilitychange', () => { if (diajak && !document.hidden) location.reload(); });
</script>
@endpush
