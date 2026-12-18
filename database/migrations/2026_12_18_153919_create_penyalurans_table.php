<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyalurans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alternatif_id')->constrained('alternatifs')->cascadeOnDelete();
            $table->string('periode', 40)->default('Tahap 1');
            $table->decimal('nominal', 14, 2)->default(0);
            $table->enum('status', ['pending', 'disalurkan'])->default('pending');
            $table->timestamp('tanggal_salur')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->unique(['alternatif_id', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyalurans');
    }
};