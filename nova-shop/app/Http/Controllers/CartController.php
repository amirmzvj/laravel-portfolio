<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use App\Support\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $lines = Cart::lines();
        $total = Cart::total();
        $discount = Cart::discount();
        $payable = $total - $discount;
        $remainingForFreeShipping = max(0, 500_000 - $payable);

        // Suggested add-ons: when close to free shipping, products that get
        // the cart over the threshold come first (cheapest of those first).
        $inCartIds = $lines->pluck('product.id');
        $suggestions = Product::with('category')
            ->whereNotIn('id', $inCartIds)
            ->where('stock', '>', 0)
            ->get()
            ->sortBy(function (Product $product) use ($remainingForFreeShipping) {
                if ($remainingForFreeShipping > 0 && $product->price >= $remainingForFreeShipping) {
                    return [0, $product->price];
                }

                return [1, -$product->sales_count];
            })
            ->take(4)
            ->values();

        return view('cart.index', [
            'lines' => $lines,
            'total' => $total,
            'discount' => $discount,
            'coupon' => Coupon::applied(),
            'suggestions' => $suggestions,
            'remainingForFreeShipping' => $remainingForFreeShipping,
        ]);
    }

    public function add(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ], [
            'quantity.integer' => 'تعداد باید عدد باشد.',
            'quantity.min' => 'تعداد نمی‌تواند کمتر از یک باشد.',
            'quantity.max' => 'تعداد انتخابی بیش از حد مجاز است.',
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $inCart = Cart::items()[$product->id] ?? 0;

        if ($product->stock <= 0) {
            return $this->addError($request, 'این کالا فعلاً ناموجود است.');
        }
        if ($inCart + $quantity > $product->stock) {
            return $this->addError($request, 'تعداد درخواستی از موجودی کالا بیشتر است.');
        }

        Cart::add($product->id, $quantity);
        $message = '«' . $product->name . '» به سبد خرید اضافه شد.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'cart_count' => Cart::count(),
                'cart_count_fa' => \App\Support\Fa::digits(Cart::count()),
            ]);
        }

        return back()->with('success', $message);
    }

    private function addError(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
                'cart_count' => Cart::count(),
                'cart_count_fa' => \App\Support\Fa::digits(Cart::count()),
            ], 422);
        }

        return back()->with('error', $message);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['integer', 'min:0', 'max:99'],
        ], [
            'quantities.required' => 'تعدادی برای به‌روزرسانی ارسال نشده است.',
            'quantities.*.integer' => 'تعداد باید عدد باشد.',
            'quantities.*.min' => 'تعداد نمی‌تواند منفی باشد.',
        ]);

        $products = Product::whereIn('id', array_keys($validated['quantities']))->get()->keyBy('id');

        foreach ($validated['quantities'] as $productId => $quantity) {
            $product = $products->get((int) $productId);
            if (! $product) {
                Cart::remove((int) $productId);
                continue;
            }
            Cart::set($product->id, min((int) $quantity, $product->stock));
        }

        return back()->with('success', 'سبد خرید به‌روزرسانی شد.');
    }

    public function remove(Product $product): RedirectResponse
    {
        Cart::remove($product->id);

        return back()->with('success', 'کالا از سبد خرید حذف شد.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:30'],
        ], [
            'coupon_code.required' => 'کد تخفیف را وارد کنید.',
        ]);

        $code = Coupon::normalize($validated['coupon_code']);
        $error = Coupon::errorFor($code, Cart::total());

        if ($error !== null) {
            return back()->with('error', $error);
        }

        Coupon::apply($code);

        return back()->with('success', 'کد تخفیف «' . $code . '» با موفقیت اعمال شد.');
    }

    public function removeCoupon(): RedirectResponse
    {
        Coupon::remove();

        return back()->with('success', 'کد تخفیف حذف شد.');
    }
}
