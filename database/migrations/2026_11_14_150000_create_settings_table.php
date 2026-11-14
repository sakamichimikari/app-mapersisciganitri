<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->comment('Pengaturan sistem yang diubah dari panel (bukan dari .env). Satu baris per kunci.');
            $table->id();
            $table->string('key', 100)->unique()->comment('Nama pengaturan, mis. login_otp_enabled');
            $table->text('value')->nullable()->comment('Nilai dalam JSON');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete()->comment('Pengguna yang terakhir mengubah (null = dari server/CLI)');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
