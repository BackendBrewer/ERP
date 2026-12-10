<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ACADEMIES TABLE UPDATE (Superadmin Controls)
        Schema::table('academies', function (Blueprint $table) {
            $table->boolean('principal_is_employee')->default(true); // Owner hai ya employee
            $table->time('default_staff_in_time')->nullable(); // Academy ki default staff timing
            $table->time('default_staff_out_time')->nullable();
        });

        // 2. CLASSES TABLE UPDATE (Class Timings & Margins)
        Schema::table('academic_classes', function (Blueprint $table) {
            $table->time('start_time')->nullable(); // Class start hone ka time
            $table->time('end_time')->nullable();   // Class off hone ka time
            $table->integer('late_margin_minutes')->default(15); // Late hone ka margin
        });

        // 3. USERS (STAFF) TABLE UPDATE (Individual Shift Timings)
        Schema::table('users', function (Blueprint $table) {
            $table->time('shift_in_time')->nullable(); // Har teacher/staff ka apna time
            $table->time('shift_out_time')->nullable();
        });

        // 4. NAYA TABLE: STAFF ATTENDANCE (Geofencing & Half Days)
        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Staff Member
            $table->date('date');
            $table->enum('status', ['Present', 'Absent', 'Half Day', 'Leave', 'Late']);
            $table->time('time_in')->nullable();
            $table->time('time_out')->nullable();
            
            // Geofencing (Magnitude Margin)
            $table->string('mark_in_latitude')->nullable();
            $table->string('mark_in_longitude')->nullable();
            $table->boolean('is_within_boundary')->default(true);
            
            // Late & Early Going
            $table->integer('late_minutes')->default(0);
            $table->string('late_reason')->nullable();
            $table->string('early_departure_reason')->nullable();
            
            $table->boolean('is_biometric')->default(false);
            $table->timestamps();
            
            $table->unique(['user_id', 'date']);
        });

        // 5. NAYA TABLE: LEAVES (For both Students and Staff)
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->cascadeOnDelete();
            $table->morphs('leaveable'); // Ye column student_id aur user_id dono ko handle karega
            $table->date('start_date');
            $table->date('end_date'); 
            $table->enum('type', ['Sick', 'Urgent', 'Casual', 'Other']);
            $table->text('reason')->nullable();
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Approved');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('staff_attendances');
        
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['shift_in_time', 'shift_out_time']);
        });
        Schema::table('academic_classes', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time', 'late_margin_minutes']);
        });
        Schema::table('academies', function (Blueprint $table) {
            $table->dropColumn(['principal_is_employee', 'default_staff_in_time', 'default_staff_out_time']);
        });
    }
};