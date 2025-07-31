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
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('country');
            $table->string('timezone');
            $table->string('phone')->nullable();
            $table->string('bio')->nullable();
            $table->string('languages');
            $table->string('current_level');
            $table->text('learning_goal');
            $table->string('preferred_learning_style');
            $table->string('previous_learning_experience');
            $table->string('preferred_lesson_time');
            $table->string('lesson_frequency');
            $table->string('lesson_duration');
            $table->string('custom_subject')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
