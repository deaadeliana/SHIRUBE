@extends('layouts.admin')

@section('title', 'Testimoni | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · TESTIMONI</span>

            <h1>Testimoni Pengguna</h1>

            <p>
                Testimoni baru tidak langsung tayang.
                Tinjau dulu sebelum muncul di beranda.
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    @if ($jumlahMenunggu > 0)
        <div class="admin-form-error">
            {{ $jumlahMenunggu }} testimoni menunggu ditinjau.
        </div>
    @endif

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">
            <h2>Semua Testimoni</h2>
            <span>{{ $testimoni->count() }} testimoni</span>
        </div>

        @forelse ($testimoni as $item)

            <article class="testi-adm {{ $item->is_published ? 'is-tayang' : '' }}">

                <div class="testi-adm-isi">

                    <div class="testi-adm-atas">
                        <span class="testi-bintang-tampil">
                            {{ $item->bintang() }}
                        </span>

                        <span class="lapor-lencana">
                            {{ $item->is_published
                                ? 'Tayang di beranda'
                                : 'Menunggu tinjauan' }}
                        </span>
                    </div>

                    <p>{{ $item->isi }}</p>

                    <small>
                        {{ $item->user?->name ?? 'Akun terhapus' }}
                        · {{ $item->created_at->translatedFormat('j M Y') }}
                    </small>

                </div>

                <div class="admin-actions">

                    <form action="{{ route('admin.testimoni.toggle', $item) }}"
                          method="POST">
                        @csrf
                        @method('PATCH')

                        <button type="submit" class="admin-edit">
                            {{ $item->is_published ? 'Sembunyikan' : 'Tayangkan' }}
                        </button>
                    </form>

                    <form action="{{ route('admin.testimoni.destroy', $item) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus testimoni ini?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="admin-delete">Hapus</button>
                    </form>

                </div>

            </article>

        @empty

            <p class="hint">Belum ada testimoni dari pengguna.</p>

        @endforelse

    </div>

</div>

@endsection
