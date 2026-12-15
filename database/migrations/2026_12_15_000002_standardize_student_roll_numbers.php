<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $occupied = [];
        $legacyCount = 0;
        foreach (DB::table('students')->select('id', 'roll_number')->lazyById() as $student) {
            if (!preg_match('/\A[0-9]{6}\z/', $student->roll_number)) {
                $legacyCount++;
            } elseif ((int) $student->roll_number >= 100000) {
                $occupied[(int) $student->roll_number] = true;
            }
        }
        if ($legacyCount > 900000 - count($occupied)) {
            throw new RuntimeException('The existing students exceed the available six-digit roll numbers.');
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('legacy_roll_number', 10)->nullable();
            $table->index('roll_number');
        });
        Schema::create('student_roll_sequence', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedInteger('last_roll');
        });

        DB::transaction(function () use ($occupied) {
            $next = 100000;
            foreach (DB::table('students')->select('id', 'roll_number')->lazyById() as $student) {
                if (preg_match('/\A[0-9]{6}\z/', $student->roll_number)) {
                    continue;
                }
                while (isset($occupied[$next])) {
                    $next++;
                }
                DB::table('students')->where('id', $student->id)->update([
                    'legacy_roll_number' => $student->roll_number,
                    'roll_number' => (string) $next++,
                ]);
            }
            DB::table('student_roll_sequence')->insert(['id' => 1, 'last_roll' => $next - 1]);
        });
    }

    public function down(): void
    {
        DB::table('students')->whereNotNull('legacy_roll_number')->update(['roll_number' => DB::raw('legacy_roll_number')]);
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['roll_number']);
            $table->dropColumn('legacy_roll_number');
        });
        Schema::dropIfExists('student_roll_sequence');
    }
};
