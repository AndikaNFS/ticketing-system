<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan tidak ada approval tanpa relasi
        if (
            DB::table('completion_approvals')
                ->whereNull('visit_id')
                ->whereNull('ticket_id')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Invalid completion approval records found.'
            );
        }

        // 1. Drop foreign key sebelumnya
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->dropForeign(['visit_id']);

            $table->dropForeign(['ticket_id']);

        });

        // 2. Jadikan visit_id nullable
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->foreignId('visit_id')
                ->nullable()
                ->change();

        });

        // 3. Buat kembali foreign key dengan RESTRICT
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->foreign('visit_id')
                ->references('id')
                ->on('visits')
                ->restrictOnDelete();

            $table->foreign('ticket_id')
                ->references('id')
                ->on('tickets')
                ->restrictOnDelete();

        });

        // 4. Tambahan proteksi database PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql') {

            DB::statement("
                ALTER TABLE completion_approvals
                ADD CONSTRAINT completion_approvals_target_check
                CHECK (
                    visit_id IS NOT NULL
                    OR ticket_id IS NOT NULL
                )
            ");

        }
    }

    public function down(): void
    {
        // Cegah rollback jika sudah ada Ticket Only
        if (
            DB::table('completion_approvals')
                ->whereNull('visit_id')
                ->exists()
        ) {
            throw new \RuntimeException(
                'Cannot rollback while Ticket Only approval records exist.'
            );
        }

        // 1. Hapus CHECK constraint PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql') {

            DB::statement("
                ALTER TABLE completion_approvals
                DROP CONSTRAINT IF EXISTS
                    completion_approvals_target_check
            ");

        }

        // 2. Drop foreign key
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->dropForeign(['visit_id']);

            $table->dropForeign(['ticket_id']);

        });

        // 3. Kembalikan visit_id menjadi required
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->foreignId('visit_id')
                ->nullable(false)
                ->change();

        });

        // 4. Kembalikan foreign key awal
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->foreign('visit_id')
                ->references('id')
                ->on('visits')
                ->cascadeOnDelete();

            $table->foreign('ticket_id')
                ->references('id')
                ->on('tickets')
                ->nullOnDelete();

        });
    }
};