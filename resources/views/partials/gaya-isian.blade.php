@once
    @push('gaya')
        <style>
            .pilihan, .isi label.pilihan { display: flex; gap: 14px; align-items: center; min-height: 48px; cursor: pointer; }
            .pilihan input { flex: none; width: 26px; height: 26px; margin: 0; accent-color: var(--merah); }
            .isi legend { font: 400 20px/1.3 'Contrail One', sans-serif; padding: 0; }
            .isi .salah { color: var(--merah); font-weight: 700; margin: 6px 0 0; font-size: 17px; }
        </style>
    @endpush
@endonce
