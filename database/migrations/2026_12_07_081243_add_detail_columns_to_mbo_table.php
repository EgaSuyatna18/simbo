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
        Schema::table('mbo', function (Blueprint $table) {
            $table->string('lokasi', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('nilai')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mbo', function (Blueprint $table) {
            $table->dropColumn(['lokasi', 'keterangan', 'nilai']);
        });
    }
};
