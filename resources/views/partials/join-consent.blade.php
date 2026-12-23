{{--
    Pemberitahuan privasi + persetujuan (UU No. 27/2022 tentang Pelindungan Data Pribadi).
    Dipakai di form gabung (beranda) dan form Fire Cell (/cells).
    Parameter: $id (id unik checkbox per form)
--}}
@php $consentId = $id ?? 'joinConsent'; @endphp
<div class="join-consent">
    <p>
        Data kamu hanya dipakai pengurus DOT untuk menghubungi kamu, memasukkan kamu ke Fire Cell, dan pendampingan.
        Tidak dijual atau dibagikan ke pihak lain. Baca <a href="/privasi" target="_blank" class="merah">Kebijakan Privasi</a>.
    </p>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="consent" value="1" id="{{ $consentId }}" required @checked(old('consent'))>
        <label for="{{ $consentId }}">
            Saya setuju dengan Kebijakan Privasi. Jika saya berusia di bawah 18 tahun, orang tua/wali saya sudah tahu dan mengizinkan saya mendaftar. *
        </label>
    </div>
    @error('consent')
        <p class="merah" style="margin: 8px 0 0" role="alert">{{ $message }}</p>
    @enderror
</div>
