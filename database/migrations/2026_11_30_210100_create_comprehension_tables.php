<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dokkai (bacaan) dan choukai (menyimak) berbentuk sama:
     * satu bahan — teks atau rekaman — lalu beberapa soal
     * pilihan ganda yang menanyakan isinya.
     */
    public function up(): void
    {
        Schema::create('comprehension_items', function (Blueprint $table) {
            $table->id();

            // dokkai atau choukai
            $table->string('type', 10)->index();

            $table->string('level', 4)->index();

            $table->string('title');

            // Teks bacaan untuk dokkai
            $table->text('body')->nullable();

            // Rekaman untuk choukai
            $table->string('audio_path')->nullable();
            $table->string('audio_name')->nullable();
            $table->unsignedBigInteger('audio_size')->nullable();
            $table->string('audio_mime', 100)->nullable();

            // Naskah rekaman, ditampilkan setelah dijawab
            $table->text('transcript')->nullable();

            $table->boolean('is_published')->default(false);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });

        Schema::create('comprehension_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('comprehension_item_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->text('question');

            $table->json('options');

            $table->unsignedTinyInteger('answer_index');

            $table->text('explanation')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprehension_questions');
        Schema::dropIfExists('comprehension_items');
    }
};
