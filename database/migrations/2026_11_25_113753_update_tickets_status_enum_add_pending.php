<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement("
                ALTER TABLE tickets
                DROP CONSTRAINT IF EXISTS tickets_status_check
            ");

            DB::statement("
                ALTER TABLE tickets
                ADD CONSTRAINT tickets_status_check
                CHECK (status IN (
                    'Open',
                    'InProgress',
                    'Pending',
                    'Done',
                    'Cancel'
                    ))
            ");
        } elseif (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("
                ALTER TABLE tickets
                MODIFY status ENUM(
                    'Open',
                    'InProgress',
                    'Pending',
                    'Done',
                    'Cancel'
                    ) NOT NULL DEFAULT 'Open'
                ");
        } else {
            throw new RuntimeException(
                "Unsupported database driver: {$driver}"
            );
        }
    }
    

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        // Jangan rollback jika masih ada ticket berstatus pending
        if (DB::table('tickets')->where('status', 'Pending')->exists()) {
            throw new RuntimeException(
                'Cannot rollback: tickets still have Pending status.'
            );
        }

        if ($driver === 'pgsql') {
            DB::statement("
                ALTER TABLE tickets
                DROP CONSTRAINT IF EXISTS tickets_status_check
            ");
            DB::statement("
                ALTER TABLE tickets
                ADD CONSTRAINT tickets_status_check
                CHECK (status IN (
                    'Open',
                    'InProgress',
                    'Done',
                    'Cancel'
                    ))
            ");
        } elseif (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("
                ALTER TABLE tickets
                MODIFY status ENUM(
                    'Open',
                    'InProgress',
                    'Done',
                    'Cancel'
                    ) NOT NULL DEFAULT 'Open'
            ");
        } else {
            throw new RuntimeException(
                "Unsupported database driver: {$driver}"
            );
        }

        
    }
};
