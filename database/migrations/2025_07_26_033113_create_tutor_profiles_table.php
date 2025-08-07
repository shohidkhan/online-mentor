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
        Schema::create('tutor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('country');
            $table->string('city')->nullable();
            $table->text('bio')->nullable();
            $table->string('timezone');
            $table->string('second_languages')->nullable();
            $table->string('native_languages');
            $table->text('education_background')->nullable();
            $table->text('certifications')->nullable();
            $table->text('about_me')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('video_path')->nullable();
            $table->string('lesson_timezone');
            $table->decimal('lesson_price', 8, 2);
            $table->string('experience_range');
             $table->string('stripe_account_id')->nullable();
            $table->enum('stripe_account_status', ['Enabled', 'Rejected', 'pending'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutor_profiles');
    }
};
