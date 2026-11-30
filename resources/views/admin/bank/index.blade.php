@extends('layouts.admin')

@section('title', 'Bank Soal JLPT | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <div class="admin-crud-heading">

        <div>
            <span class="admin-eyebrow">SHIRUBE · BANK SOAL</span>

            <h1>Bank Soal JLPT</h1>

            <p>
                Soal bergaya ujian yang kamu tulis sendiri, berdiri
                sendiri tanpa terikat bab Minna. Dipakai di Kuis
                lewat pilihan sumber <strong>Bank Soal JLPT</strong>.
            </p>
        </div>

        <div class="admin-actions">

            <a href="{{ route('admin.bank.impor.form', [
                    'level' => $level,
                    'bagian' => $bagian,
               ]) }}"
               class="admin-edit">
                Impor Banyak Soal
            </a>

            <a href="{{ route('admin.bank.create', [
                    'level' => $level,
                    'bagian' => $bagian,
               ]) }}"
               class="admin-crud-button">
                + Soal Baru
            </a>

        </div>

    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    <!-- Pilih tingkat -->
    <div class="level-tabs">
        @foreach (\App\Models\JlptQuestion::LEVELS as $kode => $nama)
            <a href="{{ route('admin.bank.index', ['level' => $kode]) }}"
               class="level-tab {{ $kode === $level ? 'is-active' : '' }}">
                {{ $nama }}
                <span>{{ $jumlahTotal[$kode] ?? 0 }} soal</span>
            </a>
        @endforeach
    </div>

    <!-- Pilih bagian -->
    <div class="level-tabs" style="margin-top: 10px;">

        <a href="{{ route('admin.bank.index', ['level' => $level]) }}"
           class="level-tab {{ $bagian ? '' : 'is-active' }}">
            Semua bagian
        </a>

        @foreach (\App\Models\JlptQuestion::BAGIAN as $kode => $nama)
            <a href="{{ route('admin.bank.index', [
                    'level' => $level,
                    'bagian' => $kode,
               ]) }}"
               class="level-tab {{ $kode === $bagian ? 'is-active' : '' }}">
                {{ $nama }}
                <span>{{ $jumlah[$kode] ?? 0 }} soal</span>
            </a>
        @endforeach

    </div>

    <div class="admin-crud-panel" style="margin-top: 18px;">

        <div class="admin-crud-panel-heading">

            <h2>Daftar Soal</h2>

            @if ($soal->isNotEmpty())
                <x-cari target=".bank-soal"
                        kosong="#bank-kosong"
                        label="soal"
                        placeholder="Cari isi soal atau jawaban…" />
            @endif

        </div>

        <p class="hint cari-kosong" id="bank-kosong" hidden>
            Tidak ada soal yang cocok dengan pencarianmu.
        </p>

        @forelse ($soal as $item)

            <article class="pustaka-adm bank-soal
                        {{ $item->is_published ? 'is-tayang' : '' }}"
                     data-cari-teks="{{ Str::lower(
                         $item->question . ' ' . implode(' ', $item->options)
                     ) }}">

                <div class="pustaka-adm-isi">

                    <div class="pustaka-adm-atas">

                        <span class="pustaka-kategori">
                            {{ $item->bagianLabel() }}
                        </span>

                        <span class="lapor-lencana">
                            {{ $item->is_published
                                ? 'Dipakai di kuis'
                                : 'Ditarik' }}
                        </span>

                    </div>

                    @if ($item->instruksi)
                        <small>{{ $item->instruksi }}</small>
                    @endif

                    <h3>{{ $item->question }}</h3>

                    <ol class="bahan-pilihan">
                        @foreach ($item->options as $i => $pilihan)
                            <li class="{{ $i === $item->answer_index
                                    ? 'is-kunci' : '' }}">
                                {{ $pilihan }}
                                @if ($i === $item->answer_index)
                                    <span>kunci</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>

                    @if ($item->explanation)
                        <small>{{ $item->explanation }}</small>
                    @endif

                </div>

                <div class="admin-actions">

                    <a href="{{ route('admin.bank.edit', $item) }}"
                       class="admin-edit">
                        Ubah
                    </a>

                    <form action="{{ route('admin.bank.toggle', $item) }}"
                          method="POST">
                        @csrf
                        @method('PATCH')

                        <button type="submit" class="admin-edit">
                            {{ $item->is_published ? 'Tarik' : 'Pakai' }}
                        </button>
                    </form>

                    <form action="{{ route('admin.bank.destroy', $item) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus soal ini?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="admin-delete">Hapus</button>
                    </form>

                </div>

            </article>

        @empty

            <p class="hint">
                Belum ada soal untuk pilihan ini. Tekan
                <strong>Soal Baru</strong> untuk menulis yang pertama.
            </p>

        @endforelse

    </div>

</div>

@endsection
