<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->onDelete('cascade');
            
            // Student & Class Link
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('academic_class_id')->constrained('academic_classes');
            $table->foreignId('section_id')->nullable()->constrained('sections');
            
            // Attendance Details
            $table->date('date');
            $table->enum('status', ['Present', 'Absent', 'Leave', 'Late']);
            $table->time('time_in')->nullable(); // Thumb lagane ka exact time
            $table->time('time_out')->nullable(); // Chutti ka time (Optional)
            
            // System Tracking (Merged from Upgrade File)
            $table->boolean('is_biometric')->default(false); // 1 = Machine, 0 = Manual
            $table->string('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete(); 
            $table->string('late_comment')->nullable(); // Late aane ki wajah
            $table->boolean('sms_sent')->default(false); // Proofread k baad SMS status
            
            $table->timestamps();

            // Ek din mein ek bache ki sirf 1 hi main attendance entry ho sakti hai
            $table->unique(['student_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};