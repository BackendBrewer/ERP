<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            
            // Core Relationships
            if (!Schema::hasColumn('attendances', 'academy_id')) {
                $table->foreignId('academy_id')->nullable()->constrained()->onDelete('cascade');
            }
            if (!Schema::hasColumn('attendances', 'academic_class_id')) {
                $table->foreignId('academic_class_id')->nullable()->constrained('academic_classes');
            }
            if (!Schema::hasColumn('attendances', 'section_id')) {
                $table->foreignId('section_id')->nullable()->constrained('sections');
            }

            // Time and Biometric tracking
            if (!Schema::hasColumn('attendances', 'time_in')) {
                $table->time('time_in')->nullable();
            }
            if (!Schema::hasColumn('attendances', 'time_out')) {
                $table->time('time_out')->nullable();
            }
            if (!Schema::hasColumn('attendances', 'is_biometric')) {
                $table->boolean('is_biometric')->default(false);
            }
            
            // Remarks & Tracking
            if (!Schema::hasColumn('attendances', 'remarks')) {
                $table->string('remarks')->nullable();
            }
            if (!Schema::hasColumn('attendances', 'marked_by')) {
                $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete(); 
            }
            if (!Schema::hasColumn('attendances', 'late_comment')) {
                $table->string('late_comment')->nullable();
            }
            if (!Schema::hasColumn('attendances', 'sms_sent')) {
                $table->boolean('sms_sent')->default(false);
            }
        });
    }

    public function down(): void
    {
        // No need to write down logic for a patch migration in dev
    }
};