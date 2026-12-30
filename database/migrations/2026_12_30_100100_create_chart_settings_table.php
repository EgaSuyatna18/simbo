<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('source');
            $table->string('merek')->nullable();
            $table->decimal('gram', 10, 4)->nullable();
            $table->unsignedBigInteger('price_per_gram')->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        DB::table('chart_settings')->insert([
            'key' => 'binance:PAXGUSDT',
            'source' => 'binance',
            'merek' => null,
            'gram' => null,
            'price_per_gram' => null,
            'enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('chart_settings');
    }
};
