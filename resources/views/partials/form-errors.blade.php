{{-- Hanya error form pendaftaran (bukan form doa/event di halaman yang sama). --}}
@if ($errors->hasAny(['name', 'phone_number', 'birth_date', 'consent']))
    <div role="alert">
        Pendaftaran belum terkirim:
        <ul>
            @foreach (['name', 'phone_number', 'birth_date', 'consent'] as $field)
                @error($field)
                <li>{{ $message }}</li>
                @enderror
            @endforeach
        </ul>
    </div>
@endif
