@props([
    // Pemilih baris yang disaring, wajib
    'target',

    'placeholder' => 'Cari…',

    // Kata untuk jumlah hasil, misalnya "kanji" atau "bab"
    'label' => 'hasil',

    // Pemilih kelompok yang ikut disembunyikan kalau kosong
    'grup' => null,

    // Pemilih pesan "tidak ditemukan"
    'kosong' => null,
])

@php
    // Tiap kotak pencarian menulis jumlah hasilnya sendiri
    $idHasil = 'cari-hasil-' . Str::random(8);
@endphp

<div {{ $attributes->merge(['class' => 'cari']) }}>

    <span class="cari-ikon" aria-hidden="true">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2.2"
             stroke-linecap="round">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="m20 20-3.8-3.8"></path>
        </svg>
    </span>

    <input type="search"
           class="cari-input"
           placeholder="{{ $placeholder }}"
           aria-label="{{ $placeholder }}"
           autocomplete="off"
           data-cari="{{ $target }}"
           data-cari-hasil="#{{ $idHasil }}"
           data-cari-label="{{ $label }}"
           @if ($grup) data-cari-grup="{{ $grup }}" @endif
           @if ($kosong) data-cari-kosong="{{ $kosong }}" @endif>

    <span class="cari-hasil" id="{{ $idHasil }}" aria-live="polite"></span>

</div>
