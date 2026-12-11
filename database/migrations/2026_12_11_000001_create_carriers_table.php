<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carriers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 50);
            $table->string('identity_number', 150)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::table('dispatches', function (Blueprint $table): void {
            $table->foreignId('carrier_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dispatches', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('carrier_id');
        });
        Schema::dropIfExists('carriers');
    }
};
