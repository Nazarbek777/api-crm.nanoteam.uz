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
        Schema::table('conversations', function (Blueprint $table) {
            $table->enum('conversation_type', ['telefon', 'telegram', 'shaxsan', 'boshqa'])->nullable()->after('note');
            $table->enum('result', ['muvaffaqiyatli', 'muvaffaqiyatsiz', 'keyinroq'])->nullable()->after('conversation_type');
            $table->string('topic')->nullable()->after('result');
            $table->text('next_action')->nullable()->after('topic');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['conversation_type', 'result', 'topic', 'next_action']);
        });
    }
};
