<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function index(): View
    {
        return view('orders.track', ['order' => null, 'searched' => false]);
    }

    public function search(Request $request): View
    {
        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
        ], [
            'order_code.required' => 'کد سفارش را وارد کنید.',
            'phone.required' => 'شماره موبایل را وارد کنید.',
        ]);

        $code = (int) self::latinDigits($validated['order_code']);
        $phone = self::latinDigits($validated['phone']);

        $order = Order::with('items.product')
            ->whereKey($code)
            ->where('phone', $phone)
            ->first();

        if (! $order) {
            return view('orders.track', ['order' => null, 'searched' => true])
                ->with('error', 'سفارشی با این کد و شماره موبایل پیدا نشد؛ اطلاعات را دوباره بررسی کنید.');
        }

        return view('orders.track', ['order' => $order, 'searched' => true]);
    }

    private static function latinDigits(string $value): string
    {
        return strtr(trim($value), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ' ' => '', '-' => '',
        ]);
    }
}
