<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->date('work_date');
            $table->string('employee_name', 80);
            $table->string('role', 30)->default('Kasir');
            $table->string('shift_name', 30)->default('Harian');
            $table->string('clock_in', 5)->nullable();
            $table->string('clock_out', 5)->nullable();
            $table->string('note', 160)->nullable();
            $table->timestamps();

            $table->index('work_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
