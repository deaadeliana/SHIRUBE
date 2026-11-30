{{-- Pemilih jenis permainan dan bahannya --}}

<div class="level-tabs" style="margin-top: 22px;">
    @foreach ($daftarJenis as $kode => $info)
        <a href="{{ route('game', ['jenis' => $kode, 'mode' => $mode]) }}"
           class="level-tab {{ $kode === $jenis ? 'is-active' : '' }}">
            {{ $info['lambang'] }} {{ $info['nama'] }}
            <span>{{ $info['keterangan'] }}</span>
        </a>
    @endforeach
</div>

<div class="level-tabs" style="margin-top: 10px;">
    @foreach ($daftarMode as $kode => $info)
        <a href="{{ route('game', ['jenis' => $jenis, 'mode' => $kode]) }}"
           class="level-tab {{ $kode === $mode ? 'is-active' : '' }}">
            {{ $info['lambang'] }} {{ $info['nama'] }}
        </a>
    @endforeach
</div>
