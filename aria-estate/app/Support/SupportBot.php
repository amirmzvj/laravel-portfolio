<?php

namespace App\Support;

use App\Models\Agent;
use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rule-based Persian support bot for Aria Estate.
 *
 * Understands free-form Persian (with Arabic ي/ك, Persian/Arabic digits,
 * ZWNJ or plain spaces, word numbers like «سه خواب» and budgets like
 * «زیر ۱۰ میلیارد»), searches the real property database, answers
 * questions about visits, estimates, loans, commission, selling,
 * agents and working hours, and keeps conversational context: the
 * filters it used are returned to the client, which echoes them back
 * so follow-ups like «ارزان‌ترش رو نشون بده» or «فقط تبریز» refine
 * the previous search instead of starting over.
 *
 * Replies are safe HTML generated here; every dynamic value taken
 * from the database or the user is escaped before interpolation.
 *
 * This is a rule-based assistant (no generative AI): typo-tolerant
 * Persian/English keyword matching, colloquial Tehrani/Tabrizi slang,
 * multi-question messages answered part by part, remembered
 * preferences (budget, neighborhood, bedrooms, loan terms…),
 * in-chat visit booking (a real Inquiry record), side-by-side
 * comparison of two properties, custom loan calculations,
 * clarification questions, conversational follow-ups («اولی رو به
 * علاقه‌مندی اضافه کن», «مشابه این», «بدون پارکینگ», «یه خواب بیشتر»),
 * stage-aware quick-reply chips, human handoff with a ready summary,
 * and server-side question/unanswered logging (BotAnalytics).
 */
class SupportBot
{
    private const PHONE = '۰۴۱ - ۳۳۳۳ ۳۳۳۳';

    private const PHONE_HREF = 'tel:+984133333333';

    private const EMAIL = 'info@ariaestate.ir';

    private const ADDRESS = 'تبریز، ولیعصر، خیابان پروین اعتصامی، ساختمان آریا، طبقه همکف';

    private const HOURS = 'شنبه تا پنجشنبه، ۹ صبح تا ۹ شب';

    /** Word numbers understood in phrases like «سه خواب» / «دو میلیارد». */
    private const WORD_NUMBERS = [
        'یک' => 1, 'یه' => 1, 'دو' => 2, 'سه' => 3, 'چهار' => 4, 'پنج' => 5,
        'شش' => 6, 'هفت' => 7, 'هشت' => 8, 'نه' => 9, 'ده' => 10,
        'یازده' => 11, 'دوازده' => 12, 'سیزده' => 13, 'چهارده' => 14,
        'پانزده' => 15, 'شانزده' => 16, 'هفده' => 17, 'هجده' => 18,
        'نوزده' => 19, 'بیست' => 20, 'سی' => 30, 'چهل' => 40,
        'پنجاه' => 50, 'شصت' => 60, 'هفتاد' => 70, 'هشتاد' => 80,
        'نود' => 90, 'صد' => 100, 'دویست' => 200, 'سیصد' => 300,
        'چهارصد' => 400, 'پانصد' => 500, 'ششصد' => 600,
        'هفتصد' => 700, 'هشتصد' => 800, 'نهصد' => 900,
    ];

    private const FEATURE_KEYWORDS = [
        'parking' => ['پارکینگ'],
        'elevator' => ['آسانسور', 'اسانسور'],
        'storage' => ['انباری'],
        'balcony' => ['بالکن', 'تراس'],
    ];

    private const FEATURE_LABELS = [
        'parking' => 'پارکینگ',
        'elevator' => 'آسانسور',
        'storage' => 'انباری',
        'balcony' => 'بالکن',
    ];

    /** Everyday synonyms canonicalised before parsing (token => token(s)). */
    private const SYNONYMS = [
        'خونه' => 'خانه', 'خونم' => 'خانه ام', 'خوابه' => 'خواب', 'اتاقه' => 'اتاق',
        'تومن' => 'تومان', 'مستاجرم' => 'اجاره', 'خریدارم' => 'خرید',
        'ارزون' => 'ارزان', 'گرون' => 'گران', 'ارزونتر' => 'ارزان تر',
        'ارزانتر' => 'ارزان تر', 'گرونتر' => 'گران تر', 'گرانتر' => 'گران تر',
        'بزرگتر' => 'بزرگ تر', 'ارزانترین' => 'ارزان ترین', 'گرانترین' => 'گران ترین',
        'دوتا' => 'دو', 'ستا' => 'سه', 'چارتا' => 'چهار',
    ];

    /** Mixed-English words understood in Persian messages. */
    private const ENGLISH_WORDS = [
        'apartment' => 'اپارتمان', 'villa' => 'ویلا', 'penthouse' => 'پنت هاوس',
        'duplex' => 'دوبلکس', 'rent' => 'اجاره', 'buy' => 'خرید', 'sale' => 'فروش',
        'cheap' => 'ارزان', 'cheapest' => 'ارزان ترین', 'parking' => 'پارکینگ',
        'elevator' => 'اسانسور', 'balcony' => 'بالکن', 'storage' => 'انباری',
        'bedroom' => 'خواب', 'bedrooms' => 'خواب', 'tabriz' => 'تبریز',
        'tehran' => 'تهران', 'valiasr' => 'ولیعصر', 'roshdieh' => 'رشدیه',
        'roshdiye' => 'رشدیه', 'elgoli' => 'ائل گلی', 'fereshteh' => 'فرشته',
        'price' => 'قیمت', 'visit' => 'بازدید', 'loan' => 'وام',
        'commission' => 'کمیسیون', 'agent' => 'مشاور', 'phone' => 'تلفن',
        'under' => 'زیر', 'below' => 'زیر', 'above' => 'بالای',
        'with' => 'با', 'and' => 'و', 'show' => 'نشون بده', 'looking' => 'دنبال',
        'want' => 'می خوام', 'hello' => 'سلام', 'hi' => 'سلام',
        'thanks' => 'ممنون', 'please' => 'لطفا', 'in' => 'در', 'at' => 'در',
        'the' => '', 'a' => '', 'an' => '', 'i' => '', 'me' => '', 'for' => 'برای',
        'ok' => 'باشه', 'yes' => 'بله', 'no' => 'نه', 'human' => 'انسان',
        'operator' => 'اپراتور', 'billion' => 'میلیارد', 'million' => 'میلیون',
    ];

    /**
     * Colloquial phrase replacements (Tehrani + Tabrizi/Azeri-flavoured
     * Persian), applied before tokenising: «دمت گرم» -> «ممنون»,
     * «نشونم بده ببینم» -> «نشون بده», «تو مایه‌های» -> «حدود».
     */
    private const SLANG_PHRASES = [
        'دستت درد نکنه' => 'ممنون', 'دست شما درد نکنه' => 'ممنون',
        'دمت گرم' => 'ممنون', 'ساغ اول' => 'ممنون', 'ساغول' => 'ممنون',
        'قربونت برم' => 'ممنون', 'فدات شم' => 'ممنون', 'ایول' => 'ممنون',
        'چاکرم' => 'سلام', 'نوکرتم' => 'سلام', 'سلام علیکم' => 'سلام',
        'نشونم بده' => 'نشون بده', 'نشون بده ببینم' => 'نشون بده',
        'بیار ببینم' => 'نشون بده', 'بده ببینم' => 'نشون بده',
        'میتونی نشون بدی' => 'نشون بده', 'می تونی نشون بدی' => 'نشون بده',
        'میشه نشون بدی' => 'نشون بده', 'می شه نشون بدی' => 'نشون بده',
        'تو مایه های' => 'حدود', 'دور و بر' => 'حدود', 'حدودا' => 'حدود',
        'تقریبا' => 'حدود', 'کم و بیش' => 'حدود',
        'قابلی نداره' => '', 'بی خیال' => 'لغو', 'بیخیال' => 'لغو',
        'چطوری' => 'سلام', 'خوبی' => 'سلام', 'چه خبر' => 'سلام',
        'می خوام ببینمش' => 'بازدید می خوام', 'میخوام ببینمش' => 'بازدید می خوام',
    ];

    /** Colloquial single tokens canonicalised before parsing. */
    private const SLANG_TOKENS = [
        'چقده' => 'چقدر', 'چقد' => 'چقدر', 'چنتا' => 'چند', 'چن' => 'چند',
        'متراژش' => 'متراژ', 'خوابش' => 'خواب', 'قیمتش' => 'قیمت',
        'پولم' => 'بودجه', 'پولوم' => 'بودجه', 'پولمون' => 'بودجه',
        'چوخ' => 'خیلی', 'یاخچی' => 'خوب', 'یاخشی' => 'خوب',
        'هاردا' => 'کجا', 'نجه' => 'چطور', 'کرایه' => 'اجاره',
        'واسه' => 'برای', 'واسش' => 'برای', 'برام' => 'برای من',
        'میخام' => 'می خوام', 'نمیخام' => 'نمی خوام', 'میخواهم' => 'می خوام',
        'نمیخواهم' => 'نمی خوام', 'دارین' => 'دارید', 'هستین' => 'هستید',
        'بدی' => 'بده', 'بگین' => 'بگید', 'بگو' => 'بگید',
        'مفت' => 'ارزان', 'شیک' => 'لوکس', 'خفن' => 'منتخب',
        'داداش' => '', 'رفیق' => '', 'بابا' => '', 'آخه' => '', 'اخه' => '',
        'والا' => '', 'بخدا' => '', 'اصلا' => '', 'اصلاً' => '',
        'یهو' => '', 'خلاصه' => '', 'راستش' => '',
        'اوکی' => 'باشه', 'اوکیه' => 'باشه', 'حله' => 'باشه',
        'تمومه' => 'باشه', 'قبول' => 'باشه',
    ];

    /** Dictionary for typo correction (edit distance 1, or 2 when long). */
    private const TYPO_DICTIONARY = [
        'اپارتمان', 'ویلا', 'پنت', 'هاوس', 'دوبلکس', 'اجاره', 'رهن', 'خرید', 'فروش',
        'پارکینگ', 'اسانسور', 'انباری', 'بالکن', 'تراس', 'بازدید', 'رزرو', 'کمیسیون',
        'مشاور', 'تلفن', 'تماس', 'ساعت', 'کاری', 'وام', 'اقساط', 'قسط', 'براورد',
        'قیمت', 'متر', 'خواب', 'اتاق', 'محله', 'تبریز', 'تهران', 'ولیعصر', 'رشدیه',
        'فرشته', 'زعفرانیه', 'باغمیشه', 'سعادت', 'شهرک', 'ارزان', 'گران', 'منتخب',
        'مبله', 'نوساز', 'طبقه', 'سند', 'مبایعه', 'علاقه', 'مقایسه', 'سرمایه',
        'گذاری', 'سلام', 'ممنون', 'خداحافظ', 'میلیارد', 'میلیون', 'هزار', 'تومان',
        'زیر', 'بالای', 'حداقل', 'حداکثر', 'بودجه', 'انسان', 'اپراتور', 'خانه',
        'ملک', 'گزینه', 'مشابه', 'اولی', 'دومی', 'سومی', 'همین', 'بدون', 'فقط',
        'ترجیحات', 'یادت', 'فراموش', 'لغو', 'تایید', 'فردا', 'امروز', 'شنبه',
        'موبایل', 'شماره', 'اسمم', 'چقدر', 'مقایسه', 'رزرو', 'بازدید',
    ];

    /** Real words that must never be "corrected" into a dictionary word. */
    private const PROTECTED_WORDS = [
        'سلامت', 'سلامتی', 'واحد', 'فایل', 'نشان', 'نشون', 'بده', 'پیدا', 'دنبال',
        'لیست', 'همه', 'چنده', 'چقدر', 'چطور', 'چگونه', 'کجاست', 'کیه', 'چیه',
        'میخوام', 'می', 'خوام', 'خواهم', 'لطفا', 'برای', 'این', 'اون', 'آن',
        'رو', 'را', 'به', 'از', 'با', 'در', 'که', 'یه', 'یک', 'دو', 'سه',
        'دارید', 'داری', 'داریم', 'هست', 'هستش', 'باشه', 'باشد', 'اگر', 'اگه',
        'دیگه', 'دیگر', 'بیشتر', 'کمتر', 'جدید', 'جدیدترین', 'بهترین', 'ویژه',
        'منتخب', 'سرمایه', 'گذاری', 'بازده', 'سود', 'ارزش', 'محضر', 'قولنامه',
        'مالیات', 'عوارض', 'دفترخانه', 'ایمیل', 'ادرس', 'آدرس', 'دفتر',
        'علاقه', 'مندی', 'علاقهمندی', 'اضافه', 'حذف', 'توضیح', 'جزئیات',
        'محله', 'محلهها', 'شهر', 'شهرهایی', 'مناطق', 'پوشش', 'میانگین',
        'تخمین', 'ارزش', 'ملکم', 'خانهام', 'بفروشم', 'میفروشم', 'فروشنده',
        'کارشناسی', 'رایگان', 'حق', 'الزحمه', 'هزینه', 'جانبی', 'جانبیها',
        'تعطیل', 'باز', 'هستید', 'ساعات', 'چه', 'ساعتی', 'ماشین', 'حساب',
        'ماهانه', 'ماهی', 'پرداخت', 'پیش', 'درصد', 'ساله', 'سال', 'ساخت',
        'کلید', 'نخورده', 'نوساخته', 'مستاجر', 'فروشی', 'بخرم', 'میخرم',
        'سوئیت', 'استخردار', 'لوکس', 'مدرن', 'کلاسیک', 'نوساز', 'مبله',
    ];

    private string $text = '';

    private string $compact = '';

    /** @var string[] */
    private array $tokens = [];

    /** Intent of the current answer (for analytics + the client). */
    private string $intent = 'fallback';

    /** Ask the widget to show the 👍/👎 satisfaction rating. */
    private bool $askRating = false;

    /** The user message was longer than 500 chars and got truncated. */
    private bool $truncated = false;

    /** @var string[] recent user messages, for the handoff summary */
    private array $history = [];

    /** @var array<string, mixed> remembered user preferences (echoed by the client) */
    private array $prefs = [];

    /** @var array<string, mixed> conversation state, e.g. an in-progress booking */
    private array $state = [];

    /** Recursion guard for multi-question segmentation. */
    private int $segmentDepth = 0;

    /**
     * @param  array<string, mixed>  $previousFilters  filters echoed back by the client
     * @param  string[]  $history  recent user messages (for the handoff summary)
     * @param  array<string, mixed>  $context  remembered prefs + conversation state echoed by the client
     * @return array{reply:string, suggestions:string[], cards:array, links:array, filters:array, prefs:array, state:array, stage:string, intent:string, ask_rating:bool}
     */
    public function answer(string $message, array $previousFilters = [], array $history = [], array $context = []): array
    {
        $result = $this->answerInternal($message, $previousFilters, $history, $context);
        BotAnalytics::logQuestion(
            $message,
            $result['intent'] ?? 'fallback',
            ! in_array($result['intent'] ?? 'fallback', ['fallback', 'gibberish'], true),
            $result['stage'] ?? null,
        );

        return $result;
    }

