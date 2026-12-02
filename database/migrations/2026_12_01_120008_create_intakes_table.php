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
        Schema::create('intakes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('control_number')->nullable()->unique();
            $table->string('intake_type')->nullable();
            $table->string('intake_source')->nullable();
            $table->foreignUlid('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignUlid('beneficiary_id')->nullable()->constrained('beneficiaries')->restrictOnDelete();
            $table->foreignUlid('assistance_id')->nullable()->constrained('assistances')->restrictOnDelete();
            $table->foreignUlid('fund_source_id')->nullable()->constrained('fund_sources')->restrictOnDelete();
            $table->foreignUlid('payee_id')->nullable()->constrained('payees')->restrictOnDelete();
            $table->foreignUlid('barangay_id')->nullable()->constrained('barangays')->restrictOnDelete();
            $table->decimal('assistance_amount', 12, 2)->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('approved_at')->nullable();
            $table->string('material_assistance')->nullable();
            $table->string('psychosocial_support')->nullable();
            $table->string('referral')->nullable();
            $table->string('disability')->nullable();
            $table->json('sub_category')->nullable();
            $table->json('intake_record')->nullable();
            $table->json('details')->nullable();
            $table->foreignUlid('processed_by')->constrained('users')->restrictOnDelete();
            $table->foreignUlid('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('approved_at');
            $table->index('intake_type');
            // fund_source_id is indexed by the foreign key constraint.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intakes');
    }
};
