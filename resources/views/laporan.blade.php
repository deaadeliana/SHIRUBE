@extends('layouts.app')

@section('title', 'Lapor Kesalahan | SHIRUBE')

@section('content')

<div class="page">

    <section class="hero">

        <span class="hero-eyebrow">SHIRUBE · ほうこく</span>

        <h1>Lapor Kesalahan</h1>

        <p>
            Menemukan arti yang keliru, soal yang jawabannya salah,
            atau halaman yang rusak? Beri tahu kami supaya bisa
            segera diperbaiki.
        </p>

    </section>

    @if (session('success'))
        <div class="admin-success" style="margin-top: 24px;">
            {{ session('success') }}
        </div>
    @endif

    <div class="lapor-kolom">

        <!-- Formulir -->
        <section class="panel">

            <h2>Tulis Laporan</h2>

            <p class="hint" style="margin-bottom: 18px;">
                Semakin jelas keterangannya, semakin cepat
                kami menemukan masalahnya.
            </p>

            @if ($errors->any())
                <div class="admin-form-error">
                    <ul>
                        @foreach ($errors->all() as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('laporan.store') }}" method="POST">

                @csrf

                <div class="admin-form-group">
                    <label for="kategori">Bagian apa? *</label>

                    <select id="kategori" name="kategori" required>
                        @foreach ($kategori as $kode => $label)
                            <option value="{{ $kode }}"
                                    @selected(old('kategori', $kategoriAwal) === $kode)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="admin-form-group">
                    <label for="halaman">Halamannya yang mana?</label>

                    <input type="text"
                           id="halaman"
                           name="halaman"
                           value="{{ old('halaman', $halamanAwal) }}"
                           placeholder="Contoh: Bab 7 — Alat dan Pemberian"
                           maxlength="255">

                    <p class="admin-material-note">
                        Boleh ditulis nama babnya, atau disalin
                        dari bilah alamat.
                    </p>
                </div>

                <div class="admin-form-group">
                    <label for="isi">Apa yang salah? *</label>

                    <textarea id="isi"
                              name="isi"
                              rows="6"
                              maxlength="2000"
                              placeholder="Contoh: Pada Bab 7, arti kata かします tertulis meminjam, seharusnya meminjamkan."
                              required>{{ old('isi') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Kirim Laporan
                </button>

            </form>

        </section>

        <!-- Laporan sendiri -->
        <section class="panel">

            <h2>Laporanmu</h2>

            <p class="hint" style="margin-bottom: 18px;">
                {{ $laporan->count() }} laporan terkirim.
                Tanggapan pengelola muncul di sini.
            </p>

            @forelse ($laporan as $item)

                <article class="lapor-item status-{{ $item->status }}">

                    <div class="lapor-item-atas">
                        <span class="lapor-lencana">
                            {{ $item->statusLabel() }}
                        </span>

                        <small>
                            {{ $item->created_at->translatedFormat('j M Y') }}
                        </small>
                    </div>

                    <strong>{{ $item->kategoriLabel() }}</strong>

                    @if ($item->halaman)
                        <small class="lapor-halaman">{{ $item->halaman }}</small>
                    @endif

                    <p>{{ $item->isi }}</p>

                    @if ($item->catatan)
                        <div class="lapor-tanggapan">
                            <small>Tanggapan pengelola</small>
                            <p>{{ $item->catatan }}</p>
                        </div>
                    @endif

                </article>

            @empty

                <p class="hint">
                    Belum ada laporan. Kalau menemukan kekeliruan,
                    tulis di formulir sebelah.
                </p>

            @endforelse

        </section>

    </div>

</div>

@endsection
