<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use App\Models\Stores;
use App\Models\StoreServices;
use App\Models\StoreUser;
use App\Models\Coupons;

class AdminMasterController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {

    }

    /**
     * Shop pages.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function store_images(Request $request)
    {
        $company_id = $request->input('company_id');

        $user = Auth::guard('admin_user')->user(); //ユーザー情報

        $query = Stores::query();

        if ($company_id !== null && $company_id !== '') {
            $query->where('company_id', $company_id);
        }

        $stores = $query->where('image', '!=', '')->where('image', '!=', null)->orderByDesc('id')->paginate(50)->withQueryString();

        return view('admin.master.store_images', compact('user', 'stores'));
    }

    public function store_images_delete(Request $request)
    {
        $user = Auth::guard('admin_user')->user(); //ユーザー情報
        $request = $request->all();

        if (isset($request['d_type']) && $request['d_type'] == 'store') {
            $store_data = Stores::where('id', $request['id'])->first();

            if ($store_data) {
                $update['image'] = '';
                $update['updated_by'] = $user->id;
                Stores::where('id', $store_data->id)->update($update);
    
                if ($store_data->image && File::exists('assets/images/'. $store_data->image)) {
                    File::delete('assets/images/'. $store_data->image);
                }
            }
        }

        return redirect('/admin/store_images');

    }

    public function coupon_images(Request $request)
    {
        $coupon_code = $request->input('coupon_code');
        $company_id = $request->input('company_id');

        $user = Auth::guard('admin_user')->user(); //ユーザー情報

        $query = Coupons::query();

        if ($coupon_code !== null && $coupon_code !== '') {
            $query->where('coupon_code', $coupon_code);
        }

        if ($company_id !== null && $company_id !== '') {
            $query->where('company_id', $company_id);
        }

        $columns = ['img_url', 'img_url_2', 'img_url_3', 'img_url_4', 'img_url_5'];
        $query->where(function ($q) use ($columns) {
            foreach ($columns as $col) {
                $q->orWhere(function ($sub) use ($col) {
                    $sub->whereNotNull($col)->where($col, '!=', '');
                });
            }
        });

        $coupons = $query->orderByDesc('id')->paginate(50)->withQueryString();

        return view('admin.master.coupon_images', compact('user', 'coupons'));
    }

    public function coupon_images_delete(Request $request)
    {
        $validated = $request->validate([
            'd_type' => ['required', 'in:store,coupon'],
            'id' => ['required', 'integer'],
            'img_column' => ['nullable', 'string'],
        ]);
        $admin = Auth::guard('admin_user')->user(); //ユーザー情報
        $stores = Stores::select()->get(); //stores情報
        $coupons = Coupons::select()->get();
        $request = $request->all();

        $allowedCouponColumns = ['img_url', 'img_url_2', 'img_url_3', 'img_url_4', 'img_url_5'];

        if ($validated['d_type'] === 'coupon') {
            $column = $validated['img_column'] ?? 'img_url';

            if (!in_array($column, $allowedCouponColumns, true)) {
                abort(400, '不正な画像カラムです。');
            }

            $couponData = Coupons::find($validated['id']);

            if ($couponData) {
                $oldImage = $couponData->{$column};

                $couponData->update([
                    $column => '',
                    'updated_by' => $admin->id,
                ]);

                if ($oldImage) {
                    $path = public_path('assets/images/' . basename($oldImage));
                    if (File::exists($path)) {
                        File::delete($path);
                    }
                }
            }
        }

        return redirect('/admin/coupon_images');

    }

}