    private function answerInternal(string $message, array $previousFilters, array $history, array $context = []): array
    {
        $this->prefs = $this->sanitizePrefs(is_array($context['prefs'] ?? null) ? $context['prefs'] : []);
        $this->state = $this->sanitizeState(is_array($context['state'] ?? null) ? $context['state'] : []);
        $this->intent = 'fallback';
        $this->askRating = false;
        $this->history = array_slice(array_values(array_filter(array_map(
            fn ($line) => is_string($line) ? mb_substr(trim($line), 0, 200) : '',
            $history,
        ))), -10);

        // --- edge cases: empty / very long ------------------------------
        $this->truncated = mb_strlen($message) > 1000;
        if ($this->truncated) {
            $message = mb_substr($message, 0, 1000);
        }
        if (trim($message) === '') {
            $this->intent = 'clarify';

            return $this->respond(
                'پیامتان خالی بود. بنویسید دنبال چه ملکی هستید؛ مثلاً «آپارتمان سه‌خواب در ولیعصر زیر ۱۵ میلیارد» یا یکی از پیشنهادهای زیر را انتخاب کنید.',
                $this->defaultSuggestions(),
                filters: $this->sanitizeFilters($previousFilters),
            );
        }

        // --- edge case: emoji-only ---------------------------------------
        $emojiReply = $this->emojiOnlyReply($message, $previousFilters);
        if ($emojiReply !== null) {
            return $emojiReply;
        }

        $this->text = $this->canonicalize(self::normalize($message));
        $this->compact = str_replace(' ', '', $this->text);
        $this->tokens = array_values(array_filter(explode(' ', $this->text)));

        // --- multi-question message: answer part by part -------------------
        if ($this->segmentDepth === 0 && empty($this->state['booking'])) {
            $segments = $this->splitSegments($message);
            if (count($segments) >= 2) {
                return $this->answerSegments($segments, $previousFilters, $history);
            }
        }

        // --- an in-progress in-chat booking consumes the reply -------------
        if (! empty($this->state['booking'])
            && ! $this->has('با انسان', 'اپراتور', 'آدم واقعی')) {
            return $this->bookingStepReply($message, $this->sanitizeFilters($previousFilters));
        }

        $previous = $this->sanitizeFilters($previousFilters);
        [$newFilters, $meta] = $this->parse($message, $previous);
        $filters = $this->mergeFilters($previous, $newFilters, $meta);
        $this->updatePrefs($filters, $meta, $message);

        // --- edge case: gibberish -----------------------------------------
        if ($this->isGibberish()) {
            $this->intent = 'gibberish';

            return $this->respond(
                'ببخشید، این پیام را متوجه نشدم. می‌توانم با جمله خودتان ملک پیدا کنم؛ مثلاً «ویلا در ائل‌گلی بالای ۳۰۰ متر» یا «اجاره سه‌خواب در رشدیه». '
                . 'اگر ترجیح می‌دهید با انسان صحبت کنید: <a href="' . self::PHONE_HREF . '">' . self::PHONE . '</a> (' . self::HOURS . ')',
                array_merge($this->defaultSuggestions(), ['با انسان صحبت کنم']),
                links: [$this->link('تماس با مشاور', route('contact'))],
                filters: $filters,
            );
        }

        $hasSearchSignal = $newFilters !== []
            || ($meta['follow_up'] ?? false)
            || $this->has('ملک', 'خانه', 'واحد', 'فایل', 'گزینه', 'نشان بده', 'نشون بده',
                'پیدا کن', 'دنبال', 'لیست', 'همه املاک', 'خرید', 'بخرم', 'اجاره', 'رهن');

        // --- conversational basics -------------------------------------
        if ($this->has('ممنون', 'مرسی', 'تشکر', 'سپاس') && ! $hasSearchSignal) {
            $this->intent = 'thanks';
            $this->askRating = true;

            return $this->respond(
                'خواهش می‌کنم! خوشحالم که کمک کردم. اگر دنبال ملک خاصی هستید یا سؤال دیگری دارید، همین‌جا بپرسید. '
                . 'اگر مایل بودید، با دکمه‌های زیر کیفیت پاسخ‌گویی‌ام را هم ارزیابی کنید.',
                ['آپارتمان سه‌خواب در ولیعصر', 'ارزان‌ترین ملک‌ها', 'رزرو بازدید چطوره؟'],
                filters: $filters,
            );
        }

        if (($this->has('خداحافظ', 'خدا حافظ') || in_array('بای', $this->tokens, true)) && ! $hasSearchSignal) {
            $this->intent = 'goodbye';
            $this->askRating = true;

            return $this->respond(
                'خداحافظ! هر وقت برای خرید، فروش یا اجاره ملک نیاز به مشاوره داشتید، من و تیم آریا استیت کنارتان هستیم.',
                ['سلام', 'املاک منتخب رو نشون بده'],
                filters: $filters,
            );
        }

        if ($this->has('راهنما', 'چیکار میتونی', 'چه کارهایی', 'چه کاری میتونی', 'تو کی هستی', 'شما کی هستید')
            || $this->text === 'کمک') {
            $this->intent = 'help';

            return $this->respond($this->capabilitiesText(), $this->defaultSuggestions(), filters: $filters);
        }

        // --- human handoff -------------------------------------------------
        if ($this->has('با انسان', 'انسان صحبت', 'اپراتور', 'پشتیبانی انسانی', 'وصل کن', 'وصل کنید',
            'آدم واقعی', 'کارشناس انسانی', 'human', 'operator')) {
            return $this->handoffReply($filters, $message);
        }

        // --- remembered preferences -----------------------------------------
        $prefsReply = $this->prefsReply($filters);
        if ($prefsReply !== null) {
            return $prefsReply;
        }

        // --- in-chat visit booking -------------------------------------------
        if ($this->isBookingTrigger()) {
            return $this->startBooking($message, $previous, $filters);
        }

        // --- side-by-side comparison of two shown properties ------------------
        if ($this->isCompareTrigger()) {
            return $this->compareReply($previous, $filters);
        }

        // --- follow-ups about the cards already shown ----------------------
        $cardFollowUp = $this->cardFollowUpReply($previous, $filters);
        if ($cardFollowUp !== null) {
            return $cardFollowUp;
        }

        // --- information intents (possibly several at once) ----------------
        $intents = $this->infoIntents();
        $strongSearch = $newFilters !== []
            && $this->has('نشون بده', 'نشان بده', 'پیدا کن', 'دنبال', 'لیست کن');

        if (count($intents) >= 2 && ! $strongSearch) {
            $this->intent = 'multi';

            return $this->mergeReplies(
                array_map(fn ($intent) => $this->dispatchInfo($intent, $filters, $meta, $hasSearchSignal, $newFilters), $intents),
                $filters,
            );
        }

        if (count($intents) === 1) {
            $appendable = ['hours', 'contact', 'commission', 'favorites_compare', 'neighborhoods', 'document'];
            if ($strongSearch && in_array($intents[0], $appendable, true)) {
                // «آپارتمان ولیعصر نشون بده و ساعت کاری‌تون چنده؟» — search + answer.
                $this->intent = 'multi';
                $search = $this->searchReply($filters, $this->isGreeting() ? 'سلام! ' : '');
                $info = $this->dispatchInfo($intents[0], $filters, $meta, $hasSearchSignal, $newFilters);
                $search['reply'] .= '<br><br>' . $info['reply'];
                $search['links'] = $this->uniqueLinks(array_merge($search['links'], $info['links']));
                $search['suggestions'] = array_slice(array_values(array_unique(
                    array_merge($search['suggestions'], $info['suggestions'])
                )), 0, 4);
                $search['intent'] = 'multi';

                return $search;
            }

            $this->intent = $intents[0];

            return $this->dispatchInfo($intents[0], $filters, $meta, $hasSearchSignal, $newFilters);
        }

        // --- clarification for ambiguous requests --------------------------
        $clarify = $this->clarificationReply($previous, $newFilters, $filters);
        if ($clarify !== null) {
            return $clarify;
        }

        // --- search ------------------------------------------------------
        if ($hasSearchSignal) {
            $this->intent = 'search';
            $prefix = $this->isGreeting() ? 'سلام! ' : '';

            return $this->searchReply($filters, $prefix);
        }

        if ($this->isGreeting()) {
            $this->intent = 'greeting';

            return $this->respond(
                'سلام و خوش آمدید به آریا استیت! من دستیار قانون‌محور شما هستم و بر اساس فایل‌های واقعی سایت پاسخ می‌دهم. '
                . 'دنبال خرید هستید یا اجاره؟ محله، تعداد خواب یا بودجه‌تان را بگویید تا بهترین فایل‌ها را همین‌جا نشانتان بدهم؛ '
                . 'مثلاً: «آپارتمان سه‌خواب در ولیعصر زیر ۱۵ میلیارد».',
                $this->defaultSuggestions(),
                filters: $filters,
            );
        }

        // --- fallback with escalation ------------------------------------
        return $this->respond(
            'ببخشید، دقیقاً متوجه منظورتان نشدم. می‌توانم ملک پیدا کنم، قیمت ملکتان را برآورد کنم، قسط وام را حساب کنم یا برای بازدید راهنمایی‌تان کنم. '
            . 'مثلاً بنویسید: «ویلا در ائل‌گلی بالای ۳۰۰ متر» یا «اجاره سه‌خواب در رشدیه».<br>'
            . 'اگر ترجیح می‌دهید با انسان صحبت کنید: <a href="' . self::PHONE_HREF . '">' . self::PHONE . '</a> (' . self::HOURS . ')',
            array_merge($this->defaultSuggestions(), ['با انسان صحبت کنم']),
            links: [
                $this->link('تماس با مشاور', route('contact')),
                $this->link('مشاهده همه املاک', route('properties.index')),
            ],
            filters: $filters,
        );
    }

    /**
     * Information intents present in the message, in priority order.
     * Several can be present at once («کمیسیون و ساعت کاری چقدره؟»).
     *
     * @return string[]
     */
    private function infoIntents(): array
    {
        $intents = [];
        if ($this->isSellingIntent()) {
            $intents[] = 'selling';
        }
        if ($this->has('کمیسیون', 'حق الزحمه', 'هزینه های جانبی', 'هزینه جانبی', 'مالیات', 'دفترخانه', 'هزینه سند', 'عوارض')) {
            $intents[] = 'commission';
        }
        if ($this->has('ساعت کاری', 'ساعات کاری', 'چه ساعتی', 'کی باز', 'باز هستید', 'تعطیل')) {
            $intents[] = 'hours';
        }
        if ($this->has('علاقه مندی', 'علاقهمندی', 'مقایسه')) {
            $intents[] = 'favorites_compare';
        }
        if ($this->has('محله ها', 'چه محله', 'کجاها ملک', 'چه شهرهایی', 'در چه شهر', 'مناطق تحت پوشش')) {
            $intents[] = 'neighborhoods';
        }
        if ($this->has('هر متر') && $this->has('قیمت', 'چنده', 'چقدر', 'میانگین')) {
            $intents[] = 'price_per_meter';
        }
        if ($this->has('برآورد', 'تخمین قیمت', 'چقدر می ارزه', 'چقدر میارزه', 'ارزش ملکم', 'قیمت ملکم', 'ملکم چقدر')) {
            $intents[] = 'estimate';
        }
        if ($this->has('وام', 'اقساط', 'قسط', 'ماشین حساب', 'نرخ سود', 'نرخ')) {
            $intents[] = 'mortgage';
        }
        if ($this->has('بازدید', 'رزرو')) {
            $intents[] = 'visit';
        }
        if ($this->has('سرمایه گذاری', 'بازده', 'فرصت خرید', 'زیر قیمت بازار', 'ارزش خرید', 'سود ده')) {
            $intents[] = 'investment';
        }
        if ($this->has('مشاور', 'شماره تماس', 'تلفن', 'تماس', 'آدرس دفتر', 'ایمیل', 'کارشناس صحبت')) {
            $intents[] = 'contact';
        }
        if ($this->has('سند', 'مبایعه', 'محضر', 'قولنامه', 'انتقال سند')) {
            $intents[] = 'document';
        }

        return $intents;
    }

    private function dispatchInfo(string $intent, array $filters, array $meta, bool $hasSearchSignal, array $newFilters): array
    {
        return match ($intent) {
            'selling' => $this->sellingReply($filters),
            'commission' => $this->commissionReply($filters),
            'hours' => $this->hoursReply($filters),
            'favorites_compare' => $this->favoritesCompareReply($filters),
            'neighborhoods' => $this->neighborhoodsReply($filters),
            'price_per_meter' => $this->pricePerMeterReply($filters),
            'estimate' => $this->estimateReply($filters, $meta),
            'mortgage' => $this->mortgageReply($filters, $meta),
            'visit' => $this->visitReply($filters, $hasSearchSignal && $newFilters !== []),
            'investment' => $this->investmentReply($filters),
            'contact' => $this->contactReply($filters),
            'document' => $this->documentReply($filters),
            default => $this->respond('', $this->defaultSuggestions(), filters: $filters),
        };
    }

    private function hoursReply(array $filters): array
    {
        return $this->respond(
            'دفتر آریا استیت <strong>' . self::HOURS . '</strong> باز است و من هم به‌صورت آنلاین، شبانه‌روزی پاسخ‌گوی شما هستم. '
            . 'رزرو بازدید از صفحه هر ملک در هر ساعتی ممکن است؛ مشاور در ساعات کاری برای تأیید نهایی تماس می‌گیرد.',
            ['شماره تماس رو بده', 'رزرو بازدید چطوره؟', 'آپارتمان در رشدیه'],
            links: [$this->link('صفحه تماس', route('contact'))],
            filters: $filters,
        );
    }

    private function documentReply(array $filters): array
    {
        return $this->respond(
            'در آریا استیت، بررسی سند، تنظیم مبایعه‌نامه و پیگیری مراحل محضر با تیم حقوقی ما انجام می‌شود تا معامله‌تان بدون دردسر پیش برود. '
            . 'برای بررسی مورد خاص ملک‌تان، مشاور حقوقی ما پاسخ‌گوست: <a href="' . self::PHONE_HREF . '">' . self::PHONE . '</a>',
            ['کمیسیون و هزینه‌های جانبی چقدره؟', 'با مشاور صحبت کنم', 'ملکم رو می‌خوام بفروشم'],
            links: [$this->link('تماس با ما', route('contact')), $this->link('مشاوران', route('agents.index'))],
            filters: $filters,
        );
    }

    /** Merge several intent replies into one multi-intent answer. */
    private function mergeReplies(array $results, array $filters): array
    {
        $reply = implode('<br><br>', array_filter(array_column($results, 'reply')));
        $suggestions = [];
        $links = [];
        $cards = [];
        $mergedFilters = $filters;
        foreach ($results as $result) {
            $suggestions = array_merge($suggestions, $result['suggestions'] ?? []);
            $links = array_merge($links, $result['links'] ?? []);
            if ($cards === [] && ! empty($result['cards'])) {
                $cards = $result['cards'];
                $mergedFilters = $result['filters'] ?? $filters;
            }
        }

        return [
            'reply' => $reply,
            'suggestions' => array_slice(array_values(array_unique($suggestions)), 0, 4),
            'cards' => $cards,
            'links' => $this->uniqueLinks($links),
            'filters' => $mergedFilters,
            'prefs' => $this->prefs,
            'state' => $this->state,
            'stage' => $this->stage(),
            'intent' => 'multi',
            'ask_rating' => false,
        ];
    }

    private function uniqueLinks(array $links): array
    {
        $seen = [];
        $unique = [];
        foreach ($links as $link) {
            if (! isset($seen[$link['url']])) {
                $seen[$link['url']] = true;
                $unique[] = $link;
            }
        }

        return $unique;
    }

    /**
     * Ask a clarification question when the request is too vague to act
     * on («یه ملک می‌خوام», bare «اجاره», «قیمت چنده؟» with no context).
     */
    private function clarificationReply(array $previous, array $newFilters, array $filters): ?array
    {
        $hasContext = array_diff_key($previous, ['last_ids' => true]) !== [];

        if (! $hasContext && $newFilters === []
            && $this->has('ملک می خوام', 'یه ملک', 'یک ملک', 'خانه می خوام', 'یه خانه', 'ملک میخوام')) {
            $this->intent = 'clarify';

            return $this->respond(
                'حتماً! برای اینکه دقیق‌تر راهنمایی‌تان کنم: دنبال <strong>خرید</strong> هستید یا <strong>اجاره</strong>؟ '
                . 'و اگر محله یا بودجه خاصی مدنظرتان است بگویید؛ مثلاً «خرید آپارتمان در ولیعصر» یا «اجاره در رشدیه تا ۷۰ میلیون».',
                ['خرید آپارتمان در تبریز', 'اجاره در رشدیه', 'ارزان‌ترین ملک‌ها', 'با انسان صحبت کنم'],
                filters: $filters,
                extra: ['clarify' => true],
            );
        }

        // Bare «اجاره» / «خرید» with nothing else to go on.
        if (! $hasContext && array_keys($newFilters) === ['transaction'] && count($this->tokens) <= 4) {
            $this->intent = 'clarify';
            $rent = $newFilters['transaction'] === 'rent';

            return $this->respond(
                ($rent ? 'برای اجاره' : 'برای خرید') . ' در کدام شهر و محله دنبال ملک هستید؟ بودجه‌تان حدوداً چقدر است؟ '
                . 'مثلاً بنویسید: «' . ($rent ? 'اجاره سه‌خواب در رشدیه تا ۷۰ میلیون' : 'آپارتمان سه‌خواب در ولیعصر زیر ۱۵ میلیارد') . '»',
                $rent
                    ? ['اجاره در رشدیه', 'اجاره در ولیعصر', 'رهن کامل در تبریز']
                    : ['آپارتمان در ولیعصر', 'آپارتمان در تهران', 'ارزان‌ترین ملک‌ها'],
                filters: $filters,
                extra: ['clarify' => true],
            );
        }

        // «قیمت چنده؟» with no property or neighborhood in context.
        if ($this->has('قیمت چنده', 'قیمتش چنده', 'قیمت چند') && $newFilters === []
            && empty($previous['last_ids']) && ! isset($previous['neighborhood'])) {
            $this->intent = 'clarify';

            return $this->respond(
                'قیمت کدام ملک یا محله را می‌خواهید؟ می‌توانم میانگین قیمت هر متر یک محله را بگویم، '
                . 'قیمت ملکتان را برآورد کنم یا ارزان‌ترین فایل‌ها را نشانتان بدهم.',
                ['قیمت هر متر ولیعصر چنده؟', 'ملک ۱۲۰ متری در رشدیه چقدر می‌ارزه؟', 'ارزان‌ترین ملک‌ها'],
                filters: $filters,
                extra: ['clarify' => true],
            );
        }

        return null;
    }

