<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahap_penagihans', function (Blueprint $table) {
            $table->boolean('is_locked')->default(false);
        });

        Schema::table('pks', function (Blueprint $table) {
            $table->foreignId('worker_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('worker_id');
        });

        Schema::table('tahap_penagihans', function (Blueprint $table) {
            $table->dropColumn('is_locked');
        });
    }
};
