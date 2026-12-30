<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Tiny server-side analytics for the rule-based support bot.
 *
 * Records one row per answered message — intent, the question text
 * (mobile numbers redacted) and whether the bot actually answered it —
 * plus satisfaction ratings (👍/👎) and human-handoff requests with
 * their conversation summary, in the `support_bot_events` table. The
 * unanswered-question log is how the team sees what to teach the bot
 * next. Every write is best-effort: if the table (or the question
 * columns) has not been migrated yet the bot keeps working and simply
 * skips logging.
 */
class BotAnalytics
{
    /** Log the intent of one answered message. */
    public static function log(string $intent): void
    {
        self::record(['type' => 'intent', 'intent' => mb_substr($intent, 0, 50)]);
    }

    /**
     * Log one shopper question with its intent and answered flag.
     * Fallback/gibberish/clarification replies count as unanswered.
     * Mobile numbers are redacted before storage.
     */
    public static function logQuestion(string $intent, string $question): void
    {
        $answered = ! in_array($intent, ['fallback', 'gibberish', 'clarify'], true);
        self::record([
            'type' => 'intent',
            'intent' => mb_substr($intent, 0, 50),
            'question' => mb_substr(self::redact($question), 0, 500),
            'answered' => $answered ? 1 : 0,
        ]);
    }

    /** Redact Iranian mobile numbers (any digit script) from a question. */
    public static function redact(string $text): string
    {
        $latin = strtr($text, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        return preg_replace('/(?<!\d)(?:\+98|0098|98|0)?9\d{9}(?!\d)/', '09*******', $latin) ?? $latin;
    }

    /**
     * Latest questions the bot could not answer (for improving it).
     *
     * @return array<int, array{question:?string,intent:?string,created_at:?string}>
     */
    public static function unansweredQuestions(int $limit = 20): array
    {
        try {
            return DB::table('support_bot_events')
                ->where('type', 'intent')
                ->where('answered', 0)
                ->orderByDesc('id')
                ->limit(max(1, min(100, $limit)))
                ->get(['question', 'intent', 'created_at'])
                ->map(fn ($row) => [
                    'question' => $row->question,
                    'intent' => $row->intent,
                    'created_at' => $row->created_at,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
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
            'summary' => mb_substr($summary, 0, 2000),
        ]);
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
                ->where('type', 'intent')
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

    /** @param array<string, mixed> $row */
    private static function record(array $row): void
    {
        try {
            DB::table('support_bot_events')->insert($row + ['created_at' => now()]);
        } catch (\Throwable) {
            // Question columns may not be migrated yet: retry without them.
            try {
                unset($row['question'], $row['answered']);
                DB::table('support_bot_events')->insert($row + ['created_at' => now()]);
            } catch (\Throwable) {
                // Analytics must never break the chat (e.g. table not migrated).
            }
        }
    }
}
