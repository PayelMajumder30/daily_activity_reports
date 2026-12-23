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
        Schema::create('task_registers', function (Blueprint $table) {
            $table->id();
            $table->string('call_id')->unique();
            $table->foreignId('support_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('issue_categories')->cascadeOnDelete();
            $table->text('remarks')->nullable();
            $table->text('engineer_remarks')->nullable();
            $table->enum('status', ['Open', 'Attend', 'Close'])->default('Open');
            $table->enum('priority_status', ['Critical', 'High', 'Medium', 'Low'])->default('Medium');
            $table->timestamp('call_generated_at')->nullable();
            $table->timestamp('call_attended_at')->nullable();
            $table->timestamp('call_closed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_registers');
    }
};
