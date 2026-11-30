@extends('layouts.admin')

@section('title', $label . ' | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <div class="admin-crud-heading">

        <div>
            <span class="admin-eyebrow">
                SHIRUBE · {{ Str::upper($tipe) }}
            </span>

            <h1>{{ $label }}</h1>

            <p>
                @if ($tipe === 'dokkai')
                    Teks bacaan beserta pertanyaannya. Bahan yang
                    sudah dipakai akan muncul sebagai soal Dokkai
                    di halaman Kuis.
                @else
                    Rekaman percakapan beserta pertanyaannya.
                    Bahan yang sudah dipakai akan muncul sebagai
                    soal Choukai di halaman Kuis.
                @endif
            </p>
        </div>

        <a href="{{ route('admin.bahan.create', $tipe) }}"
           class="admin-crud-button">
            + Tambah Bahan
        </a>

    </div>

    <!-- Berpindah antara bacaan dan rekaman -->
    <div class="level-tabs">
        @foreach (\App\Models\ComprehensionItem::TIPE as $kode => $nama)
            <a href="{{ route('admin.bahan.index', $kode) }}"
               class="level-tab {{ $kode === $tipe ? 'is-active' : '' }}">
                {{ $nama }}
            </a>
        @endforeach
    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="admin-form-error">{{ $errors->first() }}</div>
    @endif

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">

            <h2>Daftar Bahan</h2>

            @if ($bahan->isNotEmpty())
                <x-cari target=".pustaka-adm"
                        kosong="#bahan-kosong"
                        label="bahan"
                        placeholder="Cari judul atau tingkat…" />
            @endif

        </div>

        <p class="hint cari-kosong" id="bahan-kosong" hidden>
            Tidak ada bahan yang cocok dengan pencarianmu.
        </p>

        @forelse ($bahan as $item)

            <article class="pustaka-adm {{ $item->is_published ? 'is-tayang' : '' }}"
                     data-cari-teks="{{ Str::lower(
                         $item->title . ' ' . $item->levelLabel()
                     ) }}">

                <div class="pustaka-adm-isi">

                    <div class="pustaka-adm-atas">

                        <span class="pustaka-level">
                            {{ $item->levelLabel() }}
                        </span>

                        <span class="lapor-lencana">
                            {{ $item->is_published
                                ? 'Dipakai di kuis'
                                : 'Belum dipakai' }}
                        </span>

                    </div>

                    <h3>{{ $item->title }}</h3>

                    <small>
                        {{ $item->questions_count }} soal
                        @if ($item->adalahChoukai())
                            · {{ $item->audio_name ?? 'rekaman belum ada' }}
                        @else
                            · {{ Str::limit(strip_tags($item->body), 70) }}
                        @endif
                        · urutan {{ $item->sort_order }}
                    </small>

                </div>

                <div class="admin-actions">

                    <a href="{{ route('admin.bahan.edit', [$tipe, $item]) }}"
                       class="admin-edit">
                        Kelola
                    </a>

                    <form action="{{ route('admin.bahan.toggle', [$tipe, $item]) }}"
                          method="POST">
                        @csrf
                        @method('PATCH')

                        <button type="submit" class="admin-edit">
                            {{ $item->is_published ? 'Tarik' : 'Pakai di kuis' }}
                        </button>
                    </form>

                    <form action="{{ route('admin.bahan.destroy', [$tipe, $item]) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus bahan ini beserta soalnya?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="admin-delete">Hapus</button>
                    </form>

                </div>

            </article>

        @empty

            <p class="hint">
                Belum ada bahan. Mulai dengan menekan
                <strong>Tambah Bahan</strong>.
            </p>

        @endforelse

    </div>

</div>

@endsection
