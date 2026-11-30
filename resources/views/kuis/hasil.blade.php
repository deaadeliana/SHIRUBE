@extends('layouts.app')

@section('title', 'Hasil Kuis | SHIRUBE')

@section('content')

@php
    $nilai = $hasil['nilai'];

    $pesan = match (true) {
        $nilai === 100 => '満点！ Sempurna.',
        $nilai >= 80 => 'すごい！ Hasilmu bagus.',
        $nilai >= 60 => 'よくがんばりました。Sedikit lagi.',
        default => 'まだまだ。Ulangi materinya, lalu coba lagi.',
    };

    $salah = collect($hasil['rincian'])->where('tepat', false);
@endphp

<div class="learning-page">

    <section class="kuis-hasil-hero
        {{ $nilai >= 70 ? 'is-good' : 'is-low' }}">

        <span>{{ $jenisLabel }} · {{ $hasil['sumber'] }}</span>

        <div class="kuis-hasil-nilai">{{ $nilai }}</div>

        <h1>{{ $pesan }}</h1>

        <p>
            {{ $hasil['benar'] }} benar dari {{ $hasil['total'] }} soal
            · rentetan terpanjang {{ $hasil['rentetan'] }}
        </p>

        @if (! empty($hasil['tersimpan']))
            <p class="kuis-hasil-simpan">
                Tersimpan di
                <a href="{{ route('progres') }}">progres belajarmu</a>.
            </p>
        @elseif (auth()->guest())
            <p class="kuis-hasil-simpan">
                <a href="{{ route('login') }}">Masuk</a>
                untuk menyimpan nilai kuis.
            </p>
        @endif

    </section>

    <section class="learning-section">

        <div class="quiz-actions">

            <form method="POST" action="{{ route('kuis.mulai') }}">
                @csrf

                @foreach ($hasil['pengaturan'] as $nama => $isi)
                    <input type="hidden"
                           name="{{ $nama }}"
                           value="{{ $isi }}">
                @endforeach

                <button type="submit" class="btn-primary">
                    Ulangi dengan pengaturan sama
                </button>
            </form>

            <a href="{{ route('kuis') }}" class="quiz-reset">
                Ganti pengaturan
            </a>

        </div>

    </section>

    <section class="learning-section">

        <div class="learning-heading">
            <h2>Tinjau Jawaban</h2>

            <p>
                @if ($salah->isEmpty())
                    Semua soal kamu jawab dengan benar.
                @else
                    {{ $salah->count() }} soal masih perlu diulang.
                @endif
            </p>
        </div>

        <div class="kuis-tinjau">

            @foreach ($hasil['rincian'] as $baris)

                <article class="kuis-tinjau-item
                    {{ $baris['tepat'] ? 'is-benar' : 'is-salah' }}">

                    <div class="kuis-tinjau-soal">
                        <strong>{{ $baris['prompt'] }}</strong>

                        @if ($baris['hint'])
                            <small>{{ $baris['hint'] }}</small>
                        @endif

                        @if ($baris['catatan'])
                            <small class="kuis-tinjau-catatan">
                                {{ $baris['catatan'] }}
                            </small>
                        @endif

                        @if (! empty($baris['contoh']))
                            <small class="kuis-tinjau-catatan">
                                Contoh: {{ $baris['contoh'] }}
                            </small>
                        @endif
                    </div>

                    <div class="kuis-tinjau-jawab">

                        <span class="kuis-tinjau-kunci">
                            {{ $baris['kunci'] }}
                        </span>

                        @unless ($baris['tepat'])
                            <small>
                                Jawabanmu:
                                {{ $baris['dijawab'] ?? 'dilewati' }}
                            </small>
                        @endunless

                    </div>

                </article>

            @endforeach

        </div>

    </section>

</div>

@endsection
