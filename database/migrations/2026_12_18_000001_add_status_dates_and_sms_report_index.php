<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->timestamp('status_changed_at')->nullable();
            $table->index(['academy_id', 'status', 'status_changed_at'], 'students_status_date_lookup');
        });

        Schema::table('communication_recipients', fn (Blueprint $table) => $table->index(['accepted_at', 'id'], 'comm_accepted_date_lookup'));
    }

    public function down(): void
    {
        Schema::table('communication_recipients', fn (Blueprint $table) => $table->dropIndex('comm_accepted_date_lookup'));
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('students_status_date_lookup');
            $table->dropColumn('status_changed_at');
        });
    }
};
