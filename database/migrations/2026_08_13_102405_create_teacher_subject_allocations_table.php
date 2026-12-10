<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('teacher_subject_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            
            // Teacher-specific Permissions
            $table->boolean('can_view_students')->default(true); // By default true for their subject
            $table->boolean('can_mark_attendance')->default(false);
            $table->boolean('can_send_announcements')->default(false);
            
            $table->timestamps();

            // Ek teacher ko same section mein same subject 2 baar assign na ho
            $table->unique(['user_id', 'section_id', 'subject_id'], 'user_sec_sub_unique'); 
        });
    }

    public function down()
    {
        Schema::dropIfExists('teacher_subject_allocations');
    }
};