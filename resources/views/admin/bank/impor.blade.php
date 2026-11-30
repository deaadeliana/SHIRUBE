@extends('layouts.admin')

@section('title', 'Impor Soal | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.bank.index', [
            'level' => $level,
            'bagian' => $bagian,
       ]) }}"
       class="admin-back-link">
        ← Kembali ke Bank Soal
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · BANK SOAL</span>

            <h1>Impor Banyak Soal</h1>

            <p>
                Ketik ulang soalmu dari PDF ke sini sekaligus,
                tanpa membuka formulir satu per satu.
            </p>
        </div>
    </div>

    <div class="admin-petunjuk">
        <div>
            <strong>Cara menulisnya</strong>

            <p>
                Satu soal dipisahkan <strong>baris kosong</strong>.
                Di dalam satu soal: baris pertama pertanyaannya,
                baris berikutnya pilihan jawaban, dan jawaban yang
                benar diberi tanda <code>*</code> di depan.
                Baris berawalan <code>&gt;</code> jadi instruksi,
                berawalan <code>#</code> jadi penjelasan.
            </p>
        </div>
    </div>

    <div class="admin-crud-panel admin-grammar-form">

        @if ($errors->any())
            <div class="admin-form-error">
                <strong>Ada yang perlu dibetulkan:</strong>
                <ul>
                    @foreach ($errors->all() as $galat)
                        <li>{{ $galat }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.bank.impor') }}" method="POST">

            @csrf

            <div class="admin-form-group">
                <label for="level">Tingkat *</label>

                <select id="level" name="level" required>
                    @foreach (\App\Models\JlptQuestion::LEVELS as $kode => $nama)
                        <option value="{{ $kode }}"
                                @selected(old('level', $level) === $kode)>
                            {{ $nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="admin-form-group">
                <label for="bagian">Bagian *</label>

                <select id="bagian" name="bagian" required>
                    @foreach (\App\Models\JlptQuestion::BAGIAN as $kode => $nama)
                        <option value="{{ $kode }}"
                                @selected(old('bagian', $bagian) === $kode)>
                            {{ $nama }}
                        </option>
                    @endforeach
                </select>

                <small class="admin-form-hint">
                    Semua soal dalam satu tempelan masuk ke tingkat
                    dan bagian yang sama.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="teks">Soal *</label>

                <textarea id="teks"
                          name="teks"
                          rows="18"
                          class="admin-teks-kode"
                          required
                          placeholder="&gt; Pilih kata yang tepat.&#10;わたしは まいあさ コーヒー ＿ のみます。&#10;*を&#10;が&#10;に&#10;で&#10;# Partikel を menandai objek.&#10;&#10;やまださんは がくせい ＿ です。&#10;*じゃ ありません&#10;く ない&#10; では ない&#10;ありません">{{ old('teks') }}</textarea>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-crud-button">
                    Baca dan Simpan
                </button>

                <a href="{{ route('admin.bank.index', [
                        'level' => $level,
                        'bagian' => $bagian,
                   ]) }}"
                   class="admin-cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

    <div class="admin-crud-panel">

        <h2>Contoh</h2>

        <pre class="admin-contoh-kode">&gt; Pilih kata yang tepat.
わたしは まいあさ コーヒー ＿ のみます。
*を
が
に
で
# Partikel を menandai objek kalimat.

つくえの うえに ほんが ＿ あります。
いちまい
*いっさつ
いっぽん
ひとつ</pre>

        <p class="hint" style="margin-top: 12px;">
            Contoh di atas menghasilkan dua soal. Yang pertama
            punya instruksi dan penjelasan, yang kedua tidak.
        </p>

    </div>

</div>

@endsection
