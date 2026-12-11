<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispatches', function (Blueprint $table): void {
            $table->foreignId('second_carrier_id')->nullable()->constrained('carriers')->restrictOnDelete();
            $table->string('second_carrier_name', 150)->nullable();
        });
        Schema::table('shipments', function (Blueprint $table): void {
            $table->unsignedTinyInteger('carrier_position')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', fn (Blueprint $table) => $table->dropColumn('carrier_position'));
        Schema::table('dispatches', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('second_carrier_id');
            $table->dropColumn('second_carrier_name');
        });
    }
};
