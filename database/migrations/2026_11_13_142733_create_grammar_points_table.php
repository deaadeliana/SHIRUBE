<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

    public function up(): void
    {
        Schema::create('grammar_points', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lesson_id')
                ->constrained('lessons')
                ->restrictOnDelete();

            $table->string('pattern');
            $table->text('explanation');

            $table->text('example_japanese')->nullable();
            $table->text('example_romaji')->nullable();
            $table->text('example_meaning')->nullable();

            $table->unsignedInteger('sort_order')
                ->default(0);

            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grammar_points');
    }
};
