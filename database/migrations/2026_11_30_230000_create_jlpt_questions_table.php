<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bank soal JLPT: soal karangan bergaya ujian, berdiri
     * sendiri dan tidak terikat bab Minna no Nihongo.
     *
     * Dokkai dan choukai tidak di sini karena perlu bahan
     * bacaan atau rekaman; keduanya memakai comprehension_items.
     */
    public function up(): void
    {
        Schema::create('jlpt_questions', function (Blueprint $table) {
            $table->id();

            $table->string('level', 4)->index();

            // moji, goi, atau bunpou
            $table->string('bagian', 10)->index();

            // Kalimat pengantar, misalnya "Isi bagian kosong"
            $table->string('instruksi')->nullable();

            $table->text('question');

            $table->json('options');

            $table->unsignedTinyInteger('answer_index');

            $table->text('explanation')->nullable();

            $table->boolean('is_published')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['level', 'bagian', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jlpt_questions');
    }
};
