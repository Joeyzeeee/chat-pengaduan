<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('gedung');
            $table->string('ruang');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['gedung', 'ruang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
