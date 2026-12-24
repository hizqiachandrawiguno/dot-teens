{{-- Data satu orang ($m), plus tombol salin untuk WhatsApp. Alamat dan orang tua hanya untuk Pastoral dan Super Admin. --}}
@php
    $keluarga = in_array(auth()->user()->role, ['super_admin', 'div_pastoral'], true);
    $data = [
        'Nama' => $m->name,
        'Panggilan' => $m->nickname,
        'WhatsApp' => $m->phone_number === '-' ? null : $m->phone_number,
        'Tanggal lahir' => $m->tanggal_lahir ? $m->tanggal_lahir->translatedFormat('j F Y') . " ({$m->tanggal_lahir->age} tahun)" : null,
        'Email' => $m->email,
        'Instagram' => $m->instagram,
        'Hobi' => $m->hobby,
        'Kelas' => $m->nama_kelas,
        'Sekolah' => $m->school,
        'Kecamatan' => $m->district,
        'Minat pelayanan' => $m->nama_minat,
        'Fire Cell' => $m->fire_cell,
        ...($keluarga ? ['Alamat' => $m->address, 'Orang tua' => $m->parent_name, 'WhatsApp orang tua' => $m->parent_phone] : []),
        'Mendaftar' => $m->created_at?->locale('id')->translatedFormat('j F Y, H.i'),
    ];
@endphp
<details class="rincian">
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
    <button type="button" class="tautan" data-salin="{{ "*Data jemaat DOT Teens*\n" . collect($data)->map(fn ($isi, $nama) => "{$nama}: " . ($isi ?: '-'))->join("\n") }}">Salin data untuk WhatsApp</button>
</details>
