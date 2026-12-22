<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->char('shift_code', 1)->nullable();
            $table->string('duty_note', 150)->nullable();
            $table->time('duty_start')->nullable();
            $table->time('duty_end')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['shift_code', 'duty_note', 'duty_start', 'duty_end']);
        });
    }
};
