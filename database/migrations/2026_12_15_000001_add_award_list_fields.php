<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('examinations', function (Blueprint $table) {
            $table->string('test_type', 60)->default('Monthly');
            $table->index(['section_id', 'exam_date']);
        });
        Schema::table('examination_papers', function (Blueprint $table) {
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
        Schema::table('examination_marks', fn (Blueprint $table) => $table->boolean('excluded')->default(false));
    }

    public function down(): void
    {
        Schema::table('examination_marks', fn (Blueprint $table) => $table->dropColumn('excluded'));
        Schema::table('examination_papers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('added_by');
            $table->dropColumn('created_at');
        });
        Schema::table('examinations', function (Blueprint $table) {
            $table->dropIndex(['section_id', 'exam_date']);
            $table->dropColumn('test_type');
        });
    }
};
