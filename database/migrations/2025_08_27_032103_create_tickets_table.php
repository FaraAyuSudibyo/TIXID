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
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('schedule_id')->constarined('schedules');
            // nullable() :memperbolehkan data tidak diisi
            $table->foreignId('promo_id')->nullable()->constrained('promos');
            $table->string('rows_of_seats');
            $table->integer('quantitiy');
            $table->integer('total_price');
            $table->date('date');
            $table->boolean('actived');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
