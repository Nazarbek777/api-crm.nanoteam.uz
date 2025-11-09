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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('house_type')->nullable(); // turi
            $table->string('payment_method')->nullable(); // to'lov usuli
            $table->string('status')->default('active'); // active, inactive, etc.
            $table->foreignId('operator_id')->nullable()->constrained('operators')->onDelete('set null');
            $table->timestamp('last_conversation_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
