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
        Schema::table('incident_issue_registers', function (Blueprint $table) {
            //
            $table->text('engineer_remarks')->nullable()->after('remarks');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('incident_issue_registers', function (Blueprint $table) {
            //
            $table->dropColumn('engineer_remarks');
        });
    }
};
