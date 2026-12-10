<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create LEAVES Table (If not exists)
        if (!Schema::hasTable('leaves')) {
            Schema::create('leaves', function (Blueprint $table) {
                $table->id();
                $table->foreignId('academy_id')->constrained()->cascadeOnDelete();
                $table->morphs('leaveable'); // Polymorphic relation for Student & Staff
                $table->date('start_date');
                $table->date('end_date');
                $table->enum('type', ['Sick', 'Urgent', 'Casual', 'Other']);
                $table->text('reason')->nullable();
                $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Approved');
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 2. Create STAFF ATTENDANCES Table (If not exists)
        if (!Schema::hasTable('staff_attendances')) {
            Schema::create('staff_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('academy_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Staff Member
                $table->date('date');
                $table->enum('status', ['Present', 'Absent', 'Half Day', 'Leave', 'Late']);
                $table->time('time_in')->nullable();
                $table->time('time_out')->nullable();
                
                // Geofencing
                $table->string('mark_in_latitude')->nullable();
                $table->string('mark_in_longitude')->nullable();
                $table->boolean('is_within_boundary')->default(true);
                
                // Late Tracking
                $table->integer('late_minutes')->default(0);
                $table->string('late_reason')->nullable();
                $table->string('early_departure_reason')->nullable();
                
                $table->boolean('is_biometric')->default(false);
                $table->timestamps();
                
                $table->unique(['user_id', 'date']);
            });
        }

        // 3. Update ACADEMIES Table safely
        Schema::table('academies', function (Blueprint $table) {
            if (!Schema::hasColumn('academies', 'principal_is_employee')) {
                $table->boolean('principal_is_employee')->default(true);
            }
            if (!Schema::hasColumn('academies', 'default_staff_in_time')) {
                $table->time('default_staff_in_time')->nullable();
                $table->time('default_staff_out_time')->nullable();
            }
        });

        // 4. Update ACADEMIC CLASSES Table safely
        Schema::table('academic_classes', function (Blueprint $table) {
            if (!Schema::hasColumn('academic_classes', 'start_time')) {
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
            }
            if (!Schema::hasColumn('academic_classes', 'late_margin_minutes')) {
                $table->integer('late_margin_minutes')->default(15);
            }
        });

        // 5. Update USERS (STAFF) Table safely
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'shift_in_time')) {
                $table->time('shift_in_time')->nullable();
                $table->time('shift_out_time')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Safe patch migration for dev - no down needed
    }
};