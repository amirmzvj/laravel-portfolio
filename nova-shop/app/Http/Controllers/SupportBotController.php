<?php

namespace App\Http\Controllers;

use App\Support\BotAnalytics;
use App\Support\SupportBot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportBotController extends Controller
{
    /**
     * Answer a support-chat message as JSON:
     * {reply, suggestions[], cards[], links[], filters, intent, ask_rating}.
     * The client echoes `filters` back so follow-ups refine the search and
     * sends recent user messages as `history` for the handoff summary.
     */
    public function ask(Request $request, SupportBot $bot): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'filters' => ['nullable', 'array'],
            'filters.q' => ['nullable', 'string', 'max:100'],
            'filters.category' => ['nullable', 'string', 'max:50'],
            'filters.max_price' => ['nullable', 'integer', 'min:0'],
            'filters.min_price' => ['nullable', 'integer', 'min:0'],
            'filters.only_discount' => ['nullable', 'boolean'],
            'filters.featured' => ['nullable', 'boolean'],
            'filters.in_stock' => ['nullable', 'boolean'],
            'filters.sort' => ['nullable', 'string', 'max:30'],
            'filters.last_ids' => ['nullable', 'array', 'max:3'],
            'filters.last_ids.*' => ['integer'],
            'filters.exclude_id' => ['nullable', 'integer'],
            'filters.prefs' => ['nullable', 'array'],
            'filters.prefs.max_price' => ['nullable', 'integer', 'min:0'],
            'filters.prefs.category' => ['nullable', 'string', 'max:50'],
            'filters.prefs.only_discount' => ['nullable', 'boolean'],
            'filters.prefs.sort' => ['nullable', 'string', 'max:30'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*' => ['string', 'max:300'],
        ], [
            'message.required' => 'پیام خود را بنویسید.',
            'message.string' => 'پیام باید متن باشد.',
            'message.max' => 'پیام شما بیش از حد طولانی است؛ کوتاه‌تر بنویسید.',
        ]);

        if (trim($validated['message']) === '') {
            return response()->json([
                'message' => 'پیام خود را بنویسید.',
                'errors' => ['message' => ['پیام خود را بنویسید.']],
            ], 422);
        }

        return response()->json(
            $bot->answer($validated['message'], $validated['filters'] ?? [], $validated['history'] ?? []),
        );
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
            'message' => 'ممنون از بازخوردت!',
        ]);
    }
}
