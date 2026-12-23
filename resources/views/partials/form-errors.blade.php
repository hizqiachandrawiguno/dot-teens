{{-- Hanya error form pendaftaran (bukan form doa/event di halaman yang sama). --}}
@if ($errors->hasAny(['name', 'phone_number', 'birth_date', 'consent']))
    <div class="alert alert-danger border-0 rounded-4 text-start" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>Pendaftaran belum terkirim:
        <ul class="mb-0 mt-1 small">
            @foreach (['name', 'phone_number', 'birth_date', 'consent'] as $field)
                @error($field)
                <li>{{ $message }}</li>
                @enderror
            @endforeach
        </ul>
    </div>
@endif
