@extends('layouts.admin')

@section('title', 'Perpustakaan | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <div class="admin-crud-heading">

        <div>
            <span class="admin-eyebrow">SHIRUBE · PERPUSTAKAAN</span>

            <h1>Koleksi Perpustakaan</h1>

            <p>
                Unggah buku dalam bentuk PDF atau EPUB.
                Hanya buku yang ditayangkan muncul di
                halaman pengguna.
            </p>
        </div>

        <a href="{{ route('admin.pustaka.create') }}"
           class="admin-crud-button">
            + Unggah Buku
        </a>

    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    <div class="prog-angka">

        <div class="prog-angka-sel">
            <strong>{{ $buku->count() }}</strong>
            <span>Buku terunggah</span>
        </div>

        <div class="prog-angka-sel">
            <strong>{{ $jumlahTerbit }}</strong>
            <span>Tayang di perpustakaan</span>
        </div>

        <div class="prog-angka-sel">
            <strong>
                {{ $totalUkuran >= 1048576
                    ? round($totalUkuran / 1048576, 1) . ' MB'
                    : round($totalUkuran / 1024) . ' KB' }}
            </strong>
            <span>Ruang terpakai</span>
        </div>

        <div class="prog-angka-sel">
            <strong>{{ $buku->sum('opens') }}</strong>
            <span>Total dibuka</span>
        </div>

    </div>

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">

            <h2>Semua Buku</h2>

            @if ($buku->isNotEmpty())
                <x-cari target=".pustaka-adm"
                        kosong="#pustaka-adm-kosong"
                        label="buku"
                        placeholder="Cari judul, penulis, kelompok…" />
            @endif

        </div>

        <p class="hint cari-kosong" id="pustaka-adm-kosong" hidden>
            Tidak ada buku yang cocok dengan pencarianmu.
        </p>

        @forelse ($buku as $item)

            <article class="pustaka-adm {{ $item->is_published ? 'is-tayang' : '' }}"
                     data-cari-teks="{{ Str::lower(
                         $item->title . ' '
                         . $item->author . ' '
                         . $item->kategoriLabel() . ' '
                         . $item->levelLabel() . ' '
                         . $item->file_name
                     ) }}">

                <div class="pustaka-adm-isi">

                    <div class="pustaka-adm-atas">

                        <span class="pustaka-kategori">
                            {{ $item->kategoriLabel() }}
                        </span>

                        @if ($item->levelLabel())
                            <span class="pustaka-level">
                                {{ $item->levelLabel() }}
                            </span>
                        @endif

                        <span class="lapor-lencana">
                            {{ $item->is_published
                                ? 'Tayang di perpustakaan'
                                : 'Belum tayang' }}
                        </span>

                    </div>

                    <h3>{{ $item->title }}</h3>

                    @if ($item->author)
                        <p class="pustaka-penulis">{{ $item->author }}</p>
                    @endif

                    @if ($item->description)
                        <p class="pustaka-ringkas">{{ $item->description }}</p>
                    @endif

                    <small>
                        {{ $item->jenis() }} ·
                        {{ $item->ukuran() }} ·
                        {{ $item->file_name }} ·
                        dibuka {{ $item->opens }}×
                        · urutan {{ $item->sort_order }}
                    </small>

                </div>

                <div class="admin-actions">

                    <a href="{{ route('admin.pustaka.edit', $item) }}"
                       class="admin-edit">
                        Edit
                    </a>

                    <form action="{{ route('admin.pustaka.toggle', $item) }}"
                          method="POST">
                        @csrf
                        @method('PATCH')

                        <button type="submit" class="admin-edit">
                            {{ $item->is_published ? 'Sembunyikan' : 'Tayangkan' }}
                        </button>
                    </form>

                    <form action="{{ route('admin.pustaka.destroy', $item) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus buku ini beserta berkasnya?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="admin-delete">Hapus</button>
                    </form>

                </div>

            </article>

        @empty

            <p class="hint">
                Belum ada buku. Mulai dengan menekan
                <strong>Unggah Buku</strong>.
            </p>

        @endforelse

    </div>

</div>

@endsection
