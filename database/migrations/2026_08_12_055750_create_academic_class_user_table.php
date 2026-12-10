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
        Schema::create('academic_class_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_class_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->boolean('can_view_students')->default(false);
            $table->boolean('can_mark_attendance')->default(false);
            $table->boolean('can_view_fee_reports')->default(false);
            
            $table->timestamps();

            // Ek user ko ek class 2 baar assign na ho
            $table->unique(['user_id', 'academic_class_id']); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_class_user');
    }
};
