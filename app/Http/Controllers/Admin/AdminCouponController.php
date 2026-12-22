<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Coupons;

class AdminCouponController extends Controller
{
    public function index(Request $request)
    {
        $coupon_name = $request->coupon_name;
        $coupon_code = $request->coupon_code;
        $coupons = Coupons::forManagement($request->status);

        if ($coupon_name) { $coupons->where('coupon_name', 'like', "%{$coupon_name}%"); }
        if ($coupon_code) { $coupons->where('coupon_code', 'like', "%{$coupon_code}%"); }

        $coupons = $coupons->orderByDesc('coupons.created_at')->paginate(50)->withQueryString();

        return view('admin.coupon.index', compact('coupons'));
    }

    public function detail(Request $request)
    {
        $coupon_data = Coupons::forManagement()->addSelect('coupon_categories.category_name')
            ->leftJoin('coupon_categories', 'coupons.category_id', '=', 'coupon_categories.id')
            ->where('coupons.id', $request->ci)->firstOrFail();
        $purchase_coupon_data = $coupon_data->purchaseRecords()->get();
        return view('admin.coupon.detail', compact('coupon_data', 'purchase_coupon_data') + $coupon_data->changeOptions());
    }

    public function delete(Request $request)
    {
        $id = $request->validate(['ci' => 'required|integer|min:1'])['ci'];
        $coupon = Coupons::whereKey($id)->firstOrFail();
        if (!$coupon->deleteIfAvailable()) {
            return redirect()->route('admin.coupon.detail', ['ci' => $id])
                ->with('coupon_error', '購入済みまたは決済手続き中のクーポンは削除できません。');
        }

        return redirect()->route('admin.coupon');
    }
}
