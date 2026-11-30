{{--
    Penyaring daftar yang dipakai bersama oleh halaman
    pembelajar maupun panel admin.

    Cara pakainya pada kolom isian:
      data-cari        pemilih baris yang akan disaring
      data-cari-hasil  pemilih tempat menulis jumlah hasil
      data-cari-grup   pemilih kelompok yang ikut disembunyikan
                       kalau semua isinya tersaring
      data-cari-kosong pemilih pesan "tidak ditemukan"
      data-cari-label  kata untuk jumlah hasil, misalnya "kanji"

    Tiap baris yang disaring menyimpan kata kuncinya pada
    atribut data-cari-teks.
--}}
<script>
    (function () {
        document.querySelectorAll('[data-cari]').forEach(function (input) {

            const baris = Array.from(
                document.querySelectorAll(input.dataset.cari)
            );

            const grup = input.dataset.cariGrup
                ? Array.from(document.querySelectorAll(input.dataset.cariGrup))
                : [];

            const hasil = input.dataset.cariHasil
                ? document.querySelector(input.dataset.cariHasil)
                : null;

            const kosong = input.dataset.cariKosong
                ? document.querySelector(input.dataset.cariKosong)
                : null;

            const label = input.dataset.cariLabel || 'hasil';

            function saring() {
                const kata = input.value.trim().toLowerCase();
                let tampil = 0;

                baris.forEach(function (el) {
                    const teks = (
                        el.dataset.cariTeks || el.textContent
                    ).toLowerCase();

                    const cocok = kata === '' || teks.includes(kata);

                    el.hidden = !cocok;

                    if (cocok) tampil++;
                });

                // Kelompok yang semua isinya tersaring ikut disembunyikan
                grup.forEach(function (g) {
                    g.hidden = !g.querySelector(
                        '[data-cari-teks]:not([hidden])'
                    );
                });

                if (hasil) {
                    hasil.textContent = kata === ''
                        ? ''
                        : tampil + ' ' + label + ' cocok';
                }

                if (kosong) {
                    kosong.hidden = tampil !== 0;
                }
            }

            input.addEventListener('input', saring);

            // Tombol silang pada input type="search"
            input.addEventListener('search', saring);
        });
    })();
</script>
