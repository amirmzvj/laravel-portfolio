<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('about');
    }

    public function contact(): View
    {
        return view('contact');
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^09\d{9}$/'],
            'message' => ['required', 'string', 'max:1000'],
        ], [
            'name.required' => 'نام و نام خانوادگی را وارد کنید.',
            'phone.required' => 'شماره موبایل را وارد کنید.',
            'phone.regex' => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'message.required' => 'متن پیام را بنویسید.',
        ]);

        Inquiry::create($data + ['property_id' => null]);

        return back()->with('success', 'پیام شما دریافت شد؛ به‌زودی پاسخ می‌دهیم.');
    }
}
