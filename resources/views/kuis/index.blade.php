@extends('layouts.app')

@section('title', 'Kuis | SHIRUBE')

@section('content')

<div class="learning-page">

    <section class="learning-banner">

        <span>SHIRUBE · クイズ</span>

        <h1>Kuis Latihan</h1>

        <p>
            Racik sendiri kuisnya: pilih bagian, sumber soal
            sampai rentang bab Minna, arah pertanyaan, dan
            jumlah soalnya. Kalau hanya ingin latihan cepat
            per tingkat, lewat
            <a href="{{ route('materi.course', 'jlpt-n5') }}">halaman
            JLPT</a> lebih singkat.
        </p>

    </section>

    @if (session('info'))
        <div class="admin-success" style="margin-top: 24px;">
            {{ session('info') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="admin-form-error" style="margin-top: 24px;">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="learning-section">

        <form method="POST"
              action="{{ route('kuis.mulai') }}"
              class="kuis-setup"
              id="kuis-setup">

            @csrf

            <!-- 1. Jenis soal -->
            <div class="kuis-group" role="group" aria-labelledby="judul-jenis">

                <p class="kuis-group-judul" id="judul-jenis">
                    Mau latihan apa?
                </p>

                <div class="kuis-pilihan">

                    <label class="kuis-opsi">
                        <input type="radio" name="jenis" value="moji"
                               @checked(old('jenis', 'moji') === 'moji')>
                        <span class="kuis-opsi-isi">
                            <strong>文字 · Huruf</strong>
                            <small>
                                Moji — {{ $totalKana }} kana dan
                                {{ $totalKanji }} kanji
                            </small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="jenis" value="kosakata"
                               @checked(old('jenis') === 'kosakata')>
                        <span class="kuis-opsi-isi">
                            <strong>語彙 · Kosakata</strong>
                            <small>Goi — arti kata Jepang dan Indonesia</small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="jenis" value="pola"
                               @checked(old('jenis') === 'pola')>
                        <span class="kuis-opsi-isi">
                            <strong>文法 · Pola Kalimat</strong>
                            <small>Bunpou — soal tata bahasa per bab</small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="jenis" value="dokkai"
                               @checked(old('jenis') === 'dokkai')>
                        <span class="kuis-opsi-isi">
                            <strong>読解 · Bacaan</strong>
                            <small>
                                Dokkai — {{ $jumlahSoalBahan['dokkai'] }} soal
                            </small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="jenis" value="choukai"
                               @checked(old('jenis') === 'choukai')>
                        <span class="kuis-opsi-isi">
                            <strong>聴解 · Menyimak</strong>
                            <small>
                                Choukai — {{ $jumlahSoalBahan['choukai'] }} soal
                            </small>
                        </span>
                    </label>

                </div>

            </div>

            <!-- 2. Sumber soal -->
            <div class="kuis-group"
                 role="group"
                 aria-labelledby="judul-sumber"
                 data-sumber-untuk="moji kosakata pola">

                <p class="kuis-group-judul" id="judul-sumber">
                    Ambil soal dari mana?
                </p>

                <div class="kuis-pilihan">

                    <label class="kuis-opsi" data-sumber-untuk="kosakata pola">
                        <input type="radio" name="sumber" value="minna"
                               @checked(old('sumber', 'minna') === 'minna')>
                        <span class="kuis-opsi-isi">
                            <strong>Minna no Nihongo</strong>
                            <small>Pilih buku dan rentang babnya</small>
                        </span>
                    </label>

                    <label class="kuis-opsi" data-sumber-untuk="moji kosakata">
                        <input type="radio" name="sumber" value="level"
                               @checked(old('sumber') === 'level')>
                        <span class="kuis-opsi-isi">
                            <strong>Tingkat JLPT</strong>
                            <small>Seluruh data pada satu tingkat</small>
                        </span>
                    </label>

                    <label class="kuis-opsi" data-sumber-untuk="moji kosakata pola">
                        <input type="radio" name="sumber" value="bank"
                               @checked(old('sumber') === 'bank')>
                        <span class="kuis-opsi-isi">
                            <strong>Bank Soal JLPT</strong>
                            <small>Soal bergaya ujian tulisan pengelola</small>
                        </span>
                    </label>

                </div>

            </div>

            <!-- Pilihan bab untuk sumber Minna -->
            <div class="kuis-group"
                 role="group"
                 aria-labelledby="judul-bab"
                 data-sumber="minna">

                <p class="kuis-group-judul" id="judul-bab">
                    Buku dan bab
                </p>

                <div class="kuis-baris">

                    <label class="kuis-field">
                        <span>Buku</span>

                        <select name="book_id" id="kuis-book">
                            @foreach ($books as $book)
                                <option value="{{ $book->id }}"
                                        data-awal="{{ $book->chapters->first()?->chapter_number }}"
                                        data-akhir="{{ $book->chapters->last()?->chapter_number }}"
                                        @selected(old('book_id') == $book->id)>
                                    {{ $book->title }}
                                    ({{ $book->chapters->count() }} bab)
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="kuis-field">
                        <span>Dari bab</span>
                        <input type="number" name="bab_dari" id="kuis-dari"
                               min="1" max="50"
                               value="{{ old('bab_dari', 1) }}">
                    </label>

                    <label class="kuis-field">
                        <span>Sampai bab</span>
                        <input type="number" name="bab_sampai" id="kuis-sampai"
                               min="1" max="50"
                               value="{{ old('bab_sampai', 5) }}">
                    </label>

                </div>

                <p class="admin-material-note">
                    Contoh: dari bab 1 sampai 5 untuk mengulang
                    materi awal, atau 1 sampai 25 untuk seluruh Buku I.
                </p>

            </div>

            <!-- Pilihan tingkat JLPT, satu daftar untuk semua jenis -->
            <div class="kuis-group"
                 role="group"
                 aria-labelledby="judul-level"
                 data-sumber="level">

                <p class="kuis-group-judul" id="judul-level">
                    Tingkat JLPT
                </p>

                <div class="kuis-pilihan">

                    @forelse ($levels as $lv)
                        <label class="kuis-opsi">
                            <input type="radio" name="level" value="{{ $lv }}"
                                   @checked(old('level', 'n5') === $lv)>

                            <span class="kuis-opsi-isi">
                                <strong>JLPT {{ strtoupper($lv) }}</strong>

                                <small>
                                    {{ $jumlahKosakata[$lv] ?? 0 }} kosakata ·
                                    {{ $jumlahKanji[$lv] ?? 0 }} kanji
                                </small>
                            </span>
                        </label>
                    @empty
                        <p>Belum ada data yang diberi tingkat JLPT.</p>
                    @endforelse

                </div>

            </div>

            <!-- 3. Arah soal -->
            <div class="kuis-group" role="group" aria-labelledby="judul-arah">

                <p class="kuis-group-judul" id="judul-arah">
                    Arah pertanyaan
                </p>

                <div class="kuis-pilihan" data-untuk="kosakata">

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="jp_id"
                               @checked(old('arah', 'jp_id') === 'jp_id')>
                        <span class="kuis-opsi-isi">
                            <strong>Jepang → Indonesia</strong>
                            <small>Ditampilkan kata Jepang, pilih artinya</small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="id_jp"
                               @checked(old('arah') === 'id_jp')>
                        <span class="kuis-opsi-isi">
                            <strong>Indonesia → Jepang</strong>
                            <small>Ditampilkan arti, pilih kata Jepangnya</small>
                        </span>
                    </label>

                </div>

                <div class="kuis-pilihan" data-untuk="moji">

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="kana_romaji"
                               @checked(old('arah') === 'kana_romaji')>
                        <span class="kuis-opsi-isi">
                            <strong>Kana → Cara Baca</strong>
                            <small>Ditampilkan hurufnya, pilih bacaannya</small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="romaji_kana"
                               @checked(old('arah') === 'romaji_kana')>
                        <span class="kuis-opsi-isi">
                            <strong>Cara Baca → Kana</strong>
                            <small>Ditampilkan bacaannya, pilih hurufnya</small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="kanji_arti"
                               @checked(old('arah') === 'kanji_arti')>
                        <span class="kuis-opsi-isi">
                            <strong>Kanji → Arti</strong>
                            <small>Ditampilkan kanji, pilih artinya</small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="arti_kanji"
                               @checked(old('arah') === 'arti_kanji')>
                        <span class="kuis-opsi-isi">
                            <strong>Arti → Kanji</strong>
                            <small>Ditampilkan arti, pilih kanjinya</small>
                        </span>
                    </label>

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="kanji_baca"
                               @checked(old('arah') === 'kanji_baca')>
                        <span class="kuis-opsi-isi">
                            <strong>Kanji → Cara Baca</strong>
                            <small>Ditampilkan kanji, pilih kunyomi dan onyomi</small>
                        </span>
                    </label>

                </div>

                <div class="kuis-pilihan" data-untuk="pola">

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="pola"
                               @checked(old('arah') === 'pola')>
                        <span class="kuis-opsi-isi">
                            <strong>Soal pola kalimat</strong>
                            <small>Diambil dari latihan tiap bab</small>
                        </span>
                    </label>

                </div>

                <div class="kuis-pilihan" data-untuk="dokkai">

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="dokkai"
                               @checked(old('arah') === 'dokkai')>
                        <span class="kuis-opsi-isi">
                            <strong>Soal bacaan</strong>
                            <small>Baca teksnya, lalu jawab pertanyaannya</small>
                        </span>
                    </label>

                </div>

                <div class="kuis-pilihan" data-untuk="choukai">

                    <label class="kuis-opsi">
                        <input type="radio" name="arah" value="choukai"
                               @checked(old('arah') === 'choukai')>
                        <span class="kuis-opsi-isi">
                            <strong>Soal menyimak</strong>
                            <small>Dengarkan rekamannya, lalu jawab</small>
                        </span>
                    </label>

                </div>

            </div>

            <!-- Pilihan jenis huruf, khusus bagian Moji -->
            <div class="kuis-group"
                 role="group"
                 aria-labelledby="judul-script"
                 data-untuk-kana>

                <p class="kuis-group-judul" id="judul-script">
                    Jenis huruf kana
                </p>

                <div class="kuis-pilihan kuis-pilihan-pil">

                    @foreach (\App\Models\Kana::SCRIPTS as $kode => $label)
                        <label class="kuis-opsi">
                            <input type="radio" name="script" value="{{ $kode }}"
                                   @checked(old('script', 'hiragana') === $kode)>
                            <span class="kuis-opsi-isi">
                                <strong>{{ $label }}</strong>
                                <small>
                                    {{ $kode === 'hiragana'
                                        ? 'kata asli Jepang'
                                        : 'kata serapan' }}
                                </small>
                            </span>
                        </label>
                    @endforeach

                </div>

            </div>

            <!-- 4. Jumlah soal -->
            <div class="kuis-group" role="group" aria-labelledby="judul-jumlah">

                <p class="kuis-group-judul" id="judul-jumlah">
                    Berapa soal?
                </p>

                <div class="kuis-pilihan kuis-pilihan-pil">

                    @foreach ([10, 20, 30, 50] as $n)
                        <label class="kuis-opsi">
                            <input type="radio" name="jumlah" value="{{ $n }}"
                                   @checked((int) old('jumlah', 10) === $n)>
                            <span class="kuis-opsi-isi">
                                <strong>{{ $n }}</strong>
                                <small>soal</small>
                            </span>
                        </label>
                    @endforeach

                </div>

            </div>

            <!-- Ringkasan pilihan, diperbarui seiring pilihan berubah -->
            <div class="kuis-ringkas">

                <div class="kuis-ringkas-isi">
                    <span class="kuis-ringkas-judul">Siap dimulai</span>
                    <p id="kuis-ringkas-teks"></p>
                </div>

                <div class="kuis-ringkas-aksi">
                    <button type="submit" class="btn btn-primary">
                        Mulai Kuis →
                    </button>

                    @auth
                        <a href="{{ route('progres') }}" class="quiz-reset">
                            Riwayat kuis
                        </a>
                    @else
                        <span class="hint">
                            <a href="{{ route('login') }}">Masuk</a>
                            agar nilainya tersimpan
                        </span>
                    @endauth
                </div>

            </div>

        </form>

    </section>

</div>

<script>
    // Menampilkan bagian formulir yang sesuai dengan jenis soal
    // dan sumber yang sedang dipilih, lalu menyusun ringkasannya.
    (function () {
        const form = document.getElementById('kuis-setup');
        const buku = document.getElementById('kuis-book');
        const dari = document.getElementById('kuis-dari');
        const sampai = document.getElementById('kuis-sampai');
        const ringkasan = document.getElementById('kuis-ringkas-teks');

        function nilai(nama) {
            const el = form.querySelector(
                'input[name="' + nama + '"]:checked'
            );

            return el ? el.value : null;
        }

        /**
         * Mengambil tulisan tebal dari pilihan yang sedang aktif,
         * supaya ringkasannya memakai kata yang sama dengan
         * tombol yang baru saja diklik.
         */
        function labelTerpilih(nama) {
            const el = form.querySelector(
                'input[name="' + nama + '"]:checked'
            );

            if (!el) return null;

            const teks = el.parentElement.querySelector('strong');

            return teks ? teks.textContent.trim() : el.value;
        }

        function perbaruiRingkasan(jenis, sumber, soalKana) {
            const bagian = [labelTerpilih('jenis')];

            if (soalKana) {
                bagian.push(labelTerpilih('script') || '');
            }

            if (sumber === 'minna') {
                const opsi = buku.options[buku.selectedIndex];
                const nama = opsi
                    ? opsi.textContent.replace(/\s*\(.*\)\s*$/, '').trim()
                    : '';

                let a = Number(dari.value);
                let b = Number(sampai.value);

                if (a > b) { const t = a; a = b; b = t; }

                bagian.push(
                    nama + (a === b ? ' · Bab ' + a : ' · Bab ' + a + '–' + b)
                );
            } else if (!soalKana) {
                bagian.push(labelTerpilih('level') || '');
            }

            bagian.push(labelTerpilih('arah'));
            bagian.push((labelTerpilih('jumlah') || '') + ' soal');

            ringkasan.textContent = bagian
                .filter(function (t) { return t; })
                .join('  ·  ');
        }

        function perbarui() {
            const jenis = nilai('jenis');

            // Tiap bagian punya sumber yang masuk akal sendiri;
            // atributnya berisi daftar jenis yang cocok.
            function cocok(el) {
                return (el.dataset.sumberUntuk || '')
                    .split(' ')
                    .indexOf(jenis) !== -1;
            }

            form.querySelectorAll('[data-sumber-untuk]')
                .forEach(function (el) { el.hidden = !cocok(el); });

            // Sumber yang sedang terpilih harus salah satu yang
            // masih tampil untuk bagian ini.
            let sumber = nilai('sumber');

            const sah = Array.from(
                form.querySelectorAll(
                    '.kuis-opsi[data-sumber-untuk] input[name="sumber"]'
                )
            ).filter(function (i) { return !i.closest('.kuis-opsi').hidden; });

            if (!sah.some(function (i) { return i.checked; })) {
                if (sah[0]) {
                    sah[0].checked = true;
                    sumber = sah[0].value;
                }
            }

            if (!sumber) sumber = sah[0] ? sah[0].value : 'level';

            if (jenis === 'dokkai' || jenis === 'choukai') sumber = 'level';

            form.querySelectorAll('[data-untuk]').forEach(function (el) {
                el.hidden = el.dataset.untuk !== jenis;
            });

            form.querySelectorAll('[data-sumber]').forEach(function (el) {
                el.hidden = el.dataset.sumber !== sumber;
            });

            // Bank soal dan tingkat JLPT sama-sama butuh pilihan
            // tingkat, jadi daftar levelnya ikut ditampilkan.
            if (sumber === 'bank') {
                const grupLevel = form.querySelector('[data-sumber="level"]');

                if (grupLevel) grupLevel.hidden = false;
            }

            // Memastikan arah yang terpilih memang milik jenis ini
            if (!form.querySelector(
                '[data-untuk="' + jenis + '"] input[name="arah"]:checked'
            )) {
                const pertama = form.querySelector(
                    '[data-untuk="' + jenis + '"] input[name="arah"]'
                );

                if (pertama) pertama.checked = true;
            }

            // Daftar tingkat JLPT dipakai bersama semua jenis,
            // jadi cukup dipastikan ada satu yang tercentang.
            if (!form.querySelector('input[name="level"]:checked')) {
                const pertama = form.querySelector('input[name="level"]');

                if (pertama) pertama.checked = true;
            }

            // Jenis huruf hanya relevan saat soal kana, dan kana
            // tidak terikat tingkat JLPT.
            const arah = nilai('arah');
            const soalKana =
                arah === 'kana_romaji' || arah === 'romaji_kana';

            form.querySelectorAll('[data-untuk-kana]').forEach(function (el) {
                el.hidden = !soalKana;
            });

            if (soalKana) {
                form.querySelectorAll('[data-sumber="level"]')
                    .forEach(function (el) { el.hidden = true; });
            }

            perbaruiRingkasan(jenis, sumber, soalKana);
        }

        // Menyesuaikan batas nomor bab dengan buku yang dipilih
        function sesuaikanBab() {
            const opsi = buku.options[buku.selectedIndex];
            if (!opsi) return;

            const awal = Number(opsi.dataset.awal);
            const akhir = Number(opsi.dataset.akhir);

            [dari, sampai].forEach(function (input) {
                input.min = awal;
                input.max = akhir;

                if (Number(input.value) < awal) input.value = awal;
                if (Number(input.value) > akhir) input.value = akhir;
            });
        }

        form.addEventListener('change', function (e) {
            if (e.target === buku) sesuaikanBab();

            perbarui();
        });

        // Nomor bab diketik, bukan dipilih, jadi perlu pantauan sendiri
        [dari, sampai].forEach(function (input) {
            input.addEventListener('input', perbarui);
        });

        sesuaikanBab();
        perbarui();
    })();
</script>

@endsection
