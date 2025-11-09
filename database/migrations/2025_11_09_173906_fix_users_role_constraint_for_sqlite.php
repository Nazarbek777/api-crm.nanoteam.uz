<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (config('database.default') === 'sqlite') {
            // SQLite doesn't support ALTER COLUMN for enum, so we need to recreate the table
            DB::statement('PRAGMA foreign_keys=off;');
            
            // Create new table without enum constraint
            DB::statement("
                CREATE TABLE users_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name VARCHAR(255) NOT NULL,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    email_verified_at DATETIME NULL,
                    password VARCHAR(255) NOT NULL,
                    role VARCHAR(255) NOT NULL DEFAULT 'operator',
                    remember_token VARCHAR(100) NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL
                )
            ");
            
            // Copy data
            DB::statement("
                INSERT INTO users_new (id, name, email, email_verified_at, password, role, remember_token, created_at, updated_at)
                SELECT id, name, email, email_verified_at, password, role, remember_token, created_at, updated_at
                FROM users
            ");
            
            // Drop old table
            DB::statement('DROP TABLE users;');
            
            // Rename new table
            DB::statement('ALTER TABLE users_new RENAME TO users;');
            
            // Recreate indexes
            DB::statement('CREATE UNIQUE INDEX users_email_unique ON users(email);');
            
            DB::statement('PRAGMA foreign_keys=on;');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This migration is not easily reversible
        // If needed, you would need to recreate the enum constraint
    }
};
