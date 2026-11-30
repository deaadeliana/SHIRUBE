@extends('layouts.app')

@section('title', 'Latihan Menulis | SHIRUBE')

@section('content')

<div class="page">

    <section class="hero">

        <span class="hero-eyebrow">SHIRUBE · かきじゅん</span>

        <h1>Latihan Menulis</h1>

        <p>
            Menulis huruf Jepang ada urutannya, tidak boleh asal.
            Lihat dulu urutan coretannya, lalu jiplak sendiri di
            kotak yang sama.
        </p>

    </section>

    <div class="tulis-susun">

        <!-- Kotak latihan -->
        <section class="tulis-panel">

            <div class="tulis-judul">

                <div>
                    <h2 id="tulis-huruf-besar">{{ $pilihan['char'] }}</h2>

                    <p id="tulis-baca">{{ $pilihan['baca'] }}</p>
                </div>

                <p class="tulis-jumlah" id="tulis-jumlah"></p>

            </div>

            <div class="tulis-kotak" id="tulis-kotak">

                <!-- Garis bantu seperti kertas latihan -->
                <svg class="tulis-grid" viewBox="0 0 109 109"
                     aria-hidden="true">
                    <rect x="1" y="1" width="107" height="107"
                          rx="4" fill="none"
                          stroke="currentColor" stroke-width="1"
                          stroke-dasharray="4 4"></rect>
                    <line x1="54.5" y1="1" x2="54.5" y2="108"
                          stroke="currentColor" stroke-width="1"
                          stroke-dasharray="4 4"></line>
                    <line x1="1" y1="54.5" x2="108" y2="54.5"
                          stroke="currentColor" stroke-width="1"
                          stroke-dasharray="4 4"></line>
                </svg>

                <!-- Coretan contoh -->
                <svg class="tulis-coretan" id="tulis-coretan"
                     viewBox="0 0 109 109"
                     role="img"
                     aria-label="Urutan coretan {{ $pilihan['char'] }}"></svg>

                <!-- Tempat menjiplak -->
                <canvas class="tulis-kanvas" id="tulis-kanvas"
                        width="436" height="436"></canvas>

            </div>

            <div class="tulis-aksi">

                <button type="button" class="btn btn-primary btn-sm"
                        id="tulis-putar">
                    Putar Urutan
                </button>

                <button type="button" class="btn btn-ghost btn-sm"
                        id="tulis-mundur">
                    ← Coretan
                </button>

                <button type="button" class="btn btn-ghost btn-sm"
                        id="tulis-maju">
                    Coretan →
                </button>

                <button type="button" class="btn btn-ghost btn-sm"
                        id="tulis-hapus">
                    Hapus Jiplakanku
                </button>

            </div>

            <div class="tulis-setelan">

                <label class="admin-centang">
                    <input type="checkbox" id="tulis-nomor" checked>
                    Tampilkan nomor coretan
                </label>

                <label class="admin-centang">
                    <input type="checkbox" id="tulis-samar" checked>
                    Tampilkan contoh samar untuk dijiplak
                </label>

            </div>

        </section>

        <!-- Pemilih huruf -->
        <section class="tulis-pilih">

            <div class="level-tabs" id="tulis-tab">

                @foreach ($kelompok as $grup)
                    <button type="button"
                            class="level-tab {{ $loop->first ? 'is-active' : '' }}"
                            data-grup="{{ $grup['kunci'] }}">
                        {{ $grup['nama'] }}
                        <span>{{ count($grup['huruf']) }} huruf</span>
                    </button>
                @endforeach

            </div>

            @foreach ($kelompok as $grup)

                <div class="tulis-kisi"
                     data-isi="{{ $grup['kunci'] }}"
                     @unless ($loop->first) hidden @endunless>

                    @foreach ($grup['huruf'] as $item)
                        <button type="button"
                                class="tulis-sel
                                    {{ $item['char'] === $pilihan['char']
                                        ? 'is-aktif' : '' }}"
                                data-huruf="{{ $item['char'] }}"
                                data-baca="{{ $item['baca'] }}"
                                title="{{ $item['baca'] }}">
                            {{ $item['char'] }}
                        </button>
                    @endforeach

                </div>

            @endforeach

        </section>

    </div>

    <p class="hint tulis-kredit">
        Kana gabungan seperti きゃ tidak ada di daftar karena
        ditulis sebagai dua huruf: latih き dan ゃ secara terpisah.
    </p>

    <p class="hint tulis-kredit">
        Data urutan coretan berasal dari
        <a href="https://kanjivg.tagaini.net"
           target="_blank" rel="noopener noreferrer">KanjiVG</a>
        oleh Ulrich Apel, dipakai dengan lisensi
        <a href="https://creativecommons.org/licenses/by-sa/3.0/"
           target="_blank" rel="noopener noreferrer">CC BY-SA 3.0</a>.
    </p>

