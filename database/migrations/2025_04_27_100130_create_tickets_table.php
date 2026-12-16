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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticketing');
            $table->string('problem');
            $table->string('outlet')->nullable();
            $table->enum('status', ['Open', 'InProgress', 'Done', 'Cancel'])->default('Open');
            $table->string('it_name')->nullable();
            $table->dateTime('date_finish')->nullable();
            $table->dateTime('start_date')->nullable();
            $table->string('lama_pengerjaan')->nullable();
            $table->string('user')->nullable();
            $table->string('description')->nullable();
            // $table->dropColumn('user');
            
            $table->unsignedBigInteger('employee_id')->nullable()->after('status');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('set null');
            $table->unsignedBigInteger('edited_by')->nullable()->after('employee_id');
            $table->foreign('edited_by')->references('id')->on('users')->onDelete('set null');  
            $table->unsignedBigInteger('outlet_id')->nullable()->after('employee_id');
            $table->foreign('outlet_id')->references('id')->on('outlets')->onDelete('set null');  
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets', function (Blueprint $table) {
            $table->dropColumn('user'); // Hapus kolom user jika rollback
            // $table->string('user')->nullable();
        });
    }
};
