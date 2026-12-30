<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Rule-based Persian support assistant ("brain") for Nova Shop.
 *
 * It normalises Persian/Arabic text, parses the shopper's intent (product
 * search with keyword / category / budget, deals, best sellers, coupons,
 * shipping, returns, warranty, payment, order tracking, cart help, compare
 * & wishlist help, the fortune wheel, contact info, …) and answers with a
 * reply, quick-reply suggestions, up to three real product cards and the
 * parsed search filters. The client echoes those filters back on the next
 * message, so follow-ups like «ارزان‌ترش» or «فقط تخفیف‌دار» refine the
 * previous search instead of starting over.
 *
 * Rule-based (no generative AI): typo-tolerant Persian/English keyword
 * matching, colloquial Tehrani/Tabrizi slang, synonyms, long
 * multi-question messages answered part by part, remembered shopper
 * preferences (budget / category / deals), clarification questions and
 * real in-chat actions: add to cart by name, ordinal or quantity,
 * apply a real discount coupon, and look up the latest order by mobile
 * number. Human handoff carries a conversation summary (preferences and
 * cart included) and every question is logged server-side with an
 * answered/unanswered flag for the team (BotAnalytics).
 *
 * @phpstan-type Filters array{q:?string,category:?string,max_price:?int,min_price:?int,only_discount:bool,featured:bool,in_stock:bool,sort:?string}
 */
class SupportBot
{
    public const FREE_SHIPPING_THRESHOLD = 500_000;

    public const SHIPPING_FEE = 49_000;

    private const MAX_CARDS = 3;

    /** Category slug => words that point at that category. */
    private const CATEGORY_ALIASES = [
        'digital' => ['کالای دیجیتال', 'دیجیتال', 'گجت'],
        'audio' => ['صوتی و تصویری', 'صوتی', 'تصویری'],
        'fashion' => ['مد و پوشاک', 'پوشاک', 'مد'],
        'beauty' => ['زیبایی و سلامت', 'زیبایی', 'سلامت', 'آرایشی', 'بهداشتی'],
        'home' => ['خانه و سبک زندگی', 'سبک زندگی', 'دکوراسیون', 'دکور', 'لوازم خانه'],
    ];

    /** Words that never carry product-search meaning. */
    private const STOPWORDS = [
        'میخوام', 'می خواهم', 'می خوام', 'خواهم', 'لطفا', 'لطفاً', 'یه', 'یک', 'يک',
        'رو', 'را', 'به', 'از', 'با', 'برای', 'و', 'یا', 'که', 'چی', 'چه', 'چیه',
        'داری', 'دارید', 'دارین', 'هست', 'هستش', 'موجوده', 'موجود', 'نشون', 'نشان',
        'بده', 'بدین', 'ببینم', 'میخوای', 'پیشنهاد', 'میدی', 'می دی', 'بدی', 'کن',
        'کنید', 'بکن', 'میکنم', 'خرید', 'بخرم', 'میخرم', 'قیمت', 'قیمتش', 'چنده',
        'چند', 'چقدر', 'چطور', 'چگونه', 'زیر', 'تا', 'حداکثر', 'حداقل', 'کمتر',
        'بیشتر', 'بالای', 'پایین', 'بودجه', 'تومان', 'تومن', 'هزار', 'میلیون',
        'میلیارد', 'ارزان', 'ارزون', 'گران', 'گرون', 'تخفیف', 'تخفیف دار',
        'تخفیفدار', 'حراج', 'پرفروش', 'پرفروشترین', 'پرفروش ترین', 'محبوب',
        'ویژه', 'منتخب', 'جدید', 'جدیدترین', 'بهترین', 'خوب', 'عالی', 'مناسب',
        'کالا', 'کالاهای', 'محصول', 'محصولات', 'دسته', 'دسته بندی', 'همه',
        'فقط', 'هم', 'دیگه', 'دیگر', 'این', 'اون', 'آن', 'همین', 'لطف', 'ممنون',
        'سلام', 'درود', 'فروشگاه', 'نوا', 'شاپ', 'انبار', 'موجودی', 'داریم',
        'می شود', 'میشه', 'می شه', 'باشد', 'باشه', 'اگه', 'اگر', 'میخواهم',
        'دنبال', 'میگردم', 'می گردم', 'لازم', 'نیاز', 'میخواستم', 'خواستم',
        'بین', 'چیز', 'چیزی', 'مورد', 'گزینه', 'گزینه ها',
        'کد', 'کوپن', 'هزینه', 'پیگیری', 'سفارش', 'بازگشت', 'مرجوع', 'تعویض',
        'گارانتی', 'ضمانت', 'اصالت', 'پرداخت', 'قسطی', 'قسط', 'گردونه', 'شانس',
        'تلفن', 'تماس', 'پشتیبانی', 'انسان', 'اپراتور', 'درگاه', 'تسویه', 'ثبت',
        'شرایط', 'زمان', 'ساعت', 'کاری', 'آدرس', 'نشانی', 'ایمیل', 'شماره',
        'خیلی', 'واقعا', 'اصلا', 'کلا', 'یکم', 'کمی', 'بگو', 'بگین', 'بیار',
        'بیارین', 'پیدا', 'کنی', 'کدوم', 'کدوما', 'هرچی', 'دونه', 'عدد',
        'تعداد', 'ازش', 'سبد', 'اضافه', 'بنداز', 'بذار', 'بزار', 'اعمال',
        'حذف', 'توانم', 'می توانم', 'نشونم', 'بدینش', 'ترجیح', 'یادته',
        'خرج', 'سقف', 'حداکثرش', 'موبایل', 'موبایلم', 'تلفنم', 'همینو',
    ];

    /** Persian number words used in budgets («پانصد هزار», «دو میلیون»). */
    private const NUMBER_WORDS = [
        'نیم' => 0.5, 'یک' => 1, 'یه' => 1, 'دو' => 2, 'سه' => 3, 'چهار' => 4,
        'پنج' => 5, 'شش' => 6, 'هفت' => 7, 'هشت' => 8, 'نه' => 9, 'ده' => 10,
        'یازده' => 11, 'دوازده' => 12, 'سیزده' => 13, 'چهارده' => 14,
        'پانزده' => 15, 'شانزده' => 16, 'هفده' => 17, 'هجده' => 18,
        'نوزده' => 19, 'بیست' => 20, 'سی' => 30, 'چهل' => 40, 'پنجاه' => 50,
        'شصت' => 60, 'هفتاد' => 70, 'هشتاد' => 80, 'نود' => 90, 'صد' => 100,
        'یکصد' => 100, 'دویست' => 200, 'سیصد' => 300, 'چهارصد' => 400,
        'پانصد' => 500, 'ششصد' => 600, 'هفتصد' => 700, 'هشتصد' => 800,
        'نهصد' => 900,
    ];

    /** Everyday synonyms canonicalised before parsing. */
    private const SYNONYMS = [
        'هندزفری' => 'ایربادز', 'موبایل' => 'گوشی', 'کتانی' => 'کفش',
        'پرفیوم' => 'عطر', 'تومن' => 'تومان', 'ارزون' => 'ارزان', 'گرون' => 'گران',
        'ارزونتر' => 'ارزان تر', 'ارزانتر' => 'ارزان تر', 'گرونتر' => 'گران تر',
        'گرانتر' => 'گران تر', 'پرفروشترین' => 'پرفروش ترین',
        'ارزانترین' => 'ارزان ترین', 'گرانترین' => 'گران ترین',
        'تخفیفدار' => 'تخفیف دار', 'تخفیفدارها' => 'تخفیف دارها',
        'علاقهمندی' => 'علاقه مندی', 'دوتا' => 'دو',
    ];

    /**
     * Colloquial Persian phrases (Tehrani street talk + Tabrizi/Azeri
     * loanwords) canonicalised before parsing. Keys are in normalised
     * form (آ→ا, ZWNJ→space), matching normalize() output.
     */
    private const COLLOQUIAL_PHRASES = [
        'دمت گرم' => 'ممنون', 'دستت طلا' => 'ممنون', 'قربونت برم' => 'ممنون',
        'قربونت' => 'ممنون', 'فدات شم' => 'ممنون', 'ساغ اول' => 'ممنون',
        'ساغول' => 'ممنون', 'سلام علیکم' => 'سلام', 'سلام چطوری' => 'سلام',
        'چه خبر' => 'سلام',
        'بندازش تو سبد' => 'به سبد اضافه کن', 'بنداز تو سبد' => 'به سبد اضافه کن',
        'بذارش تو سبد' => 'به سبد اضافه کن', 'بذار تو سبد' => 'به سبد اضافه کن',
        'بزارش تو سبد' => 'به سبد اضافه کن', 'بزار تو سبد' => 'به سبد اضافه کن',
        'اضافه ش کن' => 'اضافه کن', 'اضافه اش کن' => 'اضافه کن',
        'همینو می خوام' => 'همین رو می خوام', 'همینو میخوام' => 'همین رو می خوام',
        'اینو می خوام' => 'این رو می خوام', 'اینو میخوام' => 'این رو می خوام',
        'اونو می خوام' => 'آن رو می خوام', 'اونو میخوام' => 'آن رو می خوام',
        'می خوامش' => 'می خوام', 'میخوامش' => 'می خوام',
        'می خرمش' => 'می خرم', 'میخرمش' => 'می خرم', 'بخرمش' => 'بخرم',
        'سفارشم کو' => 'پیگیری سفارش', 'سفارشم کجاست' => 'پیگیری سفارش',
        'کی می رسه دستم' => 'کی می رسه', 'کی میرسه دستم' => 'کی می رسه',
        'ارسالش چطوریه' => 'ارسال', 'ارسالش چجوریه' => 'ارسال',
        'پولمو پس' => 'بازگشت', 'پس می دید' => 'بازگشت', 'پس میدین' => 'بازگشت',
        'تموم شده' => 'تمام شده', 'تمومشده' => 'تمام شده',
        'چنده این' => 'قیمت چنده', 'این چنده' => 'قیمت چنده',
        'موجوده یا نه' => 'موجود', 'داریش' => 'داری', 'دارینش' => 'دارین',
        'یه لحظه' => '', 'عزیز دل' => '', 'می شه بگی' => '', 'میشه بگی' => '',
    ];

    /** Colloquial single words (normalised form) mapped before parsing. */
    private const COLLOQUIAL_WORDS = [
        'چجوری' => 'چطور', 'چجوریه' => 'چطوره', 'چطوریه' => 'چطوره',
        'واسه' => 'برای', 'برا' => 'برای', 'نمیخوام' => 'نمی خوام',
        'نمیتونم' => 'نمی توانم', 'میتونم' => 'می توانم',
        'میشه' => 'می شود', 'نمیشه' => 'نمی شود', 'اوکی' => 'باشه',
        'حله' => 'باشه', 'گرونه' => 'گران', 'ارزونه' => 'ارزان',
        'خوبه' => 'خوب', 'چوخ' => 'خیلی', 'یاخچی' => 'خوب',
        'یوخ' => 'نه', 'قارداش' => '', 'داداش' => '', 'ابجی' => '',
        'رفیق' => '', 'اخی' => '', 'هله' => '', 'راستی' => '',
        'ببین' => '', 'اقا' => '', 'خانم' => '',
    ];

    /** Mixed-English words understood in Persian messages. */
    private const ENGLISH_WORDS = [
        'headphone' => 'هدفون', 'headphones' => 'هدفون', 'earbuds' => 'ایربادز',
        'airpods' => 'ایربادز', 'shoes' => 'کفش', 'perfume' => 'عطر',
        'watch' => 'ساعت', 'phone' => 'گوشی', 'mobile' => 'گوشی',
        'laptop' => 'لپ تاپ', 'keyboard' => 'کیبورد', 'mouse' => 'ماوس',
        'camera' => 'دوربین', 'speaker' => 'اسپیکر', 'sunglasses' => 'عینک',
        'backpack' => 'کوله پشتی', 'discount' => 'تخفیف', 'shipping' => 'ارسال',
        'coupon' => 'کد تخفیف', 'cart' => 'سبد خرید', 'price' => 'قیمت',
        'cheap' => 'ارزان', 'order' => 'سفارش', 'return' => 'بازگشت',
        'warranty' => 'گارانتی', 'compare' => 'مقایسه', 'wishlist' => 'علاقه مندی',
        'hello' => 'سلام', 'hi' => 'سلام', 'thanks' => 'ممنون', 'please' => 'لطفا',
        'under' => 'زیر', 'below' => 'زیر', 'above' => 'بالای', 'with' => 'با',
        'and' => 'و', 'show' => 'نشون بده', 'want' => 'می خوام',
        'looking' => 'دنبال', 'in' => 'در', 'at' => 'در', 'for' => 'برای',
        'the' => '', 'a' => '', 'an' => '', 'i' => '', 'me' => '',
        'ok' => 'باشه', 'yes' => 'بله', 'no' => 'نه', 'human' => 'انسان',
        'operator' => 'اپراتور', 'million' => 'میلیون', 'thousand' => 'هزار',
    ];

    /** Dictionary for typo correction (edit distance 1, or 2 when long). */
    private const TYPO_DICTIONARY = [
        'هدفون', 'ایربادز', 'کفش', 'عطر', 'ساعت', 'گوشی', 'کیبورد', 'ماوس',
        'دوربین', 'اسپیکر', 'عینک', 'کوله', 'پشتی', 'تخفیف', 'ارسال', 'سفارش',
        'پیگیری', 'بازگشت', 'مرجوع', 'گارانتی', 'ضمانت', 'پرداخت', 'اقساط',
        'سبد', 'خرید', 'مقایسه', 'علاقه', 'موجود', 'قیمت', 'ارزان', 'گران',
        'پرفروش', 'منتخب', 'ویژه', 'جدید', 'گردونه', 'شانس', 'کوپن', 'تلفن',
        'تماس', 'پشتیبانی', 'انسان', 'اپراتور', 'میلیون', 'هزار', 'تومان',
        'زیر', 'بودجه', 'سلام', 'ممنون', 'خداحافظ', 'مشابه', 'اولی', 'دومی',
        'سومی', 'همین', 'بدون', 'فقط', 'زیبایی', 'سلامت', 'پوشاک', 'دیجیتال',
        'صوتی', 'تصویری', 'دکوراسیون', 'سرم', 'چراغ', 'صندلی', 'کالا',
        'اضافه', 'حذف', 'اعمال', 'موبایل', 'شماره', 'ترجیح', 'پیشنهاد',
        'سفارشم', 'قیمتش', 'موجوده', 'برگردون', 'چطوری', 'ترجیحاتم',
        'بودجه', 'خریدم', 'ارسالش', 'علاقه', 'مقایسه', 'پیگیری',
    ];

