<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communication_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academy_id')->constrained()->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('name', 80);
            $t->text('body');
            $t->boolean('enabled')->default(true);
            $t->timestamps();
            $t->unique(['academy_id', 'name']);
        });
        Schema::create('communication_campaigns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academy_id')->constrained()->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->uuid('request_key')->unique();
            $t->string('title', 100);
            $t->string('channel', 12);
            $t->string('audience', 16);
            $t->unsignedBigInteger('class_id')->nullable();
            $t->unsignedBigInteger('section_id')->nullable();
            $t->timestamps();
            $t->index(['academy_id', 'channel', 'id']);
        });
        Schema::create('communication_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained('communication_campaigns')->cascadeOnDelete();
            $t->uuid('reference')->unique();
            $t->string('source_kind', 12);
            $t->unsignedBigInteger('source_id');
            $t->string('last_four', 4)->nullable();
            $t->text('contact_encrypted')->nullable();
            $t->text('body_encrypted');
            $t->string('status', 16);
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->string('provider_id', 128)->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
            $t->unique(['campaign_id', 'source_kind', 'source_id'], 'comm_one_recipient');
            $t->index(['source_kind', 'source_id', 'id'], 'comm_inbox_lookup');
            $t->index(['campaign_id', 'status', 'id'], 'comm_status_lookup');
        });
        Schema::create('communication_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recipient_id')->constrained('communication_recipients')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 16);
            $t->string('detail', 100)->nullable();
            $t->timestamp('created_at');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('communication_events');
        Schema::dropIfExists('communication_recipients');
        Schema::dropIfExists('communication_campaigns');
        Schema::dropIfExists('communication_templates');
    }
};
