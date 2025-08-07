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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lesson_id');
            $table->foreign('lesson_id')->references('id')->on('lessons')
                    ->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('tutor_profile_id');
            $table->foreign('tutor_profile_id')->references('id')->on('tutor_profiles')
                    ->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedBigInteger('student_profile_id');
            $table->foreign('student_profile_id')->references('id')->on('student_profiles')
                    ->cascadeOnUpdate()->restrictOnDelete();
            $table->float('tutor_fee');
            $table->float('admin_fee');
            $table->integer('platform_fee');
            $table->float('tax');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
