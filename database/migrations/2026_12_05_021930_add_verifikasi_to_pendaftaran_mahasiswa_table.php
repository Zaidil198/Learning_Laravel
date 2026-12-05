<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use function Laravel\Prompts\table;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pendaftaran_mahasiswa', function (Blueprint $table): void {
            $table->text('catatan_verifikasi')->nullable()->after('status');
            $table->foreignId('diverifikasi_oleh')->nullable()->after('catatan_verifikasi')->constrained('users')->onDelete();
            $table->timestamp('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
        });

        Schema::table('kelas', function (Blueprint $table): void {
            $table->string('kode_nim', 2)->nullable()->after('nama_kelas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pendaftaran_mahasiswa', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['catatan_verifikasi', 'diverifikasi_pada']);
        });

        Schema::table('kelas', function (Blueprint $table): void {
            $table->dropColumn('kode_nim');
        });
    }
};
