<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Status akun (docs 05 §2, SEC-44): akun nonaktif tidak bisa masuk panel mana pun. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->after('locked_until')->index()
                ->comment('Status akun: active (boleh masuk), suspended (dinonaktifkan operator; tidak bisa masuk panel mana pun)');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
