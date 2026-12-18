<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->string('request_kind', 40)
                ->default('standard');

            $table->dateTime('work_completed_at')
                ->nullable();

        });
    }

    public function down(): void
    {
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->dropColumn([
                'request_kind',
                'work_completed_at',
            ]);

        });
    }
};