<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * NOTE: owner_id is intentionally NOT unique. The agreed rules do not limit
     * an owner to a single pharmacy. restrictOnDelete() guarantees that a
     * pharmacy can never be left without an owner.
     */
    public function up(): void
    {
        Schema::create('pharmacies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('address');
            $table->string('city');
            $table->string('area');
            $table->string('phone_number', 20);
            $table->string('status', 20)->default('approved');
            $table->timestamps();

            $table->index('name');
            $table->index(['status', 'city', 'area']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacies');
    }
};
