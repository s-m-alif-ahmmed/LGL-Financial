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
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('icon_id')->constrained('icons')->onDelete('cascade');
            $table->enum('goal_type', ['Investment', 'Saving', 'Spending'])->default('Investment');
            $table->string('name');
            $table->text('image')->nullable();
            $table->decimal('goal_amount', 20,2)->default(0);
            $table->decimal('initial_balance', 20,2)->default(0);
            $table->enum('status', ['Active','Inactive'])->default('Active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
