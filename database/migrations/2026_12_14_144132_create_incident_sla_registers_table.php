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
        Schema::create('incident_sla_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_issue_register_id')->unique()->constrained('incident_issue_registers')->cascadeOnDelete();

            // SLA calculated time
            $table->decimal('response_time_minutes', 12, 2)->nullable();
            $table->decimal('resolution_time_minutes', 12, 2)->nullable();

            // SLA violation status
            $table->boolean('response_sla_miss')->default(false);
            $table->boolean('resolution_sla_miss')->default(false);


            // Penalty amounts
            $table->decimal('response_penalty_amount', 12, 2)->default(0);
            $table->decimal('resolution_penalty_amount', 12, 2)->default(0);

            $table->timestamp('calculated_at')->nullable();
        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incident_sla_registers');
    }
};
