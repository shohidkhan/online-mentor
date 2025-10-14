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
        Schema::create('tutor_certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tutor_profile_id');
            $table->foreign('tutor_profile_id')->references('id')->on('tutor_profiles')
                    ->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('certificate_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutor_certificates');
    }
};
