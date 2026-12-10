<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academies', function (Blueprint $table) {
            if (!Schema::hasColumn('academies', 'latitude')) {
                $table->string('latitude')->nullable();          // Map Latitude
                $table->string('longitude')->nullable();         // Map Longitude
                $table->integer('allowed_radius')->default(100); // 100 meters margin
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('latitude');
        Schema::dropIfExists('longitude');
        Schema::dropIfExists('allowed_radius');
    }
};