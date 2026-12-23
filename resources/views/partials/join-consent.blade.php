{{--
    Pemberitahuan privasi + persetujuan (UU No. 27/2022 tentang Pelindungan Data Pribadi).
    Dipakai di form "Daftar Anggota Baru" (beranda) dan form Fire Cell (/cells).
    Parameter: $id (id unik checkbox per form)
--}}
@php $consentId = $id ?? 'joinConsent'; @endphp
<div class="join-consent text-start" style="background: var(--consent-bg, rgba(56, 189, 248, 0.07)); border: 1px solid var(--consent-border, rgba(56, 189, 248, 0.25)); border-radius: 14px; padding: var(--consent-pad, 16px 18px);">
    <p class="small mb-2" style="color: var(--consent-text, #CBD5E1); line-height: 1.6;">
        <i class="fa-solid fa-shield-halved me-1" style="color: #38BDF8;" aria-hidden="true"></i>
        Data kamu hanya dipakai pengurus DOT untuk menghubungi kamu, memasukkan kamu ke Fire Cell, dan pendampingan.
        Tidak dijual atau dibagikan ke pihak lain. Baca <a href="/privasi" target="_blank" style="color: var(--consent-link, #38BDF8);">Kebijakan Privasi</a>.
    </p>
    <div class="form-check mb-0">
        <input class="form-check-input" type="checkbox" name="consent" value="1" id="{{ $consentId }}" required
               @checked(old('consent')) style="width: 1.2em; height: 1.2em; margin-top: 0.2em;">
        <label class="form-check-label small fw-semibold" for="{{ $consentId }}" style="color: var(--consent-text, #F1F5F9); line-height: 1.55;">
            Saya setuju dengan Kebijakan Privasi. Jika saya berusia di bawah 18 tahun, orang tua/wali saya sudah tahu dan mengizinkan saya mendaftar. *
        </label>
    </div>
    @error('consent')
        <div class="small mt-2" style="color: var(--consent-error, #FCA5A5);" role="alert">{{ $message }}</div>
    @enderror
</div>
