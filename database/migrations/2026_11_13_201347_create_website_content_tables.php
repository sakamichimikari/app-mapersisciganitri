<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konten website publik (docs 01 §3.1, 05 §2 "Konten publik").
 * Semua dikelola dari panel admin; tidak ada yang di-hardcode.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Satu baris saja (singleton). Diisi admin; nilai awal dari data Dapodik (docs 00).
        Schema::create('school_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name')->nullable();
            $table->string('npsn', 16)->nullable();
            $table->string('status', 32)->nullable();
            $table->string('accreditation', 8)->nullable();
            $table->string('accreditation_note')->nullable();
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->string('address')->nullable();
            $table->string('village')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('whatsapp', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('logo')->nullable();
            $table->string('headmaster_name')->nullable();
            $table->string('headmaster_photo')->nullable();
            $table->text('headmaster_greeting')->nullable();
            $table->text('vision')->nullable();
            $table->longText('mission')->nullable();
            $table->longText('history')->nullable();
            $table->unsignedInteger('students_count')->nullable();
            $table->unsignedInteger('teachers_count')->nullable();
            $table->unsignedInteger('classes_count')->nullable();
            $table->string('school_hours')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('body')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('cover_alt')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'published_at']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_all_day')->default(false);
            $table->string('location')->nullable();
            $table->longText('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'starts_at']);
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body')->nullable();
            $table->boolean('is_important')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('visible_until')->nullable();
            $table->timestamps();
        });

        Schema::create('slides', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('image_alt')->nullable();
            $table->string('title')->nullable();
            $table->string('subtitle', 300)->nullable();
            $table->string('cta_label')->nullable();
            $table->string('cta_url')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 300)->nullable();
            $table->longText('body')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('show_in_menu')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Profil publik guru & tendik. Terpisah dari `users` (akun login), docs 05 §2.
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('position');
            $table->string('subject')->nullable();
            $table->string('photo')->nullable();
            $table->boolean('photo_consent')->default(false);
            $table->text('bio')->nullable();
            $table->string('group', 16)->default('guru'); // pimpinan | guru | tendik
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('spmb_infos', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year', 16); // mis. 2027/2028
            $table->boolean('is_active')->default(false);
            $table->string('intro', 500)->nullable();
            $table->json('schedule')->nullable(); // [{stage, date_label}]
            $table->json('paths')->nullable();    // [{name, quota, note}]
            $table->unsignedSmallInteger('quota')->nullable();
            $table->longText('requirements')->nullable();
            $table->json('faq')->nullable();      // [{question, answer}]
            $table->string('official_url')->nullable();
            $table->string('contact_note')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact');
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('status', 16)->default('baru'); // baru | dibaca | dibalas
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['contact_messages', 'spmb_infos', 'staff', 'pages', 'slides', 'announcements', 'events', 'posts', 'categories', 'school_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
