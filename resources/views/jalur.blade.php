@extends('layouts.app')

@section('title', $course->name . ' | SHIRUBE')

@section('content')

<div class="learning-page">

    <a href="{{ route('materi') }}" class="back-link">
        ← Kembali ke Pilihan Materi
    </a>

    <section class="learning-banner">

        <span>SHIRUBE · 日本語能力試験</span>

        <h1>{{ $course->name }}</h1>

        <p>{{ $course->description }}</p>

    </section>

    <section class="learning-section">

        <div class="learning-heading">
            <h2>Cakupan Materi</h2>
            <p>
                Bagian ini sedang disusun. Sementara itu,
                materi Minna no Nihongo sudah dapat dipelajari.
            </p>
        </div>

        <div class="learning-grid">

            @foreach ($daftar as $item)

                <article class="learning-card">

                    <div class="learning-symbol biru">
                        {{ sprintf('%02d', $loop->iteration) }}
                    </div>

                    <h3>{{ $item }}</h3>

                    <p>Materi sedang dalam pengembangan.</p>

                    <span class="learning-disabled">
                        Segera Hadir
                    </span>

                </article>

            @endforeach

        </div>

    </section>

</div>

@endsection
