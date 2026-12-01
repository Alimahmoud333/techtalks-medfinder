<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * user_id     = the customer who submitted the request.
     * reviewed_by = the admin who reviewed it (null until reviewed).
     * pharmacy_id = the pharmacy created on approval (null until approved;
     *               unique, so one pharmacy comes from at most one request).
     */
    public function up(): void
    {
        Schema::create('pharmacy_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pharmacy_id')->nullable()->unique()->constrained('pharmacies')->nullOnDelete();
            $table->string('pharmacy_name');
            $table->string('address');
            $table->string('city');
            $table->string('area');
            $table->string('phone_number', 20);
            $table->string('license_document');
            $table->string('status', 20)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_registration_requests');
    }
};
