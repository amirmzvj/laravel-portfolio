<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\PriceEstimator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstimateController extends Controller
{
    /** «ملکت چقدر می‌ارزه؟» — price estimation form + result. */
    public function __invoke(Request $request): View
    {
        $neighborhoods = PriceEstimator::neighborhoodStats();
        $overallAvg = PriceEstimator::overallAvgPerMeter();
        $result = null;
        $input = null;

        if ($request->filled(['neighborhood', 'area'])) {
            $input = $request->validate([
                'neighborhood' => ['required', 'string', 'max:100'],
                'area' => ['required', 'integer', 'min:20', 'max:5000'],
                'rooms' => ['nullable', 'integer', 'min:0', 'max:20'],
                'year_built' => ['nullable', 'integer', 'min:1300', 'max:1410'],
                'type' => ['nullable', 'string', 'in:' . implode(',', array_keys(Property::TYPES))],
            ], [
                'neighborhood.required' => 'محله را انتخاب کنید.',
                'area.required' => 'متراژ ملک را وارد کنید.',
                'area.min' => 'متراژ باید دست‌کم ۲۰ متر باشد.',
                'area.max' => 'متراژ واردشده بیش از حد بزرگ است.',
                'rooms.max' => 'تعداد اتاق خواب معتبر نیست.',
                'year_built.min' => 'سال ساخت را به شمسی وارد کنید؛ مثلاً ۱۴۰۰.',
                'year_built.max' => 'سال ساخت معتبر نیست.',
            ]);

            $result = PriceEstimator::estimate(
                $input['neighborhood'],
                (int) $input['area'],
                (int) ($input['rooms'] ?? 2),
                isset($input['year_built']) ? (int) $input['year_built'] : null,
                $input['type'] ?? 'apartment',
            );
        }

        return view('estimate', compact('neighborhoods', 'overallAvg', 'result', 'input'));
    }
}
