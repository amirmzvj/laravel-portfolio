<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Compare;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function index(): View
    {
        return view('compare.index', ['products' => Compare::products()]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $result = Compare::toggle($product->id);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'active' => Compare::contains($product->id),
                'message' => $result['message'],
            ]);
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function remove(Product $product): RedirectResponse
    {
        Compare::remove($product->id);

        return back()->with('success', 'کالا از مقایسه حذف شد.');
    }

    public function clear(): RedirectResponse
    {
        Compare::clear();

        return back()->with('success', 'فهرست مقایسه پاک شد.');
    }
}
