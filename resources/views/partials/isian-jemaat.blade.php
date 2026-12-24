{{--
    Isian data jemaat, tiga langkah. Aturannya di app/Support/FormJemaat.php.
    $awal  : awalan id, supaya tidak bentrok dengan form lain di halaman yang sama
    $hanya : daftar isian yang ditanyakan (null = semua)
    $data  : data lama untuk pengurus yang mengubah data. Jangan diisi di halaman publik.
--}}
@include('partials.gaya-isian')
@php
    use App\Support\FormJemaat;
    $hanya ??= null; $data ??= null;
    $tanya = fn ($n) => $hanya === null || in_array($n, $hanya, true);
    $lama = fn ($n) => old($n, $data[$n] ?? null);
    $bagian = collect(FormJemaat::LANGKAH)->map(fn ($isi) => array_values(array_filter($isi, $tanya)))->filter();
    $judul = ['kenalan dulu', 'rumah dan sekolah', 'DOT dan orang tua'];
    $salah = max(0, (int) $bagian->values()->search(fn ($isi) => $errors->hasAny($isi) || ($errors->has('saudara') && in_array('name', $isi, true))));
    $cells = collect(require resource_path('data/firecell.php'));
@endphp
<input type="hidden" data-mulai="{{ $salah + 1 }}" disabled>
@foreach ($bagian as $n => $isian)
<fieldset class="langkah" data-judul="{{ $judul[$n] }}{{ $bagian->count() > 1 ? ', ' . $loop->iteration . ' dari ' . $bagian->count() : '' }}">
    @foreach ($isian as $f)
        @if ($f === 'consent')
            @include('partials.join-consent', ['id' => $awal . 'Setuju'])
            @continue
        @endif
        @if ($f === 'interests')
            <fieldset class="isi" data-minimal>
                <legend>Minat pelayanan (boleh lebih dari satu)</legend>
                @foreach (FormJemaat::MINAT as $k => $nama)
                    <label class="pilihan" style="font: 500 18px/1.3 Karla, sans-serif"><input type="checkbox" name="interests[]" value="{{ $k }}" style="width: 26px; min-height: 26px" @checked(in_array($k, (array) $lama('interests'), true))> <span>{{ $nama }}</span></label>
                @endforeach
                @error('interests')<p class="salah" role="alert">{{ $message }}</p>@enderror
            </fieldset>
            @continue
        @endif
        <div class="isi" @if ($f === 'school') data-sekolah @endif>
            @switch ($f)
                @case ('name')
                    <label for="{{ $awal }}Nama">Nama lengkap</label><input id="{{ $awal }}Nama" name="name" value="{{ $lama('name') }}" autocomplete="name" maxlength="100" required>
                    @break
                @case ('nickname')
                    <label for="{{ $awal }}Panggilan">Nama panggilan</label><input id="{{ $awal }}Panggilan" name="nickname" value="{{ $lama('nickname') }}" autocomplete="off" maxlength="30" required>
                    @break
                @case ('birth_date')
                    <label for="{{ $awal }}Lahir">Tanggal lahir</label><input id="{{ $awal }}Lahir" name="birth_date" type="date" value="{{ $lama('birth_date') }}" max="{{ now()->subYears(5)->toDateString() }}" autocomplete="bday" required>
                    @break
                @case ('phone_number')
                    <label for="{{ $awal }}Wa">Nomor WhatsApp kamu</label><input id="{{ $awal }}Wa" name="phone_number" type="tel" value="{{ $lama('phone_number') }}" autocomplete="tel" maxlength="20" placeholder="0812..." required>
                    @break
                @case ('instagram')
                    <label for="{{ $awal }}Ig">Instagram <span class="opsional">(boleh kosong)</span></label><input id="{{ $awal }}Ig" name="instagram" value="{{ $lama('instagram') }}" autocomplete="off" autocapitalize="none" maxlength="60" placeholder="@username">
                    @break
                @case ('address')
                    <label for="{{ $awal }}Alamat">Alamat rumah</label><textarea id="{{ $awal }}Alamat" name="address" rows="2" autocomplete="street-address" maxlength="500" placeholder="Jalan, nomor, RT/RW, kelurahan" required>{{ $lama('address') }}</textarea>
                    @break
                @case ('district')
                    <label for="{{ $awal }}Kecamatan">Kecamatan</label><select id="{{ $awal }}Kecamatan" name="district" required><option value="">Pilih</option>@foreach (FormJemaat::KECAMATAN as $k)<option value="{{ $k }}" @selected($lama('district') === $k)>{{ $k }}</option>@endforeach</select>
                    @break
                @case ('grade')
                    <label for="{{ $awal }}Kelas">Kelas</label><select id="{{ $awal }}Kelas" name="grade" data-kelas required><option value="">Pilih</option>@foreach (FormJemaat::KELAS as $k => $nama)<option value="{{ $k }}" @selected((string) $lama('grade') === (string) $k)>{{ $nama }}</option>@endforeach</select>
                    @break
                @case ('school')
                    <label for="{{ $awal }}Sekolah">Nama sekolah</label><input id="{{ $awal }}Sekolah" name="school" value="{{ $lama('school') }}" autocomplete="off" maxlength="100" placeholder="SMPN 1 Depok" required>
                    @break
                @case ('fire_cell')
                    <label for="{{ $awal }}Cell">Fire Cell</label><select id="{{ $awal }}Cell" name="fire_cell" data-cell required><option value="">Pilih</option>
                        <option value="belum" @selected($lama('fire_cell') === 'belum')>Belum punya</option><option value="tidak-tahu" @selected($lama('fire_cell') === 'tidak-tahu')>Tidak tahu</option>
                        @foreach ($cells as $c)<option value="{{ $c['nama'] }}" @selected($lama('fire_cell') === $c['nama'])>{{ $c['nama'] }} ({{ $c['ketua'] }})</option>@endforeach</select>
                    @break
                @case ('parent_name')
                    <label for="{{ $awal }}Ortu">Nama orang tua atau wali</label><input id="{{ $awal }}Ortu" name="parent_name" value="{{ $lama('parent_name') }}" autocomplete="off" maxlength="100" required>
                    @break
                @case ('parent_phone')
                    <label for="{{ $awal }}WaOrtu">WhatsApp orang tua atau wali</label><input id="{{ $awal }}WaOrtu" name="parent_phone" type="tel" value="{{ $lama('parent_phone') }}" autocomplete="off" maxlength="20" placeholder="0812..." required><small>Nggak hafal? Lihat di kontak HP kamu.</small>
                    @break
            @endswitch
            @error($f)<p class="salah" role="alert">{{ $message }}</p>@enderror
        </div>
        @if ($f === 'phone_number' && $errors->has('saudara'))
            <div class="pesan merah" role="alert">{{ $errors->first('saudara') }}
                <label class="pilihan"><input type="checkbox" name="saudara" value="1" @checked(old('saudara'))> <span>Bukan, aku saudaranya</span></label></div>
        @endif
    @endforeach
</fieldset>
@endforeach
@include('partials.langkah')