</div>

<script>
    (function () {
        const elCoretan = document.getElementById('tulis-coretan');
        const elKanvas = document.getElementById('tulis-kanvas');
        const elJumlah = document.getElementById('tulis-jumlah');
        const elBesar = document.getElementById('tulis-huruf-besar');
        const elBaca = document.getElementById('tulis-baca');
        const cekNomor = document.getElementById('tulis-nomor');
        const cekSamar = document.getElementById('tulis-samar');

        const NS = 'http://www.w3.org/2000/svg';

        let data = null;
        let tampil = 0;        // berapa coretan yang sedang ditampilkan
        let animasi = null;

        /**
         * Nama berkas memakai kode Unicode lima digit heksa,
         * sama seperti penamaan KanjiVG.
         */
        function berkas(huruf) {
            return huruf.codePointAt(0).toString(16).padStart(5, '0');
        }

        function bersihkanAnimasi() {
            if (animasi) {
                clearTimeout(animasi);
                animasi = null;
            }
        }

        function gambar() {
            if (!data) return;

            elCoretan.innerHTML = '';

            data.coretan.forEach(function (d, i) {

                const jalur = document.createElementNS(NS, 'path');

                jalur.setAttribute('d', d);
                jalur.setAttribute('fill', 'none');
                jalur.setAttribute('stroke-width', '4');
                jalur.setAttribute('stroke-linecap', 'round');
                jalur.setAttribute('stroke-linejoin', 'round');

                const sudah = i < tampil;
                const sedang = i === tampil - 1;

                jalur.setAttribute(
                    'class',
                    'tulis-jalur' + (sedang ? ' is-sedang' : '')
                );

                // Coretan yang belum gilirannya dibuat samar,
                // supaya tetap bisa dipakai menjiplak.
                if (!sudah) {
                    jalur.setAttribute(
                        'class',
                        'tulis-jalur is-belum'
                            + (cekSamar.checked ? '' : ' is-sembunyi')
                    );
                }

                elCoretan.appendChild(jalur);
            });

            if (cekNomor.checked) gambarNomor();

            elJumlah.textContent =
                tampil + ' dari ' + data.coretan.length + ' coretan';
        }

        function gambarNomor() {
            (data.nomor || []).forEach(function (n, i) {

                if (i >= tampil) return;

                const lingkar = document.createElementNS(NS, 'circle');

                lingkar.setAttribute('cx', n.x + 2);
                lingkar.setAttribute('cy', n.y - 3);
                lingkar.setAttribute('r', '5');
                lingkar.setAttribute('class', 'tulis-nomor-bulat');

                const teks = document.createElementNS(NS, 'text');

                teks.setAttribute('x', n.x + 2);
                teks.setAttribute('y', n.y - 1);
                teks.setAttribute('class', 'tulis-nomor-teks');
                teks.textContent = i + 1;

                elCoretan.appendChild(lingkar);
                elCoretan.appendChild(teks);
            });
        }

        function putar() {
            bersihkanAnimasi();

            tampil = 0;
            gambar();

            function langkah() {
                if (!data || tampil >= data.coretan.length) return;

                tampil++;
                gambar();

                animasi = setTimeout(langkah, 620);
            }

            animasi = setTimeout(langkah, 260);
        }

        function muat(huruf, baca) {
            bersihkanAnimasi();

            elBesar.textContent = huruf;
            elBaca.textContent = baca || '';

            fetch('/coretan/' + berkas(huruf) + '.json')
                .then(function (r) {
                    if (!r.ok) throw new Error('tidak ada');
                    return r.json();
                })
                .then(function (isi) {
                    data = isi;
                    putar();
                })
                .catch(function () {
                    data = null;
                    elCoretan.innerHTML = '';
                    elJumlah.textContent =
                        'Urutan coretan huruf ini belum tersedia.';
                });
        }

        /* ---------- Menjiplak ---------- */

        const ctx = elKanvas.getContext('2d');
        let menggambar = false;

        ctx.lineWidth = 14;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#1273d8';

        function titik(e) {
            const kotak = elKanvas.getBoundingClientRect();

            return {
                x: (e.clientX - kotak.left) * (elKanvas.width / kotak.width),
                y: (e.clientY - kotak.top) * (elKanvas.height / kotak.height),
            };
        }

        elKanvas.addEventListener('pointerdown', function (e) {
            menggambar = true;
            elKanvas.setPointerCapture(e.pointerId);

            const t = titik(e);

            ctx.beginPath();
            ctx.moveTo(t.x, t.y);
        });

        elKanvas.addEventListener('pointermove', function (e) {
            if (!menggambar) return;

            const t = titik(e);

            ctx.lineTo(t.x, t.y);
            ctx.stroke();
        });

        ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (n) {
            elKanvas.addEventListener(n, function () { menggambar = false; });
        });

        function hapusJiplakan() {
            ctx.clearRect(0, 0, elKanvas.width, elKanvas.height);
        }

        /* ---------- Tombol ---------- */

        document.getElementById('tulis-putar')
            .addEventListener('click', putar);

        document.getElementById('tulis-maju')
            .addEventListener('click', function () {
                bersihkanAnimasi();

                if (data && tampil < data.coretan.length) {
                    tampil++;
                    gambar();
                }
            });

        document.getElementById('tulis-mundur')
            .addEventListener('click', function () {
                bersihkanAnimasi();

                if (tampil > 0) {
                    tampil--;
                    gambar();
                }
            });

        document.getElementById('tulis-hapus')
            .addEventListener('click', hapusJiplakan);

        cekNomor.addEventListener('change', gambar);
        cekSamar.addEventListener('change', gambar);

        /* ---------- Pemilih huruf ---------- */

        document.getElementById('tulis-tab')
            .addEventListener('click', function (e) {
                const tombol = e.target.closest('[data-grup]');
                if (!tombol) return;

                this.querySelectorAll('[data-grup]').forEach(function (t) {
                    t.classList.toggle('is-active', t === tombol);
                });

                document.querySelectorAll('[data-isi]').forEach(function (d) {
                    d.hidden = d.dataset.isi !== tombol.dataset.grup;
                });
            });

        document.querySelectorAll('[data-isi]').forEach(function (kisi) {
            kisi.addEventListener('click', function (e) {
                const sel = e.target.closest('[data-huruf]');
                if (!sel) return;

                document.querySelectorAll('.tulis-sel').forEach(function (s) {
                    s.classList.toggle('is-aktif', s === sel);
                });

                hapusJiplakan();
                muat(sel.dataset.huruf, sel.dataset.baca);

                // Alamat ikut berubah supaya bisa ditandai
                const url = new URL(window.location.href);
                url.searchParams.set('huruf', sel.dataset.huruf);
                window.history.replaceState({}, '', url);
            });
        });

        muat(@json($pilihan['char']), @json($pilihan['baca']));
    })();
</script>

@endsection
