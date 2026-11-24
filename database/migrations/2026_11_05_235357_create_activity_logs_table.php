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
    Schema::create('activity_logs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        $table->string('aksi', 20);
        $table->foreignId('sekolah_id')->nullable()->constrained('sekolahs')->nullOnDelete();
        $table->string('sekolah_nama');
        $table->json('perubahan')->nullable();
        $table->timestamps();
    });
}
};
