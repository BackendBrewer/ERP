<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->onDelete('cascade');
            
            $table->string('roll_number', 10);
            $table->string('rfid_card_number')->nullable()->unique();
            
            $table->foreignId('academic_class_id')->constrained('academic_classes');
            $table->foreignId('section_id')->nullable()->constrained('sections');
            $table->foreignId('subject_group_id')->constrained('subject_groups');
            
            $table->string('name');
            $table->string('father_name');
            $table->string('cnic_bform')->nullable();
            $table->string('father_occupation')->nullable();
            $table->date('dob');
            $table->string('gender');
            $table->string('blood_group')->nullable();
            $table->string('address')->nullable();
            $table->string('mobile');
            $table->string('res_phone')->nullable();
            $table->string('email')->nullable();
            
            $table->string('password')->nullable(); 

            $table->decimal('admission_fee', 10, 2)->default(1000);
            $table->decimal('tuition_fee', 10, 2)->default(0);
            $table->decimal('fee_adjustment', 10, 2)->default(0);
            $table->decimal('net_charges', 10, 2)->default(0);
            
            $table->date('admission_date');
            $table->date('attendance_start_date');
            $table->string('photo')->nullable();
            $table->enum('status', ['Active', 'Pass out', 'Struck off'])->default('Active');
            
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['academy_id', 'roll_number']); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};