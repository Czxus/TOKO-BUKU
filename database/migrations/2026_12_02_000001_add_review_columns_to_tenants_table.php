<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak peninjauan pendaftaran toko mitra oleh Admin Platform.
 * Status tetap memakai enum yang ada: inactive = menunggu persetujuan,
 * active = disetujui, suspended = ditolak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->foreignId('ditinjau_oleh')->nullable()->after('status')
                ->constrained('users')->nullOnDelete();
            $table->dateTime('ditinjau_pada', 6)->nullable()->after('ditinjau_oleh');
            $table->text('catatan_penolakan')->nullable()->after('ditinjau_pada');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ditinjau_oleh');
            $table->dropColumn(['ditinjau_pada', 'catatan_penolakan']);
        });
    }
};
