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
        // SQLite doesn't support ALTER ENUM, so we'll use DB::statement for SQLite
        // For production MySQL/PostgreSQL, you might need a different approach
        if (config('database.default') === 'sqlite') {
            // For SQLite, we'll handle this in the application level
            // The enum constraint is not enforced in SQLite anyway
        } else {
            \DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'operator', 'technical') DEFAULT 'operator'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (config('database.default') !== 'sqlite') {
            \DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'operator') DEFAULT 'operator'");
        }
    }
};
