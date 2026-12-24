{{-- Pindah halaman untuk daftar panjang. Perlu $isi (hasil paginate). --}}
@if ($isi->hasPages())
    <nav class="baris" style="margin-top: 14px" aria-label="Halaman">
        @if ($isi->previousPageUrl())<a class="tautan" href="{{ $isi->previousPageUrl() }}">Sebelumnya</a>@endif
        <span>Halaman {{ $isi->currentPage() }} dari {{ $isi->lastPage() }}</span>
        @if ($isi->nextPageUrl())<a class="tautan" href="{{ $isi->nextPageUrl() }}">Berikutnya</a>@endif
    </nav>
@endif
