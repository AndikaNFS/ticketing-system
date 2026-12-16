<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->string('ticket_completion_action', 30)
                ->nullable();

        });
    }

    public function down(): void
    {
        Schema::table('completion_approvals', function (Blueprint $table) {

            $table->dropColumn('ticket_completion_action');

        });
    }
};