<?php

namespace App\Data;

/**
 * Kata-kata dasar yang punya gambar jelas.
 *
 * Dipakai permainan "Tebak Gambar". Gambarnya memakai emoji
 * supaya berwarna, ringan, dan bebas dari urusan hak cipta.
 *
 * Tiap baris: [gambar, tulisan Jepang, cara baca, arti].
 */
class GambarKata
{
    public const KELOMPOK = [
        'hewan' => 'Hewan',
        'makanan' => 'Makanan dan Minuman',
        'alam' => 'Alam',
        'benda' => 'Benda Sehari-hari',
        'tempat' => 'Tempat',
        'tubuh' => 'Anggota Badan',
    ];

    public const DAFTAR = [

        'hewan' => [
            ['🐱', 'ねこ', 'neko', 'Kucing'],
            ['🐶', 'いぬ', 'inu', 'Anjing'],
            ['🐦', 'とり', 'tori', 'Burung'],
            ['🐟', 'さかな', 'sakana', 'Ikan'],
            ['🐴', 'うま', 'uma', 'Kuda'],
            ['🐷', 'ぶた', 'buta', 'Babi'],
            ['🐮', 'うし', 'ushi', 'Sapi'],
            ['🐯', 'とら', 'tora', 'Harimau'],
            ['🐻', 'くま', 'kuma', 'Beruang'],
            ['🐘', 'ぞう', 'zou', 'Gajah'],
            ['🐵', 'さる', 'saru', 'Monyet'],
            ['🐰', 'うさぎ', 'usagi', 'Kelinci'],
        ],

        'makanan' => [
            ['🥚', 'たまご', 'tamago', 'Telur'],
            ['🍞', 'パン', 'pan', 'Roti'],
            ['🍚', 'ごはん', 'gohan', 'Nasi'],
            ['🍖', 'にく', 'niku', 'Daging'],
            ['🍎', 'りんご', 'ringo', 'Apel'],
            ['🍊', 'みかん', 'mikan', 'Jeruk'],
            ['🍌', 'バナナ', 'banana', 'Pisang'],
            ['🍇', 'ぶどう', 'budou', 'Anggur'],
            ['🍓', 'いちご', 'ichigo', 'Stroberi'],
            ['🍉', 'すいか', 'suika', 'Semangka'],
            ['🥕', 'にんじん', 'ninjin', 'Wortel'],
            ['💧', 'みず', 'mizu', 'Air'],
            ['🍵', 'おちゃ', 'ocha', 'Teh'],
            ['☕', 'コーヒー', 'koohii', 'Kopi'],
            ['🥛', 'ぎゅうにゅう', 'gyuunyuu', 'Susu'],
        ],

        'alam' => [
            ['⛰️', 'やま', 'yama', 'Gunung'],
            ['🌊', 'うみ', 'umi', 'Laut'],
            ['🌳', 'き', 'ki', 'Pohon'],
            ['🌸', 'はな', 'hana', 'Bunga'],
            ['🌙', 'つき', 'tsuki', 'Bulan'],
            ['⭐', 'ほし', 'hoshi', 'Bintang'],
            ['❄️', 'ゆき', 'yuki', 'Salju'],
            ['🌧️', 'あめ', 'ame', 'Hujan'],
            ['☀️', 'たいよう', 'taiyou', 'Matahari'],
        ],

        'benda' => [
            ['📖', 'ほん', 'hon', 'Buku'],
            ['👜', 'かばん', 'kaban', 'Tas'],
            ['⏰', 'とけい', 'tokei', 'Jam'],
            ['🚗', 'くるま', 'kuruma', 'Mobil'],
            ['🚆', 'でんしゃ', 'densha', 'Kereta'],
            ['✈️', 'ひこうき', 'hikouki', 'Pesawat'],
            ['🚲', 'じてんしゃ', 'jitensha', 'Sepeda'],
            ['☂️', 'かさ', 'kasa', 'Payung'],
            ['🪑', 'いす', 'isu', 'Kursi'],
            ['📞', 'でんわ', 'denwa', 'Telepon'],
            ['🔑', 'かぎ', 'kagi', 'Kunci'],
            ['👟', 'くつ', 'kutsu', 'Sepatu'],
            ['🧢', 'ぼうし', 'boushi', 'Topi'],
            ['👓', 'めがね', 'megane', 'Kacamata'],
            ['📺', 'テレビ', 'terebi', 'Televisi'],
            ['📷', 'カメラ', 'kamera', 'Kamera'],
        ],

        'tempat' => [
            ['🏠', 'いえ', 'ie', 'Rumah'],
            ['🏫', 'がっこう', 'gakkou', 'Sekolah'],
            ['🏥', 'びょういん', 'byouin', 'Rumah sakit'],
            ['🏦', 'ぎんこう', 'ginkou', 'Bank'],
            ['🚉', 'えき', 'eki', 'Stasiun'],
        ],

        'tubuh' => [
            ['✋', 'て', 'te', 'Tangan'],
            ['👁️', 'め', 'me', 'Mata'],
            ['👂', 'みみ', 'mimi', 'Telinga'],
            ['👄', 'くち', 'kuchi', 'Mulut'],
            ['🦶', 'あし', 'ashi', 'Kaki'],
        ],
    ];

    /**
     * Seluruh kata, atau satu kelompok saja.
     *
     * @return array<int, array{gambar: string, jepang: string,
     *     baca: string, arti: string}>
     */
    public static function ambil(?string $kelompok = null): array
    {
        $sumber = $kelompok !== null
            && array_key_exists($kelompok, self::DAFTAR)
                ? [self::DAFTAR[$kelompok]]
                : array_values(self::DAFTAR);

        $hasil = [];

        foreach ($sumber as $daftar) {
            foreach ($daftar as [$gambar, $jepang, $baca, $arti]) {
                $hasil[] = [
                    'gambar' => $gambar,
                    'jepang' => $jepang,
                    'baca' => $baca,
                    'arti' => $arti,
                ];
            }
        }

        return $hasil;
    }

    /**
     * Jumlah kata pada tiap kelompok.
     *
     * @return array<string, int>
     */
    public static function jumlah(): array
    {
        $hasil = [];

        foreach (self::DAFTAR as $kunci => $daftar) {
            $hasil[$kunci] = count($daftar);
        }

        return $hasil;
    }
}
