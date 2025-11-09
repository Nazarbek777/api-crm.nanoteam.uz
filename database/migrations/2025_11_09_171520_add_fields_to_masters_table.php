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
        Schema::table('masters', function (Blueprint $table) {
            $table->string('specialization')->nullable()->after('phone');
            $table->text('address')->nullable()->after('specialization');
            $table->string('telegram_username')->nullable()->after('address');
            $table->integer('experience_years')->nullable()->after('telegram_username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('masters', function (Blueprint $table) {
            $table->dropColumn(['specialization', 'address', 'telegram_username', 'experience_years']);
        });
    }
};
