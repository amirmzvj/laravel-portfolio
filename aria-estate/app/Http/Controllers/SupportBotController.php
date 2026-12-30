<?php

namespace App\Http\Controllers;

use App\Support\BotAnalytics;
use App\Support\SupportBot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SupportBotController extends Controller
{
    /**
     * Answer a support-chat message.
     *
     * Accepts JSON {message, context?: {filters, history, prefs, state}}
     * (or top-level {filters, history, prefs, state}) and returns
     * {reply, suggestions, cards, links, filters, prefs, state, stage,
     * intent, ask_rating, …}. The client echoes `filters`, `prefs`
     * (remembered preferences) and `state` (e.g. an in-progress
     * in-chat booking) back on the next message, and sends recent
     * user messages as `history` for the human-handoff summary.
     */
    public function __invoke(Request $request, SupportBot $bot): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'context' => ['nullable', 'array'],
            'context.filters' => ['nullable', 'array'],
            'context.prefs' => ['nullable', 'array'],
            'context.state' => ['nullable', 'array'],
            'context.history' => ['nullable', 'array', 'max:10'],
            'context.history.*' => ['string', 'max:300'],
            'filters' => ['nullable', 'array'],
            'prefs' => ['nullable', 'array'],
            'state' => ['nullable', 'array'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*' => ['string', 'max:300'],
        ], [
            'message.required' => 'پیام را وارد کنید.',
            'message.max' => 'پیام بیش از حد طولانی است.',
        ]);

        $previousFilters = $data['context']['filters'] ?? $data['filters'] ?? [];
        $history = $data['context']['history'] ?? $data['history'] ?? [];
        $context = [
            'prefs' => $data['context']['prefs'] ?? $data['prefs'] ?? [],
            'state' => $data['context']['state'] ?? $data['state'] ?? [],
        ];

        return response()->json($bot->answer(trim($data['message']), $previousFilters, $history, $context));
    }

    /** Store the 👍/👎 satisfaction rating shown at conversation end. */
    public function rate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'in:up,down'],
            'intent' => ['nullable', 'string', 'max:50'],
        ]);

        BotAnalytics::rate($data['rating'], $data['intent'] ?? null);

        return response()->json([
            'ok' => true,
            'message' => 'ممنون از بازخوردتان!',
        ]);
    }

    /**
     * Simple behind-the-scenes report: question/intent counts,
     * unanswered questions, ratings and handoff summaries.
     * If SUPPORT_REPORT_TOKEN is set in .env, ?token=… is required.
     */
    public function report(Request $request): View|Response
    {
        $token = env('SUPPORT_REPORT_TOKEN');
        if (is_string($token) && $token !== ''
            && ! hash_equals($token, (string) $request->query('token', ''))) {
            return response('دسترسی به گزارش نیازمند توکن است.', 403);
        }

        return view('support-report', ['report' => BotAnalytics::summary()]);
    }
}
