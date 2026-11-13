<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom MFA bawaan Filament v4 (lihat docs 05 §1a, 06 §2).
 *
 * - has_email_authentication: default TRUE, karena semua user wajib OTP email (keputusan #11).
 * - app_authentication_secret / recovery_codes: TOTP + kode pemulihan, wajib untuk Super Admin.
 *   Disimpan terenkripsi (cast `encrypted` dari trait Filament), sehingga kolom bertipe text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('has_email_authentication')->default(true)->after('password');
            $table->text('app_authentication_secret')->nullable()->after('has_email_authentication');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'has_email_authentication',
                'app_authentication_secret',
                'app_authentication_recovery_codes',
            ]);
        });
    }
};
