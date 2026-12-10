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
        Schema::create('measurement_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('measurement_type_id')->constrained()->cascadeOnDelete();
            $table->decimal('value', 12, 4);
            $table->timestamps();

            $table->unique(
                ['measurement_entry_id', 'measurement_type_id'],
                'measurement_values_entry_type_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('measurement_values');
    }
};
