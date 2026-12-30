<?php

namespace App\Console\Commands;

use App\Support\BotAnalytics;
use Illuminate\Console\Command;

/**
 * Behind-the-scenes support-bot report in the terminal:
 * question/intent counts, unanswered questions, ratings, handoffs.
 */
class SupportReport extends Command
{
    protected $signature = 'support:report {--limit=20 : Rows per section}';

    protected $description = 'Show support-bot question log, unanswered questions, ratings and handoffs';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $questions = BotAnalytics::questionCounts();
        $ratings = BotAnalytics::ratingCounts();

        $this->info('Support bot report (rule-based assistant)');
        $this->line("Questions: {$questions['total']} total, {$questions['answered']} answered, {$questions['unanswered']} unanswered");
        $this->line("Ratings: {$ratings['up']} up, {$ratings['down']} down");

        $intents = BotAnalytics::intentCounts();
        if ($intents !== []) {
            $this->newLine();
            $this->info('Intents');
            $this->table(['Intent', 'Count'], collect($intents)
                ->map(fn ($count, $intent) => [$intent, $count])->values()->all());
        }

        $unanswered = BotAnalytics::unanswered($limit);
        if ($unanswered !== []) {
            $this->newLine();
            $this->warn('Unanswered questions (newest first)');
            foreach ($unanswered as $row) {
                $this->line('- [' . ($row['created_at'] ?? '') . '] ' . ($row['question'] ?? ''));
            }
        }

        $handoffs = BotAnalytics::handoffs(min($limit, 10));
        if ($handoffs !== []) {
            $this->newLine();
            $this->info('Human handoffs (newest first)');
            foreach ($handoffs as $row) {
                $this->line('- [' . ($row['created_at'] ?? '') . '] '
                    . str_replace("\n", ' | ', (string) ($row['summary'] ?? '')));
            }
        }

        return self::SUCCESS;
    }
}
