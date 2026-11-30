@props(['item'])

<article {{ $attributes->merge(['class' => 'testi-kartu']) }}>

    <p class="testi-bintang-tampil" aria-label="{{ $item->rating }} dari 5">
        {{ $item->bintang() }}
    </p>

    <p class="testi-isi">{{ $item->isi }}</p>

    <div class="testi-orang">

        <span class="testi-inisial">
            {{ Str::upper(Str::substr($item->user->name, 0, 1)) }}
        </span>

        <span>
            <strong>{{ $item->user->name }}</strong>
            <small>
                {{ $item->created_at->translatedFormat('F Y') }}
            </small>
        </span>

    </div>

</article>
