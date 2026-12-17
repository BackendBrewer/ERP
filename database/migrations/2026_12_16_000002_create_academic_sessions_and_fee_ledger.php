<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->date('starts_on');
            $table->date('ends_on');
            // NULL for an archived session; one non-null slot per academy.
            $table->unsignedTinyInteger('active_slot')->nullable();
            $table->timestamps();
            $table->unique(['academy_id', 'name']);
            $table->unique(['academy_id', 'active_slot']);
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('academic_class_id');
            $table->unsignedBigInteger('section_id')->nullable();
            $table->unsignedBigInteger('subject_group_id')->nullable();
            $table->string('student_name');
            $table->string('roll_number', 20);
            $table->string('class_name');
            $table->string('section_name')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedTinyInteger('active_slot')->nullable();
            $table->unique(['academic_session_id', 'student_id', 'active_slot'], 'enrollment_active_unique');
            $table->index(['academic_session_id', 'academic_class_id', 'section_id', 'active_slot'], 'enrollment_roster_lookup');
        });

        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('period');
            $table->date('due_on');
            $table->unsignedBigInteger('amount_minor');
            $table->timestamps();
            $table->unique(['academy_id', 'student_id', 'period']);
            $table->index(['academy_id', 'academic_session_id', 'period']);
        });

        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_id');
            $table->unsignedBigInteger('amount_minor');
            $table->string('method', 16);
            $table->string('reference', 100)->nullable();
            $table->date('received_on');
            $table->timestamps();
            $table->unique(['fee_invoice_id', 'request_id']);
            $table->index(['received_on', 'fee_invoice_id']);
        });

        Schema::create('fee_credit_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('reason', 255);
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_credit_adjustments');
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_invoices');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('academic_sessions');
    }
};
