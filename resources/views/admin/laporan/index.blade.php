@extends('layouts.admin')

@section('title', 'Laporan Pengguna | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · LAPORAN</span>

            <h1>Laporan Pengguna</h1>

            <p>
                Kekeliruan materi dan soal yang dilaporkan pembelajar.
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    <!-- Saringan status -->
    <div class="level-tabs">

        <a href="{{ route('admin.laporan.index') }}"
           class="level-tab {{ $status === null ? 'is-active' : '' }}">
            Semua
            <span>{{ $jumlahPerStatus->sum() }} laporan</span>
        </a>

        @foreach ($daftarStatus as $kode => $label)
            <a href="{{ route('admin.laporan.index', ['status' => $kode]) }}"
               class="level-tab {{ $status === $kode ? 'is-active' : '' }}">
                {{ $label }}
                <span>{{ $jumlahPerStatus[$kode] ?? 0 }} laporan</span>
            </a>
        @endforeach

    </div>

    @forelse ($laporan as $item)

        <div class="admin-crud-panel lapor-adm status-{{ $item->status }}">

            <div class="lapor-adm-atas">

                <div>
                    <span class="lapor-lencana">{{ $item->statusLabel() }}</span>

                    <strong>{{ $item->kategoriLabel() }}</strong>

                    <small>
                        {{ $item->user?->name ?? 'Akun terhapus' }}
                        @if ($item->user)
                            ({{ $item->user->email }})
                        @endif
                        · {{ $item->created_at->translatedFormat('j M Y, H:i') }}
                    </small>

                    @if ($item->halaman)
                        <small class="lapor-halaman">
                            Halaman: {{ $item->halaman }}
                        </small>
                    @endif
                </div>

                <form action="{{ route('admin.laporan.destroy', $item) }}"
                      method="POST"
                      onsubmit="return confirm('Hapus laporan ini?')">
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="admin-delete">Hapus</button>
                </form>

            </div>

            <p class="lapor-adm-isi">{{ $item->isi }}</p>

            <form action="{{ route('admin.laporan.update', $item) }}"
                  method="POST"
                  class="lapor-adm-form">

                @csrf
                @method('PATCH')

                <div class="admin-form-group">
                    <label for="status-{{ $item->id }}">Status</label>

                    <select id="status-{{ $item->id }}" name="status">
                        @foreach ($daftarStatus as $kode => $label)
                            <option value="{{ $kode }}"
                                    @selected($item->status === $kode)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="admin-form-group">
                    <label for="catatan-{{ $item->id }}">
                        Tanggapan untuk pelapor
                    </label>

                    <textarea id="catatan-{{ $item->id }}"
                              name="catatan"
                              rows="2"
                              maxlength="2000"
                              placeholder="Contoh: Terima kasih, artinya sudah diperbaiki.">{{ $item->catatan }}</textarea>
                </div>

                <button type="submit" class="admin-crud-button">
                    Simpan
                </button>

            </form>

        </div>

    @empty

        <div class="admin-crud-panel">
            <p class="hint">
                Belum ada laporan
                {{ $status ? 'dengan status ini' : 'dari pengguna' }}.
            </p>
        </div>

    @endforelse

</div>

@endsection
