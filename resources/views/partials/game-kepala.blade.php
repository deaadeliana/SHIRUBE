{{--
    Kepala halaman permainan.

    Dibuat ringkas, bukan banner besar, supaya papan
    permainannya langsung terlihat tanpa menggulir.

    Dibutuhkan: $judul, $deskripsi, $jenis, $daftarJenis
--}}

<div class="game-kepala">

    <div class="game-kepala-judul">
        <h1>{{ $judul }}</h1>
        <p>{{ $deskripsi }}</p>
    </div>

    <nav class="game-kepala-tab" aria-label="Pilih permainan">
        @foreach ($daftarJenis as $kode => $info)
            <a href="{{ route('game', ['jenis' => $kode]) }}"
               class="game-tab {{ $kode === $jenis ? 'is-active' : '' }}"
               @if ($kode === $jenis) aria-current="page" @endif>
                <span aria-hidden="true">{{ $info['lambang'] }}</span>
                {{ $info['nama'] }}
            </a>
        @endforeach
    </nav>

</div>
