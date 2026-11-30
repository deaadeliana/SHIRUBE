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
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('course_id')
                ->constrained('courses')
                ->restrictOnDelete();

            $table->foreignId('chapter_id')
                ->nullable()
                ->constrained('chapters')
                ->restrictOnDelete();

            $table->string('title');
            $table->string('slug');
            $table->string('type');

            $table->longText('content')->nullable();

            $table->unsignedInteger('sort_order')
                ->default(0);

            $table->boolean('is_published')
                ->default(false);

            $table->timestamps();

            $table->unique(['course_id', 'slug']);
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
