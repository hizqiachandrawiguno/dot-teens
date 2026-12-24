{{-- Tampilan bersama layar absen anak: tanpa menu, supaya fokus. --}}
@section('kepala-halaman')
<header class="w kepala-absen"><a href="/"><img src="{{ asset('images/logo.png') }}" alt="DOT Teens, beranda" width="96" height="96"></a></header>
<button type="button" class="buka-menu" hidden></button><div id="menu" hidden></div>
@endsection
@section('kaki-halaman')@endsection
@push('akhir')
<script>
document.querySelectorAll('.absen form:not([data-langkah])').forEach((f) => f.addEventListener('submit', () => { f.querySelector('button').disabled = true; }));
addEventListener('pageshow', () => document.querySelectorAll('.absen form:not([data-langkah]) button').forEach((b) => { b.disabled = false; }));
</script>
@endpush
@push('gaya')
    <style>
        .kepala-absen a { display: inline-block; background: var(--tinta); height: 66px; overflow: hidden; clip-path: polygon(0 0, 100% 0, 98% 96%, 0 100%); }
        .kepala-absen img { display: block; width: 100px; height: 66px; object-fit: cover; }
        .absen { max-width: 640px; padding-top: 24px; padding-bottom: 60px; }
        .absen .judul { font-size: min(17vw, 92px); }
        .absen > .tulis { font-size: 32px; margin: 12px 0 22px; }
        .absen .besar { display: block; width: 100%; font-size: 27px; padding: 20px 24px 21px; margin-bottom: 14px; }
        .absen form { margin: 0; }
        .absen form + .tautan { display: inline-block; margin-top: 18px; }
        .absen .tombol.hitam { background: var(--tinta); }
    </style>
@endpush
