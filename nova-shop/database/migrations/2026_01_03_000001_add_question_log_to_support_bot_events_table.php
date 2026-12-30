<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Support-bot question log: the shopper's question (mobile numbers
 * redacted) and whether the bot answered it, so unanswered questions
 * can be reviewed and taught to the bot.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_bot_events')) {
            return;
        }
        Schema::table('support_bot_events', function (Blueprint $table) {
            if (! Schema::hasColumn('support_bot_events', 'question')) {
                $table->text('question')->nullable();
            }
            if (! Schema::hasColumn('support_bot_events', 'answered')) {
                $table->boolean('answered')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('support_bot_events')) {
            return;
        }
        Schema::table('support_bot_events', function (Blueprint $table) {
            foreach (['question', 'answered'] as $column) {
                if (Schema::hasColumn('support_bot_events', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
