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
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('last_name');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('suffix')->nullable();
            $table->foreignUlid('barangay_id')->constrained('barangays')->restrictOnDelete();
            $table->string('street')->nullable();
            $table->text('contact_number')->nullable();
            $table->text('birthdate')->nullable();
            $table->string('civil_status');
            $table->string('gender');
            $table->string('occupation')->nullable();
            $table->string('relationship');
            $table->decimal('beneficiary_earnings', 12, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beneficiaries');
    }
};
