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
        Schema::create('vendor_b_s', function (Blueprint $table) {
            $table->id();
             $table->string('combined_id');
            $table->string('npa');
            $table->string('nxx');
            $table->decimal('rate_inter', 10, 4)->nullable();
            $table->decimal('rate_intra', 10, 4)->nullable();
            $table->string('source');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_b_s');
    }
};
