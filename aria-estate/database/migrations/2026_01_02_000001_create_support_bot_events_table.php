<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Support-bot analytics: one row per answered message (intent only),
 * satisfaction ratings and human-handoff summaries.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_bot_events', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index(); // intent | rating | handoff
            $table->string('intent', 50)->nullable()->index();
            $table->string('rating', 10)->nullable(); // up | down
            $table->text('summary')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_bot_events');
    }
};
