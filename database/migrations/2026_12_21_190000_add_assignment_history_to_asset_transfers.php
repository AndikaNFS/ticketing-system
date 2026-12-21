<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('assigned_user_name')->nullable();
        });
        Schema::table('inventory_transfers', function (Blueprint $table) {
            $table->text('from_placement')->nullable();
            $table->string('from_user_name')->nullable();
            $table->boolean('assignment_captured')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('inventory_transfers', function (Blueprint $table) {
            $table->dropColumn(['from_placement', 'from_user_name', 'assignment_captured']);
        });
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('assigned_user_name');
        });
    }
};
