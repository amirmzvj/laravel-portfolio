<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Support-bot v4 question logging: store the (phone-masked) question
 * text, whether the bot answered it, and the conversation stage, so
 * unanswered questions can be reviewed in the report.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_bot_events', function (Blueprint $table) {
            if (! Schema::hasColumn('support_bot_events', 'question')) {
                $table->text('question')->nullable();
            }
            if (! Schema::hasColumn('support_bot_events', 'answered')) {
                $table->boolean('answered')->nullable()->index();
            }
            if (! Schema::hasColumn('support_bot_events', 'stage')) {
                $table->string('stage', 40)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('support_bot_events', function (Blueprint $table) {
            $table->dropColumn(array_filter(
                ['question', 'answered', 'stage'],
                fn ($column) => Schema::hasColumn('support_bot_events', $column),
            ));
        });
    }
};
