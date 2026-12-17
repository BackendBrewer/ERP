<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('fee_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->unsignedBigInteger('amount_minor');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['academy_id', 'name']);
        });
        Schema::create('fee_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->unsignedBigInteger('amount_minor');
        });
        Schema::create('fee_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_id')->constrained()->restrictOnDelete();
            $table->foreignId('fee_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('reminder_on');
            $table->string('status', 16);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('fingerprint', 64);
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(['fee_invoice_id', 'reminder_on']);
            $table->index(['academy_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_reminders');
        Schema::dropIfExists('fee_invoice_lines');
        Schema::dropIfExists('fee_heads');
    }
};

