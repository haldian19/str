<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('expense');
            $table->unsignedInteger('amount');
            $table->string('note', 160);
            $table->string('created_by', 80)->nullable();
            $table->date('occurred_on');
            $table->timestamps();

            $table->index(['type', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_entries');
    }
};
