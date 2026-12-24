{{-- Tambah acara ($event null) dan ubah acara. --}}
@extends('layouts.pengurus', ['seoTitle' => ($event ? 'Ubah acara' : 'Tambah acara') . ' | DOT Teens', 'menuKini' => '/admin/events'])

@section('isi')
<h1 class="judul merah">{{ $event ? 'Ubah acara' : 'Tambah acara' }}</h1>
<p class="tulis">{{ $event ? 'data pendaftar tetap aman' : 'langsung tampil di kalender website' }}</p>

<section class="kertas" style="max-width: 680px">
    <h2>{{ $event->title ?? 'Acara baru' }}</h2>
    <form action="{{ $event ? route('events.update', $event->id) : route('events.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if ($event) @method('PUT') @endif
        <div class="isi"><label for="aJudul">Nama acara</label><input id="aJudul" name="title" value="{{ old('title', $event?->title) }}" maxlength="255" required></div>
        <div class="kolom" style="display: grid; gap: 0 24px">
            <div class="isi"><label for="aTanggal">Tanggal</label><input id="aTanggal" type="date" name="event_date" value="{{ old('event_date', $event ? substr($event->event_date, 0, 10) : '') }}" required></div>
            <div class="isi"><label for="aJam">Jam</label><input id="aJam" type="time" name="event_waktu" value="{{ old('event_waktu', $event?->time_formatted) }}" required></div>
        </div>
        <div class="isi"><label for="aTempat">Tempat</label><input id="aTempat" name="location" value="{{ old('location', $event?->location) }}" maxlength="255" required></div>
        <div class="isi"><label for="aKet">Ceritakan acaranya</label><textarea id="aKet" name="description" rows="4" required>{{ old('description', $event?->description) }}</textarea></div>
        <div class="isi">
            <label for="aPoster">{{ $event?->image ? 'Ganti poster' : 'Poster' }} <span class="opsional">(boleh kosong)</span></label>
            @if ($event?->image)<img src="{{ asset('uploads/events/' . $event->image) }}" alt="Poster sekarang" style="display: block; width: 130px; margin: 8px 0">@endif
            <input id="aPoster" type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, atau WEBP. Paling besar {{ \App\Support\Unggah::batasMb() }} MB.</small>
        </div>
        <label style="display: flex; gap: 12px; align-items: center; min-height: 44px; margin-bottom: 16px; cursor: pointer">
            <input type="checkbox" name="is_popup" value="1" style="flex: none; width: 24px; height: 24px; margin: 0; accent-color: var(--merah)" @checked($errors->any() ? old('is_popup') : $event?->is_popup)>
            <span>Tampilkan sebagai pop-up di beranda website, menggantikan pop-up yang sekarang</span>
        </label>
        <div class="baris" style="margin-bottom: 10px"><button class="tombol">{{ $event ? 'Simpan perubahan' : 'Pasang acara' }}</button><a href="{{ route('events.index') }}" class="tautan">Batal</a></div>
    </form>
</section>
@endsection
