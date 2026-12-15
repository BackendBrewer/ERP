<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'students' => [
            'students_directory_index' => ['academy_id', 'deleted_at', 'created_at', 'id'],
            'students_roster_index' => ['academy_id', 'academic_class_id', 'section_id', 'status', 'deleted_at'],
            'students_status_index' => ['academy_id', 'status', 'deleted_at', 'id'],
        ],
        'attendances' => [
            'attendance_academy_date_index' => ['academy_id', 'date', 'status', 'sms_sent'],
        ],
        'admission_inquiries' => [
            'inquiries_academy_created_index' => ['academy_id', 'created_at', 'id'],
            'inquiries_academy_status_index' => ['academy_id', 'status', 'created_at'],
        ],
        'leaves' => [
            'leaves_academy_applicant_date_index' => ['academy_id', 'leaveable_type', 'status', 'leaveable_id', 'start_date', 'end_date'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => $indexes) {
            Schema::table($name, function (Blueprint $table) use ($indexes) {
                foreach ($indexes as $index => $columns) {
                    $table->index($columns, $index);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $name => $indexes) {
            Schema::table($name, function (Blueprint $table) use ($indexes) {
                foreach (array_keys($indexes) as $index) {
                    $table->dropIndex($index);
                }
            });
        }
    }
};
