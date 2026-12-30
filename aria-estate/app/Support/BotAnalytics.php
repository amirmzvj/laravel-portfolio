<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Tiny server-side analytics for the rule-based support bot.
 *
 * Records one row per answered message in `support_bot_events`:
 * the question text (phone numbers masked, truncated), the intent,
 * whether it was answered (fallback/gibberish count as unanswered)
 * and the conversation stage — plus satisfaction ratings (👍/👎) and
 * human-handoff requests with their conversation summary. Read it
 * back with `php artisan support:report` or GET /support/report.
 * Every write is best-effort: if the table/columns have not been
 * migrated yet the bot keeps working and simply skips logging.
 */
class BotAnalytics
{
    /** Log one user question with its intent and answered flag. */
    public static function logQuestion(string $question, string $intent, bool $answered = true, ?string $stage = null): void
    {
        self::record([
            'type' => 'question',
            'intent' => mb_substr($intent, 0, 50),
            'question' => mb_substr(self::maskPhones(trim($question)), 0, 500),
            'answered' => $answered ? 1 : 0,
            'stage' => $stage !== null ? mb_substr($stage, 0, 40) : null,
        ]);
    }

    /** Legacy intent-only log (kept for compatibility). */
    public static function log(string $intent): void
    {
        self::record(['type' => 'intent', 'intent' => mb_substr($intent, 0, 50)]);
    }

    /** Store a satisfaction rating: 'up' (👍) or 'down' (👎). */
    public static function rate(string $rating, ?string $intent = null): void
    {
        self::record([
            'type' => 'rating',
            'rating' => $rating === 'up' ? 'up' : 'down',
            'intent' => $intent !== null ? mb_substr($intent, 0, 50) : null,
        ]);
    }

    /** Store a human-handoff request with its conversation summary. */
    public static function handoff(string $summary): void
    {
        self::record([
            'type' => 'handoff',
            'intent' => 'handoff',
            'summary' => mb_substr(self::maskPhones($summary), 0, 2000),
        ]);
    }

    /** Mask Iranian mobile numbers (Persian/Arabic/Latin digits) in text. */
    public static function maskPhones(string $text): string
    {
        $digit = '[0-9۰-۹٠-٩]';
        $zero = '[0۰٠]';
        $nine = '[9۹٩]';

        return preg_replace(
            '/(?:\+' . $nine . $digit . '|00' . $nine . $digit . '|' . $zero . ')?'
            . $nine . $digit . '{9}/u',
            '09•••',
            $text,
        ) ?? $text;
    }

    /**
     * Intent => count map for answered messages (simple analytics).
     *
     * @return array<string, int>
     */
    public static function intentCounts(): array
    {
        try {
            return DB::table('support_bot_events')
                ->whereIn('type', ['intent', 'question'])
                ->selectRaw('intent, COUNT(*) as total')
                ->groupBy('intent')
                ->orderByDesc('total')
                ->pluck('total', 'intent')
                ->map(fn ($total) => (int) $total)
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array{up: int, down: int} */
    public static function ratingCounts(): array
    {
        try {
            $rows = DB::table('support_bot_events')
                ->where('type', 'rating')
                ->selectRaw('rating, COUNT(*) as total')
                ->groupBy('rating')
                ->pluck('total', 'rating');

            return [
                'up' => (int) ($rows['up'] ?? 0),
                'down' => (int) ($rows['down'] ?? 0),
            ];
        } catch (\Throwable) {
            return ['up' => 0, 'down' => 0];
        }
    }

    /** @return array{total: int, answered: int, unanswered: int} */
    public static function questionCounts(): array
    {
        try {
            $total = DB::table('support_bot_events')->where('type', 'question')->count();
            $unanswered = DB::table('support_bot_events')
                ->where('type', 'question')->where('answered', 0)->count();

            return [
                'total' => (int) $total,
                'answered' => (int) ($total - $unanswered),
                'unanswered' => (int) $unanswered,
            ];
        } catch (\Throwable) {
            return ['total' => 0, 'answered' => 0, 'unanswered' => 0];
        }
    }

    /** Most recent unanswered questions, newest first. */
    public static function unanswered(int $limit = 20): array
    {
        return self::recent('question', $limit, fn ($query) => $query->where('answered', 0));
    }

    /** Most recent logged questions, newest first. */
    public static function recentQuestions(int $limit = 20): array
    {
        return self::recent('question', $limit);
    }

    /** Most recent human-handoff summaries, newest first. */
    public static function handoffs(int $limit = 10): array
    {
        return self::recent('handoff', $limit);
    }

    /** Everything the report page / artisan command shows. */
    public static function summary(): array
    {
        return [
            'questions' => self::questionCounts(),
            'intents' => self::intentCounts(),
            'ratings' => self::ratingCounts(),
            'unanswered' => self::unanswered(),
            'recent' => self::recentQuestions(),
            'handoffs' => self::handoffs(),
        ];
    }

    private static function recent(string $type, int $limit, ?callable $scope = null): array
    {
        try {
            $query = DB::table('support_bot_events')->where('type', $type);
            if ($scope !== null) {
                $scope($query);
            }

            return $query->orderByDesc('id')->limit($limit)->get()
                ->map(fn ($row) => (array) $row)->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @param array<string, mixed> $row */
    private static function record(array $row): void
    {
        try {
            DB::table('support_bot_events')->insert($row + ['created_at' => now()]);
        } catch (\Throwable) {
            // Pre-v4 schema (no question/answered/stage columns): retry
            // with the legacy columns so intent analytics still work.
            try {
                DB::table('support_bot_events')->insert(
                    array_intersect_key($row, array_flip(['type', 'intent', 'rating', 'summary']))
                    + ['created_at' => now()]
                );
            } catch (\Throwable) {
                // Analytics must never break the chat.
            }
        }
    }
}