    /** Real words that must never be "corrected" into a dictionary word. */
    private const PROTECTED_WORDS = [
        'چنده', 'چقدر', 'چطور', 'چگونه', 'چیه', 'چیا', 'هستن', 'دارید', 'دارین',
        'داری', 'داریم', 'هست', 'هستش', 'میخوام', 'می', 'خوام', 'خواهم', 'لطفا',
        'برای', 'این', 'اون', 'آن', 'رو', 'را', 'به', 'از', 'با', 'در', 'که',
        'یه', 'یک', 'دو', 'سه', 'باشه', 'باشد', 'اگر', 'اگه', 'دیگه', 'دیگر',
        'بیشتر', 'کمتر', 'بهترین', 'خوب', 'عالی', 'مناسب', 'همه', 'دسته',
        'بندی', 'محصول', 'محصولات', 'کالاها', 'کالاهای', 'گزینه', 'مورد',
        'شرایط', 'زمان', 'هزینه', 'کاری', 'نشانی', 'ایمیل', 'شماره', 'ثبت',
        'تسویه', 'درگاه', 'اصالت', 'اورجینال', 'تقلبی', 'تعویض', 'جایزه',
        'مندی', 'اضافه', 'حذف', 'توضیح', 'جزئیات', 'خانه', 'زندگی', 'سبک',
        'دکور', 'لوازم', 'آرایشی', 'بهداشتی', 'مد', 'گجت', 'انبار', 'موجودی',
        'تمام', 'تموم', 'شده', 'فعلا', 'خسته', 'نباشی', 'دستت', 'درد', 'نکنه',
        'حراج', 'پیشنهاد', 'شگفت', 'محبوب', 'جدیدترین', 'تازه', 'ترین',
        'اقتصادی', 'حرفه', 'لوکس', 'ماهی', 'ماهانه', 'نقدی', 'محل', 'کارت',
        'بی', 'سیم', 'هوشمند', 'نوا', 'پرو', 'واچ', 'سری', 'رانینگ',
        'ایرفلکس', 'آفتابی', 'پولاریزه', 'رترو', 'شهری', 'ضدآب', 'مکانیکال',
        'گیمینگ', 'ارگونومیک', 'اولترابوک', 'ایر', 'فون', 'بدون', 'آینه',
        'سفر', 'ادکلن', 'چوب', 'عنبر', 'ویتامین', 'روشن', 'کننده', 'راحتی',
        'مدرن', 'مخمل', 'رومیزی', 'مینیمال', 'بادز', 'بلوتوثی', 'قابل', 'حمل',
        'لپ', 'تاپ',
    ];

    private string $intent = 'fallback';

    private bool $askRating = false;

    private bool $truncated = false;

    /** @var string[] recent user messages, for the handoff summary */
    private array $history = [];

    /** True while answering one segment of a multi-question message. */
    private bool $inSegment = false;

    /**
     * Answer one shopper message.
     *
     * @param  array<string,mixed>  $previousFilters  filters echoed back by the client
     * @param  string[]  $history  recent user messages (for the handoff summary)
     * @return array{reply:string,suggestions:array<int,string>,cards:array<int,array<string,mixed>>,filters:array<string,mixed>,intent:string,ask_rating:bool}
     */
    public function answer(string $message, array $previousFilters = [], array $history = []): array
    {
        $this->inSegment = false;
        $result = $this->answerInternal($message, $previousFilters, $history);
        // Server-side question log (mobile numbers redacted) with an
        // answered/unanswered flag so the team can improve the bot.
        BotAnalytics::logQuestion($result['intent'] ?? 'fallback', $message);

        return $result;
    }

    private function answerInternal(string $message, array $previousFilters, array $history): array
    {
        $this->intent = 'fallback';
        $this->askRating = false;
        $this->history = array_slice(array_values(array_filter(array_map(
            fn ($line) => is_string($line) ? mb_substr(trim($line), 0, 200) : '',
            $history,
        ))), -10);

        // --- edge cases: empty / very long ------------------------------
        $this->truncated = mb_strlen($message) > 500;
        if ($this->truncated) {
            $message = mb_substr($message, 0, 500);
        }
        if (trim($message) === '') {
            $this->intent = 'clarify';

            return $this->reply(
                'پیامت خالی بود. بگو دنبال چی می‌گردی؛ مثلاً «یه هدفون زیر ۵ میلیون می‌خوام» یا یکی از پیشنهادهای زیر رو انتخاب کن.',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'کد تخفیف دارید؟'],
                filters: $this->sanitizeFilters($previousFilters),
                extra: ['clarify' => true],
            );
        }

        // --- edge case: emoji-only ---------------------------------------
        $emojiReply = $this->emojiOnlyReply($message, $previousFilters);
        if ($emojiReply !== null) {
            return $emojiReply;
        }

        // --- long multi-question messages: answer part by part ----------
        if (! $this->inSegment) {
            $segments = $this->splitSegments($message);
            if (count($segments) >= 2) {
                return $this->answerSegments($segments, $previousFilters, $history);
            }
        }

        $previous = $this->sanitizeFilters($previousFilters);
        $text = $this->canonicalize($this->normalize($message));

