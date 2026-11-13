<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Konten website v1.1 (Fase 5c): galeri, prestasi, ekstrakurikuler, unduhan dokumen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->date('taken_on')->nullable();
            $table->json('photos')->nullable(); // path di disk public, urut sesuai tampilan
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'taken_on']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('title');                // Juara 1 Lomba Pidato Bahasa Sunda
            $table->string('slug')->unique();
            $table->string('level', 16);            // sekolah | kecamatan | kota | provinsi | nasional | internasional
            $table->string('achiever')->nullable(); // nama siswa/tim (hanya bila orang tua setuju)
            $table->string('organizer')->nullable();
            $table->date('achieved_on');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'achieved_on']);
        });

        Schema::create('extracurriculars', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->longText('description')->nullable();
            $table->string('schedule')->nullable(); // Jumat, 14.00–15.30
            $table->string('coach')->nullable();
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 32)->default('umum');
            $table->text('description')->nullable();
            $table->string('file');
            $table->string('original_name')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'category']);
        });
    }

    public function down(): void
    {
        foreach (['documents', 'extracurriculars', 'achievements', 'albums'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
