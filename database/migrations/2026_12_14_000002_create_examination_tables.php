<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->date('exam_date');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
        Schema::create('examination_papers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('max_marks');
            $table->unique(['examination_id', 'subject_id']);
        });
        Schema::create('examination_marks', function (Blueprint $table) {
            $table->foreignId('examination_paper_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->decimal('marks', 6, 2)->nullable();
            $table->boolean('absent')->default(false);
            $table->primary(['examination_paper_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('examination_marks');
        Schema::dropIfExists('examination_papers');
        Schema::dropIfExists('examinations');
    }
};