        // --- edge case: gibberish -----------------------------------------
        if ($this->isGibberish($text)) {
            $this->intent = 'gibberish';

            return $this->reply(
                'راستش این پیام رو متوجه نشدم. 🤔 می‌تونم برات کالا پیدا کنم — مثلاً بگو «یه عطر زیر ۳ میلیون می‌خوام» یا «تخفیف‌دارها رو نشون بده» — یا درباره‌ی ارسال، بازگشت، کد تخفیف و پیگیری سفارش راهنماییت کنم. اگه کارت با این‌ها راه نیفتاد، پشتیبانی انسانی هر روز ۹ صبح تا ۹ شب با شماره‌ی ۰۲۱-۹۱۰۰۲۰۲۰ پاسخگوئه.',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'هزینه‌ی ارسال چقدره؟', 'با انسان صحبت کنم'],
                filters: $previous,
            );
        }

        // ---- real in-chat actions ------------------------------------------
        // Order tracking by mobile number («سفارشم کجاست؟ ۰۹۱۲…»).
        $tracking = $this->trackingByMobileReply($message, $previous);
        if ($tracking !== null) {
            return $tracking;
        }

        // Apply / remove a real discount coupon in chat.
        $couponAction = $this->couponActionReply($text, $message, $previous);
        if ($couponAction !== null) {
            return $couponAction;
        }

        // Add to cart by name / ordinal / quantity.
        $cartAction = $this->cartActionReply($text, $previous);
        if ($cartAction !== null) {
            return $cartAction;
        }

        // «سبد خریدم چیه؟» — show the real cart in chat.
        $cartView = $this->cartViewReply($text, $previous);
        if ($cartView !== null) {
            return $cartView;
        }

        // Remembered preferences: state / recall / clear.
        $preference = $this->preferenceReply($text, $previous);
        if ($preference !== null) {
            return $preference;
        }

        // ---- follow-ups about the cards already shown ----------------------
        $cardFollowUp = $this->cardFollowUpReply($text, $previous);
        if ($cardFollowUp !== null) {
            return $cardFollowUp;
        }

        // ---- follow-up refinements of the previous search -----------------
        $refinement = $this->refinement($text, $previous);
        if ($refinement !== null) {
            $this->intent = 'search';

            return $this->searchReply($refinement, 'حتماً! نتیجه‌ها رو با خواسته‌ی جدیدت به‌روز کردم:');
        }

        // ---- small talk ----------------------------------------------------
        if ($this->isGreeting($text)) {
            $this->intent = 'greeting';

            return $this->reply(
                'سلام! 👋 خوش اومدی به نوا شاپ. من دستیار قانون‌محور پشتیبانی‌ام (هوش مصنوعی مولد نیستم)؛ می‌تونم برات کالا پیدا کنم (مثلاً «یه هدفون زیر ۵ میلیون می‌خوام») یا درباره‌ی ارسال، کد تخفیف، بازگشت کالا و پیگیری سفارش راهنماییت کنم. چی لازم داری؟',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'کد تخفیف دارید؟', 'هزینه‌ی ارسال چقدره؟'],
                filters: $previous,
            );
        }

        if ($this->contains($text, ['ممنون', 'مرسی', 'تشکر', 'دستت درد نکنه', 'خسته نباشی'])) {
            $this->intent = 'thanks';
            $this->askRating = true;

            return $this->reply(
                'خواهش می‌کنم! 🌟 اگه باز هم سؤالی داشتی یا دنبال کالای خاصی بودی، من اینجام. خرید خوبی داشته باشی! اگه دوست داشتی، با دکمه‌های زیر کیفیت پاسخ‌گویی‌ام رو هم ارزیابی کن.',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟'],
                filters: $previous,
            );
        }

        if ($this->contains($text, ['خداحافظ', 'خدانگهدار', 'فعلا', 'فعلاً'])) {
            $this->intent = 'goodbye';
            $this->askRating = true;

            return $this->reply('خداحافظ! امیدوارم زود برگردی. 👋', ['سلام'], filters: $previous);
        }

        // ---- human handoff --------------------------------------------------
        if ($this->contains($text, ['با انسان', 'انسان صحبت', 'اپراتور', 'پشتیبانی انسانی', 'وصل کن', 'وصل کنید', 'آدم واقعی'])) {
            return $this->handoffReply($previous, $message);
        }

        // ---- shop-policy intents (possibly several at once) ----------------
        $intents = $this->infoIntents($text);
        $filters = $this->parseSearch($text, $previous);
        $strongSearch = $filters !== null && $this->isStrongSearch($filters);

        // Price / availability of a named product, alone or combined.
        $named = $this->namedProduct($text);
        $asksPrice = $this->contains($text, ['قیمت', 'چنده', 'چند تومان', 'چقدره']);
        $asksStock = $this->contains($text, ['موجود', 'انبار', 'تموم شده', 'تمام شده', 'دارید', 'دارین']);

        if ($named !== null && ($asksPrice || $asksStock)) {
            $namedReply = $this->namedProductReply($named, $asksPrice, $previous);
            if ($intents !== []) {
                $this->intent = 'multi';
                $info = $this->dispatchInfo($intents[0], $previous);
                $namedReply['reply'] .= "\n\n" . $info['reply'];
                $namedReply['intent'] = 'multi';

                return $namedReply;
            }
            $this->intent = 'named_product';

            return $namedReply;
        }

        if (count($intents) >= 2 && ! $strongSearch) {
            $this->intent = 'multi';

            return $this->mergeReplies(
                array_map(fn ($intent) => $this->dispatchInfo($intent, $previous), $intents),
                $previous,
            );
        }

        if (count($intents) === 1) {
            if ($strongSearch) {
                // «هدفون زیر ۵ میلیون و کد تخفیف دارید؟» — search + answer.
                $this->intent = 'multi';
                $search = $this->searchReply($filters);
                $info = $this->dispatchInfo($intents[0], $previous);
                $search['reply'] .= "\n\n" . $info['reply'];
                $search['intent'] = 'multi';

                return $search;
            }
            $this->intent = $intents[0];

            return $this->dispatchInfo($intents[0], $previous);
        }

        // ---- product search intents -----------------------------------------
        if ($filters !== null) {
            // Keywords that match nothing in the catalogue and carry no other
            // search signal are treated as an unknown question, not a search.
            $onlyKeywords = $filters['q'] !== null
                && $filters['category'] === null && $filters['max_price'] === null
                && $filters['min_price'] === null && ! $filters['only_discount']
                && ! $filters['featured'] && $filters['sort'] === null;
            if (! $onlyKeywords || $this->keywordsMatchAny($filters['q'])) {
                $this->intent = 'search';

                return $this->searchReply($filters);
            }
        }

        if ($named !== null) {
            $this->intent = 'named_product';

            return $this->namedProductReply($named, true, $previous);
        }

        // ---- clarification for ambiguous requests ---------------------------
        $clarify = $this->clarificationReply($text, $previous);
        if ($clarify !== null) {
            return $clarify;
        }

        // ---- fallback ---------------------------------------------------------
        $echo = mb_strlen(trim($message)) > 0 ? ' درباره‌ی «' . e(mb_substr(trim($message), 0, 80)) . '»' : '';

        return $this->reply(
            'راستش' . $echo . ' جواب دقیقی ندارم. 🤔 می‌تونم برات کالا پیدا کنم — مثلاً بگو «یه عطر زیر ۳ میلیون می‌خوام» یا «تخفیف‌دارها رو نشون بده» — یا درباره‌ی ارسال، بازگشت، کد تخفیف و پیگیری سفارش راهنماییت کنم. اگه کارت با این‌ها راه نیفتاد، پشتیبانی انسانی هر روز ۹ صبح تا ۹ شب با شماره‌ی ۰۲۱-۹۱۰۰۲۰۲۰ پاسخگوئه.',
            ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'هزینه‌ی ارسال چقدره؟', 'با انسان صحبت کنم'],
            filters: $previous,
        );
    }

    /**
     * Shop-policy intents present in the message, in priority order.
     *
     * @return string[]
     */
    private function infoIntents(string $text): array
    {
        $intents = [];
        if ($this->isCouponQuestion($text)) {
            $intents[] = 'coupon';
        }
        if ($this->contains($text, ['گردونه', 'چرخ شانس', 'شانسم', 'جایزه'])) {
            $intents[] = 'wheel';
        }
        if ($this->contains($text, ['پیگیری', 'وضعیت سفارش', 'سفارشم کجاست', 'سفارشم چی شد', 'کد سفارش', 'سفارش من'])) {
            $intents[] = 'tracking';
        }
        if ($this->contains($text, ['بازگشت', 'مرجوع', 'برگردون', 'برگردانم', 'پس بدم', 'پس دادن', 'تعویض'])) {
            $intents[] = 'returns';
        }
        if ($this->contains($text, ['گارانتی', 'ضمانت', 'اصالت', 'اصل هست', 'اورجینال', 'تقلبی', 'سلامت کالا'])) {
            $intents[] = 'warranty';
        }
        if ($this->contains($text, ['قسط', 'اقساط', 'پرداخت', 'درگاه', 'کارت به کارت', 'پرداخت در محل', 'نقدی'])) {
            $intents[] = 'payment';
        }
        if ($this->contains($text, ['ارسال', 'پست', 'تحویل', 'چند روز', 'کی میرسه', 'کی می رسه', 'هزینه پست'])) {
            $intents[] = 'shipping';
        }
        if ($this->contains($text, ['مقایسه', 'علاقه مندی', 'علاقه‌مندی', 'علاقمندی', 'نشان کنم', 'ذخیره کنم'])) {
            $intents[] = 'compare_help';
        }
        if ($this->contains($text, ['سبد خرید', 'تسویه', 'ثبت سفارش', 'چطور خرید', 'چگونه خرید', 'چطور بخرم', 'خرید کنم', 'سفارش بدم', 'سفارش بدهم'])) {
            $intents[] = 'cart_help';
        }
        if ($this->contains($text, ['تماس', 'تلفن', 'شماره', 'آدرس', 'ساعت کاری', 'اپراتور', 'پشتیبانی انسانی', 'با انسان', 'ایمیل'])) {
            $intents[] = 'contact';
        }

        return $intents;
    }

    private function dispatchInfo(string $intent, array $previous): array
    {
        return match ($intent) {
            'coupon' => $this->reply(
                'بله! دو کد تخفیف فعال داریم: «NOVA10» برای ۱۰٪ تخفیف روی همه‌ی سفارش‌ها و «WELCOME15» برای ۱۵٪ تخفیف خریدهای بالای '
                . Fa::money(2_000_000) . '. همین‌جا هم می‌تونی بگی «کد NOVA10 رو اعمال کن» تا خودم روی سبدت فعالش کنم، یا توی صفحه‌ی سبد خرید واردش کن. گردونه‌ی شانس صفحه‌ی اصلی رو هم هر روز می‌تونی بچرخونی و شاید کد ببری! 🎡',
                ['کد NOVA10 رو اعمال کن', 'گردونه‌ی شانس چیه؟', 'تخفیف‌دارها رو نشون بده'],
                filters: $previous,
            ),
            'wheel' => $this->reply(
                'گردونه‌ی شانس توی صفحه‌ی اصلیه؛ هر روز یک بار می‌تونی بچرخونیش و شانس بردن کد تخفیف ۱۰ یا ۱۵ درصدی داری. اگه بردی، کد رو کپی کن و توی سبد خرید واردش کن. 🎡',
                ['کد تخفیف دارید؟', 'تخفیف‌دارها رو نشون بده'],
                filters: $previous,
            ),
            'tracking' => $this->reply(
                'شماره موبایلت رو همین‌جا بفرست تا وضعیت آخرین سفارشت رو فوری بگم. 📦 یا کد سفارش (همونی که بعد از ثبت خرید نشونت دادیم) و شماره موبایلت رو توی صفحه‌ی پیگیری سفارش وارد کن: /track-order — اونجا وضعیت سفارشت رو مرحله‌به‌مرحله می‌بینی، از «در حال پردازش» تا «تحویل‌شده».',
                ['هزینه‌ی ارسال چقدره؟', 'تماس با پشتیبانی', 'شرایط بازگشت کالا چیه؟'],
                filters: $previous,
                links: [['label' => 'پیگیری سفارش', 'url' => route('orders.track')]],
            ),
            'returns' => $this->reply(
                'تا ۷ روز بعد از تحویل، بدون قید و شرط می‌تونی کالا رو برگردونی؛ کافیه کالا سالم و با بسته‌بندی اصلی باشه. بعد از رسیدن کالا به انبار، مبلغت کامل به حسابت برمی‌گرده. برای شروع بازگشت، از صفحه‌ی پیگیری سفارش اقدام کن یا با پشتیبانی در تماس باش.',
                ['پیگیری سفارش', 'ضمانت اصالت کالا چیه؟', 'تماس با پشتیبانی'],
                filters: $previous,
            ),
            'warranty' => $this->reply(
                'همه‌ی کالاهای نوا شاپ ضمانت اصالت و سلامت دارن؛ یعنی کالای اصل و سالم تحویل می‌گیری و اگه مشکلی داشت، تا ۷ روز مهلت بازگشت بدون قید و شرط داری. کالاهای برقی هم گارانتی معتبر شرکتی دارن که کارت گارانتیش همراهش ارسال می‌شه.',
                ['شرایط بازگشت کالا چیه؟', 'هزینه‌ی ارسال چقدره؟'],
                filters: $previous,
            ),
            'payment' => $this->reply(
                'پرداخت به‌صورت آنلاین و امن از درگاه بانکی انجام می‌شه. برای خریدهای بزرگ‌تر هم امکان پرداخت اقساطی هست: مبلغ کالا رو می‌تونی در ۴ قسط بدون بهره پرداخت کنی؛ مبلغ هر قسط روی صفحه‌ی هر کالا نوشته شده. بعد از پرداخت، کد سفارشت رو نگه دار تا بتونی پیگیریش کنی.',
                ['چطور خرید کنم؟', 'پیگیری سفارش', 'کد تخفیف دارید؟'],
                filters: $previous,
            ),
            'shipping' => $this->reply(
                'ارسال به سراسر کشور انجام می‌شه و معمولاً ۲ تا ۴ روز کاری طول می‌کشه. هزینه‌ی ارسال '
                . Fa::money(self::SHIPPING_FEE) . ' هست، ولی برای سفارش‌های بالای '
                . Fa::money(self::FREE_SHIPPING_THRESHOLD) . ' ارسال کاملاً رایگانه! 🚚 توی سبد خرید هم می‌تونی ببینی چقدر تا ارسال رایگان فاصله داری.',
                ['پیگیری سفارش', 'کد تخفیف دارید؟', 'تخفیف‌دارها رو نشون بده'],
                filters: $previous,
            ),
            'compare_help' => $this->reply(
                'روی کارت هر کالا دو دکمه هست: «مقایسه» و قلب علاقه‌مندی‌ها. حداکثر ۳ کالا رو می‌تونی به مقایسه اضافه کنی تا قیمت، تخفیف، امتیاز و موجودی‌شون رو کنار هم ببینی و بهترین‌ها برات مشخص بشن. کالاهای قلب‌خورده هم توی صفحه‌ی «علاقه‌مندی‌ها» جمع می‌شن تا بعداً راحت پیداشون کنی. همین‌جا هم می‌تونی بگی «اولی رو به مقایسه اضافه کن».',
                ['پرفروش‌ترین‌ها چیا هستن؟', 'تخفیف‌دارها رو نشون بده'],
                filters: $previous,
                links: [
                    ['label' => 'مقایسه‌ی کالاها', 'url' => route('compare.index')],
                    ['label' => 'علاقه‌مندی‌ها', 'url' => route('wishlist.index')],
                ],
            ),
            'cart_help' => $this->reply(
                'خرید خیلی ساده‌ست: کالای دلخواهت رو با دکمه‌ی «افزودن به سبد خرید» به سبد اضافه کن، توی صفحه‌ی سبد خرید تعدادها رو چک کن و اگه کد تخفیف داری همون‌جا واردش کن. بعد روی «ادامه و ثبت سفارش» بزن، نام و موبایل و نشانی رو وارد کن و پرداخت رو انجام بده. در پایان کد سفارش می‌گیری که باهاش می‌تونی سفارشت رو پیگیری کنی. 🛍️ همین‌جا هم می‌تونی بگی «اولی رو به سبد اضافه کن».',
                ['کد تخفیف دارید؟', 'هزینه‌ی ارسال چقدره؟', 'پیگیری سفارش'],
                filters: $previous,
                links: [['label' => 'سبد خرید', 'url' => route('cart.index')]],
            ),
            'contact' => $this->reply(
                'پشتیبانی نوا شاپ هر روز از ساعت ۹ صبح تا ۹ شب پاسخگوی توئه. تلفن: ۰۲۱-۹۱۰۰۲۰۲۰ — ایمیل: support@novashop.example — نشانی: تهران، خیابان ولیعصر، مرکز خرید نوا، طبقه‌ی دوم. البته همین‌جا هم بیشتر سؤال‌ها رو فوری جواب می‌دم! 🙂',
                ['پیگیری سفارش', 'شرایط بازگشت کالا چیه؟', 'با انسان صحبت کنم'],
                filters: $previous,
            ),
            default => $this->reply('', ['تخفیف‌دارها رو نشون بده'], filters: $previous),
        };
    }

    /** Merge several policy replies into one multi-intent answer. */
    private function mergeReplies(array $results, array $previous): array
    {
        $suggestions = [];
        $links = [];
        foreach ($results as $result) {
            $suggestions = array_merge($suggestions, $result['suggestions'] ?? []);
            $links = array_merge($links, $result['links'] ?? []);
        }

        return [
            'reply' => implode("\n\n", array_filter(array_column($results, 'reply'))),
            'suggestions' => array_slice(array_values(array_unique($suggestions)), 0, 4),
            'cards' => [],
            'links' => $links,
            'filters' => $previous,
            'intent' => 'multi',
            'stage' => 'multi',
            'ask_rating' => false,
        ];
    }

    /** A search signal strong enough to combine with a policy answer. */
    private function isStrongSearch(array $filters): bool
    {
        if ($filters['category'] !== null || $filters['max_price'] !== null
            || $filters['min_price'] !== null || $filters['only_discount']
            || $filters['featured'] || $filters['sort'] !== null) {
            return true;
        }

        return $filters['q'] !== null && $this->keywordsMatchAny($filters['q']);
    }

    /**
     * Ask a clarification question when the request is too vague
     * («قیمت چنده؟» with no product, «یه کالا می‌خوام»).
     */
    private function clarificationReply(string $text, array $previous): ?array
    {
        if ($this->contains($text, ['قیمت چنده', 'قیمتش چنده', 'قیمت چند'])
            && empty($previous['last_ids'])) {
            $this->intent = 'clarify';

            return $this->reply(
                'قیمت کدوم کالا رو می‌خوای؟ اسمش رو بگو تا قیمت و موجودیش رو بگم؛ یا بگو دنبال چی می‌گردی و بودجه‌ت چقدره تا پیشنهاد بدم.',
                ['هدفون زیر ۵ میلیون', 'تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟'],
                filters: $previous,
                extra: ['clarify' => true],
            );
        }

        if ($this->contains($text, ['یه کالا می خوام', 'کالا می خوام', 'یه چیزی می خوام',
            'خرید می خوام', 'یه کالا', 'چیزی می خوام'])) {
            // With remembered preferences, answer instead of asking again.
            $prefs = $previous['prefs'] ?? [];
            if (! empty($prefs['max_price']) || ! empty($prefs['category']) || ! empty($prefs['only_discount'])) {
                $this->intent = 'search';
                $filters = $this->emptyFilters();
                $filters['prefs'] = $prefs;
                $filters['max_price'] = $prefs['max_price'] ?? null;
                $filters['category'] = $prefs['category'] ?? null;
                $filters['only_discount'] = (bool) ($prefs['only_discount'] ?? false);
                $filters['featured'] = true;
                $filters['sort'] = 'rating';

                return $this->searchReply(
                    $filters,
                    'با توجه به ترجیحاتی که یادم مونده (' . implode('؛ ', $this->prefsSummary($prefs)) . ') این‌ها رو پیشنهاد می‌دم:',
                );
            }
            $this->intent = 'clarify';

            return $this->reply(
                'حتماً! چی لازم داری؟ می‌تونی اسم کالا و بودجه‌ت رو بگی — مثلاً «یه هدفون زیر ۵ میلیون» — یا از دسته‌ها انتخاب کنی:',
                ['کالای دیجیتال', 'مد و پوشاک', 'زیبایی و سلامت', 'تخفیف‌دارها رو نشون بده'],
                filters: $previous,
                extra: ['clarify' => true],
            );
        }

        return null;
    }

    /**
     * Human handoff: summarise the conversation, store it server-side
     * for the team, and give the user the phone number + summary.
     */
    private function handoffReply(array $previous, string $currentMessage): array
    {
        $this->intent = 'handoff';

        $lines = $this->history;
        if ($lines === [] || end($lines) !== trim($currentMessage)) {
            $lines[] = mb_substr(trim($currentMessage), 0, 200);
        }
        $summary = "درخواست صحبت با انسان در چت نوا شاپ\nپیام‌های کاربر:\n"
            . implode("\n", array_map(fn ($line) => '- ' . $line, array_slice($lines, -6)));
        if (! empty($previous['q'])) {
            $summary .= "\nجست‌وجوی فعلی: " . $previous['q'];
        }
        $prefs = $this->prefsSummary($previous['prefs'] ?? []);
        if ($prefs !== []) {
            $summary .= "\nترجیحات یادگرفته‌شده: " . implode('؛ ', $prefs);
        }
        if (Cart::count() > 0) {
            $summary .= "\nسبد خرید: " . Cart::count() . ' کالا، جمع ' . Fa::money(Cart::total())
                . (Coupon::applied() !== null ? '، کد تخفیف فعال: ' . Coupon::applied() : '');
        }
        BotAnalytics::handoff($summary);

        return $this->reply(
            'حتماً؛ درخواستت برای صحبت با انسان ثبت شد و خلاصه‌ی گفت‌وگو برای تیم پشتیبانی ذخیره شد تا بدون تکرار سؤال‌ها ادامه بدن.'
            . "\nخلاصه‌ی گفت‌وگو:\n"
            . implode("\n", array_map(fn ($line) => '• ' . $line, array_slice($lines, -6)))
            . "\nبرای صحبت مستقیم همین حالا تماس بگیر: ۰۲۱-۹۱۰۰۲۰۲۰ (هر روز ۹ صبح تا ۹ شب).",
            ['تخفیف‌دارها رو نشون بده', 'پیگیری سفارش'],
            filters: $previous,
            extra: [
                'handoff' => true,
                'summary' => $summary,
                'actions' => [[
                    'label' => 'تماس با پشتیبانی',
                    'url' => 'tel:+982191002020',
                    'method' => 'GET',
                    'kind' => 'call',
                ]],
            ],
        );
    }

    // ------------------------------------------------- multi-question parts

    /**
     * Split a long message into its questions («هزینه ارسال چقدره؟ کد
     * تخفیف دارید؟ یه هدفون هم می‌خوام») so each part gets its own answer.
     *
     * @return string[]
     */
    private function splitSegments(string $message): array
    {
        $pattern = '/[؟?؛;\n]+'
            . '|\s+(?:و\s+همچنین|همچنین|ضمناً|ضمنا|در\s+ضمن|علاوه\s+بر\s+این|یه\s+سوال\s+دیگه|سوال\s+دیگه|و\s+بعد|بعدش)\s+'
            . '|\s+و\s+(?=کد\s|هزینه|ارسال|پیگیری|سفارشم|قیمت)/u';
        $parts = preg_split($pattern, $message) ?: [];
        $segments = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if (mb_strlen($part) >= 2) {
                $segments[] = $part;
            }
        }

        // A mobile-number segment belongs to the question before it
        // («سفارشم کجاست؟ موبایلم ۰۹۱۲…» is one tracking request).
        $merged = [];
        foreach ($segments as $segment) {
            $previousIndex = count($merged) - 1;
            if ($previousIndex >= 0
                && $this->extractMobile($segment) !== null
                && $this->extractMobile($merged[$previousIndex]) === null
                && mb_strlen($segment) <= 40) {
                $merged[$previousIndex] .= ' ' . $segment;
            } else {
                $merged[] = $segment;
            }
        }
        $segments = $merged;

        // A lone greeting/thanks segment adds nothing next to real questions.
        if (count($segments) > 1) {
            $segments = array_values(array_filter($segments, function (string $segment) {
                return ! in_array($this->normalize($segment), ['سلام', 'درود', 'ممنون', 'مرسی', 'سلام چطوری'], true);
            }));
        }

        return $segments;
    }

    /**
     * Answer every segment of a multi-question message, part by part,
     * threading the search filters/preferences through the parts so an
     * action in part 1 (add to cart) is visible to part 2 (apply coupon).
     *
     * @param  string[]  $segments
     */
    private function answerSegments(array $segments, array $previousFilters, array $history): array
    {
        $this->inSegment = true;
        $parts = [];
        $filters = $previousFilters;
        foreach ($segments as $segment) {
            $part = $this->answerInternal($segment, $filters, $history);
            $parts[] = $part;
            $filters = $part['filters'] ?? $filters;
        }
        $this->inSegment = false;

        $meaningful = array_values(array_filter(
            $parts,
            fn (array $part) => ! in_array($part['intent'] ?? '', ['greeting', 'thanks', 'goodbye'], true),
        ));
        if (count($meaningful) === 1) {
            return $meaningful[0];
        }
        if ($meaningful !== []) {
            $parts = $meaningful;
        }

        $lines = [];
        $cards = [];
        $links = [];
        $actions = [];
        $extra = ['parts' => count($parts)];
        foreach ($parts as $i => $part) {
            $lines[] = Fa::digits($i + 1) . ') ' . trim($part['reply'] ?? '');
            foreach ($part['cards'] ?? [] as $card) {
                $cards[$card['id']] ??= $card;
            }
            foreach ($part['links'] ?? [] as $link) {
                $links[$link['url']] ??= $link;
            }
            $actions = array_merge($actions, $part['actions'] ?? []);
            if (! empty($part['handoff'])) {
                $extra['handoff'] = true;
                $extra['summary'] = $part['summary'] ?? null;
            }
            if (isset($part['cart_count'])) {
                $extra['cart_count'] = $part['cart_count'];
                $extra['cart_count_fa'] = $part['cart_count_fa'] ?? Fa::digits($part['cart_count']);
            }
        }

        $last = end($parts);
        $this->intent = 'multi';
        $this->askRating = collect($parts)->contains(fn (array $part) => ! empty($part['ask_rating']));

        return $this->reply(
            implode("\n\n", $lines),
            $last['suggestions'] ?? ['تخفیف‌دارها رو نشون بده'],
            null,
            $last['filters'] ?? $this->sanitizeFilters($previousFilters),
            array_values($links),
            array_merge($extra, [
                'cards' => array_slice(array_values($cards), 0, self::MAX_CARDS),
                'actions' => $actions,
            ]),
        );
    }

    // ------------------------------------------------------- real actions

    /** Extract an Iranian mobile number (09…) from a message, if present. */
    private function extractMobile(string $message): ?string
    {
        $compact = preg_replace('/[\s\-()]/', '', $this->normalize($message)) ?? '';
        if (preg_match('/(?<!\d)(?:\+98|0098|98|0)?(9\d{9})(?!\d)/', $compact, $m) === 1) {
            return '0' . $m[1];
        }

        return null;
    }

    /**
     * Order tracking by mobile number: look up the shopper's real orders
     * and report the latest one's status (never the address/name).
     */
    private function trackingByMobileReply(string $message, array $previous): ?array
    {
        $mobile = $this->extractMobile($message);
        if ($mobile === null) {
            return null;
        }

        $orders = Order::with('items.product')
            ->where('phone', $mobile)
            ->orderByDesc('id')
            ->take(3)
            ->get();

        if ($orders->isEmpty()) {
            $this->intent = 'tracking_not_found';

            return $this->reply(
                'با شماره‌ی ' . Fa::digits($mobile) . ' سفارشی پیدا نکردم. 🤔 شماره رو دوباره چک کن (همون شماره‌ای که موقع خرید وارد کردی) یا کد سفارش و موبایلت رو توی صفحه‌ی پیگیری وارد کن: /track-order — اگه باز هم پیدا نشد، پشتیبانی انسانی کمکت می‌کنه: ۰۲۱-۹۱۰۰۲۰۲۰.',
                ['پیگیری سفارش', 'تماس با پشتیبانی', 'هزینه‌ی ارسال چقدره؟'],
                filters: $previous,
                links: [['label' => 'پیگیری سفارش', 'url' => route('orders.track')]],
            );
        }

        $order = $orders->first();
        $items = $order->items->map(
            fn ($item) => '• ' . ($item->product?->name ?? 'کالا') . ' × ' . Fa::digits($item->quantity),
        )->implode("\n");
        $reply = 'آخرین سفارشت با این شماره پیدا شد: 📦' . "\n"
            . 'کد سفارش: ' . Fa::digits($order->id) . "\n"
            . 'وضعیت: ' . $order->statusLabel() . "\n"
            . 'مبلغ: ' . Fa::money($order->total) . "\n"
            . 'تاریخ ثبت: ' . Fa::jalaliDate($order->created_at) . "\n"
            . "اقلام:\n" . $items;
        if ($orders->count() > 1) {
            $reply .= "\nسفارش‌های قبلی‌ت با این شماره: "
                . $orders->skip(1)->map(fn (Order $o) => 'کد ' . Fa::digits($o->id) . ' (' . $o->statusLabel() . ')')->implode('، ');
        }
        $reply .= "\nجزئیات کامل رو توی صفحه‌ی پیگیری سفارش هم می‌تونی ببینی: /track-order";

        $this->intent = 'tracking_result';

        return $this->reply(
            $reply,
            ['هزینه‌ی ارسال چقدره؟', 'شرایط بازگشت کالا چیه؟', 'تماس با پشتیبانی'],
            filters: $previous,
            links: [['label' => 'پیگیری سفارش', 'url' => route('orders.track')]],
        );
    }

    /**
     * Apply (or remove) a real discount coupon in chat:
     * «کد NOVA10 رو اعمال کن», a bare «WELCOME15», «کد تخفیف رو حذف کن».
     * Validation is the shop's real Coupon rules (existence + minimum).
     */
    private function couponActionReply(string $text, string $rawMessage, array $previous): ?array
    {
        if ($this->contains($text, ['کد تخفیف رو حذف', 'کوپن رو حذف', 'حذف کد تخفیف', 'کد رو حذف', 'کد رو بردار'])) {
            $applied = Coupon::applied();
            Coupon::remove();
            $this->intent = 'coupon_removed';

            return $this->reply(
                $applied !== null
                    ? 'کد تخفیف «' . $applied . '» از سبدت حذف شد. جمع سبدت الان ' . Fa::money(Cart::total()) . ' هست.'
                    : 'کد تخفیفی روی سبدت فعال نبود که حذفش کنم. اگه کد داری همین‌جا بفرست تا اعمالش کنم؛ مثلاً «کد NOVA10 رو اعمال کن».',
                ['کد تخفیف دارید؟', 'سبد خریدم چیه؟', 'تخفیف‌دارها رو نشون بده'],
                filters: $previous,
                links: [['label' => 'سبد خرید', 'url' => route('cart.index')]],
                extra: ['cart_count' => Cart::count(), 'cart_count_fa' => Fa::digits(Cart::count())],
            );
        }

        if (preg_match_all('/\b[A-Za-z]{2,}\d+[A-Za-z0-9]*\b/', $rawMessage, $matches) === 0) {
            return null;
        }
        $code = Coupon::normalize($matches[0][0]);

        $wantsApply = $this->contains($text, ['اعمال', 'استفاده کن', 'استفاده کنم', 'وارد کن', 'بزن', 'کد تخفیفم', 'کوپنم'])
            || trim($text) === mb_strtolower($code)
            || ($this->contains($text, ['کد']) && ! $this->contains($text, ['چیه', 'چقدر', 'شرایط', 'دارید', 'دارین', 'میده', 'می ده']));
        if (! $wantsApply) {
            return null;
        }

        if (! Coupon::exists($code)) {
            $this->intent = 'coupon_invalid';

            return $this->reply(
                'کد «' . e($code) . '» معتبر نیست. 😔 کدهای فعالمون این‌ها هستن: «NOVA10» برای ۱۰٪ تخفیف همه‌ی سفارش‌ها و «WELCOME15» برای ۱۵٪ تخفیف خریدهای بالای '
                . Fa::money(2_000_000) . '. کد درست رو همین‌جا بفرست تا اعمالش کنم.',
                ['کد NOVA10 رو اعمال کن', 'سبد خریدم چیه؟', 'گردونه‌ی شانس چیه؟'],
                filters: $previous,
            );
        }

        $total = Cart::total();
        $error = Coupon::errorFor($code, $total);
        if ($error !== null) {
            $min = Coupon::CODES[$code]['min_total'];
            $this->intent = 'coupon_invalid';

            return $this->reply(
                'کد «' . $code . '» معتبره، ولی هنوز روی سبدت فعال نمی‌شه: ' . $error
                . ($total > 0
                    ? ' الان جمع سبدت ' . Fa::money($total) . ' هست؛ ' . Fa::money($min - $total) . ' دیگه خرید کنی کد فعال می‌شه.'
                    : ' اول یه کالا به سبد اضافه کن، بعد کد رو همین‌جا اعمال می‌کنم.'),
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'سبد خریدم چیه؟'],
                filters: $previous,
                links: [['label' => 'سبد خرید', 'url' => route('cart.index')]],
            );
        }

        Coupon::apply($code);
        $discount = Cart::discount();
        $this->intent = 'coupon_applied';

        return $this->reply(
            'کد تخفیف «' . $code . '» روی سبدت اعمال شد. 🎉'
            . ($discount > 0
                ? ' ' . Fa::money($discount) . ' از جمع سبدت کم شد و مبلغ قابل پرداختت ' . Fa::money(Cart::payableTotal()) . ' شد.'
                : ' سبدت هنوز خالیه؛ به محض اینکه کالا اضافه کنی، تخفیفش خودکار حساب می‌شه.')
            . (Cart::payableTotal() >= self::FREE_SHIPPING_THRESHOLD && $total > 0
                ? ' ارسال سفارشت هم رایگانه! 🚚'
                : ''),
            ['سبد خریدم چیه؟', 'چطور خرید کنم؟', 'تخفیف‌دارها رو نشون بده'],
            filters: $previous,
            links: [
                ['label' => 'سبد خرید', 'url' => route('cart.index')],
                ['label' => 'ادامه و ثبت سفارش', 'url' => route('checkout.index')],
            ],
            extra: [
                'coupon' => $code,
                'cart_count' => Cart::count(),
                'cart_count_fa' => Fa::digits(Cart::count()),
            ],
        );
    }

    /** Quantity in an add-to-cart phrase: «دو تا», «۳ عدد», «یه دونه». */
    private function parseQuantity(string $text): int
    {
        if (preg_match('/(\d+)\s*(?:تا|عدد)/u', $text, $m) === 1) {
            return max(1, min(99, (int) $m[1]));
        }
        $words = ['یک' => 1, 'یه' => 1, 'دو' => 2, 'سه' => 3, 'چهار' => 4, 'پنج' => 5,
            'شش' => 6, 'هفت' => 7, 'هشت' => 8, 'نه' => 9, 'ده' => 10];
        if (preg_match('/(' . implode('|', array_keys($words)) . ')\s+(?:تا|عدد|دونه)/u', $text, $m) === 1) {
            return $words[$m[1]];
        }

        return 1;
    }

    /**
     * All ordinal references in a message («اولی و دومی» => [0, 1]).
     *
     * @return int[]
     */
    private function ordinalsAll(string $text): array
    {
        $map = [
            'اولی' => 0, 'اولین' => 0, 'یکمی' => 0,
            'دومی' => 1, 'دومین' => 1,
            'سومی' => 2, 'سومین' => 2,
            'آخری' => -1, 'اخری' => -1, 'آخرین' => -1, 'اخرین' => -1,
        ];
        $found = [];
        $tokens = $this->tokens($text);
        foreach ($tokens as $i => $token) {
            if (isset($map[$token])) {
                $found[] = $map[$token];
            } elseif (in_array($token, ['گزینه', 'کالا', 'محصول'], true)
                && isset($tokens[$i + 1])
                && isset(['اول' => 0, 'دوم' => 1, 'سوم' => 2][$tokens[$i + 1]])) {
                $found[] = ['اول' => 0, 'دوم' => 1, 'سوم' => 2][$tokens[$i + 1]];
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * Robust add-to-cart in chat: by ordinal («دو تا از دومی»), several
     * ordinals («اولی و دومی»), by product name («هدفون نوا پرو رو اضافه
     * کن») or by keyword/category («یه عطر به سبد اضافه کن»).
     */
    private function cartActionReply(string $text, array $previous): ?array
    {
        $lastIds = $previous['last_ids'] ?? [];
        $wantsCart = $this->contains($text, ['سبد'])
            && $this->contains($text, ['اضافه', 'بنداز', 'بذار', 'بزار']);
        $wantsThis = $lastIds !== []
            && $this->contains($text, ['همین رو می خوام', 'این رو می خوام', 'آن رو می خوام']);
        if (! $wantsCart && ! $wantsThis) {
            return null;
        }

        $quantity = $this->parseQuantity($text);
        $products = collect();

        $ordinals = $this->ordinalsAll($text);
        if ($ordinals !== []) {
            foreach ($ordinals as $ordinal) {
                $index = $ordinal === -1 ? count($lastIds) - 1 : $ordinal;
                if (isset($lastIds[$index])) {
                    $product = Product::with('category')->find($lastIds[$index]);
                    if ($product !== null) {
                        $products->push($product);
                    }
                }
            }
            if ($products->isEmpty()) {
                $this->intent = 'clarify';

                return $this->reply(
                    'هنوز کالایی نشونت ندادم که بهش اشاره کنی. اول بگو دنبال چی می‌گردی تا چند گزینه بیارم؛ بعد می‌تونی بگی «اولی رو به سبد اضافه کن».',
                    ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟'],
                    filters: $previous,
                    extra: ['clarify' => true],
                );
            }
        } elseif (($named = $this->namedProduct($text)) !== null) {
            $products = collect([$named]);
        } else {
            $keywords = $this->extractKeywords($text);
            $category = $this->detectCategory($text);
            if ($keywords !== [] && $this->keywordsMatchAny(implode(' ', $keywords))) {
                $filters = $this->emptyFilters();
                $filters['q'] = implode(' ', $keywords);
                $filters['category'] = $category;
                $filters['sort'] = 'best-selling';
                $found = $this->search($filters)->first();
                if ($found !== null) {
                    $products = collect([$found]);
                }
            } elseif ($category !== null) {
                $filters = $this->emptyFilters();
                $filters['category'] = $category;
                $filters['sort'] = 'best-selling';
                $found = $this->search($filters)->first();
                if ($found !== null) {
                    $products = collect([$found]);
                }
            } elseif ($lastIds !== [] && $this->contains($text, ['همین', 'این یکی', 'این رو'])) {
                $product = Product::with('category')->find($lastIds[0]);
                if ($product !== null) {
                    $products = collect([$product]);
                }
            }
        }

        if ($products->isEmpty()) {
            $this->intent = 'clarify';

            return $this->reply(
                'کدوم کالا رو به سبد اضافه کنم؟ اسمش رو بگو — مثلاً «هدفون نوا پرو رو به سبد اضافه کن» — یا اول بگو دنبال چی می‌گردی تا گزینه‌ها رو نشونت بدم.',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟'],
                filters: $previous,
                extra: ['clarify' => true],
            );
        }

        $addedLines = [];
        $skippedLines = [];
        foreach ($products as $product) {
            $inCart = (int) (Cart::items()[$product->id] ?? 0);
            $canAdd = max(0, min($quantity, $product->stock - $inCart));
            if ($canAdd === 0) {
                $skippedLines[] = '«' . $product->name . '»' . ($product->stock <= 0
                    ? ' فعلاً ناموجوده'
                    : ' به سقف موجودیش توی سبدت رسیده');
                continue;
            }
            Cart::add($product->id, $canAdd);
            $addedLines[] = Fa::digits($canAdd) . ' عدد «' . $product->name . '»'
                . ($canAdd < $quantity ? ' (بیشتر از موجودیش نمی‌شد)' : '');
        }

        $this->intent = 'action_cart';
        $previous['last_ids'] = $products->pluck('id')->all();

        $reply = $addedLines !== []
            ? implode(' و ', $addedLines) . ' به سبد خریدت اضافه شد. 🛍️'
            : 'چیزی به سبد اضافه نشد. 😔';
        if ($skippedLines !== []) {
            $reply .= ' ' . implode('؛ ', $skippedLines) . '.';
        }
        if (Cart::count() > 0) {
            $reply .= ' الان ' . Fa::digits(Cart::count()) . ' کالا توی سبدت هست و جمعش '
                . Fa::money(Cart::total()) . ' می‌شه'
                . (Coupon::applied() !== null
                    ? ' (با کد تخفیف «' . Coupon::applied() . '» قابل پرداخت: ' . Fa::money(Cart::payableTotal()) . ').'
                    : '.')
                . (Cart::payableTotal() >= self::FREE_SHIPPING_THRESHOLD
                    ? ' ارسال سفارشت هم رایگانه! 🚚'
                    : ' برای ارسال رایگان ' . Fa::money(self::FREE_SHIPPING_THRESHOLD - Cart::payableTotal()) . ' دیگه لازم داری.');
        }

        return $this->reply(
            $reply,
            Coupon::applied() !== null
                ? ['سبد خریدم چیه؟', 'چطور خرید کنم؟', 'مشابه این‌ها رو نشون بده']
                : ['کد NOVA10 رو اعمال کن', 'سبد خریدم چیه؟', 'مشابه این‌ها رو نشون بده'],
            $products,
            $previous,
            links: [['label' => 'مشاهده‌ی سبد خرید', 'url' => route('cart.index')]],
            extra: ['cart_count' => Cart::count(), 'cart_count_fa' => Fa::digits(Cart::count())],
        );
    }

    /** «سبد خریدم چیه؟» — the real session cart, listed in chat. */
    private function cartViewReply(string $text, array $previous): ?array
    {
        if (! $this->contains($text, ['سبد خریدم چیه', 'سبد خریدم چی', 'توی سبد چی', 'سبدم چیه', 'سبد خرید من چیه', 'سبدم چی داره'])) {
            return null;
        }

        $this->intent = 'cart_view';
        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return $this->reply(
                'سبد خریدت هنوز خالیه. 🛒 بگو دنبال چی می‌گردی تا پیشنهاد بدم؛ بعد می‌تونی همین‌جا بگی «اولی رو به سبد اضافه کن».',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'کد تخفیف دارید؟'],
                filters: $previous,
                links: [['label' => 'سبد خرید', 'url' => route('cart.index')]],
                extra: ['cart_count' => 0, 'cart_count_fa' => Fa::digits(0)],
            );
        }

        $items = $lines->map(fn (array $line) => '• ' . $line['product']->name
            . ' × ' . Fa::digits($line['quantity']) . ' — ' . Fa::money($line['subtotal']))->implode("\n");
        $reply = "سبد خریدت این‌هاست: 🛍️\n" . $items . "\n"
            . 'جمع: ' . Fa::money(Cart::total())
            . (Cart::discount() > 0
                ? "\nتخفیف کد «" . Coupon::applied() . '»: ' . Fa::money(Cart::discount())
                    . "\nقابل پرداخت: " . Fa::money(Cart::payableTotal())
                : '')
            . (Cart::payableTotal() >= self::FREE_SHIPPING_THRESHOLD
                ? "\nارسال سفارشت رایگانه! 🚚"
                : "\nبرای ارسال رایگان " . Fa::money(self::FREE_SHIPPING_THRESHOLD - Cart::payableTotal()) . ' دیگه لازم داری.');

        return $this->reply(
            $reply,
            Coupon::applied() !== null
                ? ['چطور خرید کنم؟', 'تخفیف‌دارها رو نشون بده', 'کد تخفیف رو حذف کن']
                : ['کد NOVA10 رو اعمال کن', 'چطور خرید کنم؟', 'تخفیف‌دارها رو نشون بده'],
            $lines->map(fn (array $line) => $line['product']),
            $previous,
            links: [
                ['label' => 'سبد خرید', 'url' => route('cart.index')],
                ['label' => 'ادامه و ثبت سفارش', 'url' => route('checkout.index')],
            ],
            extra: ['cart_count' => Cart::count(), 'cart_count_fa' => Fa::digits(Cart::count())],
        );
    }

    // ------------------------------------------------------- preferences

    /** Human-readable remembered preferences, for recall/handoff. */
    private function prefsSummary(array $prefs): array
    {
        $lines = [];
        if (! empty($prefs['max_price'])) {
            $lines[] = 'بودجه حداکثر ' . Fa::money($prefs['max_price']);
        }
        if (! empty($prefs['category'])) {
            $name = Category::where('slug', $prefs['category'])->value('name');
            if ($name) {
                $lines[] = 'دسته‌ی ' . $name;
            }
        }
        if (! empty($prefs['only_discount'])) {
            $lines[] = 'فقط کالاهای تخفیف‌دار';
        }
        if (($prefs['sort'] ?? null) === 'price-asc') {
            $lines[] = 'ارزان‌ترین‌ها اول';
        }

        return $lines;
    }

    /**
     * Remembered shopper preferences: state («بودجه‌م حداکثر ۳ میلیونه»,
     * «دسته‌ی زیبایی رو ترجیح می‌دم»), recall («ترجیحاتم چیه؟») and clear.
     * Preferences live in filters.prefs, echoed back by the client, and
     * shape later vague/recommendation searches.
     */
    private function preferenceReply(string $text, array $previous): ?array
    {
        $prefs = $previous['prefs'];

        if ($this->contains($text, ['ترجیحاتم رو پاک', 'ترجیحات رو پاک', 'بودجه رو فراموش', 'ترجیحاتم رو فراموش'])) {
            $previous['prefs'] = $this->emptyFilters()['prefs'];
            $this->intent = 'preference';

            return $this->reply(
                'حتماً؛ ترجیحاتی که ازت یادم مونده بود رو پاک کردم. از اول شروع می‌کنیم؛ چی لازم داری؟',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟'],
                filters: $previous,
            );
        }

        if ($this->contains($text, ['ترجیحاتم چیه', 'ترجیحاتم چی', 'چی ازم یادته', 'بودجه م چقدر بود', 'بودجه من چقدر بود'])) {
            $this->intent = 'preference';
            $summary = $this->prefsSummary($prefs);

            return $this->reply(
                $summary !== []
                    ? 'این‌ها رو ازت یادم مونده: ' . implode('؛ ', $summary) . '. پیشنهادهای بعدی رو با همین‌ها می‌دم؛ اگه خواستی عوضشون کنی فقط بگو.'
                    : 'هنوز ترجیحی ازت یادم نمونده. بودجه یا دسته‌ی مورد علاقه‌ت رو بگو — مثلاً «بودجه‌م حداکثر ۳ میلیونه» — تا پیشنهادها رو با همون بدم.',
                ['چی پیشنهاد میدی؟', 'تخفیف‌دارها رو نشون بده', 'ترجیحاتم رو پاک کن'],
                filters: $previous,
            );
        }

        // State a budget preference without naming a product.
        if ($this->contains($text, ['بودجه م', 'بودجه من', 'بودجه ام', 'سقف خریدم', 'حداکثر خرج', 'خرج نمی کنم', 'خرج نمیکنم'])
            && ! $this->contains($text, ['نشون بده', 'نشون بدین'])) {
            $amounts = $this->amountsIn($text);
            $keywords = $this->extractKeywords($text);
            $namesProduct = $keywords !== [] && $this->keywordsMatchAny(implode(' ', $keywords));
            if ($amounts !== [] && ! $namesProduct) {
                $prefs['max_price'] = $amounts[0];
                $previous['prefs'] = $prefs;
                $this->intent = 'preference';

                return $this->reply(
                    'یادم موند: بودجه‌ت حداکثر ' . Fa::money($amounts[0]) . ' هست. ✅ از این به بعد پیشنهادها رو توی همین سقف می‌دم؛ هر وقت خواستی عوضش کنی فقط بگو.',
                    ['چی پیشنهاد میدی؟', 'تخفیف‌دارها رو نشون بده', 'ترجیحاتم چیه؟'],
                    filters: $previous,
                );
            }
        }

        // State a category preference.
        if ($this->contains($text, ['ترجیح می دم', 'ترجیح میدم', 'علاقه دارم', 'دوست دارم'])
            && ! $this->contains($text, ['نشون', 'بخرم', 'خرید کنم', 'می خوام'])) {
            $category = $this->detectCategory($text);
            if ($category !== null) {
                $prefs['category'] = $category;
                $previous['prefs'] = $prefs;
                $this->intent = 'preference';
                $name = Category::where('slug', $category)->value('name');

                return $this->reply(
                    'یادم موند: دسته‌ی ' . $name . ' رو ترجیح می‌دی. ✅ پیشنهادهای بعدی رو از همین دسته می‌دم.',
                    ['چی پیشنهاد میدی؟', 'تخفیف‌دارها رو نشون بده', 'ترجیحاتم چیه؟'],
                    filters: $previous,
                );
            }
        }

        return null;
    }

    /**
     * Follow-ups about the product cards already shown: «اولی رو به سبد
     * اضافه کن», «دومی رو به علاقه‌مندی اضافه کن», «مشابه این», «قیمتش چنده؟»
     */
    private function cardFollowUpReply(string $text, array $previous): ?array
    {
        $lastIds = $previous['last_ids'] ?? [];

        if ($this->contains($text, ['مشابه این', 'مشابهش', 'مثل همین', 'شبیه این', 'مثل این'])) {
            if ($lastIds !== []) {
                $product = Product::with('category')->find($lastIds[0]);
                if ($product !== null) {
                    $this->intent = 'similar';
                    $filters = $this->emptyFilters();
                    $filters['category'] = $product->category?->slug;
                    $filters['min_price'] = (int) ($product->price * 0.7);
                    $filters['max_price'] = (int) ($product->price * 1.3);
                    $filters['sort'] = 'rating';
                    $filters['exclude_id'] = $product->id;

                    return $this->searchReply($filters, 'مشابه «' . $product->name . '» این‌ها رو پیدا کردم:');
                }
            }

            return null;
        }

        $ordinal = $this->ordinalIndex($text);
        $wantsAction = $this->contains($text, ['سبد', 'علاقه', 'مقایسه', 'توضیح', 'جزئیات']);
        if ($ordinal === null && $lastIds !== []
            && ($this->contains($text, ['همین', 'این یکی']) && $wantsAction
                || $this->contains($text, ['قیمتش', 'قیمت این', 'قیمت چنده']))) {
            $ordinal = 0;
        }
        if ($ordinal === null) {
            return null;
        }

        $index = $ordinal === -1 ? count($lastIds) - 1 : $ordinal;
        if (! isset($lastIds[$index])) {
            if (! $wantsAction) {
                return null;
            }
            $this->intent = 'clarify';

            return $this->reply(
                'هنوز کالایی نشونت ندادم که بهش اشاره کنی. اول بگو دنبال چی می‌گردی تا چند گزینه بیارم؛ بعد می‌تونی بگی «اولی رو به سبد اضافه کن».',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟'],
                filters: $previous,
                extra: ['clarify' => true],
            );
        }

        $product = Product::with('category')->find($lastIds[$index]);
        if ($product === null) {
            return null;
        }
        $previous['last_ids'] = [$product->id];

        if ($this->contains($text, ['سبد'])) {
            $this->intent = 'action_cart';
            if ($product->stock <= 0) {
                return $this->reply(
                    '«' . $product->name . '» فعلاً ناموجوده و نمی‌تونم به سبد اضافه‌اش کنم. 😔 مشابهش رو نشونت بدم؟',
                    ['مشابه این‌ها رو نشون بده', 'تخفیف‌دارها رو نشون بده'],
                    collect([$product]),
                    $previous,
                );
            }
            Cart::add($product->id);

            return $this->reply(
                '«' . $product->name . '» به سبد خریدت اضافه شد. 🛍️ الان ' . Fa::digits(Cart::count())
                . ' کالا توی سبدت هست و جمعش ' . Fa::money(Cart::total()) . ' می‌شه.'
                . (Cart::payableTotal() >= self::FREE_SHIPPING_THRESHOLD
                    ? ' ارسال سفارشت هم رایگانه! 🚚'
                    : ' برای ارسال رایگان ' . Fa::money(self::FREE_SHIPPING_THRESHOLD - Cart::payableTotal()) . ' دیگه لازم داری.'),
                ['کد تخفیف دارید؟', 'مشابه این‌ها رو نشون بده', 'چطور خرید کنم؟'],
                collect([$product]),
                $previous,
                links: [['label' => 'مشاهده‌ی سبد خرید', 'url' => route('cart.index')]],
            );
        }

        if ($this->contains($text, ['علاقه'])) {
            $this->intent = 'action_wishlist';
            $wishlist = array_values(array_map('intval', session('wishlist', [])));
            $already = in_array($product->id, $wishlist, true);
            if (! $already) {
                $wishlist[] = $product->id;
                session(['wishlist' => $wishlist]);
            }

            return $this->reply(
                $already
                    ? '«' . $product->name . '» از قبل توی علاقه‌مندی‌هات هست. ❤'
                    : '«' . $product->name . '» به علاقه‌مندی‌هات اضافه شد. ❤',
                ['مشابه این‌ها رو نشون بده', 'تخفیف‌دارها رو نشون بده'],
                collect([$product]),
                $previous,
                links: [['label' => 'علاقه‌مندی‌های من', 'url' => route('wishlist.index')]],
            );
        }

        if ($this->contains($text, ['مقایسه'])) {
            $this->intent = 'action_compare';
            if (Compare::contains($product->id)) {
                $text2 = '«' . $product->name . '» از قبل توی فهرست مقایسه هست. ⚖';
            } else {
                $result = Compare::toggle($product->id);
                $text2 = $result['ok']
                    ? '«' . $product->name . '» به فهرست مقایسه اضافه شد. ⚖'
                    : $result['message'];
            }

            return $this->reply(
                $text2,
                ['مشابه این‌ها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟'],
                collect([$product]),
                $previous,
                links: [['label' => 'مقایسه‌ی کالاها', 'url' => route('compare.index')]],
            );
        }

        $this->intent = 'detail';

        return $this->namedProductReply($product, true, $previous);
    }

    /** Ordinal reference to a shown card: اولی/دومی/سومی/آخری (-1 = last). */
    private function ordinalIndex(string $text): ?int
    {
        $map = [
            'اولی' => 0, 'اولین' => 0, 'یکمی' => 0,
            'دومی' => 1, 'دومین' => 1,
            'سومی' => 2, 'سومین' => 2,
            'آخری' => -1, 'اخری' => -1, 'آخرین' => -1, 'اخرین' => -1,
        ];
        $tokens = $this->tokens($text);
        foreach ($tokens as $i => $token) {
            if (isset($map[$token])) {
                return $map[$token];
            }
            if (in_array($token, ['گزینه', 'کالا', 'محصول'], true)
                && isset($tokens[$i + 1])
                && isset(['اول' => 0, 'دوم' => 1, 'سوم' => 2][$tokens[$i + 1]])) {
                return ['اول' => 0, 'دوم' => 1, 'سوم' => 2][$tokens[$i + 1]];
            }
        }

        return null;
    }

    /** Friendly answer for emoji-only messages; null when not emoji-only. */
    private function emojiOnlyReply(string $message, array $previousFilters): ?array
    {
        if (! preg_match('/\p{Extended_Pictographic}/u', $message)) {
            return null;
        }
        $stripped = preg_replace('/[\p{Extended_Pictographic}\x{FE0F}\x{200D}\s\p{P}]/u', '', $message) ?? '';
        if ($stripped !== '') {
            return null;
        }

        $previous = $this->sanitizeFilters($previousFilters);
        if (str_contains($message, '👍') || str_contains($message, '👎')) {
            $this->intent = 'rating';

            return $this->reply(
                'ممنون از بازخوردت! 🌟 اگه باز هم دنبال کالایی بودی یا سؤالی داشتی، همین‌جا بپرس.',
                ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟'],
                filters: $previous,
            );
        }
        if (str_contains($message, '🛒') || str_contains($message, '🛍')) {
            $this->intent = 'cart_help';

            return $this->dispatchInfo('cart_help', $previous);
        }
        if (str_contains($message, '🎁') || str_contains($message, '🎡')) {
            $this->intent = 'coupon';

            return $this->dispatchInfo('coupon', $previous);
        }
        if (str_contains($message, '❤') || str_contains($message, '♥')) {
            $this->intent = 'compare_help';

            return $this->dispatchInfo('compare_help', $previous);
        }

        $this->intent = 'clarify';

        return $this->reply(
            'سلام! 👋 چی لازم داری؟ اسم کالا و بودجه‌ت رو بگو — مثلاً «یه هدفون زیر ۵ میلیون» — یا یکی از پیشنهادها رو انتخاب کن.',
            ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'کد تخفیف دارید؟'],
            filters: $previous,
            extra: ['clarify' => true],
        );
    }

    /** Keyboard-mash / unknown-English detection («asdfgh xyz», «اااااا»). */
    private function isGibberish(string $text): bool
    {
        if (preg_match('/\p{Arabic}/u', $text)) {
            foreach ($this->tokens($text) as $token) {
                if (mb_strlen($token) >= 5
                    && count(array_unique(mb_str_split($token))) === 1) {
                    return true;
                }
            }

            return false;
        }

        $known = array_keys(self::ENGLISH_WORDS);
        foreach ($this->tokens($text) as $token) {
            if (is_numeric($token) || in_array($token, $known, true)
                || preg_match('/^[a-z]{2,}\d+[a-z0-9]*$/', $token) === 1) {
                continue; // numbers and coupon-like codes are not gibberish
            }

            return true;
        }

        return false;
    }

    // ------------------------------------------------------------------ intents

    private function isGreeting(string $text): bool
    {
        // Token-based so «سلامت» (in a category name) is not read as «سلام».
        $tokens = $this->tokens($text);
        $greeted = array_intersect($tokens, ['سلام', 'درود', 'hello', 'hi', 'چطوری', 'خوبی']) !== []
            || $this->contains($text, ['وقت بخیر', 'صبح بخیر', 'عصر بخیر', 'شب بخیر']);
        if (! $greeted) {
            return false;
        }

        // A greeting bundled with a real request is handled as that request.
        return mb_strlen($text) <= 30
            && ! $this->contains($text, ['میخوام', 'می خوام', 'قیمت', 'ارسال', 'تخفیف', 'سفارش', 'خرید', 'پیگیری', 'اضافه', 'سبد', 'کد']);
    }

    private function isCouponQuestion(string $text): bool
    {
        if (preg_match('/\b(nova10|welcome15)\b/', $text) === 1) {
            return true;
        }

        return $this->contains($text, ['کد تخفیف', 'کوپن', 'کد دار', 'کد دارید', 'کد تخفیفی']);
    }

    /**
     * Detect a follow-up refinement («ارزان‌ترش», «فقط تخفیف‌دار», …) and
     * merge it into the previous filters. Returns null when the message is
     * not a refinement.
     *
     * @param  Filters  $previous
     * @return Filters|null
     */
    private function refinement(string $text, array $previous): ?array
    {
        $hasPrevious = $previous['q'] !== null || $previous['category'] !== null
            || $previous['max_price'] !== null || $previous['min_price'] !== null
            || $previous['only_discount'] || $previous['featured']
            || $previous['in_stock'] || $previous['sort'] !== null
            || ! empty($previous['last_ids']);

        $filters = $previous;
        $matched = false;

        if ($this->contains($text, ['ارزان تر', 'ارزانتر', 'ارزون تر', 'ارزونتر', 'ارزانش', 'کمترش', 'پایین تر'])) {
            $filters['sort'] = 'price-asc';
            $matched = true;
        } elseif ($this->contains($text, ['گران تر', 'گرانتر', 'گرون تر', 'بهترش', 'حرفه ای تر', 'لوکس تر'])) {
            $filters['sort'] = 'price-desc';
            $matched = true;
        }

        if ($this->contains($text, ['فقط تخفیف', 'تخفیف دارش', 'تخفیفدارش', 'حراجش'])) {
            $filters['only_discount'] = true;
            $matched = true;
        }

        if ($this->contains($text, ['پرفروش تر', 'پرفروشتر', 'محبوب تر'])) {
            $filters['sort'] = 'best-selling';
            $matched = true;
        }

        if ($this->contains($text, ['فقط موجود', 'موجودهاش', 'موجودها رو'])) {
            $filters['in_stock'] = true;
            $matched = true;
        }

        // «بدون تخفیف» — drop the discount-only filter.
        if ($this->contains($text, ['بدون تخفیف', 'تخفیف نمی خوام', 'تخفیف نمیخوام'])) {
            $filters['only_discount'] = false;
            $matched = true;
        }

        // «بودجه رو بیشتر کن» — raise the previous ceiling by 30%.
        if ($previous['max_price'] !== null
            && $this->contains($text, ['بودجه رو بیشتر', 'بودجه بیشتر', 'سقف رو بالا', 'سقف بالاتر'])) {
            $filters['max_price'] = (int) round($previous['max_price'] * 1.3);
            $matched = true;
        }

        // «دسته دیگه» / «همه دسته‌ها» — clear the category.
        if ($previous['category'] !== null
            && $this->contains($text, ['دسته دیگه', 'دسته دیگری', 'همه دسته', 'دسته رو حذف'])) {
            $filters['category'] = null;
            $matched = true;
        }

        // A short refinement only makes sense against a previous search;
        // otherwise let the normal intent parsing handle the words.
        if (! $matched || mb_strlen($text) > 45) {
            return null;
        }

        return $hasPrevious ? $filters : null;
    }

    /**
     * Parse a product-search request into filters, or null when the message
     * carries no search signal.
     *
     * @param  Filters  $previous
     * @return Filters|null
     */
    private function parseSearch(string $text, array $previous): ?array
    {
        $filters = $this->emptyFilters();
        $signal = false;

        // Budget («زیر ۵۰۰ هزار», «تا ۲ میلیون», «بین ۱ تا ۳ میلیون», «ارزان»).
        [$min, $max] = $this->parseBudget($text);
        if ($max !== null) {
            $filters['max_price'] = $max;
            $signal = true;
        }
        if ($min !== null) {
            $filters['min_price'] = $min;
            $signal = true;
        }

        if ($this->contains($text, ['ارزان', 'ارزون', 'قیمت مناسب', 'اقتصادی'])) {
            $filters['sort'] = 'price-asc';
            $signal = true;
        }
        if ($this->contains($text, ['گران ترین', 'گرانترین', 'لوکس', 'حرفه ای ترین'])) {
            $filters['sort'] = 'price-desc';
            $signal = true;
        }

        // Deals / best sellers / featured / newest.
        // Word-boundary aware: «تخفیف دارید؟» must not read as «تخفیف‌دار».
        if (preg_match('/تخفیف\s*دار(ها|ش)?(?!\p{Arabic})/u', $text) === 1
            || $this->contains($text, ['حراج', 'پیشنهاد شگفت', 'ارزان شده', 'تخفیف ها', 'تخفیفها'])) {
            $filters['only_discount'] = true;
            $filters['sort'] ??= 'discount';
            $signal = true;
        }
        if ($this->contains($text, ['پرفروش', 'محبوب ترین', 'محبوبترین', 'بیشترین فروش', 'پر فروش'])) {
            $filters['sort'] = 'best-selling';
            $signal = true;
        }
        if ($this->contains($text, ['ویژه', 'منتخب', 'پیشنهاد میدی', 'پیشنهاد می دی', 'چی بخرم', 'پیشنهادت چیه', 'پیشنهاد بده', 'پیشنهاد بدین', 'یه پیشنهاد', 'چی پیشنهاد'])) {
            $filters['featured'] = true;
            $filters['sort'] ??= 'rating';
            $signal = true;
        }
        if ($this->contains($text, ['جدیدترین', 'تازه ترین', 'جدیدها'])) {
            $filters['sort'] = 'newest';
            $signal = true;
        }
        if ($this->contains($text, ['همه کالا', 'همه ی کالا', 'همه محصولات', 'لیست کالا'])) {
            $filters['sort'] ??= 'best-selling';
            $signal = true;
        }

        // Category by name or alias.
        $category = $this->detectCategory($text);
        if ($category !== null) {
            $filters['category'] = $category;
            $signal = true;
        }

        // Keywords left after removing intent/stop words.
        $keywords = $this->extractKeywords($text);
        if ($keywords !== []) {
            $filters['q'] = implode(' ', $keywords);
            $signal = true;
        }

        // Remembered preferences shape vague/recommendation searches
        // («چی پیشنهاد میدی؟» after «بودجه‌م حداکثر ۳ میلیونه»).
        $filters['prefs'] = $previous['prefs'] ?? $this->emptyFilters()['prefs'];
        if ($signal && $filters['q'] === null
            && ($filters['featured'] || $filters['sort'] !== null)) {
            $filters['max_price'] ??= $filters['prefs']['max_price'];
            $filters['category'] ??= $filters['prefs']['category'];
            if ($filters['prefs']['only_discount']) {
                $filters['only_discount'] = true;
            }
        }

        return $signal ? $filters : null;
    }

    // ------------------------------------------------------------------ search

    /**
     * Run a search for the given filters and build the chat reply.
     *
     * @param  Filters  $filters
     * @return array{reply:string,suggestions:array<int,string>,cards:array<int,array<string,mixed>>,filters:array<string,mixed>}
     */
    private function searchReply(array $filters, ?string $lead = null): array
    {
        // Remember explicitly stated budget/category/deals as preferences
        // (similar-product searches carry a derived price band: skip those).
        if (empty($filters['exclude_id'])) {
            $filters['prefs'] = $filters['prefs'] ?? $this->emptyFilters()['prefs'];
            if ($filters['max_price'] !== null) {
                $filters['prefs']['max_price'] = $filters['max_price'];
            }
            if ($filters['category'] !== null) {
                $filters['prefs']['category'] = $filters['category'];
            }
            if ($filters['only_discount']) {
                $filters['prefs']['only_discount'] = true;
            }
            if ($filters['sort'] === 'price-asc') {
                $filters['prefs']['sort'] = 'price-asc';
            }
        }

        $products = $this->search($filters);

        if ($products->isEmpty()) {
            $alternatives = $this->alternatives($filters);
            $reply = 'متأسفانه با این شرایط کالایی پیدا نکردم. 😔 '
                . ($alternatives->isNotEmpty()
                    ? 'نزدیک‌ترین گزینه‌هایی که داریم این‌ها هستن؛ یا بودجه رو کمی بیشتر کن تا انتخاب‌های بیشتری ببینی:'
                    : 'بودجه رو کمی بیشتر کن یا کلمه‌ی دیگری رو امتحان کن؛ مثلاً «تخفیف‌دارها رو نشون بده».');
            $filters['last_ids'] = $alternatives->pluck('id')->all();

            return $this->reply(
                $reply,
                $filters['max_price'] !== null
                    ? ['بودجه رو بیشتر کن', 'تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟']
                    : ['تخفیف‌دارها رو نشون بده', 'پرفروش‌ترین‌ها چیا هستن؟', 'ارزان‌ترین‌ها رو نشون بده'],
                $alternatives,
                $filters,
            );
        }

        $reply = ($lead ?? $this->searchLead($filters, $products->count()))
            . ' برای جزئیات و خرید، روی هر کالا بزن یا از دکمه‌های روی کارت استفاده کن:';
        $filters['last_ids'] = $products->pluck('id')->all();

        // Stage-aware chips: with items already in the cart, the natural
        // next steps are adding more / applying a coupon / viewing the cart.
        if (Cart::count() > 0 && Coupon::applied() === null) {
            $suggestions = ['اولی رو به سبد اضافه کن', 'کد NOVA10 رو اعمال کن', 'سبد خریدم چیه؟', 'ارزان‌ترش کن'];
        } else {
            $suggestions = ['ارزان‌ترش کن', 'اولی رو به سبد اضافه کن', 'مشابه این‌ها رو نشون بده'];
            $suggestions[] = $filters['only_discount'] ? 'بدون تخفیف' : 'فقط تخفیف‌دارها';
        }

        return $this->reply($reply, $suggestions, $products, $filters);
    }

    /** @param Filters $filters */
    private function searchLead(array $filters, int $count): string
    {
        $parts = [];
        if ($filters['q'] !== null) {
            $parts[] = 'برای «' . e($filters['q']) . '»';
        }
        if ($filters['category'] !== null) {
            $name = Category::where('slug', $filters['category'])->value('name');
            if ($name) {
                $parts[] = 'در دسته‌ی ' . $name;
            }
        }
        if ($filters['only_discount']) {
            $parts[] = 'از بین کالاهای تخفیف‌دار';
        }
        if ($filters['featured']) {
            $parts[] = 'از منتخب‌های نوا شاپ';
        }
        if ($filters['max_price'] !== null) {
            $parts[] = 'تا سقف ' . Fa::money($filters['max_price']);
        }
        if ($filters['min_price'] !== null) {
            $parts[] = 'بالای ' . Fa::money($filters['min_price']);
        }
        if ($filters['sort'] === 'best-selling') {
            $parts[] = 'پرفروش‌ترین‌ها';
        }
        if ($filters['sort'] === 'price-asc' && $filters['max_price'] === null) {
            $parts[] = 'ارزان‌ترین‌ها';
        }

        $what = $parts === [] ? 'این‌ها رو پیدا کردم' : implode(' ', $parts) . ' این‌ها رو پیدا کردم';

        return $what . ' (' . Fa::digits($count) . ' پیشنهاد برتر).';
    }

    /**
     * Query real products for the filters: keyword relevance in PHP (so
     * ZWNJ/spacing differences still match), in-stock first.
     *
     * @param  Filters  $filters
     * @return Collection<int,Product>
     */
    private function search(array $filters): Collection
    {
        $query = Product::with('category');

        if ($filters['category'] !== null) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category']));
        }
        if ($filters['max_price'] !== null) {
            $query->where('price', '<=', $filters['max_price']);
        }
        if ($filters['min_price'] !== null) {
            $query->where('price', '>=', $filters['min_price']);
        }
        if ($filters['only_discount']) {
            $query->discounted();
        }
        if ($filters['featured']) {
            $query->featured();
        }
        if ($filters['in_stock']) {
            $query->where('stock', '>', 0);
        }
        if (! empty($filters['exclude_id'])) {
            $query->where('id', '!=', $filters['exclude_id']);
        }

        $tokens = $filters['q'] !== null ? $this->tokens($filters['q']) : [];

        if ($tokens !== []) {
            $query->where(function ($q) use ($tokens) {
                foreach ($tokens as $token) {
                    $q->orWhere('name', 'like', "%{$token}%")
                        ->orWhere('description', 'like', "%{$token}%")
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$token}%"));
                }
            });
        }

        $products = $query->get();

        if ($tokens !== []) {
            $products = $products
                ->map(fn (Product $p) => ['product' => $p, 'score' => $this->relevance($p, $tokens)])
                ->filter(fn (array $row) => $row['score'] > 0)
                ->sortByDesc('score')
                ->map(fn (array $row) => $row['product'])
                ->values();
        }

        $products = $this->sortProducts($products, $filters['sort'], $tokens !== []);

        // In-stock products always come first.
        $products = $products->sortByDesc(fn (Product $p) => $p->stock > 0 ? 1 : 0)->values();

        return $products->take(self::MAX_CARDS)->values();
    }

    /** Closest alternatives when a search comes up empty. */
    private function alternatives(array $filters): Collection
    {
        $relaxed = $filters;
        $relaxed['max_price'] = null;
        $relaxed['min_price'] = null;
        $relaxed['sort'] = $filters['sort'] ?? 'price-asc';

        $found = $this->search($relaxed);
        if ($found->isNotEmpty()) {
            return $found;
        }

        // Drop the keywords too; cheapest first when a budget was the issue.
        $relaxed['q'] = null;
        $relaxed['sort'] = $filters['max_price'] !== null ? 'price-asc' : 'best-selling';
        $found = $this->search($relaxed);
        if ($found->isNotEmpty()) {
            return $found;
        }

        return Product::with('category')->discounted()->where('stock', '>', 0)
            ->orderByDesc('sales_count')->take(self::MAX_CARDS)->get();
    }

    private function sortProducts(Collection $products, ?string $sort, bool $hasKeywords): Collection
    {
        return match ($sort) {
            'price-asc' => $products->sortBy('price')->values(),
            'price-desc' => $products->sortByDesc('price')->values(),
            'best-selling' => $products->sortByDesc('sales_count')->values(),
            'rating' => $products->sortByDesc('rating')->values(),
            'discount' => $products->sortByDesc(fn (Product $p) => $p->discount_percent ?? 0)->values(),
            'newest' => $products->sortByDesc('id')->values(),
            default => $hasKeywords
                ? $products
                : $products->sortByDesc('sales_count')->values(),
        };
    }

    /** Keyword relevance: name hits weigh most, then category, then description. */
    private function relevance(Product $product, array $tokens): int
    {
        $name = $this->normalize($product->name);
        $description = $this->normalize($product->description ?? '');
        $category = $this->normalize($product->category?->name ?? '');

        $score = 0;
        foreach ($tokens as $token) {
            if (str_contains($name, $token)) {
                $score += 10;
            }
            if (str_contains($category, $token)) {
                $score += 4;
            }
            if (str_contains($description, $token)) {
                $score += 2;
            }
        }

        return $score;
    }

    /** Best-matching product named in the message, if the match is strong. */
    private function namedProduct(string $text): ?Product
    {
        $best = null;
        $bestScore = 0;

        foreach (Product::with('category')->get() as $product) {
            $nameTokens = array_filter(
                $this->tokens($this->normalize($product->name)),
                fn (string $t) => mb_strlen($t) >= 3 && ! in_array($t, ['نوا', 'پرو'], true),
            );
            $score = 0;
            foreach ($nameTokens as $token) {
                if (str_contains($text, $token)) {
                    $score++;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $product;
            }
        }

        return $bestScore >= 2 ? $best : null;
    }

    private function namedProductReply(Product $product, bool $asksPrice, array $previous): array
    {
        $stockText = $product->stock > 0
            ? 'موجوده' . ($product->stock <= 10 ? '، ولی فقط ' . Fa::digits($product->stock) . ' عدد ازش مونده' : ' و در انبار داریمش')
            : 'فعلاً ناموجوده و تموم شده';

        $priceText = 'قیمتش ' . Fa::money($product->price) . ' هست'
            . ($product->discount_percent
                ? ' (با ' . Fa::digits($product->discount_percent) . '٪ تخفیف از ' . Fa::money($product->old_price) . ')'
                : '')
            . ' و می‌تونی در ۴ قسط بدون بهره‌ی ' . Fa::money((int) ceil($product->price / 4)) . ' هم بخریش';

        $reply = '«' . e($product->name) . '» ' . $stockText . '. ' . $priceText . '. برای خرید روی کارت زیر بزن:';

        $previous['last_ids'] = [$product->id];

        return $this->reply(
            $reply,
            $product->stock > 0
                ? ['همین رو به سبد اضافه کن', 'کد تخفیف دارید؟', 'هزینه‌ی ارسال چقدره؟']
                : ['مشابه این‌ها رو نشون بده', 'تخفیف‌دارها رو نشون بده'],
            collect([$product]),
            $previous,
        );
    }

    // ------------------------------------------------------------------ parsing

    /** Normalise Persian/Arabic characters and digits for matching. */
    public function normalize(string $text): string
    {
        $text = strtr($text, [
            'ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ؤ' => 'و', 'إ' => 'ا',
            'أ' => 'ا', 'آ' => 'ا', 'ى' => 'ی', 'ئ' => 'ی', 'ۀ' => 'ه',
            '‌' => ' ', 'ـ' => '', 'ٰ' => '',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '٫' => '.', '٬' => '', ',' => '', '،' => ' ',
            '؟' => ' ', '?' => ' ', '!' => ' ', '؛' => ' ', ':' => ' ',
        ]);

        // Strip Arabic diacritics.
        $text = preg_replace('/[\x{064B}-\x{0652}]/u', '', $text) ?? $text;
        $text = mb_strtolower($text);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Canonicalise synonyms, mixed-English words and common typos:
     * «هندزفری ارزون» -> «ایربادز ارزان», «headphones under 5 million»
     * -> «هدفون زیر 5 میلیون», «هدقون» -> «هدفون».
     */
    private function canonicalize(string $text): string
    {
        // Colloquial phrases first (longest match wins).
        $phrases = self::COLLOQUIAL_PHRASES;
        uksort($phrases, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));
        $padded = ' ' . $text . ' ';
        foreach ($phrases as $phrase => $replacement) {
            $padded = str_replace(' ' . $phrase . ' ', ' ' . $replacement . ' ', $padded);
        }
        $text = trim(preg_replace('/\s+/u', ' ', $padded) ?? $padded);

        $dictionary = self::TYPO_DICTIONARY;
        foreach (Product::pluck('name') as $name) {
            foreach ($this->tokens($this->normalize($name)) as $word) {
                if (mb_strlen($word) >= 4) {
                    $dictionary[] = $word;
                }
            }
        }
        $dictionary = array_values(array_unique($dictionary));
        $protected = array_flip(array_merge(self::PROTECTED_WORDS, $dictionary, array_keys(self::NUMBER_WORDS)));

        $out = [];
        foreach (explode(' ', $text) as $token) {
            if ($token === '') {
                continue;
            }
            if (isset(self::ENGLISH_WORDS[$token])) {
                $mapped = self::ENGLISH_WORDS[$token];
                if ($mapped !== '') {
                    $out[] = $mapped;
                }
                continue;
            }
            if (isset(self::SYNONYMS[$token])) {
                $out[] = self::SYNONYMS[$token];
                continue;
            }
            if (isset(self::COLLOQUIAL_WORDS[$token])) {
                $mapped = self::COLLOQUIAL_WORDS[$token];
                if ($mapped !== '') {
                    $out[] = $mapped;
                }
                continue;
            }
            // Stretched letters («هدفووون», «سلااام»): collapse repeats when
            // the collapsed form is a known word.
            if (preg_match('/(.)\1/u', $token) === 1) {
                $collapsed = preg_replace('/(.)\1+/u', '$1', $token) ?? $token;
                if ($collapsed !== $token
                    && (isset($protected[$collapsed]) || isset(self::SYNONYMS[$collapsed]))) {
                    $out[] = self::SYNONYMS[$collapsed] ?? $collapsed;
                    continue;
                }
            }
            $out[] = $this->correctTypo($token, $dictionary, $protected);
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $out)) ?? implode(' ', $out));
    }

    /**
     * Fix a token one edit away from exactly one dictionary word (two
     * edits for long words). Known/protected words, numbers and prefixed
     * forms («هدفونها») are left alone.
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
                $best = null;
            }
        }

        return $bestDistance <= $maxDistance && $best !== null ? $best : $token;
    }

    /**
     * Multibyte Damerau–Levenshtein distance (optimal string alignment):
     * a swapped pair of letters («هدوفن») counts as one edit.
     */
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
     * Parse a budget from the message.
     *
     * @return array{0:?int,1:?int} [min_price, max_price]
     */
    private function parseBudget(string $text): array
    {
        $amounts = $this->amountsIn($text);
        if ($amounts === []) {
            return [null, null];
        }

        // «بین ۱ تا ۳ میلیون» — a range.
        if (str_contains($text, 'بین') && count($amounts) >= 2) {
            return [min($amounts), max($amounts)];
        }

        $amount = $amounts[0];

        if ($this->contains($text, ['بالای', 'بیشتر از', 'حداقل', 'به بالا', 'از این بیشتر', 'گران تر از'])) {
            return [$amount, null];
        }

        // «زیر / تا / حداکثر / کمتر از / بودجه‌م …» and a bare amount with a
        // shopping verb are all treated as a ceiling.
        return [null, $amount];
    }

    /**
     * All money amounts mentioned in the text, in Toman.
     * Handles «۵۰۰ هزار», «۲ میلیون», «۱٫۵ میلیون», «پانصد هزار تومان»,
     * «۲ میلیون و ۵۰۰ هزار» and bare large numbers («زیر 500000»).
     *
     * @return array<int,int>
     */
    private function amountsIn(string $text): array
    {
        $multipliers = ['میلیارد' => 1_000_000_000, 'میلیون' => 1_000_000, 'هزار' => 1_000];
        $wordPattern = implode('|', array_map(
            fn (string $w) => preg_quote($w, '/'),
            array_keys(self::NUMBER_WORDS),
        ));
        $valueOf = fn (string $raw): float => is_numeric($raw)
            ? (float) $raw
            : (float) (self::NUMBER_WORDS[$raw] ?? 0);

        // Range with a shared unit: «بین ۱ تا ۳ میلیون» / «بین یک تا سه میلیون».
        if (preg_match('/بین\s+(\d+(?:\.\d+)?|' . $wordPattern . ')\s+تا\s+(\d+(?:\.\d+)?|' . $wordPattern . ')\s*(میلیارد|میلیون|هزار)/u', $text, $m) === 1) {
            return [
                (int) round($valueOf($m[1]) * $multipliers[$m[3]]),
                (int) round($valueOf($m[2]) * $multipliers[$m[3]]),
            ];
        }

        $parts = [];
        $rest = $text;

        // Compound word amounts: «بیست و پنج میلیون» = 25 million.
        $tens = ['بیست' => 20, 'سی' => 30, 'چهل' => 40, 'پنجاه' => 50, 'شصت' => 60,
            'هفتاد' => 70, 'هشتاد' => 80, 'نود' => 90];
        $ones = ['یک' => 1, 'یه' => 1, 'دو' => 2, 'سه' => 3, 'چهار' => 4, 'پنج' => 5,
            'شش' => 6, 'هفت' => 7, 'هشت' => 8, 'نه' => 9];
        $rest = preg_replace_callback(
            '/(' . implode('|', array_keys($tens)) . ')\s+و\s+(' . implode('|', array_keys($ones)) . ')\s*(میلیارد|میلیون|هزار)/u',
            function (array $m) use (&$parts, $tens, $ones, $multipliers) {
                $parts[] = (int) round(($tens[$m[1]] + $ones[$m[2]]) * $multipliers[$m[3]]);

                return ' ';
            },
            $rest,
        ) ?? $rest;

        // «یک و نیم میلیون» / «۲ و نیم میلیون» and «دو میلیون و نیم».
        $rest = preg_replace_callback(
            '/(\d+(?:\.\d+)?|' . $wordPattern . ')\s+و\s+نیم\s*(میلیارد|میلیون|هزار)/u',
            function (array $m) use (&$parts, $valueOf, $multipliers) {
                $parts[] = (int) round(($valueOf($m[1]) + 0.5) * $multipliers[$m[2]]);

                return ' ';
            },
            $rest,
        ) ?? $rest;
        $rest = preg_replace_callback(
            '/(\d+(?:\.\d+)?|' . $wordPattern . ')\s*(میلیارد|میلیون|هزار)\s+و\s+نیم(?![\p{Arabic}])/u',
            function (array $m) use (&$parts, $valueOf, $multipliers) {
                $parts[] = (int) round(($valueOf($m[1]) + 0.5) * $multipliers[$m[2]]);

                return ' ';
            },
            $rest,
        ) ?? $rest;

        // Plain number/word + unit («۵۰۰ هزار», «پانصد هزار», «۲ میلیون و ۵۰۰ هزار»).
        $pattern = '/(\d+(?:\.\d+)?|' . $wordPattern . ')\s*(میلیارد|میلیون|هزار)/u';
        if (preg_match_all($pattern, $rest, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $parts[] = (int) round($valueOf($match[1]) * $multipliers[$match[2]]);
            }
        }

        if ($parts !== []) {
            // A compound amount is one budget; a range keeps both ends apart
            // only when «بین … تا …» is present (handled above / by count).
            if (str_contains($text, 'بین') && count($parts) >= 2) {
                return $parts;
            }

            return [array_sum($parts)];
        }

        // Bare large numbers: «زیر 500000 تومان».
        $amounts = [];
        if (preg_match_all('/\b(\d{5,})\b/', $text, $matches)) {
            foreach ($matches[1] as $number) {
                $amounts[] = (int) $number;
            }
        }

        return $amounts;
    }

    private function detectCategory(string $text): ?string
    {
        foreach (Category::all() as $category) {
            if (str_contains($text, $this->normalize($category->name))) {
                return $category->slug;
            }
        }

        foreach (self::CATEGORY_ALIASES as $slug => $aliases) {
            foreach ($aliases as $alias) {
                // Word-boundary match so «مد» does not fire inside «مدل».
                $pattern = '/(?<!\S)' . preg_quote($this->normalize($alias), '/') . '(?!\S)/u';
                if (preg_match($pattern, $text) === 1) {
                    return $slug;
                }
            }
        }

        return null;
    }

    /**
     * Product keywords: message tokens minus stopwords, budget fragments,
     * category names and intent words.
     *
     * @return array<int,string>
     */
    private function extractKeywords(string $text): array
    {
        $clean = $text;

        // Remove budget fragments so their words don't become keywords.
        $clean = preg_replace('/\d+(?:\.\d+)?\s*(میلیارد|میلیون|هزار|تومان|تومن)?/u', ' ', $clean) ?? $clean;

        $removePhrases = array_merge(self::STOPWORDS, [
            'تخفیف دارها', 'پرفروش ترین ها', 'پرفروشترین ها', 'ارزان ترین ها',
            'ارزانترین ها', 'گران ترین ها', 'جدیدترین ها', 'کالاهای', 'محصولات',
            'نشونم بده', 'نشانم بده', 'میخوام بخرم', 'دنبالشم', 'هستن', 'چیا',
            'چی هست', 'رو نشون', 'ها رو', 'ترش کن', 'تر کن',
        ]);
        foreach (self::CATEGORY_ALIASES as $aliases) {
            $removePhrases = array_merge($removePhrases, $aliases);
        }
        foreach (Category::pluck('name') as $name) {
            $removePhrases[] = $name;
        }
        // Longest phrases first so «مد و پوشاک» goes before «مد».
        usort($removePhrases, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));
        foreach ($removePhrases as $phrase) {
            $pattern = '/(?<!\S)' . preg_quote($this->normalize($phrase), '/') . '(?!\S)/u';
            $clean = preg_replace($pattern, ' ', $clean) ?? $clean;
        }

        $keywords = [];
        foreach ($this->tokens($clean) as $token) {
            if (mb_strlen($token) < 2 || is_numeric($token)) {
                continue;
            }
            if (isset(self::NUMBER_WORDS[$token])) {
                continue;
            }
            // Light stemming: «هدفونها» / «کفشهای» -> «هدفون» / «کفش».
            foreach (['های', 'ها'] as $suffix) {
                if (mb_strlen($token) > mb_strlen($suffix) + 2 && str_ends_with($token, $suffix)) {
                    $token = mb_substr($token, 0, -mb_strlen($suffix));
                    break;
                }
            }
            $keywords[] = $token;
        }

        // Everyday synonyms shoppers use for catalogue words.
        $synonyms = [
            'هندزفری' => 'ایربادز', 'موبایل' => 'گوشی', 'کتانی' => 'کفش',
            'کیف' => 'کوله', 'نوت' => 'لپ', 'بوک' => 'تاپ', 'پرفیوم' => 'عطر',
            'کرم' => 'سرم', 'آباژور' => 'چراغ',
        ];
        $keywords = array_map(fn (string $k) => $synonyms[$k] ?? $k, $keywords);

        return array_values(array_unique(array_slice($keywords, 0, 4)));
    }

    /** Whether any catalogue product matches the keyword tokens at all. */
    private function keywordsMatchAny(string $q): bool
    {
        $tokens = $this->tokens($q);

        return Product::query()->where(function ($query) use ($tokens) {
            foreach ($tokens as $token) {
                $query->orWhere('name', 'like', "%{$token}%")
                    ->orWhere('description', 'like', "%{$token}%");
            }
        })->exists();
    }

    /** @return array<int,string> */
    private function tokens(string $text): array
    {
        return array_values(array_filter(explode(' ', trim($text)), fn (string $t) => $t !== ''));
    }

    private function contains(string $text, array $needles): bool
    {
        $compact = str_replace(' ', '', $text);
        foreach ($needles as $needle) {
            $needle = $this->normalize($needle);
            if (str_contains($text, $needle)
                || str_contains($compact, str_replace(' ', '', $needle))) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------ filters

    /** @return Filters */
    private function emptyFilters(): array
    {
        return [
            'q' => null,
            'category' => null,
            'max_price' => null,
            'min_price' => null,
            'only_discount' => false,
            'featured' => false,
            'in_stock' => false,
            'sort' => null,
            'last_ids' => [],
            'exclude_id' => null,
            'prefs' => [
                'max_price' => null,
                'category' => null,
                'only_discount' => false,
                'sort' => null,
            ],
        ];
    }

    /**
     * Whitelist and type-cast filters echoed back by the client.
     *
     * @param  array<string,mixed>  $filters
     * @return Filters
     */
    public function sanitizeFilters(array $filters): array
    {
        $clean = $this->emptyFilters();

        if (isset($filters['q']) && is_string($filters['q'])) {
            $q = trim(mb_substr($this->normalize($filters['q']), 0, 100));
            $clean['q'] = $q !== '' ? $q : null;
        }
        if (isset($filters['category']) && is_string($filters['category'])
            && Category::where('slug', $filters['category'])->exists()) {
            $clean['category'] = $filters['category'];
        }
        foreach (['max_price', 'min_price'] as $key) {
            if (isset($filters[$key]) && is_numeric($filters[$key])) {
                $value = (int) $filters[$key];
                $clean[$key] = $value > 0 ? min($value, 10_000_000_000) : null;
            }
        }
        foreach (['only_discount', 'featured', 'in_stock'] as $key) {
            $clean[$key] = filter_var($filters[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
        }
        if (isset($filters['sort']) && in_array($filters['sort'], [
            'price-asc', 'price-desc', 'best-selling', 'rating', 'discount', 'newest',
        ], true)) {
            $clean['sort'] = $filters['sort'];
        }
        if (isset($filters['last_ids']) && is_array($filters['last_ids'])) {
            $clean['last_ids'] = array_slice(
                array_values(array_filter(array_map('intval', $filters['last_ids']))),
                0,
                3,
            );
        }
        if (isset($filters['exclude_id']) && is_numeric($filters['exclude_id'])) {
            $clean['exclude_id'] = (int) $filters['exclude_id'];
        }
        if (isset($filters['prefs']) && is_array($filters['prefs'])) {
            $prefs = $filters['prefs'];
            if (isset($prefs['max_price']) && is_numeric($prefs['max_price']) && (int) $prefs['max_price'] > 0) {
                $clean['prefs']['max_price'] = min((int) $prefs['max_price'], 10_000_000_000);
            }
            if (isset($prefs['category']) && is_string($prefs['category'])
                && Category::where('slug', $prefs['category'])->exists()) {
                $clean['prefs']['category'] = $prefs['category'];
            }
            $clean['prefs']['only_discount'] = filter_var($prefs['only_discount'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (isset($prefs['sort']) && in_array($prefs['sort'], [
                'price-asc', 'price-desc', 'best-selling', 'rating', 'discount', 'newest',
            ], true)) {
                $clean['prefs']['sort'] = $prefs['sort'];
            }
        }

        return $clean;
    }

    // ------------------------------------------------------------------ output

    /**
     * @param  array<int,string>  $suggestions
     * @param  Collection<int,Product>|null  $products
     * @param  Filters|null  $filters
     * @param  array<int,array{label:string,url:string}>  $links
     * @param  array<string,mixed>  $extra
     * @return array<string,mixed>
     */
    private function reply(
        string $reply,
        array $suggestions,
        ?Collection $products = null,
        ?array $filters = null,
        array $links = [],
        array $extra = [],
    ): array {
        if ($this->truncated) {
            $this->truncated = false;
            $reply .= "\n(پیامت طولانی بود؛ بخش اولش تا ۵۰۰ نویسه رو خوندم.)";
        }

        return array_merge([
            'reply' => $reply,
            'suggestions' => array_slice(array_values($suggestions), 0, 4),
            'cards' => ($products ?? collect())->map(fn (Product $p) => $this->card($p))->all(),
            'links' => $links,
            'filters' => $filters ?? $this->emptyFilters(),
            'intent' => $this->intent,
            'stage' => $this->stageForIntent($this->intent),
            'ask_rating' => $this->askRating,
        ], $extra);
    }

    /** Conversation stage, so the client can style/order quick-reply chips. */
    private function stageForIntent(string $intent): string
    {
        return match (true) {
            in_array($intent, ['greeting', 'thanks', 'goodbye', 'rating'], true) => 'start',
            in_array($intent, ['search', 'similar', 'named_product', 'detail'], true) => 'search',
            in_array($intent, ['action_cart', 'cart_view', 'cart_help'], true) => 'cart',
            in_array($intent, ['coupon', 'coupon_applied', 'coupon_invalid', 'coupon_removed', 'wheel'], true) => 'coupon',
            str_starts_with($intent, 'tracking') => 'tracking',
            $intent === 'preference' => 'preference',
            $intent === 'handoff' => 'handoff',
            $intent === 'clarify' => 'clarify',
            $intent === 'multi' => 'multi',
            in_array($intent, ['fallback', 'gibberish'], true) => 'fallback',
            default => 'info',
        };
    }

    /** @return array<string,mixed> */
    private function card(Product $product): array
    {
        $actions = [[
            'label' => 'مشاهده‌ی کالا',
            'url' => route('products.show', $product),
            'method' => 'GET',
            'kind' => 'view',
        ]];
        $actions[] = $product->stock > 0
            ? [
                'label' => 'افزودن به سبد',
                'url' => route('cart.add', $product),
                'method' => 'POST',
                'kind' => 'add_to_cart',
            ]
            : [
                'label' => 'ناموجود',
                'url' => route('products.show', $product),
                'method' => 'GET',
                'kind' => 'out_of_stock',
                'disabled' => true,
            ];
        $actions[] = [
            'label' => 'علاقه‌مندی',
            'url' => route('wishlist.toggle', $product),
            'method' => 'POST',
            'kind' => 'favorite',
        ];
        $actions[] = [
            'label' => 'مقایسه',
            'url' => route('compare.toggle', $product),
            'method' => 'POST',
            'kind' => 'compare',
        ];

        return [
            'id' => $product->id,
            'title' => $product->name,
            'subtitle' => ($product->category?->name ?? '')
                . ' • امتیاز ' . Fa::rating($product->rating)
                . ($product->stock > 0 ? ' • موجود' : ' • ناموجود'),
            'price' => Fa::money($product->price),
            'price_amount' => $product->price,
            'old_price' => $product->old_price ? Fa::money($product->old_price) : null,
            'discount_percent' => $product->discount_percent,
            'image' => $product->image,
            'url' => route('products.show', $product),
            'actions' => $actions,
        ];
    }
}
