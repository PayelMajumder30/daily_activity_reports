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
        //
        Schema::table('incident_sla_registers', function (Blueprint $table) {

            $table->decimal('penalty_amount', 12, 2)->after('resolution_sla_miss')->default(0);
            $table->dropColumn(['response_penalty_amount', 'resolution_penalty_amount',]);            
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
        Schema::table('incident_sla_registers', function (Blueprint $table) {

            $table->dropColumn('penalty_amount');

            $table->decimal('response_penalty_amount', 12, 2)->default(0);
            $table->decimal('resolution_penalty_amount', 12, 2)->default(0);
        });
    }
};
