<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Cart;
use App\Support\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(): RedirectResponse|View
    {
        if (Cart::count() === 0) {
            return redirect()->route('cart.index')
                ->with('error', 'سبد خرید شما خالی است.');
        }

        return view('checkout.index', [
            'lines' => Cart::lines(),
            'total' => Cart::total(),
            'discount' => Cart::discount(),
            'coupon' => Coupon::applied(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (Cart::count() === 0) {
            return redirect()->route('cart.index')
                ->with('error', 'سبد خرید شما خالی است.');
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'customer_name.required' => 'نام و نام خانوادگی را وارد کنید.',
            'customer_name.min' => 'نام واردشده خیلی کوتاه است.',
            'phone.required' => 'شماره موبایل را وارد کنید.',
            'phone.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'address.required' => 'نشانی پستی را وارد کنید.',
            'address.min' => 'نشانی را کامل‌تر وارد کنید.',
        ]);

        $lines = Cart::lines();

        foreach ($lines as $line) {
            if ($line['quantity'] > $line['product']->stock) {
                return back()->withInput()
                    ->with('error', 'موجودی «' . $line['product']->name . '» کافی نیست؛ تعداد را در سبد کم کنید.');
            }
        }

        $discount = Cart::discount();
        $coupon = $discount > 0 ? Coupon::applied() : null;

        $order = DB::transaction(function () use ($validated, $lines, $discount, $coupon) {
            $order = Order::create([
                ...$validated,
                'total' => (int) $lines->sum('subtotal') - $discount,
                'status' => Order::STATUS_PENDING,
                'coupon_code' => $coupon,
                'discount' => $discount,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'quantity' => $line['quantity'],
                    'price' => $line['product']->price,
                ]);
                $line['product']->decrement('stock', $line['quantity']);
                $line['product']->increment('sales_count', $line['quantity']);
            }

            return $order;
        });

        Cart::clear();

        return redirect()->route('checkout.success', $order)
            ->with('success', 'سفارش شما با موفقیت ثبت شد.');
    }

    public function success(Order $order): View
    {
        $order->load('items.product');

        return view('checkout.success', compact('order'));
    }
}