    /**
     * Human handoff: summarise the conversation, store it server-side
     * for the team, and give the user the phone number + summary.
     */
    private function handoffReply(array $filters, string $currentMessage): array
    {
        $this->intent = 'handoff';

        $lines = $this->history;
        if ($lines === [] || end($lines) !== trim($currentMessage)) {
            $lines[] = mb_substr(trim($currentMessage), 0, 200);
        }
        $summary = "درخواست صحبت با انسان در چت آریا استیت
پیام‌های کاربر:
"
            . implode("
", array_map(fn ($line) => '- ' . $line, array_slice($lines, -6)));
        $description = $this->describeFilters($filters);
        if ($description !== '') {
            $summary .= "
جست‌وجوی فعلی: " . $description;
        }
        $prefsText = $this->prefsSummary();
        if ($prefsText !== '') {
            $summary .= "
ترجیحات به‌خاطرسپرده: " . $prefsText;
        }
        if (! empty($filters['last_ids'])) {
            $titles = Property::active()->whereIn('id', $filters['last_ids'])->pluck('title')->all();
            if ($titles !== []) {
                $summary .= "
آخرین کارت‌های نمایش‌داده‌شده: " . implode(' | ', $titles);
            }
        }
        if (! empty($this->state['booking'])) {
            $summary .= "
رزرو بازدید نیمه‌کاره در چت: " . json_encode($this->state['booking'], JSON_UNESCAPED_UNICODE);
        }
        $summary = BotAnalytics::maskPhones($summary);
        BotAnalytics::handoff($summary);

        $htmlLines = implode('<br>', array_map(
            fn ($line) => '• ' . e($line),
            array_slice($lines, -6),
        ));

        return $this->respond(
            'حتماً؛ درخواستتان برای صحبت با انسان ثبت شد و خلاصه گفت‌وگو برای تیم ما ذخیره شد تا مشاور بدون تکرار سؤال‌ها ادامه دهد.<br>'
            . '<strong>خلاصه گفت‌وگو:</strong><br>' . $htmlLines
            . ($description !== '' ? '<br>جست‌وجوی فعلی: ' . e($description) : '')
            . '<br>برای صحبت مستقیم همین حالا تماس بگیرید: <a href="' . self::PHONE_HREF . '">' . self::PHONE . '</a> (' . self::HOURS . ')'
            . ' یا از صفحه تماس درخواست تماس ثبت کنید.',
            ['آپارتمان سه‌خواب در ولیعصر', 'ارزان‌ترین ملک‌ها'],
            links: [
                $this->link('تماس با مشاور', route('contact')),
                $this->link('مشاوران', route('agents.index')),
            ],
            filters: $filters,
            extra: [
                'handoff' => true,
                'summary' => $summary,
                'actions' => [[
                    'label' => 'تماس با دفتر آریا',
                    'url' => self::PHONE_HREF,
                    'method' => 'GET',
                    'kind' => 'call',
                ]],
            ],
        );
    }

    /**
     * Follow-ups about the property cards already shown: «اولی رو به
     * علاقه‌مندی اضافه کن», «دومی رو به مقایسه اضافه کن», «مشابه این»,
     * «قیمتش چنده؟», «مشاور اولی کیه؟» …
     */
    private function cardFollowUpReply(array $previous, array $filters): ?array
    {
        $lastIds = $previous['last_ids'] ?? [];

        if ($this->has('مشابه این', 'مشابهش', 'مثل همین', 'شبیه این', 'مثل این')) {
            if ($lastIds !== []) {
                return $this->similarReply((int) $lastIds[0], $filters);
            }
            if (array_diff_key($previous, ['last_ids' => true]) !== []) {
                $this->intent = 'similar';

                return $this->searchReply($filters, 'گزینه‌های مشابه جست‌وجوی قبلی‌تان این‌هاست: ');
            }

            return null;
        }

        $ordinal = $this->ordinalIndex();
        $wantsAction = $this->has('علاقه', 'مقایسه', 'توضیح', 'جزئیات', 'مشاورش', 'تماسش');
        if ($ordinal === null && $lastIds !== [] && $wantsAction
            && $this->has('همین', 'این یکی')) {
            $ordinal = 0;
        }
        if ($ordinal === null) {
            // «قیمتش چنده؟» right after cards means the first card.
            if ($lastIds !== [] && $this->has('قیمتش', 'قیمت این', 'این چنده')) {
                $ordinal = 0;
            } else {
                return null;
            }
        }

        $index = $ordinal === -1 ? count($lastIds) - 1 : $ordinal;
        if (! isset($lastIds[$index])) {
            if (! $wantsAction) {
                return null; // e.g. «اولین فایل رو نشون بده» — a plain search
            }
            $this->intent = 'clarify';

            return $this->respond(
                'هنوز ملکی نشانتان نداده‌ام که به آن اشاره کنید. اول بگویید دنبال چه ملکی هستید تا چند گزینه بیاورم؛ بعد می‌توانید بگویید «اولی رو به علاقه‌مندی اضافه کن».',
                $this->defaultSuggestions(),
                filters: $filters,
                extra: ['clarify' => true],
            );
        }

        $property = Property::active()->with('agent')->find($lastIds[$index]);
        if ($property === null) {
            return null;
        }
        $filters['last_ids'] = [$property->id];

        if ($this->has('علاقه')) {
            $this->intent = 'action_favorite';
            $already = Selection::isFavorite($property);
            if (! $already) {
                Selection::toggleFavorite($property);
            }

            return $this->respond(
                $already
                    ? '«' . e($property->title) . '» از قبل در علاقه‌مندی‌هایتان هست. ❤'
                    : '«' . e($property->title) . '» به علاقه‌مندی‌هایتان اضافه شد. ❤ از آیکن قلب بالای سایت می‌توانید فهرستتان را ببینید.',
                ['مشابه این رو نشون بده', 'ارزان‌ترین ملک‌ها'],
                cards: $this->cards([$property]),
                links: [$this->link('علاقه‌مندی‌های من', route('favorites.index'))],
                filters: $filters,
            );
        }

        if ($this->has('مقایسه')) {
            $this->intent = 'action_compare';
            if (Selection::inCompare($property)) {
                $text = '«' . e($property->title) . '» از قبل در فهرست مقایسه است. ⚖';
            } else {
                $result = Selection::toggleCompare($property);
                $text = $result === 'full'
                    ? 'فهرست مقایسه پر است (حداکثر ' . Fa::digits(Selection::COMPARE_MAX) . ' ملک)؛ اول یکی را از مقایسه حذف کنید.'
                    : '«' . e($property->title) . '» به فهرست مقایسه اضافه شد. ⚖';
            }

            return $this->respond(
                $text,
                ['مشابه این رو نشون بده', 'املاک منتخب رو نشون بده'],
                cards: $this->cards([$property]),
                links: [$this->link('مقایسه ملک‌ها', route('compare.index'))],
                filters: $filters,
            );
        }

        if ($this->has('مشاور', 'تماس', 'تلفن')) {
            $this->intent = 'contact';
            $agent = $property->agent;
            $text = $agent
                ? 'مشاور «' . e($property->title) . '» <strong>' . e($agent->name) . '</strong> است: '
                    . '<a href="tel:' . e($agent->phone) . '">' . Fa::digits($agent->phone) . '</a> ('
                    . Fa::number($agent->deals_count) . ' معامله موفق).'
                : 'برای «' . e($property->title) . '» با دفتر ما تماس بگیرید: <a href="' . self::PHONE_HREF . '">' . self::PHONE . '</a>';

            return $this->respond(
                $text,
                ['رزرو بازدید چطوره؟', 'مشابه این رو نشون بده'],
                cards: $this->cards([$property]),
                filters: $filters,
            );
        }

        return $this->detailReply($property, $filters);
    }

    /** Ordinal reference to a shown card: اولی/دومی/سومی/آخری (-1 = last). */
    private function ordinalIndex(): ?int
    {
        $map = [
            'اولی' => 0, 'اولین' => 0, 'یکمی' => 0,
            'دومی' => 1, 'دومین' => 1,
            'سومی' => 2, 'سومین' => 2,
            'آخری' => -1, 'اخری' => -1, 'آخرین' => -1, 'اخرین' => -1,
        ];
        foreach ($this->tokens as $i => $token) {
            if (isset($map[$token])) {
                return $map[$token];
            }
            // «گزینه اول» / «ملک دوم» style.
            if (in_array($token, ['گزینه', 'ملک', 'فایل'], true)
                && isset($this->tokens[$i + 1])
                && isset(['اول' => 0, 'دوم' => 1, 'سوم' => 2][$this->tokens[$i + 1]])) {
                return ['اول' => 0, 'دوم' => 1, 'سوم' => 2][$this->tokens[$i + 1]];
            }
        }

        return null;
    }

    private function detailReply(Property $property, array $filters): array
    {
        $this->intent = 'detail';
        $features = [];
        foreach (self::FEATURE_LABELS as $key => $label) {
            if ($property->{$key}) {
                $features[] = $label;
            }
        }
        $lines = '<strong>' . e($property->title) . '</strong><br>'
            . e($property->city) . '، ' . e($property->neighborhood) . ' · ' . e($property->typeLabel())
            . ' · ' . Fa::digits($property->rooms) . ' خواب · ' . Fa::number($property->area) . ' متر'
            . ($property->floor ? ' · طبقه ' . Fa::digits($property->floor) : '')
            . ($property->year_built ? ' · ساخت ' . Fa::digits($property->year_built) : '')
            . '<br>قیمت: <strong>' . e($property->priceLabel()) . '</strong>'
            . ($property->rentLabel() ? ' · ' . e($property->rentLabel()) : '')
            . ($features !== [] ? '<br>امکانات: ' . implode('، ', $features) : '')
            . ($property->agent ? '<br>مشاور: ' . e($property->agent->name) : '');

        return $this->respond(
            $lines,
            ['همین رو به علاقه‌مندی اضافه کن', 'مشابه این رو نشون بده', 'رزرو بازدید چطوره؟'],
            cards: $this->cards([$property]),
            links: [$this->link('مشاهده و رزرو بازدید', route('properties.show', $property))],
            filters: $filters,
        );
    }

    private function similarReply(int $propertyId, array $filters): array
    {
        $property = Property::active()->find($propertyId);
        if ($property === null) {
            return $this->searchReply($filters);
        }
        $this->intent = 'similar';
        $similar = [
            'transaction' => $property->transaction,
            'type' => $property->type,
            'neighborhood' => $property->neighborhood,
            'city' => $property->city,
            'min_rooms' => max(1, (int) $property->rooms),
            'exclude_id' => $property->id,
        ];
        $base = $property->transaction === 'sale' ? $property->price : $property->mortgage;
        if ($base) {
            $similar['max_price'] = (int) ($base * 1.2);
        }

        return $this->searchReply($similar, 'مشابه «' . e($property->title) . '» این گزینه‌ها را پیدا کردم: ');
    }

    /** Friendly answer for emoji-only messages; null when not emoji-only. */
    private function emojiOnlyReply(string $message, array $previousFilters): ?array
    {
        if (! preg_match('/\p{Extended_Pictographic}/u', $message)) {
            return null;
        }
        $stripped = preg_replace('/[\p{Extended_Pictographic}\x{FE0F}\x{200D}\s\p{P}]/u', '', $message) ?? '';
        if ($stripped !== '') {
            return null; // real text plus emoji — normal parsing
        }

        $filters = $this->sanitizeFilters($previousFilters);
        if (str_contains($message, '👍') || str_contains($message, '👎')) {
            $this->intent = 'rating';

            return $this->respond(
                'ممنون از بازخوردتان! اگر باز هم دنبال ملکی بودید یا سؤالی داشتید، همین‌جا بپرسید.',
                $this->defaultSuggestions(),
                filters: $filters,
            );
        }
        if (preg_match('/[🏠🏡🏢🔑]/u', $message)) {
            $this->intent = 'search';

            return $this->searchReply(['featured' => true], 'این‌ها منتخب‌های آریا هستند: ');
        }
        if (str_contains($message, '❤') || str_contains($message, '♥')) {
            $this->intent = 'favorites_compare';

            return $this->favoritesCompareReply($filters);
        }
        if (str_contains($message, '📞') || str_contains($message, '☎')) {
            $this->intent = 'contact';

            return $this->contactReply($filters);
        }

        $this->intent = 'clarify';

        return $this->respond(
            'سلام! 👋 دنبال خرید هستید یا اجاره؟ محله، تعداد خواب یا بودجه‌تان را بنویسید تا بهترین فایل‌ها را نشانتان بدهم.',
            $this->defaultSuggestions(),
            filters: $filters,
            extra: ['clarify' => true],
        );
    }

    /** Keyboard-mash / unknown-English detection («asdfgh xyz», «اااااا»). */
    private function isGibberish(): bool
    {
        if (preg_match('/\p{Arabic}/u', $this->text)) {
            foreach ($this->tokens as $token) {
                if (mb_strlen($token) >= 5
                    && count(array_unique(mb_str_split($token))) === 1) {
                    return true;
                }
            }

            return false;
        }

        $known = array_keys(self::ENGLISH_WORDS);
        foreach ($this->tokens as $token) {
            if (is_numeric($token) || in_array($token, $known, true)) {
                continue;
            }

            return true;
        }

        return false;
    }

    /* ================================================================
       Parsing
       ================================================================ */

    /** Normalize Arabic/Persian variants, digits and punctuation. */
    public static function normalize(string $value): string
    {
        $value = strtr($value, [
            'ي' => 'ی', 'ى' => 'ی', 'ئ' => 'ی', 'ك' => 'ک', 'ة' => 'ه',
            'ؤ' => 'و', 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ۀ' => 'ه',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '٫' => '.', '٬' => '', '،' => ' ', '؛' => ' ', '؟' => ' ',
            '?' => ' ', '!' => ' ', '.' => ' ', ':' => ' ', '«' => ' ',
            '»' => ' ', '(' => ' ', ')' => ' ', '"' => ' ', "'" => ' ',
            'ـ' => '', "\u{200C}" => ' ', "\u{200D}" => ' ',
        ]);
        // Drop Arabic diacritics, keep letters/digits/%/decimal points inside numbers.
        $value = preg_replace('/[\x{064B}-\x{0652}\x{0670}]/u', '', $value) ?? $value;
        $value = preg_replace('/(?<!\d)\.|\.(?!\d)/u', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    /**
     * Canonicalise synonyms, mixed-English words and common typos so the
     * parser sees one vocabulary: «خونه ارزونتر» -> «خانه ارزان تر»,
     * «apartment in valiasr» -> «اپارتمان در ولیعصر»,
     * «پارکینک» -> «پارکینگ», «ولیعسر» -> «ولیعصر».
     */
    private function canonicalize(string $text): string
    {
        $dictionary = self::TYPO_DICTIONARY;
        foreach (Property::active()->distinct()->pluck('neighborhood') as $hood) {
            foreach (explode(' ', self::normalize($hood)) as $word) {
                if (mb_strlen($word) >= 3) {
                    $dictionary[] = $word;
                }
            }
        }
        $dictionary = array_values(array_unique($dictionary));
        $protected = array_flip(array_merge(self::PROTECTED_WORDS, $dictionary, array_keys(self::WORD_NUMBERS)));

        // Colloquial phrases first (longest match wins).
        $phrases = self::SLANG_PHRASES;
        uksort($phrases, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $padded = ' ' . $text . ' ';
        foreach ($phrases as $phrase => $replacement) {
            $padded = str_replace(' ' . $phrase . ' ', ' ' . $replacement . ' ', $padded);
        }
        $text = trim(preg_replace('/\s+/u', ' ', $padded) ?? $padded);

        $out = [];
        foreach (explode(' ', $text) as $token) {
            if ($token === '') {
                continue;
            }
            // «سلاممم» / «خیلییی» — collapse 3+ repeated Persian letters.
            $token = preg_replace('/([\x{0600}-\x{06FF}])\1{2,}/u', '$1', $token) ?? $token;
            $lower = mb_strtolower($token);
            if (isset(self::ENGLISH_WORDS[$lower])) {
                $mapped = self::ENGLISH_WORDS[$lower];
                if ($mapped !== '') {
                    $out[] = $mapped;
                }
                continue;
            }
            if (isset(self::SLANG_TOKENS[$token])) {
                if (self::SLANG_TOKENS[$token] !== '') {
                    $out[] = self::SLANG_TOKENS[$token];
                }
                continue;
            }
            if (isset(self::SYNONYMS[$token])) {
                $out[] = self::SYNONYMS[$token];
                continue;
            }
            $out[] = $this->correctTypo($token, $dictionary, $protected);
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $out)) ?? implode(' ', $out));
    }

    /**
     * Fix a token that is one edit away from exactly one dictionary word
     * (two edits for long words). Known/protected words, numbers and
     * prefixed forms («پارکینگدار») are left alone.
     */
    private function correctTypo(string $token, array $dictionary, array $protected): string
    {
        $length = mb_strlen($token);
        if ($length < 4 || isset($protected[$token]) || preg_match('/\d/u', $token)) {
            return $token;
        }
        foreach ($dictionary as $word) {
            if (mb_strlen($word) >= 4 && str_starts_with($token, $word)) {
                return $token;
            }
        }
        // Suffixed typo («پارکینکش»): correct the stem, keep the suffix.
        foreach (['شون', 'مون', 'تون', 'های', 'ها', 'ش', 'م', 'ت'] as $suffix) {
            if (str_ends_with($token, $suffix) && $length - mb_strlen($suffix) >= 4) {
                $stem = mb_substr($token, 0, $length - mb_strlen($suffix));
                $fixed = $this->correctTypo($stem, $dictionary, $protected);
                if ($fixed !== $stem) {
                    return $fixed . $suffix;
                }
                break;
            }
        }
        $maxDistance = $length >= 6 ? 2 : 1;
        $best = null;
        $bestDistance = $maxDistance + 1;
        foreach ($dictionary as $word) {
            if (abs(mb_strlen($word) - $length) > $maxDistance) {
                continue;
            }
            $distance = self::editDistance($token, $word);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $word;
            } elseif ($distance === $bestDistance) {
                $best = null; // ambiguous correction — keep the original
            }
        }

        return $bestDistance <= $maxDistance && $best !== null ? $best : $token;
    }

    /** Multibyte Damerau-Levenshtein distance (transpositions cost 1). */
    private static function editDistance(string $a, string $b): int
    {
        $aChars = mb_str_split($a);
        $bChars = mb_str_split($b);
        $rows = [range(0, count($bChars))];
        foreach ($aChars as $i => $aChar) {
            $current = [$i + 1];
            foreach ($bChars as $j => $bChar) {
                $cost = $aChar === $bChar ? 0 : 1;
                $best = min(
                    $rows[$i][$j + 1] + 1,
                    $current[$j] + 1,
                    $rows[$i][$j] + $cost,
                );
                if ($i > 0 && $j > 0
                    && $aChar === $bChars[$j - 1] && $aChars[$i - 1] === $bChar) {
                    $best = min($best, $rows[$i - 1][$j - 1] + 1);
                }
                $current[] = $best;
            }
            $rows[] = $current;
        }

        return $rows[count($aChars)][count($bChars)];
    }

    /**
     * Keyword match on normalized text. Single words match a token that
     * equals or starts with the keyword (so «پارکینگ‌دار» matches
     * «پارکینگ» but «می‌خوام» does not match «وام»); phrases also match
     * with spaces removed (so «پنت‌هاوس»/«پنت هاوس»/«پنتهاوس» all work).
     */
    private function has(string ...$keywords): bool
    {
        foreach ($keywords as $keyword) {
            $keyword = self::normalize($keyword);
            if (str_contains($keyword, ' ')) {
                if (str_contains($this->text, $keyword)
                    || str_contains($this->compact, str_replace(' ', '', $keyword))) {
                    return true;
                }
                continue;
            }
            foreach ($this->tokens as $token) {
                if ($token === $keyword || str_starts_with($token, $keyword)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isGreeting(): bool
    {
        return $this->has('سلام', 'درود', 'وقت بخیر', 'صبح بخیر', 'عصر بخیر', 'شب بخیر')
            || in_array('hello', $this->tokens, true) || in_array('hi', $this->tokens, true);
    }

    private function isSellingIntent(): bool
    {
        if ($this->has('بفروشم', 'میفروشم', 'می فروشم', 'فروش ملکم', 'ملکم رو بفروش', 'خانه ام رو بفروش',
            'اپارتمانم رو بفروش', 'برای فروش بگذارم', 'برای فروش بذارم', 'فروشنده', 'کارشناسی رایگان')) {
            return true;
        }

        // «ملکم را می‌خواهم بفروشم» style: my property + sell verb.
        return $this->has('ملکم', 'خانه ام', 'اپارتمانم', 'ویلایم')
            && $this->has('فروش', 'بفروش');
    }

    /**
     * Parse filters + meta (loan amount, estimate inputs, follow-ups)
     * out of the normalized message.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function parse(string $rawMessage, array $previous = []): array
    {
        $filters = [];
        $meta = ['follow_up' => false];
        $text = $this->text;

        // --- follow-up modifiers --------------------------------------
        if ($this->has('حذف فیلتر', 'پاک کن', 'از اول', 'ریست', 'همه ملک ها', 'همه املاک')) {
            $meta['reset'] = true;
            $meta['follow_up'] = true;
        }
        if ($this->has('ارزان تر', 'ارزانتر', 'ارزون تر', 'ارزونتر', 'کمترش', 'پایین ترش')) {
            $filters['sort'] = 'cheapest';
            $meta['follow_up'] = true;
        } elseif ($this->has('گران تر', 'گرانتر', 'لوکس تر', 'بهترش')) {
            $filters['sort'] = 'expensive';
            $meta['follow_up'] = true;
        } elseif ($this->has('بزرگ تر', 'بزرگتر')) {
            $filters['sort'] = 'largest';
            $meta['follow_up'] = true;
        }
        if ($this->has('ارزان ترین', 'ارزون ترین', 'کمترین قیمت')) {
            $filters['sort'] = 'cheapest';
        }
        if ($this->has('گران ترین', 'بیشترین قیمت')) {
            $filters['sort'] = 'expensive';
        }
        if ($this->has('جدیدترین', 'تازه ترین', 'آخرین فایل')) {
            $filters['sort'] = 'newest';
        }
        if ($this->has('منتخب', 'ویژه', 'پیشنهاد شما', 'بهترین ها', 'بهترین ملک')) {
            $filters['featured'] = true;
        }
        if ($this->has('فقط') && ($this->has('تبریز', 'تهران', 'فروش', 'اجاره', 'خرید'))) {
            $meta['follow_up'] = true;
        }
        if ($this->has('گزینه های دیگه', 'گزینه دیگه', 'بیشتر نشون', 'بیشتر نشان', 'دیگه چی داری', 'دیگه چی دارید')) {
            $meta['follow_up'] = true;
        }
        // «بودجه رو بیشتر کن» — raise the previous ceiling by 25%.
        if ($this->has('بودجه رو بیشتر', 'بودجه بیشتر', 'سقف رو بالا', 'سقف بالاتر',
            'گران تر هم قبوله', 'بیشترش کن')) {
            if (isset($previous['max_price'])) {
                $filters['max_price'] = (int) round($previous['max_price'] * 1.25);
            } elseif (isset($previous['max_rent'])) {
                $filters['max_rent'] = (int) round($previous['max_rent'] * 1.25);
            }
            unset($filters['sort']);
            $meta['follow_up'] = true;
        }
        // «محله دیگه‌ای نشون بده» — drop the neighborhood, keep the city.
        if ($this->has('محله دیگه', 'محله دیگری', 'محله رو عوض')) {
            $meta['drop_neighborhood'] = true;
            $meta['follow_up'] = true;
        }
        // «یه خواب بیشتر» / «خواب کمتر» relative to the previous search.
        if ($this->has('خواب بیشتر', 'اتاق بیشتر')) {
            $meta['rooms_delta'] = 1;
            $meta['follow_up'] = true;
        } elseif ($this->has('خواب کمتر', 'اتاق کمتر')) {
            $meta['rooms_delta'] = -1;
            $meta['follow_up'] = true;
        }

        // --- transaction -------------------------------------------------
        $wantsRent = $this->has('اجاره', 'رهن', 'مستاجر', 'مستأجر');
        $wantsBuy = $this->has('خرید', 'بخرم', 'میخرم', 'می خرم', 'فروشی')
            || ($this->has('فروش') && ! $this->isSellingIntent());
        if ($wantsRent && ! $this->has('خرید', 'بخرم')) {
            $filters['transaction'] = 'rent';
        } elseif ($wantsBuy) {
            $filters['transaction'] = 'sale';
        }

        // --- property type ----------------------------------------------
        $types = [
            'penthouse' => ['پنت هاوس', 'پنتهاوس'],
            'villa' => ['ویلا'],
            'duplex' => ['دوبلکس'],
            'apartment' => ['اپارتمان', 'سوئیت'],
        ];
        foreach ($types as $type => $keywords) {
            if ($this->has(...$keywords)) {
                $filters['type'] = $type;
                break;
            }
        }

        // --- neighborhood (matched against the DB) + city ----------------
        $hoodCity = Property::active()
            ->select('neighborhood', 'city')->distinct()->get()
            ->mapWithKeys(fn ($row) => [$row->neighborhood => $row->city])
            ->all();
        $aliases = [
            'ائل‌گلی' => ['ائل گلی', 'ایل گلی', 'ائلگلی'],
            'ولیعصر' => ['ولی عصر', 'ولیعصر'],
            'سعادت‌آباد' => ['سعادت اباد', 'سعادت آباد'],
            'شهرک غرب' => ['شهرک غرب'],
            'باغمیشه' => ['باغ میشه', 'باغمیشه'],
        ];
        foreach ($hoodCity as $hood => $city) {
            $candidates = array_merge([$hood], $aliases[$hood] ?? []);
            if ($this->has(...$candidates)) {
                $filters['neighborhood'] = $hood;
                $filters['city'] = $city;
                break;
            }
        }
        if (! isset($filters['neighborhood'])) {
            if ($this->has('تبریز')) {
                $filters['city'] = 'تبریز';
            } elseif ($this->has('تهران')) {
                $filters['city'] = 'تهران';
            }
        }

        // --- rooms ---------------------------------------------------------
        $rooms = isset($meta['rooms_delta']) ? null : $this->parseRooms();
        if ($rooms !== null) {
            if ($this->has('دقیقا', 'دقیقاً')) {
                $filters['rooms'] = $rooms;
            } else {
                $filters['min_rooms'] = $rooms;
            }
            $meta['rooms'] = $rooms;
        }

        // --- area ------------------------------------------------------------
        $area = $this->parseArea();
        if ($area !== null) {
            $filters += $area['filters'];
            $meta['area'] = $area['value'];
        }

        // --- features (with negation: «بدون پارکینگ») -------------------------
        $removeFeatures = [];
        foreach (self::FEATURE_KEYWORDS as $feature => $keywords) {
            foreach ($keywords as $keyword) {
                $keyword = self::normalize($keyword);
                if (str_contains($text, 'بدون ' . $keyword)
                    || str_contains($text, $keyword . ' نمی')
                    || str_contains($text, $keyword . ' نمیخوام')) {
                    $removeFeatures[] = $feature;
                }
            }
        }
        if ($removeFeatures !== []) {
            $meta['remove_features'] = array_values(array_unique($removeFeatures));
            $meta['follow_up'] = true;
        }
        $features = [];
        foreach (self::FEATURE_KEYWORDS as $feature => $keywords) {
            if (! in_array($feature, $removeFeatures, true) && $this->has(...$keywords)) {
                $features[] = $feature;
            }
        }
        if ($features !== []) {
            $filters['features'] = $features;
        }

        // --- furnished / new build / floor -------------------------------------
        if ($this->has('مبله')) {
            $filters['q'] = 'مبله';
        }
        if ($this->has('نوساز', 'کلید نخورده', 'نوساخته')) {
            $filters['min_year'] = Fa::jalaliYear(now()) - 2;
        }
        if (preg_match('/طبقه\s*(\d{1,2})/u', $text, $m)) {
            $filters['floor'] = (int) $m[1];
        }
        if (preg_match('/ساخت\s*(1[34]\d{2})/u', $text, $m)
            || preg_match('/(1[34]\d{2})\s*ساخت/u', $text, $m)) {
            $meta['year_built'] = (int) $m[1];
        }

        // --- money amounts (budget / rent / loan / down payment) ----------------
        $this->parseMoney($filters, $meta);

        // A large budget with no rent wording almost always means buying.
        if (! isset($filters['transaction']) && ! isset($previous['transaction'])
            && ($filters['max_price'] ?? $filters['min_price'] ?? 0) >= 4_000_000_000
            && ! $this->has('رهن')) {
            $filters['transaction'] = 'sale';
        }

        // --- loan term / rate -----------------------------------------------------
        if (preg_match('/(\d{1,2})\s*ساله/u', $text, $m) || preg_match('/(\d{1,2})\s*سال\b/u', $text, $m)) {
            $meta['term_years'] = max(1, min(30, (int) $m[1]));
        } elseif (preg_match('/(\d{1,3})\s*ماهه?\b/u', $text, $m) && (int) $m[1] >= 6) {
            $meta['term_months'] = max(6, min(360, (int) $m[1]));
            $meta['term_years'] = (int) ceil($meta['term_months'] / 12);
        } else {
            foreach (self::WORD_NUMBERS as $word => $value) {
                if ($value <= 30 && preg_match('/' . preg_quote($word, '/') . '\s*ساله?\b/u', $text)) {
                    $meta['term_years'] = $value;
                    break;
                }
            }
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:درصد|%)/u', $text, $m)) {
            $meta['rate'] = max(0.0, min(60.0, (float) $m[1]));
        } else {
            $tens = ['بیست' => 20, 'سی' => 30, 'چهل' => 40, 'پنجاه' => 50];
            $ones = ['یک' => 1, 'دو' => 2, 'سه' => 3, 'چهار' => 4, 'پنج' => 5,
                'شش' => 6, 'هفت' => 7, 'هشت' => 8, 'نه' => 9];
            if (preg_match('/(' . implode('|', array_keys($tens)) . ')\s+و\s+('
                . implode('|', array_keys($ones)) . ')\s*درصد/u', $text, $m)) {
                $meta['rate'] = (float) ($tens[$m[1]] + $ones[$m[2]]);
            } else {
                foreach (self::WORD_NUMBERS as $word => $value) {
                    if ($value <= 60 && preg_match('/' . preg_quote($word, '/') . '\s*درصد/u', $text)) {
                        $meta['rate'] = (float) $value;
                        break;
                    }
                }
            }
        }

        return [$filters, $meta];
    }

    private function parseRooms(): ?int
    {
        if ($this->has('تک خواب', 'تکخواب')) {
            return 1;
        }
        if (preg_match('/(\d{1,2})\s*(?:تا\s*)?(?:خواب|اتاق)/u', $this->text, $m)) {
            return max(0, min(12, (int) $m[1]));
        }
        foreach (self::WORD_NUMBERS as $word => $value) {
            if ($value > 12) {
                continue;
            }
            if (preg_match('/' . preg_quote($word, '/') . '\s*(?:تا\s*)?(?:خواب|اتاق)/u', $this->text)) {
                return $value;
            }
        }

        return null;
    }

    /** @return array{filters: array<string, int>, value: int}|null */
    private function parseArea(): ?array
    {
        $value = null;
        $before = '';
        if (preg_match('/(\d{2,5})\s*(?:متر مربع|متری|متر)\b/u', $this->text, $m, PREG_OFFSET_CAPTURE)) {
            $value = (int) $m[1][0];
            $before = substr($this->text, 0, $m[0][1]);
        } else {
            foreach (self::WORD_NUMBERS as $word => $number) {
                if ($number < 20) {
                    continue;
                }
                if (preg_match('/' . preg_quote($word, '/') . '\s*(?:متر)/u', $this->text, $m, PREG_OFFSET_CAPTURE)) {
                    $value = $number;
                    $before = substr($this->text, 0, $m[0][1]);
                    break;
                }
            }
        }
        if ($value === null || $value < 15 || $value > 10000) {
            return null;
        }

        $window = mb_substr($before, -30);
        if (preg_match('/(بالای|بیشتر از|حداقل|دست کم|از)\s*$/u', trim($window))
            || str_contains($window, 'بالای') || str_contains($window, 'حداقل')) {
            $filters = ['min_area' => $value];
        } elseif (str_contains($window, 'زیر') || str_contains($window, 'کمتر') || str_contains($window, 'حداکثر')) {
            $filters = ['max_area' => $value];
        } else {
            // «آپارتمان ۱۵۰ متری» — approximate size, search a ±15% band.
            $filters = [
                'min_area' => (int) round($value * 0.85),
                'max_area' => (int) round($value * 1.15),
            ];
        }

        return ['filters' => $filters, 'value' => $value];
    }

    /**
     * Find money amounts («۱۰ میلیارد», «۵۰ میلیون», «دو و نیم میلیارد»,
     * plain large numbers) and classify each by its surrounding words:
     * رهن => mortgage budget, اجاره/ماهانه => monthly rent budget,
     * وام => loan amount, قسط ماهانه => affordable monthly payment,
     * پیش‌پرداخت => down payment, otherwise purchase budget.
     */
    private function parseMoney(array &$filters, array &$meta): void
    {
        $amounts = []; // [value, offset, endOffset]

        // Range: «بین ۵ تا ۱۰ میلیارد» / «۵ تا ۱۰ میلیارد»
        if (preg_match('/(\d+(?:\.\d+)?)\s*تا\s*(\d+(?:\.\d+)?)\s*(میلیارد|میلیون)/u', $this->text, $m, PREG_OFFSET_CAPTURE)) {
            $unit = $m[3][0] === 'میلیارد' ? 1_000_000_000 : 1_000_000;
            $filters['min_price'] = (int) ((float) $m[1][0] * $unit);
            $filters['max_price'] = (int) ((float) $m[2][0] * $unit);
            $meta['budget_range'] = true;
        }

        // Compound word amounts: «بیست و پنج میلیون» = 25 million.
        $tens = ['بیست' => 20, 'سی' => 30, 'چهل' => 40, 'پنجاه' => 50, 'شصت' => 60,
            'هفتاد' => 70, 'هشتاد' => 80, 'نود' => 90];
        $ones = ['یک' => 1, 'دو' => 2, 'سه' => 3, 'چهار' => 4, 'پنج' => 5,
            'شش' => 6, 'هفت' => 7, 'هشت' => 8, 'نه' => 9];
        $compound = '/(' . implode('|', array_keys($tens)) . ')\s+و\s+('
            . implode('|', array_keys($ones)) . ')\s*(میلیارد|میلیون)/u';
        if (preg_match_all($compound, $this->text, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $i => $whole) {
                $unit = $matches[3][$i][0] === 'میلیارد' ? 1_000_000_000 : 1_000_000;
                $value = ($tens[$matches[1][$i][0]] + $ones[$matches[2][$i][0]]) * $unit;
                $amounts[] = [$value, $whole[1], $whole[1] + strlen($whole[0])];
            }
        }

        // Numeric amounts with a unit.
        if (preg_match_all('/(\d+(?:\.\d+)?)\s*(و نیم\s*)?(میلیارد|میلیون|هزار)\s*(و نیم)?\s*(تومان)?/u', $this->text, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $i => $whole) {
                $unit = match ($matches[3][$i][0]) {
                    'میلیارد' => 1_000_000_000,
                    'میلیون' => 1_000_000,
                    default => 1_000,
                };
                $value = (float) $matches[1][$i][0] * $unit;
                if (! empty($matches[2][$i][0]) || ! empty($matches[4][$i][0])) {
                    $value += 0.5 * $unit;
                }
                $amounts[] = [(int) $value, $whole[1], $whole[1] + strlen($whole[0])];
            }
        }

        // Word-number amounts: «دو میلیارد», «نیم میلیارد», «پنجاه میلیون».
        $words = implode('|', array_map(fn ($w) => preg_quote($w, '/'), array_keys(self::WORD_NUMBERS)));
        if (preg_match_all('/(' . $words . '|نیم)\s*(و نیم\s*)?(میلیارد|میلیون)\s*(و نیم)?/u', $this->text, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $i => $whole) {
                $unit = $matches[3][$i][0] === 'میلیارد' ? 1_000_000_000 : 1_000_000;
                $base = $matches[1][$i][0] === 'نیم' ? 0.5 : (self::WORD_NUMBERS[$matches[1][$i][0]] ?? 0);
                $value = $base * $unit + ((! empty($matches[2][$i][0]) || ! empty($matches[4][$i][0])) ? 0.5 * $unit : 0);
                $amounts[] = [(int) $value, $whole[1], $whole[1] + strlen($whole[0])];
            }
        }

        // Plain large numbers: «10000000000 تومان».
        if ($amounts === [] && preg_match_all('/(\d{7,})/u', $this->text, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $whole) {
                $amounts[] = [(int) $whole[0], $whole[1], $whole[1] + strlen($whole[0])];
            }
        }

        // Drop amounts contained in a larger match («پنج میلیون» inside
        // «بیست و پنج میلیون») and sum و-joined amounts
        // («۲ میلیارد و ۵۰۰ میلیون» = 2.5 billion).
        usort($amounts, fn ($a, $b) => $a[1] <=> $b[1] ?: $b[2] <=> $a[2]);
        $deduped = [];
        foreach ($amounts as $amount) {
            foreach ($deduped as $kept) {
                if ($amount[1] >= $kept[1] && $amount[2] <= $kept[2]) {
                    continue 2;
                }
            }
            $deduped[] = $amount;
        }
        $amounts = [];
        foreach ($deduped as $amount) {
            $last = end($amounts);
            if ($last !== false
                && trim(substr($this->text, $last[2], $amount[1] - $last[2])) === 'و') {
                $amounts[array_key_last($amounts)][0] += $amount[0];
                $amounts[array_key_last($amounts)][2] = $amount[2];
            } else {
                $amounts[] = $amount;
            }
        }

        foreach ($amounts as [$value, $offset]) {
            if ($value <= 0) {
                continue;
            }
            // $offset is a byte offset (preg), so slice bytes then trim to chars.
            $before = mb_substr(substr($this->text, 0, $offset), -45);
            $after = mb_substr(substr($this->text, $offset), 0, 45);

            if (str_contains($before, 'پیش پرداخت') || str_contains($before, 'پیشپرداخت')) {
                $meta['down_payment'] = $value;
                continue;
            }
            // «وام ۵۰۰ میلیونی» — loan amount named before the number.
            // (Word-boundary match: «می‌خوام» contains «وام» as a substring.)
            if (preg_match('/(^|\s)وام(\s|ی|ش|م|$)/u', $before)
                && ! str_contains($before, 'قسط') && ! str_contains($before, 'ماهانه')) {
                $meta['loan_amount'] = $value;
                continue;
            }
            // «ماهانه ۳۰ میلیون قسط می‌تونم بدم» — affordable monthly payment.
            if ($value < 1_000_000_000
                && (str_contains($before, 'قسط') || str_contains($before, 'ماهانه') || str_contains($before, 'ماهی')
                    || str_contains(mb_substr($after, 0, 25), 'قسط'))) {
                $meta['monthly_payment'] = $value;
                continue;
            }
            // «۲ میلیارد وام می‌خوام» — loan amount named after the number.
            if (preg_match('/(^|\s)وام(\s|ی|ش|م|$)/u', mb_substr($after, 0, 30))) {
                $meta['loan_amount'] = $value;
                continue;
            }
            if ($value < 300_000_000
                && (str_contains($before, 'اجاره') || str_contains($before, 'ماه'))) {
                $filters['max_rent'] = $value;
                $filters['transaction'] ??= 'rent';
                continue;
            }
            if (isset($meta['budget_range']) && isset($filters['max_price'])) {
                continue; // already captured as a range
            }

            // Purchase / mortgage budget. Direction from preceding words.
            $isMin = str_contains($before, 'بالای') || str_contains($before, 'بیشتر از')
                || str_contains($before, 'حداقل') || str_contains($before, 'از ');
            if ($isMin && ! str_contains($before, 'زیر') && ! str_contains($before, 'حداکثر')) {
                $filters['min_price'] = $value;
            } else {
                $filters['max_price'] = $value;
            }
        }
    }

    /* ================================================================
       Filter merging / sanitizing
       ================================================================ */

    /** Whitelist + type-check filters echoed back by the client. */
    private function sanitizeFilters(array $filters): array
    {
        $clean = [];
        if (in_array($filters['transaction'] ?? null, ['sale', 'rent'], true)) {
            $clean['transaction'] = $filters['transaction'];
        }
        if (isset($filters['type']) && array_key_exists($filters['type'], Property::TYPES)) {
            $clean['type'] = $filters['type'];
        }
        foreach (['city', 'neighborhood', 'q'] as $key) {
            if (isset($filters[$key]) && is_string($filters[$key]) && mb_strlen($filters[$key]) <= 60) {
                $clean[$key] = $filters[$key];
            }
        }
        foreach (['min_rooms', 'rooms', 'min_area', 'max_area', 'min_price', 'max_price', 'max_rent', 'floor', 'min_year'] as $key) {
            if (isset($filters[$key]) && is_numeric($filters[$key])) {
                $clean[$key] = max(0, (int) $filters[$key]);
            }
        }
        if (! empty($filters['featured'])) {
            $clean['featured'] = true;
        }
        if (isset($filters['features']) && is_array($filters['features'])) {
            $features = array_values(array_intersect($filters['features'], array_keys(self::FEATURE_LABELS)));
            if ($features !== []) {
                $clean['features'] = $features;
            }
        }
        if (in_array($filters['sort'] ?? null, ['cheapest', 'expensive', 'largest', 'newest'], true)) {
            $clean['sort'] = $filters['sort'];
        }
        if (isset($filters['last_ids']) && is_array($filters['last_ids'])) {
            $ids = array_values(array_filter(array_map('intval', $filters['last_ids'])));
            if ($ids !== []) {
                $clean['last_ids'] = array_slice($ids, 0, 3);
            }
        }
        if (isset($filters['exclude_id']) && is_numeric($filters['exclude_id'])) {
            $clean['exclude_id'] = (int) $filters['exclude_id'];
        }

        return $clean;
    }

    private function mergeFilters(array $previous, array $new, array $meta): array
    {
        if (! empty($meta['reset'])) {
            $previous = [];
        }

        $filters = $previous;

        // Switching buy<->rent invalidates the old budget scale.
        if (isset($new['transaction'], $previous['transaction'])
            && $new['transaction'] !== $previous['transaction']
            && ! isset($new['max_price']) && ! isset($new['max_rent'])) {
            unset($filters['max_price'], $filters['min_price'], $filters['max_rent']);
        }

        // A new neighborhood replaces the old city; a new city that
        // contradicts the old neighborhood drops that neighborhood.
        if (isset($new['neighborhood'])) {
            unset($filters['city']);
        } elseif (isset($new['city'], $previous['neighborhood'])) {
            $hoodCity = Property::active()->where('neighborhood', $previous['neighborhood'])->value('city');
            if ($hoodCity !== null && $hoodCity !== $new['city']) {
                unset($filters['neighborhood']);
            }
        }

        // New area/rooms replace the old band instead of intersecting it.
        if (isset($new['min_area']) || isset($new['max_area'])) {
            unset($filters['min_area'], $filters['max_area']);
        }
        if (isset($new['min_rooms']) || isset($new['rooms'])) {
            unset($filters['min_rooms'], $filters['rooms']);
        }
        if (isset($new['features'], $previous['features'])) {
            $new['features'] = array_values(array_unique(array_merge($previous['features'], $new['features'])));
        }

        $merged = array_merge($filters, $new);

        if (! empty($meta['remove_features']) && isset($merged['features'])) {
            $merged['features'] = array_values(array_diff($merged['features'], $meta['remove_features']));
            if ($merged['features'] === []) {
                unset($merged['features']);
            }
        }
        if (! empty($meta['drop_neighborhood']) && ! isset($new['neighborhood'])) {
            unset($merged['neighborhood']);
        }
        if (isset($meta['rooms_delta'])) {
            $base = $previous['min_rooms'] ?? $previous['rooms'] ?? 2;
            unset($merged['rooms']);
            $merged['min_rooms'] = max(1, min(12, $base + $meta['rooms_delta']));
        }

        return $merged;
    }

    /* ================================================================
       Search
       ================================================================ */

    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (isset($filters['transaction'])) {
            $query->where('transaction', $filters['transaction']);
        }
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (isset($filters['city'])) {
            $query->where('city', $filters['city']);
        }
        if (isset($filters['neighborhood'])) {
            $query->where('neighborhood', $filters['neighborhood']);
        }
        if (isset($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)
                ->orWhere('description', 'like', $term));
        }
        if (isset($filters['rooms'])) {
            $query->where('rooms', $filters['rooms']);
        }
        if (isset($filters['min_rooms'])) {
            $query->where('rooms', '>=', $filters['min_rooms']);
        }
        if (isset($filters['min_area'])) {
            $query->where('area', '>=', $filters['min_area']);
        }
        if (isset($filters['max_area'])) {
            $query->where('area', '<=', $filters['max_area']);
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
            if (! isset($filters[$key])) {
                continue;
            }
            $amount = $filters[$key];
            $query->where(function ($q) use ($amount, $operator) {
                $q->where(fn ($sale) => $sale->where('transaction', 'sale')->where('price', $operator, $amount))
                    ->orWhere(fn ($rent) => $rent->where('transaction', 'rent')->where('mortgage', $operator, $amount));
            });
        }
        if (isset($filters['max_rent'])) {
            $query->where('transaction', 'rent')->where('rent', '<=', $filters['max_rent']);
        }
        foreach ($filters['features'] ?? [] as $feature) {
            $query->where($feature, true);
        }
        if (! empty($filters['featured'])) {
            $query->where('featured', true);
        }
        if (isset($filters['floor'])) {
            $query->where('floor', $filters['floor']);
        }
        if (isset($filters['min_year'])) {
            $query->where('year_built', '>=', $filters['min_year']);
        }
        if (isset($filters['exclude_id'])) {
            $query->where('id', '!=', $filters['exclude_id']);
        }

        return $query;
    }

    private function sortQuery(Builder $query, array $filters): Builder
    {
        return match ($filters['sort'] ?? null) {
            'cheapest' => $query->orderByRaw('CASE WHEN "transaction" = ? THEN price ELSE mortgage END ASC', ['sale']),
            'expensive' => $query->orderByRaw('CASE WHEN "transaction" = ? THEN price ELSE mortgage END DESC', ['sale']),
            'largest' => $query->orderByDesc('area'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('featured')->latest(),
        };
    }

    /** @return array{0: \Illuminate\Support\Collection, 1: int, 2: array, 3: bool} */
    private function search(array $filters): array
    {
        $run = function (array $f) {
            $query = $this->applyFilters(Property::active()->with('agent'), $f);
            $total = (clone $query)->count();
            $items = $this->sortQuery($query, $f)->take(3)->get();

            return [$items, $total];
        };

        [$items, $total] = $run($filters);
        if ($total > 0 || $filters === []) {
            return [$items, $total, $filters, false];
        }

        // No exact match: relax step by step and show the nearest options.
        $relaxed = $filters;
        $steps = [
            fn (array $f) => array_diff_key($f, ['featured' => true]),
            fn (array $f) => array_diff_key($f, ['features' => true]),
            fn (array $f) => array_diff_key($f, ['rooms' => true, 'min_rooms' => true]),
            fn (array $f) => array_diff_key($f, ['type' => true, 'q' => true, 'floor' => true, 'min_year' => true]),
            function (array $f) {
                if (isset($f['max_price'])) {
                    $f['max_price'] = (int) ($f['max_price'] * 1.25);
                }
                if (isset($f['max_rent'])) {
                    $f['max_rent'] = (int) ($f['max_rent'] * 1.25);
                }
                if (isset($f['min_area'])) {
                    $f['min_area'] = (int) ($f['min_area'] * 0.85);
                }
                if (isset($f['max_area'])) {
                    $f['max_area'] = (int) ($f['max_area'] * 1.15);
                }

                return $f;
            },
            fn (array $f) => array_diff_key($f, ['neighborhood' => true]),
            function (array $f) {
                if (isset($f['max_price'])) {
                    $f['max_price'] = (int) ($f['max_price'] * 1.3);
                }
                if (isset($f['max_rent'])) {
                    $f['max_rent'] = (int) ($f['max_rent'] * 1.3);
                }
                if (isset($f['min_area'])) {
                    $f['min_area'] = (int) ($f['min_area'] * 0.8);
                }
                if (isset($f['max_area'])) {
                    $f['max_area'] = (int) ($f['max_area'] * 1.25);
                }

                return $f;
            },
            fn (array $f) => array_diff_key($f, ['max_price' => true, 'min_price' => true, 'max_rent' => true, 'min_area' => true, 'max_area' => true]),
        ];
        foreach ($steps as $step) {
            $relaxed = $step($relaxed);
            [$items, $total] = $run($relaxed);
            if ($total > 0) {
                return [$items, $total, $relaxed, true];
            }
        }

        $items = Property::active()->featured()->with('agent')->latest()->take(3)->get();

        return [$items, $items->count(), $relaxed, true];
    }

    private function searchReply(array $filters, string $prefix = ''): array
    {
        [$items, $total, $effective, $relaxed] = $this->search($filters);
        $description = $this->describeFilters($effective);

        if ($relaxed) {
            $reply = $prefix . 'دقیقاً با شرایطی که گفتید فایل فعالی پیدا نکردم؛ نزدیک‌ترین گزینه‌ها'
                . ($description !== '' ? ' (' . $description . ')' : '') . ' این‌ها هستند:';
        } elseif ($total === 1) {
            $reply = $prefix . 'یک فایل' . ($description !== '' ? ' برای ' . $description : '') . ' پیدا کردم:';
        } else {
            $reply = $prefix . Fa::number($total) . ' فایل'
                . ($description !== '' ? ' برای ' . $description : '')
                . ' پیدا کردم؛ ' . ($total > 3 ? 'سه گزینه اول' : 'گزینه‌ها') . ' این‌هاست:';
        }

        if (isset($effective['neighborhood'])
            && $items->contains(fn (Property $item) => $item->transaction === 'sale')) {
            $stats = PriceEstimator::neighborhoodStats()->get($effective['neighborhood']);
            if ($stats?->avg_per_meter) {
                $reply .= '<br>میانگین قیمت هر متر در ' . e($effective['neighborhood']) . ': <strong>'
                    . Fa::moneyShort($stats->avg_per_meter) . '</strong>';
            }
        }

        $effective['last_ids'] = $items->pluck('id')->all();

        return $this->respond(
            $reply,
            $this->searchSuggestions($effective, $relaxed, $items->count()),
            cards: $this->cards($items),
            links: [$this->link(
                'مشاهده همه نتایج (' . Fa::number($total) . ' ملک)',
                $this->listingUrl($effective),
            )],
            filters: $effective,
        );
    }

    /** Quick-reply chips that follow the current search context. */
    private function searchSuggestions(array $filters, bool $relaxed = false, int $cardCount = 0): array
    {
        if ($relaxed) {
            $suggestions = ['بودجه رو بیشتر کن', 'محله دیگه‌ای نشون بده', 'ارزان‌ترش رو نشون بده', 'حذف فیلترها'];
        } else {
            // Stage-aware chips: with cards on screen the natural next
            // steps are comparing two of them or booking a visit.
            $suggestions = [];
            if ($cardCount >= 2) {
                $suggestions[] = 'اولی و دومی رو مقایسه کن';
            }
            if ($cardCount >= 1) {
                $suggestions[] = 'اولی رو برای بازدید رزرو کن';
            }
            $suggestions[] = 'ارزان‌ترش رو نشون بده';
            $suggestions[] = 'مشابه این‌ها رو نشون بده';
            if (! in_array('parking', $filters['features'] ?? [], true)) {
                $suggestions[] = 'فقط با پارکینگ';
            } else {
                $suggestions[] = 'بدون پارکینگ';
            }
            if (($filters['city'] ?? null) === 'تهران') {
                $suggestions[] = 'فقط تبریز';
            } elseif (($filters['city'] ?? null) === 'تبریز') {
                $suggestions[] = 'فقط تهران';
            } else {
                $suggestions[] = 'یه خواب بیشتر';
            }
        }

        return array_slice(array_values(array_unique($suggestions)), 0, 4);
    }

    private function describeFilters(array $filters): string
    {
        $parts = [];
        if (isset($filters['transaction'])) {
            $parts[] = $filters['transaction'] === 'rent' ? 'رهن و اجاره' : 'خرید';
        }
        if (isset($filters['type'])) {
            $parts[] = Property::TYPES[$filters['type']];
        }
        if (isset($filters['neighborhood'])) {
            $parts[] = 'در ' . $filters['neighborhood'];
        } elseif (isset($filters['city'])) {
            $parts[] = 'در ' . $filters['city'];
        }
        if (isset($filters['rooms'])) {
            $parts[] = Fa::digits($filters['rooms']) . ' خواب';
        } elseif (isset($filters['min_rooms'])) {
            $parts[] = 'حداقل ' . Fa::digits($filters['min_rooms']) . ' خواب';
        }
        if (isset($filters['min_area'], $filters['max_area'])) {
            $parts[] = Fa::number($filters['min_area']) . ' تا ' . Fa::number($filters['max_area']) . ' متر';
        } elseif (isset($filters['min_area'])) {
            $parts[] = 'بالای ' . Fa::number($filters['min_area']) . ' متر';
        } elseif (isset($filters['max_area'])) {
            $parts[] = 'زیر ' . Fa::number($filters['max_area']) . ' متر';
        }
        if (isset($filters['min_price'], $filters['max_price'])) {
            $parts[] = 'بین ' . Fa::moneyShort($filters['min_price']) . ' تا ' . Fa::moneyShort($filters['max_price']);
        } elseif (isset($filters['max_price'])) {
            $parts[] = 'تا ' . Fa::moneyShort($filters['max_price']);
        } elseif (isset($filters['min_price'])) {
            $parts[] = 'از ' . Fa::moneyShort($filters['min_price']) . ' به بالا';
        }
        if (isset($filters['max_rent'])) {
            $parts[] = 'اجاره ماهانه تا ' . Fa::moneyShort($filters['max_rent']);
        }
        foreach ($filters['features'] ?? [] as $feature) {
            $parts[] = 'با ' . self::FEATURE_LABELS[$feature];
        }
        if (! empty($filters['featured'])) {
            $parts[] = 'منتخب آریا';
        }
        if (($filters['sort'] ?? null) === 'cheapest') {
            $parts[] = 'ارزان‌ترین‌ها اول';
        }

        return implode('، ', $parts);
    }

    private function listingUrl(array $filters): string
    {
        $params = array_filter([
            'transaction' => $filters['transaction'] ?? null,
            'type' => $filters['type'] ?? null,
            'neighborhood' => $filters['neighborhood'] ?? null,
            'city' => isset($filters['neighborhood']) ? null : ($filters['city'] ?? null),
            'q' => $filters['q'] ?? null,
            'min_rooms' => $filters['min_rooms'] ?? ($filters['rooms'] ?? null),
            'min_area' => $filters['min_area'] ?? null,
            'max_area' => $filters['max_area'] ?? null,
            'min_price' => $filters['min_price'] ?? null,
            'max_price' => $filters['max_price'] ?? null,
            'max_rent' => $filters['max_rent'] ?? null,
            'featured' => ! empty($filters['featured']) ? 1 : null,
            'sort' => $filters['sort'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
        foreach ($filters['features'] ?? [] as $feature) {
            $params[$feature] = 1;
        }

        return route('properties.index', $params);
    }

    /* ================================================================
       Information replies
       ================================================================ */

    private function capabilitiesText(): string
    {
        return 'من دستیار <strong>قانون‌محور</strong> آریا استیت هستم (هوش مصنوعی مولد نیستم) و بر اساس فایل‌های واقعی سایت پاسخ می‌دهم. می‌توانم:<br>'
            . '• با جمله خودتان ملک پیدا کنم؛ مثلاً «پنت‌هاوس در فرشته» یا «اجاره سه‌خواب رشدیه تا ۷۰ میلیون» (غلط تایپی و کلمه انگلیسی هم اشکالی ندارد)<br>'
            . '• قیمت ملکتان را برآورد کنم و قسط وام را با مبلغ، نرخ و مدت دلخواهتان حساب کنم<br>'
            . '• دو ملک را همین‌جا کنار هم مقایسه کنم و بازدید را داخل چت رزرو کنم (رزرو واقعی ثبت می‌شود)<br>'
            . '• ترجیحاتتان (بودجه، محله، خواب، شرایط وام) را در همین گفت‌وگو به خاطر بسپارم<br>'
            . '• درباره کمیسیون، فروش ملک و مشاوران راهنمایی کنم — چند سؤال را هم در یک پیام، بخش‌به‌بخش جواب می‌دهم و جمله‌های عامیانه و غلط تایپی را هم می‌فهمم<br>'
            . '• روی کارت‌ها عمل کنم: «اولی رو به علاقه‌مندی اضافه کن»، «مشابه این»، «بدون پارکینگ»، «یه خواب بیشتر»<br>'
            . '• هر وقت خواستید با انسان صحبت کنید، خلاصه گفت‌وگو را برای تیم ما ثبت می‌کنم<br>'
            . 'کافی است بنویسید دنبال چه ملکی هستید.';
    }

    private function defaultSuggestions(): array
    {
        return [
            'آپارتمان سه‌خواب در ولیعصر',
            'اجاره در رشدیه',
            'ارزان‌ترین ملک‌ها',
            'ملکم چقدر می‌ارزه؟',
        ];
    }

    private function visitReply(array $filters, bool $withCards): array
    {
        $slots = collect(\App\Models\Inquiry::VISIT_TIMES)->values()->implode('، ');
        $reply = 'رزرو بازدید ساده است؛ همین‌جا در چت هم می‌توانید انجامش دهید: بعد از دیدن کارت‌ها بگویید «اولی رو برای بازدید رزرو کن» تا قدم‌به‌قدم نام، شماره موبایل، روز و ساعت را بگیرم و رزرو واقعی ثبت کنم. '
            . 'یا وارد صفحه ملک شوید و در فرم «رزرو بازدید» یکی از <strong>۷ روز آینده</strong> (با تاریخ شمسی) و یک بازه ساعتی را انتخاب کنید: ' . $slots . '. '
            . 'مشاور همان ملک برای تأیید نهایی با شما تماس می‌گیرد.';

        $cards = [];
        $links = [$this->link('مشاهده املاک', $this->listingUrl($filters))];
        if ($withCards) {
            [$items, $total, $filters] = $this->search($filters);
            $filters['last_ids'] = $items->pluck('id')->all();
            $cards = $this->cards($items);
            if ($cards !== []) {
                $reply .= '<br>این گزینه‌ها با شرایط شما جور است؛ روی هر کدام کلیک کنید تا بازدیدش را رزرو کنید:';
            }
        }

        return $this->respond(
            $reply,
            ['آپارتمان در ولیعصر نشون بده', 'با مشاور صحبت کنم', 'ساعت کاری‌تون چنده؟'],
            cards: $cards,
            links: $links,
            filters: $filters,
        );
    }

    private function estimateReply(array $filters, array $meta): array
    {
        $hood = $filters['neighborhood'] ?? null;
        $area = $meta['area'] ?? null;

        if ($hood && $area) {
            $result = PriceEstimator::estimate(
                $hood,
                (int) $area,
                (int) ($meta['rooms'] ?? 2),
                $meta['year_built'] ?? null,
                $filters['type'] ?? 'apartment',
            );
            if ($result) {
                $reply = 'بر اساس فایل‌های فعال ' . e($hood) . '، ملک ' . Fa::number($area) . ' متری شما حدود '
                    . '<strong>' . Fa::moneyShort($result['low']) . ' تا ' . Fa::moneyShort($result['high']) . '</strong> می‌ارزد '
                    . '(برآورد میانی: ' . Fa::moneyShort($result['estimate']) . '؛ میانگین هر متر: '
                    . Fa::moneyShort($result['avg_per_meter']) . ').<br>'
                    . 'این برآورد تقریبی است؛ برای قیمت‌گذاری دقیق، کارشناسی حضوری ما رایگان است.';

                return $this->respond(
                    $reply,
                    ['ملکم رو می‌خوام بفروشم', 'کمیسیون فروش چقدره؟', 'با مشاور صحبت کنم'],
                    links: [
                        $this->link('برآورد دقیق‌تر در صفحه برآورد قیمت', route('estimate', [
                            'neighborhood' => $hood, 'area' => $area,
                        ])),
                        $this->link('درخواست کارشناسی رایگان', route('contact')),
                    ],
                    filters: $filters,
                );
            }
        }

        return $this->respond(
            'حتماً! در صفحه «برآورد قیمت» محله، متراژ، تعداد خواب، سال ساخت و نوع ملک را وارد کنید تا بر اساس میانگین قیمت هر متر همان محله، '
            . 'بازه قیمت ملکتان را زنده ببینید. یا همین‌جا بنویسید؛ مثلاً: «ملک ۱۲۰ متری در رشدیه چقدر می‌ارزه؟»',
            ['ملک ۱۲۰ متری در رشدیه چقدر می‌ارزه؟', 'ملکم رو می‌خوام بفروشم'],
            links: [$this->link('صفحه برآورد قیمت', route('estimate'))],
            filters: $filters,
        );
    }

    private function mortgageReply(array $filters, array $meta): array
    {
        // Custom terms, falling back to the terms remembered earlier in
        // this conversation («با نرخ ۲۳ درصد حساب کن» keeps the amount).
        $rate = (float) ($meta['rate'] ?? $this->prefs['loan_rate'] ?? 18);
        $years = (int) ($meta['term_years'] ?? $this->prefs['loan_years'] ?? 10);
        $months = (int) ($meta['term_months'] ?? $years * 12);
        $monthlyRate = $rate / 100 / 12;
        $meta['loan_amount'] ??= $this->prefs['loan_amount'] ?? null;
        $meta['monthly_payment'] ??= $this->prefs['monthly_payment'] ?? null;
        if ($meta['loan_amount'] === null && isset($meta['down_payment'], $filters['max_price'])
            && $filters['max_price'] > $meta['down_payment']) {
            $meta['loan_amount'] = $filters['max_price'] - $meta['down_payment'];
        }
        $rateLabel = Fa::digits(rtrim(rtrim(number_format($rate, 1, '.', ''), '0'), '.'));

        // Affordability: «ماهانه ۳۰ میلیون قسط می‌تونم بدم، چقدر وام می‌گیرم؟»
        if (isset($meta['monthly_payment'])) {
            $payment = $meta['monthly_payment'];
            $maxLoan = $monthlyRate > 0
                ? $payment * (1 - pow(1 + $monthlyRate, -$months)) / $monthlyRate
                : $payment * $months;
            $reply = 'با قسط ماهانه <strong>' . Fa::moneyShort($payment) . '</strong>، نرخ سود '
                . $rateLabel . '٪ و بازپرداخت '
                . Fa::digits($years) . ' ساله، حدود <strong>' . Fa::moneyShort($maxLoan) . '</strong> وام می‌توانید بگیرید.';

            $cards = [];
            $links = [];
            if (isset($meta['down_payment'])) {
                $budget = (int) ($maxLoan + $meta['down_payment']);
                $reply .= '<br>با پیش‌پرداخت ' . Fa::moneyShort($meta['down_payment'])
                    . '، بودجه خریدتان حدود <strong>' . Fa::moneyShort($budget) . '</strong> می‌شود.';
                $searchFilters = array_merge($filters, ['transaction' => 'sale', 'max_price' => $budget]);
                [$items, $total, $filters, $relaxed] = $this->search($searchFilters);
                $reply .= $relaxed
                    ? '<br>دقیقاً در این بودجه فایل فعالی نداریم؛ نزدیک‌ترین گزینه‌ها این‌هاست:'
                    : '<br>این گزینه‌ها در بودجه شماست:';
                $cards = $this->cards($items);
                $links[] = $this->link('همه گزینه‌های در بودجه شما', $this->listingUrl($filters));
            }

            return $this->respond(
                $reply,
                ['با نرخ ۲۳ درصد حساب کن', 'با مدت ۱۵ سال حساب کن', 'آپارتمان زیر ۱۰ میلیارد'],
                cards: $cards,
                links: $links,
                filters: $filters,
                extra: ['loan' => [
                    'amount' => (int) round($maxLoan), 'rate' => $rate, 'years' => $years,
                    'months' => $months, 'monthly' => (int) $payment,
                    'total' => (int) round($payment * $months),
                    'interest' => (int) round($payment * $months - $maxLoan),
                ]],
            );
        }

        // Loan amount: «وام ۲ میلیاردی ۱۰ ساله قسطش چقدره؟»
        if (isset($meta['loan_amount'])) {
            $loan = $meta['loan_amount'];
            $monthly = $monthlyRate > 0
                ? $loan * $monthlyRate / (1 - pow(1 + $monthlyRate, -$months))
                : $loan / $months;
            $reply = 'قسط ماهانه وام <strong>' . Fa::moneyShort($loan) . '</strong> با نرخ سود '
                . $rateLabel . '٪ و بازپرداخت '
                . Fa::digits($years) . ' ساله (' . Fa::number($months) . ' قسط)، حدود <strong>'
                . Fa::moneyShort($monthly) . '</strong> می‌شود '
                . '(مجموع پرداختی: ' . Fa::moneyShort($monthly * $months)
                . '؛ مجموع سود: ' . Fa::moneyShort($monthly * $months - $loan) . ').<br>'
                . 'شرایط را همین‌جا تغییر دهید؛ مثلاً «با نرخ ۲۳ درصد حساب کن» یا «با مدت ۱۵ سال حساب کن» — مبلغ وام را به خاطر سپرده‌ام. '
                . 'در صفحه هر ملک فروشی هم ماشین‌حساب اقساط داریم که با اسلایدر، پیش‌پرداخت و مدت را زنده تغییر می‌دهید.';

            return $this->respond(
                $reply,
                ['با نرخ ۲۳ درصد حساب کن', 'با مدت ۱۵ سال حساب کن', 'آپارتمان سه‌خواب در ولیعصر'],
                links: [$this->link('مشاهده املاک فروشی', route('properties.index', ['transaction' => 'sale']))],
                filters: $filters,
                extra: ['loan' => [
                    'amount' => (int) $loan, 'rate' => $rate, 'years' => $years,
                    'months' => $months, 'monthly' => (int) round($monthly),
                    'total' => (int) round($monthly * $months),
                    'interest' => (int) round($monthly * $months - $loan),
                ]],
            );
        }

        return $this->respond(
            'برای هر ملک فروشی، در صفحه جزئیاتش ماشین‌حساب اقساط داریم: پیش‌پرداخت، مدت بازپرداخت و نرخ سود را با اسلایدر تنظیم می‌کنید و قسط ماهانه زنده حساب می‌شود.<br>'
            . 'همین‌جا هم می‌توانید بپرسید؛ مثلاً «وام ۲ میلیاردی ۱۰ ساله قسطش چقدره؟» یا «ماهانه ۳۰ میلیون قسط می‌تونم بدم، چقدر وام می‌گیرم؟»',
            ['وام ۲ میلیاردی ۱۰ ساله قسطش چقدره؟', 'ماهانه ۳۰ میلیون قسط می‌تونم بدم'],
            links: [$this->link('مشاهده املاک فروشی', route('properties.index', ['transaction' => 'sale']))],
            filters: $filters,
        );
    }

    private function commissionReply(array $filters): array
    {
        return $this->respond(
            'مشاوره اولیه و کارشناسی قیمت ملک در آریا استیت <strong>رایگان</strong> است. '
            . 'کمیسیون معامله طبق تعرفه رسمی و قرارداد محاسبه می‌شود و قبل از هر امضایی، مبلغ دقیقش شفاف به شما اعلام می‌شود؛ هزینه پنهانی نداریم.<br>'
            . 'هزینه‌های جانبی خرید که باید در بودجه‌تان ببینید: مالیات نقل‌وانتقال، هزینه دفترخانه و سند، و عوارض شهرداری. '
            . 'مشاور ما قبل از معامله، برآورد کامل همه این هزینه‌ها را برای ملک موردنظرتان آماده می‌کند.',
            ['با مشاور صحبت کنم', 'ملکم رو می‌خوام بفروشم', 'وام و اقساط چطوره؟'],
            links: [$this->link('تماس با مشاور', route('contact'))],
            filters: $filters,
        );
    }

    private function sellingReply(array $filters): array
    {
        return $this->respond(
            'عالی است؛ فروش اختصاصی تخصص ماست. مسیر کار این‌طور است:<br>'
            . '۱) کارشناسی و قیمت‌گذاری رایگان ملک شما بر اساس فایل‌های همان محله<br>'
            . '۲) عکاسی حرفه‌ای و معرفی به خریداران منتخب آریا<br>'
            . '۳) مذاکره تخصصی و همراهی حقوقی تا تحویل سند<br>'
            . 'از صفحه تماس درخواست کارشناسی رایگان ثبت کنید یا با ما تماس بگیرید: <a href="' . self::PHONE_HREF . '">' . self::PHONE . '</a><br>'
            . 'اگر می‌خواهید همین حالا حدود قیمت ملکتان را بدانید، محله و متراژش را بنویسید؛ مثلاً «ملک ۱۵۰ متری در ولیعصر چقدر می‌ارزه؟»',
            ['ملک ۱۵۰ متری در ولیعصر چقدر می‌ارزه؟', 'کمیسیون فروش چقدره؟', 'با مشاور صحبت کنم'],
            links: [
                $this->link('درخواست کارشناسی رایگان', route('contact')),
                $this->link('برآورد قیمت آنلاین', route('estimate')),
            ],
            filters: $filters,
        );
    }

    private function contactReply(array $filters): array
    {
        $agentsQuery = Agent::query()->orderByDesc('deals_count');
        if (isset($filters['neighborhood'])) {
            $hoodAgentIds = Property::active()->where('neighborhood', $filters['neighborhood'])
                ->whereNotNull('agent_id')->distinct()->pluck('agent_id');
            if ($hoodAgentIds->isNotEmpty()) {
                $agentsQuery->whereIn('id', $hoodAgentIds);
            }
        }
        $agents = $agentsQuery->take(3)->get();

        $lines = 'دفتر مرکزی: ' . self::ADDRESS . '<br>'
            . 'تلفن: <a href="' . self::PHONE_HREF . '">' . self::PHONE . '</a> (' . self::HOURS . ')<br>'
            . 'ایمیل: ' . self::EMAIL;
        if ($agents->isNotEmpty()) {
            $lines .= '<br>مشاوران' . (isset($filters['neighborhood']) ? ' فعال در ' . e($filters['neighborhood']) : ' ارشد ما') . ':';
            foreach ($agents as $agent) {
                $lines .= '<br>• ' . e($agent->name) . ' — <a href="tel:' . e($agent->phone) . '">'
                    . Fa::digits($agent->phone) . '</a> (' . Fa::number($agent->deals_count) . ' معامله موفق)';
            }
        }

        return $this->respond(
            $lines,
            ['رزرو بازدید چطوره؟', 'ساعت کاری‌تون چنده؟', 'آپارتمان در ولیعصر'],
            links: [
                $this->link('همه مشاوران', route('agents.index')),
                $this->link('صفحه تماس', route('contact')),
            ],
            filters: $filters,
        );
    }

    private function favoritesCompareReply(array $filters): array
    {
        return $this->respond(
            'روی کارت یا صفحه هر ملک، دکمه <strong>قلب ♡</strong> آن را به علاقه‌مندی‌ها اضافه می‌کند و از آیکن قلب بالای سایت می‌توانید فهرستتان را ببینید.<br>'
            . 'برای مقایسه، دکمه <strong>«افزودن به مقایسه» ⚖</strong> را روی حداکثر <strong>۳ ملک</strong> بزنید؛ نوار مقایسه پایین صفحه ظاهر می‌شود و در جدول مقایسه، بهترین مقدار هر ردیف (قیمت، متراژ، قیمت هر متر و…) برجسته می‌شود.',
            ['املاک منتخب رو نشون بده', 'ارزان‌ترین ملک‌ها'],
            links: [
                $this->link('علاقه‌مندی‌های من', route('favorites.index')),
                $this->link('مقایسه ملک‌ها', route('compare.index')),
            ],
            filters: $filters,
        );
    }

    private function neighborhoodsReply(array $filters): array
    {
        $stats = PriceEstimator::neighborhoodStats();
        if ($stats->isEmpty()) {
            return $this->respond('در حال حاضر فایل فعالی نداریم؛ به‌زودی فایل‌های جدید اضافه می‌شود.',
                $this->defaultSuggestions(), filters: $filters);
        }

        $lines = 'در این محله‌ها فایل فعال داریم:';
        foreach ($stats as $hood) {
            $lines .= '<br>• <strong>' . e($hood->neighborhood) . '</strong> (' . e($hood->city) . '): '
                . Fa::number($hood->total) . ' ملک'
                . ($hood->avg_per_meter ? '، میانگین هر متر ' . Fa::moneyShort($hood->avg_per_meter) : '');
        }
        $lines .= '<br>نام هر محله را بنویسید تا فایل‌هایش را نشانتان بدهم.';

        $suggestions = $stats->keys()->take(3)->map(fn ($hood) => 'آپارتمان در ' . $hood)->all();

        return $this->respond($lines, $suggestions,
            links: [$this->link('همه املاک', route('properties.index'))], filters: $filters);
    }

    private function pricePerMeterReply(array $filters): array
    {
        $hood = $filters['neighborhood'] ?? null;
        $stats = PriceEstimator::neighborhoodStats();

        if ($hood && ($row = $stats->get($hood)) && $row->avg_per_meter) {
            $overall = PriceEstimator::overallAvgPerMeter();
            $reply = 'میانگین قیمت هر متر در <strong>' . e($hood) . '</strong> (' . e($row->city) . ') بر اساس '
                . Fa::number($row->sale_total) . ' فایل فروشی فعال، <strong>' . Fa::moneyShort($row->avg_per_meter) . '</strong> است.';
            if ($overall && $overall !== $row->avg_per_meter) {
                $diff = (int) round(($row->avg_per_meter - $overall) / $overall * 100);
                $reply .= ' این یعنی حدود ' . Fa::digits(abs($diff)) . '٪ '
                    . ($diff > 0 ? 'بالاتر' : 'پایین‌تر') . ' از میانگین کل فایل‌های ما (' . Fa::moneyShort($overall) . ').';
            }

            return $this->respond(
                $reply,
                ['آپارتمان در ' . $hood, 'ملک ۱۲۰ متری در ' . $hood . ' چقدر می‌ارزه؟', 'ارزان‌ترین ملک‌ها'],
                links: [$this->link('املاک ' . $hood, $this->listingUrl(['neighborhood' => $hood]))],
                filters: $filters,
            );
        }

        $overall = PriceEstimator::overallAvgPerMeter();

        return $this->respond(
            'میانگین قیمت هر متر در کل فایل‌های فروشی فعال ما '
            . ($overall ? '<strong>' . Fa::moneyShort($overall) . '</strong>' : '—')
            . ' است. نام محله را بگویید تا میانگین دقیق همان محله را بگویم؛ مثلاً «قیمت هر متر ولیعصر چنده؟»',
            ['قیمت هر متر ولیعصر چنده؟', 'قیمت هر متر رشدیه چنده؟', 'چه محله‌هایی ملک دارید؟'],
            filters: $filters,
        );
    }

    private function investmentReply(array $filters): array
    {
        $searchFilters = array_merge($filters, ['transaction' => 'sale']);
        $candidates = $this->applyFilters(Property::active()->with('agent'), $searchFilters)
            ->where('area', '>', 0)->get()
            ->map(fn (Property $property) => [
                'property' => $property,
                'signal' => $property->neighborhoodPriceSignal(),
            ])
            ->filter(fn ($row) => $row['signal'] !== null)
            ->sortBy(fn ($row) => $row['signal']['diff_percent'])
            ->take(3);

        if ($candidates->isEmpty()) {
            return $this->searchReply($searchFilters);
        }

        $reply = 'برای سرمایه‌گذاری، این فایل‌ها نسبت به میانگین قیمت هر متر محله‌شان ارزش خرید بالاتری دارند:';
        foreach ($candidates as $row) {
            $reply .= '<br>• ' . e($row['property']->title) . ' — ' . e($row['signal']['label']);
        }
        $reply .= '<br>مشاوران سرمایه‌گذاری ما بازده اجاره و رشد قیمت هر محله را هم برایتان تحلیل می‌کنند.';

        $searchFilters['last_ids'] = $candidates->pluck('property.id')->all();

        return $this->respond(
            $reply,
            ['ارزان‌ترین ملک‌ها', 'با مشاور صحبت کنم', 'قیمت هر متر ولیعصر چنده؟'],
            cards: $this->cards($candidates->pluck('property')),
            links: [$this->link('همه املاک فروشی', $this->listingUrl($searchFilters))],
            filters: $searchFilters,
        );
    }

    /* ================================================================
       Response helpers
       ================================================================ */

    /* ================================================================
       Conversation stage, remembered preferences, multi-question
       ================================================================ */

    /** Conversation stage, used for stage-aware chips/placeholder. */
    private function stage(): string
    {
        if (! empty($this->state['booking']['step'])) {
            return 'booking_' . $this->state['booking']['step'];
        }

        return match ($this->intent) {
            'greeting', 'help', 'clarify' => 'start',
            'search', 'detail', 'similar', 'action_favorite', 'action_compare' => 'results',
            'compare' => 'comparing',
            'booking' => 'booking',
            'booking_done', 'thanks', 'goodbye' => 'done',
            'mortgage' => 'loan',
            'handoff' => 'handoff',
            'multi' => 'multi',
            default => 'info',
        };
    }

    /** Whitelist + type-check remembered preferences echoed by the client. */
    private function sanitizePrefs(array $prefs): array
    {
        $clean = [];
        if (isset($prefs['name']) && is_string($prefs['name']) && mb_strlen(trim($prefs['name'])) >= 2) {
            $clean['name'] = mb_substr(trim($prefs['name']), 0, 60);
        }
        if (in_array($prefs['transaction'] ?? null, ['sale', 'rent'], true)) {
            $clean['transaction'] = $prefs['transaction'];
        }
        if (isset($prefs['type']) && array_key_exists($prefs['type'], Property::TYPES)) {
            $clean['type'] = $prefs['type'];
        }
        foreach (['city', 'neighborhood'] as $key) {
            if (isset($prefs[$key]) && is_string($prefs[$key]) && mb_strlen($prefs[$key]) <= 60) {
                $clean[$key] = $prefs[$key];
            }
        }
        foreach (['min_rooms', 'max_price', 'max_rent', 'loan_amount', 'monthly_payment', 'loan_years'] as $key) {
            if (isset($prefs[$key]) && is_numeric($prefs[$key]) && (int) $prefs[$key] > 0) {
                $clean[$key] = (int) $prefs[$key];
            }
        }
        if (isset($prefs['loan_rate']) && is_numeric($prefs['loan_rate'])) {
            $clean['loan_rate'] = max(0.0, min(60.0, (float) $prefs['loan_rate']));
        }
        if (isset($prefs['features']) && is_array($prefs['features'])) {
            $features = array_values(array_intersect($prefs['features'], array_keys(self::FEATURE_LABELS)));
            if ($features !== []) {
                $clean['features'] = $features;
            }
        }

        return $clean;
    }

    /** Whitelist + type-check conversation state (in-progress booking). */
    private function sanitizeState(array $state): array
    {
        $booking = $state['booking'] ?? null;
        if (! is_array($booking)
            || ! in_array($booking['step'] ?? null, ['property', 'name', 'phone', 'date', 'time', 'confirm'], true)) {
            return [];
        }
        $clean = ['step' => $booking['step']];
        if (isset($booking['property_id']) && is_numeric($booking['property_id'])) {
            $clean['property_id'] = (int) $booking['property_id'];
        }
        if (isset($booking['name']) && is_string($booking['name'])) {
            $clean['name'] = mb_substr(trim($booking['name']), 0, 100);
        }
        if (isset($booking['phone']) && is_string($booking['phone'])
            && preg_match('/^09\d{9}$/', $booking['phone'])) {
            $clean['phone'] = $booking['phone'];
        }
        if (isset($booking['visit_date']) && is_string($booking['visit_date'])
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking['visit_date'])) {
            $clean['visit_date'] = $booking['visit_date'];
        }
        if (isset($booking['visit_time']) && array_key_exists($booking['visit_time'], Inquiry::VISIT_TIMES)) {
            $clean['visit_time'] = $booking['visit_time'];
        }

        return ['booking' => $clean];
    }

    /** Remember budget/neighborhood/bedrooms/loan terms from this message. */
    private function updatePrefs(array $filters, array $meta, string $rawMessage): void
    {
        foreach (['transaction', 'type', 'city', 'neighborhood', 'min_rooms', 'max_price', 'max_rent'] as $key) {
            if (isset($filters[$key])) {
                $this->prefs[$key] = $filters[$key];
            }
        }
        if (! empty($filters['features'])) {
            $this->prefs['features'] = array_values(array_unique(array_merge(
                $this->prefs['features'] ?? [],
                $filters['features'],
            )));
        }
        if (isset($meta['loan_amount'])) {
            $this->prefs['loan_amount'] = (int) $meta['loan_amount'];
        }
        if (isset($meta['monthly_payment'])) {
            $this->prefs['monthly_payment'] = (int) $meta['monthly_payment'];
        }
        if (isset($meta['rate'])) {
            $this->prefs['loan_rate'] = (float) $meta['rate'];
        }
        if (isset($meta['term_years'])) {
            $this->prefs['loan_years'] = (int) $meta['term_years'];
        }
        if (preg_match('/(?:اسمم|نامم)\s+([\p{Arabic}]+(?:\s+[\p{Arabic}]+)?)/u', $rawMessage, $m)) {
            $name = trim(preg_replace('/\s+(?:رو|را|هست|است|هستم)$/u', '', trim($m[1])) ?? $m[1]);
            $name = trim(preg_replace('/^[\s،,؛;:.]+|[\s،,؛;:.]+$/u', '', $name) ?? $name);
            if (mb_strlen($name) >= 2) {
                $this->prefs['name'] = mb_substr($name, 0, 60);
            }
        }
    }

    /** Human-readable remembered preferences, '' when nothing stored. */
    private function prefsSummary(): string
    {
        $parts = [];
        if (isset($this->prefs['name'])) {
            $parts[] = 'نام: ' . $this->prefs['name'];
        }
        if (isset($this->prefs['transaction'])) {
            $parts[] = $this->prefs['transaction'] === 'rent' ? 'اجاره' : 'خرید';
        }
        if (isset($this->prefs['type'])) {
            $parts[] = Property::TYPES[$this->prefs['type']];
        }
        if (isset($this->prefs['neighborhood'])) {
            $parts[] = 'محله ' . $this->prefs['neighborhood'];
        } elseif (isset($this->prefs['city'])) {
            $parts[] = $this->prefs['city'];
        }
        if (isset($this->prefs['min_rooms'])) {
            $parts[] = Fa::digits($this->prefs['min_rooms']) . ' خواب';
        }
        if (isset($this->prefs['max_price'])) {
            $parts[] = 'بودجه تا ' . Fa::moneyShort($this->prefs['max_price']);
        }
        if (isset($this->prefs['max_rent'])) {
            $parts[] = 'اجاره ماهانه تا ' . Fa::moneyShort($this->prefs['max_rent']);
        }
        foreach ($this->prefs['features'] ?? [] as $feature) {
            $parts[] = 'با ' . self::FEATURE_LABELS[$feature];
        }
        if (isset($this->prefs['loan_amount'])) {
            $parts[] = 'وام ' . Fa::moneyShort($this->prefs['loan_amount'])
                . (isset($this->prefs['loan_rate']) ? ' با نرخ ' . Fa::digits(rtrim(rtrim(number_format($this->prefs['loan_rate'], 1, '.', ''), '0'), '.')) . '٪' : '')
                . (isset($this->prefs['loan_years']) ? ' و بازپرداخت ' . Fa::digits($this->prefs['loan_years']) . ' ساله' : '');
        }

        return implode('، ', $parts);
    }

    /** «ترجیحاتم چیه؟» / «یادت باشه…» / «طبق ترجیحاتم نشون بده» / «فراموش کن». */
    private function prefsReply(array $filters): ?array
    {
        if ($this->has('فراموش کن', 'ترجیحاتم رو پاک', 'ترجیحات رو پاک', 'یادت بره')) {
            $this->intent = 'prefs';
            $this->prefs = [];
            $this->state = [];

            return $this->respond(
                'حتماً؛ ترجیحات و جست‌وجوی قبلی‌تان را از حافظه این گفت‌وگو پاک کردم. از اول شروع کنیم: دنبال خرید هستید یا اجاره؟',
                $this->defaultSuggestions(),
                filters: [],
            );
        }

        if ($this->has('طبق ترجیحاتم', 'بر اساس ترجیحاتم', 'با سلیقه خودم', 'همون سلیقه')) {
            $summary = $this->prefsSummary();
            if ($summary === '') {
                $this->intent = 'clarify';

                return $this->respond(
                    'هنوز ترجیحی از شما به خاطر نسپرده‌ام. محله، تعداد خواب یا بودجه‌تان را بگویید تا یادم بماند؛ مثلاً «یادت باشه بودجه‌م ۱۰ میلیارده و سه‌خواب در ولیعصر می‌خوام».',
                    $this->defaultSuggestions(),
                    filters: $filters,
                    extra: ['clarify' => true],
                );
            }
            $this->intent = 'search';
            $searchFilters = array_intersect_key($this->prefs, array_flip(
                ['transaction', 'type', 'city', 'neighborhood', 'min_rooms', 'max_price', 'max_rent', 'features']
            ));

            return $this->searchReply($searchFilters, 'طبق ترجیحاتی که یادم هست (' . e($summary) . '): ');
        }

        if ($this->has('ترجیحاتم چیه', 'ترجیحات من چیه', 'چی یادته', 'چه یادته', 'سلیقه ام چیه', 'ترجیحاتم')) {
            $this->intent = 'prefs';
            $summary = $this->prefsSummary();

            return $this->respond(
                $summary === ''
                    ? 'هنوز چیزی از ترجیحاتتان به خاطر نسپرده‌ام؛ در طول گفت‌وگو بودجه، محله، تعداد خواب و شرایط وامتان را یاد می‌گیرم.'
                    : 'این‌ها را از شما به خاطر سپرده‌ام: <strong>' . e($summary) . '</strong><br>هر وقت گفتید «طبق ترجیحاتم نشون بده» با همین سلیقه جست‌وجو می‌کنم؛ «فراموش کن» هم همه را پاک می‌کند.',
                ['طبق ترجیحاتم نشون بده', 'آپارتمان سه‌خواب در ولیعصر', 'با انسان صحبت کنم'],
                filters: $filters,
            );
        }

        if ($this->has('یادت باشه', 'به خاطر بسپار', 'یادداشت کن')
            && ! $this->has('نشون بده', 'نشان بده')) {
            $this->intent = 'prefs';
            $summary = $this->prefsSummary();

            return $this->respond(
                $summary === ''
                    ? 'حتماً؛ بگویید چه چیزی را به خاطر بسپارم؟ مثلاً بودجه، محله یا تعداد خواب.'
                    : 'یادم ماند: <strong>' . e($summary) . '</strong> در ادامه گفت‌وگو با همین ترجیحات راهنمایی‌تان می‌کنم.',
                ['طبق ترجیحاتم نشون بده', 'ترجیحاتم چیه؟'],
                filters: $filters,
            );
        }

        return null;
    }

    /**
     * Split a multi-question message («…؟ راستی …؟») into segments.
     * Returns [] unless at least two segments carry a real signal, so a
     * single long search sentence is never chopped up.
     *
     * @return string[]
     */
    private function splitSegments(string $message): array
    {
        $marked = preg_replace(
            '/\s+(?:راستی|ضمناً|ضمنا|همچنین|یه سؤال دیگه|یه سوال دیگه|سؤال دیگه|سوال دیگه)\s+/u',
            "\n",
            $message,
        ) ?? $message;
        $parts = preg_split('/[؟?؛;\n]+/u', $marked) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts), fn ($part) => mb_strlen($part) >= 3));
        if (count($parts) < 2) {
            return [];
        }

        $signals = ['ملک', 'خانه', 'خونه', 'اپارتمان', 'آپارتمان', 'ویلا', 'اجاره', 'خرید',
            'وام', 'قسط', 'کمیسیون', 'ساعت', 'بازدید', 'رزرو', 'مشاور', 'تلفن', 'قیمت',
            'محله', 'مقایسه', 'علاقه', 'سند', 'فروش', 'برآورد', 'ارزان', 'ارزون', 'بودجه',
            'پارکینگ', 'خواب', 'متر', 'انسان', 'اپراتور', 'ترجیحات'];
        $withSignal = 0;
        foreach ($parts as $part) {
            $normalized = self::normalize($part);
            foreach ($signals as $signal) {
                if (str_contains($normalized, self::normalize($signal))) {
                    $withSignal++;
                    break;
                }
            }
        }
        if ($withSignal < 2) {
            return [];
        }

        // Drop pure greeting/thanks segments when real questions follow.
        $parts = array_values(array_filter($parts, function ($part) {
            $normalized = self::normalize($part);

            return ! in_array($normalized, ['سلام', 'درود', 'ممنون', 'مرسی', 'سلام علیکم'], true);
        }));
        if (count($parts) < 2) {
            return [];
        }
        if (count($parts) > 4) {
            $parts = array_merge(array_slice($parts, 0, 3), [implode('؟ ', array_slice($parts, 3))]);
        }

        return $parts;
    }

    /** Answer each segment of a multi-question message, part by part. */
    private function answerSegments(array $segments, array $previousFilters, array $history): array
    {
        $this->segmentDepth++;
        $replies = [];
        $cards = [];
        $links = [];
        $suggestions = [];
        $extras = [];
        $filters = $previousFilters;
        $askRating = false;
        $lastStage = 'multi';

        foreach ($segments as $i => $segment) {
            $result = $this->answerInternal($segment, $filters, $history, [
                'prefs' => $this->prefs,
                'state' => $this->state,
            ]);
            $replies[] = '<strong>' . Fa::digits($i + 1) . ')</strong> ' . $result['reply'];
            $filters = $result['filters'] ?? $filters;
            $this->prefs = $result['prefs'] ?? $this->prefs;
            $this->state = $result['state'] ?? $this->state;
            $lastStage = $result['stage'] ?? $lastStage;
            $askRating = $askRating || ! empty($result['ask_rating']);
            foreach ($result['cards'] ?? [] as $card) {
                if (! collect($cards)->contains('id', $card['id'])) {
                    $cards[] = $card;
                }
            }
            $links = array_merge($links, $result['links'] ?? []);
            $suggestions = array_merge($suggestions, $result['suggestions'] ?? []);
            foreach (['compare', 'loan', 'booking', 'handoff', 'summary'] as $key) {
                if (isset($result[$key])) {
                    $extras[$key] = $result[$key];
                }
            }
        }
        $this->segmentDepth--;
        $this->intent = 'multi';

        return array_merge([
            'reply' => implode('<br><br>', $replies),
            'suggestions' => array_slice(array_values(array_unique($suggestions)), 0, 4),
            'cards' => array_slice($cards, 0, 3),
            'links' => $this->uniqueLinks($links),
            'filters' => $filters,
            'prefs' => $this->prefs,
            'state' => $this->state,
            'stage' => $lastStage,
            'intent' => 'multi',
            'ask_rating' => $askRating,
        ], $extras);
    }

    /* ================================================================
       In-chat visit booking (creates a real Inquiry)
       ================================================================ */

    private function isBookingTrigger(): bool
    {
        $howQuestion = $this->has('چطوره', 'چگونه', 'چطور می', 'راهنمای رزرو');
        if ($this->has('رزرو کن', 'رزرو کنم', 'رزرو کنیم', 'بازدید می خوام',
            'وقت بازدید', 'برای بازدید', 'بازدیدش رو رزرو')) {
            return ! $howQuestion || $this->ordinalIndex() !== null;
        }
        if ($this->has('بازدید') && ! $howQuestion) {
            if ($this->ordinalIndex() !== null || $this->has('همین', 'این یکی', 'این ملک')) {
                return true;
            }
            // Card action: «بازدید «<title>» رو رزرو کن»
            foreach (Property::active()->pluck('title') as $title) {
                if (str_contains($this->text, self::normalize($title))) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Resolve which shown property the user means (ordinal/title/id). */
    private function resolveProperty(array $previous): ?Property
    {
        if (preg_match('/ملک شماره\s*(\d+)/u', $this->text, $m)) {
            $property = Property::active()->with('agent')->find((int) $m[1]);
            if ($property) {
                return $property;
            }
        }
        $best = null;
        foreach (Property::active()->with('agent')->get() as $property) {
            if (str_contains($this->text, self::normalize($property->title))
                && ($best === null || mb_strlen($property->title) > mb_strlen($best->title))) {
                $best = $property;
            }
        }
        if ($best) {
            return $best;
        }
        $lastIds = $previous['last_ids'] ?? [];
        $ordinal = $this->ordinalIndex();
        if ($ordinal === null && $lastIds !== [] && $this->has('همین', 'این یکی', 'این ملک')) {
            $ordinal = 0;
        }
        if ($ordinal !== null) {
            $index = $ordinal === -1 ? count($lastIds) - 1 : $ordinal;
            if (isset($lastIds[$index])) {
                return Property::active()->with('agent')->find($lastIds[$index]);
            }
        }

        return null;
    }

    private function startBooking(string $message, array $previous, array $filters): array
    {
        $this->intent = 'booking';
        $property = $this->resolveProperty($previous);
        $booking = [];
        if ($property) {
            $booking['property_id'] = $property->id;
            $filters['last_ids'] = [$property->id];
        }
        // One-shot details in the same message skip their steps.
        if (isset($this->prefs['name'])) {
            $booking['name'] = $this->prefs['name'];
        }
        if ($phone = $this->parsePhone($message)) {
            $booking['phone'] = $phone;
        }
        if ($date = $this->parseVisitDate()) {
            $booking['visit_date'] = $date;
        }
        if ($time = $this->parseVisitTime()) {
            $booking['visit_time'] = $time;
        }
        $booking['step'] = $this->nextBookingStep($booking);
        $this->state = ['booking' => $booking];

        return $this->bookingAskReply($filters, $previous);
    }

    private function nextBookingStep(array $booking): string
    {
        return match (true) {
            empty($booking['property_id']) => 'property',
            empty($booking['name']) => 'name',
            empty($booking['phone']) => 'phone',
            empty($booking['visit_date']) => 'date',
            empty($booking['visit_time']) => 'time',
            default => 'confirm',
        };
    }

    /** Consume one reply inside an in-progress booking. */
    private function bookingStepReply(string $message, array $filters): array
    {
        $booking = $this->state['booking'];
        $this->intent = 'booking';

        if ($this->has('لغو', 'کنسل', 'منصرف')) {
            $this->state = [];
            $this->intent = 'booking_cancelled';

            return $this->respond(
                'رزرو بازدید لغو شد؛ هیچ درخواستی ثبت نشد. هر وقت خواستید دوباره بگویید «اولی رو برای بازدید رزرو کن».',
                ['آپارتمان سه‌خواب در ولیعصر', 'ارزان‌ترین ملک‌ها', 'با انسان صحبت کنم'],
                filters: $filters,
            );
        }

        $error = null;
        switch ($booking['step']) {
            case 'property':
                $property = $this->resolveProperty($filters);
                if ($property) {
                    $booking['property_id'] = $property->id;
                    $filters['last_ids'] = [$property->id];
                } else {
                    $error = 'متوجه نشدم کدام ملک را می‌گویید؛ «اولی»، «دومی» یا نام ملک را بنویسید.';
                }
                break;
            case 'name':
                $name = $this->parseName($message);
                if ($name !== null) {
                    $booking['name'] = $name;
                    $this->prefs['name'] = $name;
                } else {
                    $error = 'نام و نام خانوادگی‌تان را کامل بنویسید؛ مثلاً «امیر زینالی».';
                }
                break;
            case 'phone':
                $phone = $this->parsePhone($message);
                if ($phone !== null) {
                    $booking['phone'] = $phone;
                } else {
                    $error = 'شماره موبایل معتبر نیست؛ باید ۱۱ رقم و با ۰۹ شروع شود، مثلاً ۰۹۱۲۳۴۵۶۷۸۹.';
                }
                break;
            case 'date':
                $date = $this->parseVisitDate();
                if ($date !== null) {
                    $booking['visit_date'] = $date;
                } else {
                    $error = 'روز بازدید را از گزینه‌های زیر انتخاب کنید یا بنویسید «فردا» / «پس‌فردا» (فقط تا ۷ روز آینده).';
                }
                break;
            case 'time':
                $time = $this->parseVisitTime();
                if ($time !== null) {
                    $booking['visit_time'] = $time;
                } else {
                    $error = 'یکی از بازه‌های ساعتی زیر را انتخاب کنید.';
                }
                break;
            case 'confirm':
                if ($this->has('تایید', 'باشه', 'بله', 'ثبت کن', 'ثبتش کن', 'درسته')) {
                    return $this->finishBooking($booking, $filters);
                }
                $error = 'برای ثبت نهایی «تأیید رزرو» را بزنید، یا «لغو رزرو» برای انصراف.';
                break;
        }

        // Extra details volunteered in the same message fill later steps.
        if (empty($booking['phone']) && ($phone = $this->parsePhone($message))) {
            $booking['phone'] = $phone;
        }
        if (empty($booking['visit_date']) && $booking['step'] !== 'date'
            && ($date = $this->parseVisitDate())) {
            $booking['visit_date'] = $date;
        }
        if (empty($booking['visit_time']) && $booking['step'] !== 'time'
            && ($time = $this->parseVisitTime())) {
            $booking['visit_time'] = $time;
        }

        $booking['step'] = $error !== null ? $booking['step'] : $this->nextBookingStep($booking);
        $this->state = ['booking' => $booking];

        return $this->bookingAskReply($filters, $filters, $error);
    }

    /** Ask for the next booking field, with stage chips. */
    private function bookingAskReply(array $filters, array $previous, ?string $error = null): array
    {
        $booking = $this->state['booking'];
        $property = isset($booking['property_id'])
            ? Property::active()->with('agent')->find($booking['property_id'])
            : null;
        $prefix = $error !== null ? e($error) . '<br>' : '';
        $cards = [];
        $chips = ['لغو رزرو'];

        switch ($booking['step']) {
            case 'property':
                $lastIds = $previous['last_ids'] ?? $filters['last_ids'] ?? [];
                $shown = $lastIds !== []
                    ? Property::active()->with('agent')->whereIn('id', $lastIds)->get()
                        ->sortBy(fn ($item) => array_search($item->id, $lastIds))->values()
                    : collect();
                if ($shown->isNotEmpty()) {
                    $cards = $this->cards($shown);
                    $filters['last_ids'] = $shown->pluck('id')->all();
                    $ordinals = ['اولی', 'دومی', 'سومی'];
                    $chips = array_merge(
                        array_slice($ordinals, 0, $shown->count()),
                        ['لغو رزرو'],
                    );
                    $reply = $prefix . 'حتماً! بازدید کدام ملک را رزرو کنم؟ «اولی»، «دومی» یا نام ملک را بنویسید.';
                } else {
                    $reply = $prefix . 'حتماً! اول بگویید دنبال چه ملکی هستید تا گزینه‌ها را بیاورم، بعد همان‌جا بازدیدش را رزرو می‌کنیم؛ مثلاً «آپارتمان سه‌خواب در ولیعصر».';
                    $chips = ['آپارتمان سه‌خواب در ولیعصر', 'املاک منتخب رو نشون بده', 'لغو رزرو'];
                }
                break;
            case 'name':
                $reply = $prefix . 'برای رزرو بازدید «' . e($property?->title ?? 'ملک') . '»، نام و نام خانوادگی‌تان را بنویسید.';
                break;
            case 'phone':
                $reply = $prefix . 'ممنون ' . e($booking['name'] ?? '') . '؛ شماره موبایلتان را بنویسید تا مشاور برای تأیید نهایی تماس بگیرد (مثلاً ۰۹۱۲۳۴۵۶۷۸۹).';
                break;
            case 'date':
                $reply = $prefix . 'کدام روز برای بازدید مناسب است؟ یکی از ۷ روز آینده را انتخاب کنید:';
                $chips = [];
                foreach (range(0, 6) as $offset) {
                    $day = now()->addDays($offset);
                    $label = Fa::jalaliDate(new \DateTimeImmutable($day->toDateString()));
                    $chips[] = match ($offset) {
                        0 => 'امروز (' . $label . ')',
                        1 => 'فردا (' . $label . ')',
                        2 => 'پس‌فردا (' . $label . ')',
                        default => $label,
                    };
                }
                $chips[] = 'لغو رزرو';
                break;
            case 'time':
                $reply = $prefix . 'ساعت بازدید را انتخاب کنید:';
                $chips = array_merge(array_values(Inquiry::VISIT_TIMES), ['لغو رزرو']);
                break;
            default: // confirm
                $when = Fa::jalaliDate(new \DateTimeImmutable($booking['visit_date']))
                    . '، ساعت ' . Inquiry::VISIT_TIMES[$booking['visit_time']];
                $reply = $prefix . '<strong>خلاصه رزرو بازدید</strong><br>'
                    . 'ملک: «' . e($property?->title ?? '') . '»<br>'
                    . 'نام: ' . e($booking['name'] ?? '') . '<br>'
                    . 'موبایل: ' . Fa::digits($booking['phone'] ?? '') . '<br>'
                    . 'زمان: ' . $when . '<br>'
                    . 'اگر درست است «تأیید رزرو» را بزنید تا همین‌جا ثبت شود.';
                $chips = ['تأیید رزرو', 'لغو رزرو'];
                break;
        }

        return $this->respond(
            $reply,
            array_slice($chips, 0, 4),
            cards: $cards,
            filters: $filters,
            extra: [
                'suggestions' => $chips,
                'booking_progress' => [
                    'step' => $booking['step'],
                    'property_id' => $booking['property_id'] ?? null,
                    'title' => $property?->title,
                ],
            ],
        );
    }

    /** Create the real Inquiry record and confirm in chat. */
    private function finishBooking(array $booking, array $filters): array
    {
        $property = Property::active()->with('agent')->find($booking['property_id'] ?? 0);
        if ($property === null) {
            $this->state = [];
            $this->intent = 'booking_cancelled';

            return $this->respond(
                'این ملک دیگر فعال نیست و رزرو ثبت نشد. گزینه دیگری را انتخاب کنید تا بازدیدش را رزرو کنم.',
                $this->defaultSuggestions(),
                filters: $filters,
            );
        }

        $inquiry = Inquiry::create([
            'property_id' => $property->id,
            'name' => $booking['name'],
            'phone' => $booking['phone'],
            'message' => 'رزرو بازدید از طریق چت دستیار آریا'
                . ($this->prefsSummary() !== '' ? ' | ترجیحات: ' . $this->prefsSummary() : ''),
            'visit_date' => $booking['visit_date'],
            'visit_time' => $booking['visit_time'],
        ]);
        $this->state = [];
        $this->intent = 'booking_done';
        $this->askRating = true;
        $filters['last_ids'] = [$property->id];

        $when = Fa::jalaliDate(new \DateTimeImmutable($booking['visit_date']))
            . '، ساعت ' . Inquiry::VISIT_TIMES[$booking['visit_time']];
        $agentLine = $property->agent
            ? '<br>مشاور ملک، ' . e($property->agent->name) . ' (' . Fa::digits($property->agent->phone)
                . ')، برای تأیید نهایی با شما تماس می‌گیرد.'
            : '<br>مشاور ما برای تأیید نهایی با شما تماس می‌گیرد.';

        return $this->respond(
            '✅ رزرو بازدیدتان ثبت شد!<br>'
            . 'ملک: «' . e($property->title) . '»<br>'
            . 'زمان: <strong>' . $when . '</strong><br>'
            . 'کد پیگیری رزرو: <strong>A-' . Fa::digits($inquiry->id) . '</strong>'
            . $agentLine,
            ['مشابه این رو نشون بده', 'ارزان‌ترین ملک‌ها', 'با انسان صحبت کنم'],
            cards: $this->cards([$property]),
            links: [$this->link('مشاهده ملک', route('properties.show', $property))],
            filters: $filters,
            extra: ['booking' => [
                'id' => $inquiry->id,
                'code' => 'A-' . $inquiry->id,
                'property_id' => $property->id,
                'title' => $property->title,
                'name' => $booking['name'],
                'visit_date' => $booking['visit_date'],
                'visit_time' => $booking['visit_time'],
                'when' => $when,
            ]],
        );
    }

    private function parseName(string $message): ?string
    {
        $name = trim(preg_replace('/^(?:اسمم|نامم|من)\s+/u', '', trim($message)) ?? $message);
        $name = trim(preg_replace('/\s+(?:هستم|است|هست)$/u', '', $name) ?? $name);
        $name = trim(preg_replace('/^[\s،,؛;:.]+|[\s،,؛;:.]+$/u', '', $name) ?? $name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100
            || $this->parsePhone($name) !== null
            || preg_match('/^\d+$/u', self::normalize($name))) {
            return null;
        }

        return $name;
    }

    /** Iranian mobile from free text (Persian digits / +98 accepted). */
    private function parsePhone(string $message): ?string
    {
        $digits = strtr($message, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        if (! preg_match('/(?:\+98|0098|98|0)?(9\d{9})/', preg_replace('/[\s\-()]/', '', $digits) ?? '', $m)) {
            return null;
        }
        $phone = '0' . $m[1];

        return preg_match('/^09\d{9}$/', $phone) ? $phone : null;
    }

    /** Visit day within the next 7 days, from «فردا»/weekday/Jalali label. */
    private function parseVisitDate(): ?string
    {
        $text = $this->text;
        $offset = null;
        if (str_contains($text, 'پس فردا') || str_contains($text, 'پسفردا')) {
            $offset = 2;
        } elseif (str_contains($text, 'فردا')) {
            $offset = 1;
        } elseif (str_contains($text, 'امروز')) {
            $offset = 0;
        } elseif (preg_match('/(\d{4})-(\d{2})-(\d{2})/', $text, $m)) {
            $date = $m[1] . '-' . $m[2] . '-' . $m[3];
            $diff = now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($date)->startOfDay(), false);

            return $diff >= 0 && $diff <= 6 ? $date : null;
        } else {
            $months = ['فروردین' => 1, 'اردیبهشت' => 2, 'خرداد' => 3, 'تیر' => 4,
                'مرداد' => 5, 'شهریور' => 6, 'مهر' => 7, 'آبان' => 8, 'آذر' => 9,
                'دی' => 10, 'بهمن' => 11, 'اسفند' => 12];
            if (preg_match('/(\d{1,2})\s+(' . implode('|', array_keys($months)) . ')/u', $text, $m)) {
                foreach (range(0, 6) as $candidate) {
                    [, $jm, $jd] = Fa::jalali(now()->addDays($candidate));
                    if ($jd === (int) $m[1] && $jm === $months[$m[2]]) {
                        $offset = $candidate;
                        break;
                    }
                }
            }
            if ($offset === null) {
                $weekdays = ['یکشنبه' => 0, 'دوشنبه' => 1, 'سه شنبه' => 2, 'چهارشنبه' => 3,
                    'پنجشنبه' => 4, 'جمعه' => 5, 'شنبه' => 6];
                foreach ($weekdays as $name => $weekday) {
                    if (str_contains($text, $name)) {
                        foreach (range(0, 6) as $candidate) {
                            if ((int) now()->addDays($candidate)->format('w') === $weekday) {
                                $offset = $candidate;
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        return $offset === null ? null : now()->addDays($offset)->toDateString();
    }

    /** Visit time slot from «۱۰ تا ۱۲» / «ساعت ۱۶» / «عصر» / «شب». */
    private function parseVisitTime(): ?string
    {
        if (preg_match('/(\d{1,2})\s*تا\s*(\d{1,2})/u', $this->text, $m)) {
            $slot = $m[1] . '-' . $m[2];
            if (array_key_exists($slot, Inquiry::VISIT_TIMES)) {
                return $slot;
            }
        }
        if (preg_match('/ساعت\s*(\d{1,2})/u', $this->text, $m)) {
            $hour = (int) $m[1];
            foreach (array_keys(Inquiry::VISIT_TIMES) as $slot) {
                [$from, $to] = array_map('intval', explode('-', $slot));
                if ($hour >= $from && $hour < $to) {
                    return $slot;
                }
            }
        }

        return match (true) {
            $this->has('صبح') => '10-12',
            $this->has('ظهر') => '12-14',
            $this->has('عصر') => '16-18',
            $this->has('شب') => '18-20',
            default => null,
        };
    }

    /* ================================================================
       Side-by-side comparison of two properties in chat
       ================================================================ */

    /** All ordinal references in the message, in order. */
    private function ordinalIndexes(): array
    {
        $map = ['اولی' => 0, 'اولین' => 0, 'یکمی' => 0, 'دومی' => 1, 'دومین' => 1,
            'سومی' => 2, 'سومین' => 2, 'آخری' => -1, 'اخری' => -1];
        $indexes = [];
        foreach ($this->tokens as $token) {
            if (isset($map[$token])) {
                $indexes[] = $map[$token];
            }
        }

        return $indexes;
    }

    private function isCompareTrigger(): bool
    {
        if ($this->has('چطور', 'چگونه', 'کار می کنه', 'به مقایسه اضافه')) {
            return false;
        }
        if ($this->has('مقایسه کن', 'مقایسه شون', 'این دوتا', 'دوتا رو مقایسه', 'دو تا رو مقایسه')) {
            return true;
        }

        return $this->has('مقایسه') && count(array_unique($this->ordinalIndexes())) >= 2;
    }

    private function compareReply(array $previous, array $filters): array
    {
        $lastIds = $previous['last_ids'] ?? [];
        $ordinals = array_values(array_unique($this->ordinalIndexes()));
        $ids = [];
        foreach (array_slice($ordinals, 0, 2) as $ordinal) {
            $index = $ordinal === -1 ? count($lastIds) - 1 : $ordinal;
            if (isset($lastIds[$index])) {
                $ids[] = $lastIds[$index];
            }
        }
        if (count($ids) < 2) {
            $ids = array_slice($lastIds, 0, 2);
        }
        $properties = collect($ids)
            ->map(fn ($id) => Property::active()->with('agent')->find($id))
            ->filter()->values();

        if ($properties->count() < 2) {
            $this->intent = 'clarify';

            return $this->respond(
                'برای مقایسه، اول باید چند ملک نشانتان بدهم. بگویید دنبال چه ملکی هستید؛ بعد می‌توانید بگویید «اولی و دومی رو مقایسه کن».',
                ['آپارتمان سه‌خواب در ولیعصر', 'املاک منتخب رو نشون بده'],
                filters: $filters,
                extra: ['clarify' => true],
            );
        }

        $this->intent = 'compare';
        [$a, $b] = [$properties[0], $properties[1]];
        $features = fn (Property $property) => collect(self::FEATURE_LABELS)
            ->filter(fn ($label, $key) => $property->{$key})->values()->implode('، ') ?: '—';
        $price = fn (Property $property) => $property->transaction === 'sale'
            ? $property->price : $property->mortgage;

        $rows = [
            ['label' => 'قیمت', 'values' => [$a->priceLabel(), $b->priceLabel()],
                'best' => $price($a) === $price($b) ? null : ($price($a) < $price($b) ? 0 : 1)],
            ['label' => 'قیمت هر متر',
                'values' => [
                    $a->pricePerMeter() ? Fa::moneyShort($a->pricePerMeter()) : '—',
                    $b->pricePerMeter() ? Fa::moneyShort($b->pricePerMeter()) : '—',
                ],
                'best' => ! $a->pricePerMeter() || ! $b->pricePerMeter()
                    || $a->pricePerMeter() === $b->pricePerMeter()
                    ? null : ($a->pricePerMeter() < $b->pricePerMeter() ? 0 : 1)],
            ['label' => 'متراژ', 'values' => [Fa::number($a->area) . ' متر', Fa::number($b->area) . ' متر'],
                'best' => $a->area === $b->area ? null : ($a->area > $b->area ? 0 : 1)],
            ['label' => 'خواب', 'values' => [Fa::digits($a->rooms), Fa::digits($b->rooms)],
                'best' => $a->rooms === $b->rooms ? null : ($a->rooms > $b->rooms ? 0 : 1)],
            ['label' => 'محله', 'values' => [$a->city . '، ' . $a->neighborhood, $b->city . '، ' . $b->neighborhood], 'best' => null],
            ['label' => 'نوع', 'values' => [$a->typeLabel(), $b->typeLabel()], 'best' => null],
            ['label' => 'طبقه', 'values' => [$a->floor ? Fa::digits($a->floor) : '—', $b->floor ? Fa::digits($b->floor) : '—'], 'best' => null],
            ['label' => 'سال ساخت', 'values' => [$a->year_built ? Fa::digits($a->year_built) : '—', $b->year_built ? Fa::digits($b->year_built) : '—'],
                'best' => ! $a->year_built || ! $b->year_built || $a->year_built === $b->year_built
                    ? null : ($a->year_built > $b->year_built ? 0 : 1)],
            ['label' => 'امکانات', 'values' => [$features($a), $features($b)], 'best' => null],
        ];

        $wins = [0, 0];
        foreach ($rows as $row) {
            if ($row['best'] !== null) {
                $wins[$row['best']]++;
            }
        }
        $verdict = $wins[0] === $wins[1]
            ? 'در مجموع خیلی نزدیک‌اند؛ انتخاب به سلیقه و محله بستگی دارد.'
            : 'در مجموع «' . e($properties[$wins[0] > $wins[1] ? 0 : 1]->title)
                . '» در ردیف‌های بیشتری برتری دارد (قیمت، قیمت هر متر، متراژ، خواب و سال ساخت).';
        $filters['last_ids'] = $properties->pluck('id')->all();

        return $this->respond(
            'مقایسه «' . e($a->title) . '» و «' . e($b->title) . '» کنار هم:'
            . '<br>' . $verdict,
            ['اولی رو برای بازدید رزرو کن', 'دومی رو برای بازدید رزرو کن',
                'مشابه این‌ها رو نشون بده', 'با انسان صحبت کنم'],
            cards: $this->cards($properties),
            links: [$this->link('جدول مقایسه کامل', route('compare.index'))],
            filters: $filters,
            extra: ['compare' => [
                'properties' => $properties->map(fn (Property $property) => [
                    'id' => $property->id,
                    'title' => $property->title,
                    'url' => route('properties.show', $property),
                    'image' => $property->image,
                ])->all(),
                'rows' => $rows,
            ]],
        );
    }

    private function cards($properties): array
    {
        return collect($properties)->map(function (Property $property) {
            $actions = [[
                'label' => 'مشاهده ملک',
                'url' => route('properties.show', $property),
                'method' => 'GET',
                'kind' => 'view',
            ]];
            if ($property->agent?->phone) {
                $actions[] = [
                    'label' => 'تماس با مشاور',
                    'url' => 'tel:' . $property->agent->phone,
                    'method' => 'GET',
                    'kind' => 'call',
                ];
            }
            $actions[] = [
                'label' => 'علاقه‌مندی',
                'url' => route('favorites.toggle', $property),
                'method' => 'POST',
                'kind' => 'favorite',
            ];
            $actions[] = [
                'label' => 'مقایسه',
                'url' => route('compare.toggle', $property),
                'method' => 'POST',
                'kind' => 'compare',
            ];
            $actions[] = [
                'label' => 'رزرو بازدید در چت',
                'url' => '',
                'method' => 'CHAT',
                'kind' => 'book',
                'message' => 'بازدید «' . $property->title . '» رو رزرو کن',
            ];

            return [
                'id' => $property->id,
                'title' => $property->title,
                'subtitle' => $property->city . '، ' . $property->neighborhood . ' · '
                    . $property->typeLabel() . ' · ' . Fa::digits($property->rooms) . ' خواب · '
                    . Fa::number($property->area) . ' متر',
                'price' => $property->priceLabel()
                    . ($property->rentLabel() ? ' · ' . $property->rentLabel() : ''),
                'image' => $property->image,
                'url' => route('properties.show', $property),
                'actions' => $actions,
            ];
        })->values()->all();
    }

    private function link(string $label, string $url): array
    {
        return ['label' => $label, 'url' => $url];
    }

    private function respond(
        string $reply,
        array $suggestions = [],
        array $cards = [],
        array $links = [],
        array $filters = [],
        array $extra = [],
    ): array {
        if ($this->truncated) {
            $this->truncated = false;
            $reply .= '<br><small>پیامتان طولانی بود؛ بخش اولش (تا ۱۰۰۰ نویسه) را خواندم.</small>';
        }

        return array_merge([
            'reply' => $reply,
            'suggestions' => array_values(array_slice($suggestions, 0, 4)),
            'cards' => $cards,
            'links' => $links,
            'filters' => $filters,
            'prefs' => $this->prefs,
            'state' => $this->state,
            'stage' => $this->stage(),
            'intent' => $this->intent,
            'ask_rating' => $this->askRating,
        ], $extra);
    }
}
