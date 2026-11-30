<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->text('deskripsi');
            $table->string('prioritas_usulan', 20);
            $table->string('prioritas', 20)->nullable();
            $table->string('status', 20)->default('Baru');
            $table->foreignId('teknisi_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('alasan_ditolak')->nullable();
            $table->unsignedTinyInteger('reopen_count')->default(0);
            $table->timestamp('ditugaskan_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('teknisi_id');
            $table->index('status');
            $table->index(['location_id', 'category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
