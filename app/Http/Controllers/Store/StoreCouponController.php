<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Coupons;
use App\Models\Stores;
use App\Models\StoreUser;
use App\Models\CouponCategories;
use App\Services\CouponCheckoutService;
use Carbon\Carbon;

class StoreCouponController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報
        $stores = Stores::select()->where('company_id', $user->company_id)->get(); //stores情報
        $categories = CouponCategories::where('company_id', $user->company_id)->get(); //分類情報

        $coupon_name = $request->coupon_name;
        $coupon_code = $request->coupon_code;
        $store_id = $request->store_name;
        $category = $request->category;

        $coupons = Coupons::forManagement($request->status)
            ->where('coupons.company_id', $user->company_id)->where('stores.company_id', $user->company_id);

        if ($coupon_name) { $coupons->where('coupon_name', 'like', "%{$coupon_name}%"); }
        if ($coupon_code) { $coupons->where('coupon_code', 'like', "%{$coupon_code}%"); }
        if ($store_id) { $coupons->where('store_id', $store_id); }
        if ($category) {
            $coupons->where('coupons.category_id', $category);
        }

        $coupons = $coupons->orderByDesc('coupons.created_at')->paginate(50)->withQueryString();

        return view('store.coupon.index', compact('user', 'stores', 'categories', 'coupons'));
    }

    public function create(Request $request)
    {
        $user = Auth::guard('store_user')->user();
        $minMinutes = 30;
        $formUrl = route('store.coupon.create');

        // 詳細からの再利用はPOSTで表示する。入力エラーの後も、同じ店舗アカウントの画像だけを引き継ぐ。
        $saving = $request->isMethod('post') && !$request->has('re_ci');
        $sourceId = $saving ? $request->input('image_re') : $request->input('re_ci', $request->old('image_re'));
        $source = null;
        if ($sourceId !== null && $sourceId !== '') {
            if (is_scalar($sourceId) && ctype_digit((string) $sourceId)) {
                $source = Coupons::where('company_id', $user->company_id)->whereKey($sourceId)->first();
            }
            if (!$source) {
                return redirect($formUrl)->withErrors(['images' => '再利用元のクーポンが見つかりません。画像を選び直してください。'])
                    ->withInput($request->except('image_re', 're_ci'));
            }
        }
        if (!$saving) {
            return $this->couponForm($user, $source ?? new Coupons(), false, $minMinutes);
        }

        $values = $this->couponValues($request, $user, $minMinutes, $formUrl);
        $images = $this->buildCouponImageArray($request, $source, $formUrl);
        $originalImages = $source ? $source->only(Coupons::IMAGE_FIELDS) : [];
        $created = false;
        try {
            $created = DB::transaction(function () use ($source, $originalImages, $user, $values, $images) {
                // 画像の準備中に再利用元が変更・削除されていないか、登録の直前に再確認する。
                if ($source) {
                    $current = Coupons::whereKey($source->id)->where('company_id', $user->company_id)
                        ->lockForUpdate()->first(Coupons::IMAGE_FIELDS);
                    if (!$current || $current->only(Coupons::IMAGE_FIELDS) !== $originalImages) {
                        return false;
                    }
                }
                //クーポン番号重複チェック
                $check_code = false;
                for ($check = 0; $check < 100; $check++) {
                    $create_coupon_code = 'CP'.random_int(1000000, 9999999);
                    if (!Coupons::where('coupon_code', $create_coupon_code)->lockForUpdate()->exists()) {
                        $check_code = true;
                        break;
                    }
                }
                if (!$check_code) {
                    throw new \RuntimeException('クーポンコードの発番に失敗しました。');
                }
                return Coupons::create($values + $images + [
                    'company_id' => $user->company_id,
                    'coupon_code' => $create_coupon_code,
                    'created_by' => $user->id,
                ])->exists;
            });
        } finally {
            if (!$created) {
                Coupons::deleteUnusedImages(array_diff($images, $originalImages));
            }
        }
        if (!$created) {
            return redirect($formUrl)->withErrors(['images' => '再利用元の画像が変更または削除されました。画像を選び直してください。'])
                ->withInput($request->except('image_re'));
        }
        return redirect()->route('store.coupon');
    }

    public function edit(Request $request)
    {
        $user = Auth::guard('store_user')->user();
        $minMinutes = 10;
        $id = $request->input('ci');
        abort_unless(is_scalar($id) && ctype_digit((string) $id), 404);
        $coupon = Coupons::where('company_id', $user->company_id)->whereKey($id)->firstOrFail();
        $saving = $request->isMethod('post') && $request->input('p_type') === 'edit';

        if ($saving) {
            app(CouponCheckoutService::class)->releaseExpired($coupon->id);
        }
        // 掲載前の枠だけ編集できる。古い画面からの送信でも画像を保存する前にチェックする。
        if ($coupon->expire_start_date <= now()->toDateTimeString() || !$coupon->changeOptions()['canChange']) {
            return redirect()->route('store.coupon.detail', ['ci' => $id])
                ->with('coupon_error', 'このクーポンは現在編集できません。掲載状況と購入状況をご確認ください。');
        }
        if (!$saving) {
            return $this->couponForm($user, $coupon, true, $minMinutes);
        }

        $formUrl = route('store.coupon.edit', ['ci' => $id]);
        $values = $this->couponValues($request, $user, $minMinutes, $formUrl);
        $images = $this->buildCouponImageArray($request, $coupon, $formUrl);
        $oldImages = $coupon->only(Coupons::IMAGE_FIELDS);
        $updated = false;
        try {
            // アップロード中に購入やほかの編集があった場合、既存の画像には触れない。
            $updated = DB::transaction(function () use ($coupon, $oldImages, $values, $images) {
                $current = $coupon->lockForChange();
                if (!$current || $current->expire_start_date <= now()->toDateTimeString()
                    || $current->getRawOriginal('updated_at') !== $coupon->getRawOriginal('updated_at')
                    || $current->only(Coupons::IMAGE_FIELDS) !== $oldImages) {
                    return false;
                }
                return $current->update($values + $images);
            });
        } finally {
            Coupons::deleteUnusedImages($updated ? array_diff($oldImages, $images) : array_diff($images, $oldImages));
        }
        if (!$updated) {
            return redirect()->route('store.coupon.detail', ['ci' => $id])
                ->with('coupon_error', 'クーポンの状態が変わったため、編集内容を保存できませんでした。');
        }
        return redirect()->route('store.coupon');
    }

    /** 選択肢は画面表示時だけ取得し、保存時は送信された店舗・分類の所属を確認する。 */
    private function couponForm(StoreUser $user, Coupons $coupon, bool $editing, int $minMinutes)
    {
        $stores = Stores::where('company_id', $user->company_id)->get(['id', 'store_name']);
        $categories = CouponCategories::where('company_id', $user->company_id)->get(['id', 'category_name']);

        return view('store.coupon.form', compact('user', 'stores', 'categories', 'coupon', 'editing', 'minMinutes'));
    }

    /** 登録・編集の入力条件をそろえ、店舗から受け取った金額と日時から保存項目を組み立てる。 */
    private function couponValues(Request $request, StoreUser $user, int $minMinutes, string $formUrl): array
    {
        $money = ['bail', 'required', 'integer', 'min:'.Coupons::minimumStorePrice(), 'max:2147483647'];
        $date = ['bail', 'required', 'string', 'date_format:Y-m-d\TH:i,Y-m-d H:i'];
        $rules = [
            'store_name' => ['bail', 'required', 'integer', Rule::exists('stores', 'id')->where('company_id', $user->company_id)],
            'category' => ['bail', 'nullable', 'integer'],
            'coupon_name' => 'required|string|max:190',
            'price' => $money,
            'store_pay_price' => array_merge($money, ['lte:price']),
            'cource_time' => 'bail|required|integer|min:'.$minMinutes.'|max:2147483647',
            'cource_start' => $date,
            'detail' => 'required|string',
            'start_date' => $date,
            'end_date' => $date,
        ];
        // 分類を指定しない場合は従来どおり0で保存する。
        if ($request->input('category')) {
            $rules['category'][] = Rule::exists('coupon_categories', 'id')->where('company_id', $user->company_id);
        }

        // どれか1枚でも不正な場合は、画像の保存を開始しない。
        foreach (Coupons::imageInputs() as $input => $field) {
            $rules[$input] = 'bail|nullable|file|max:1024000|mimetypes:image/*';
        }
        $validator = Validator::make($request->all(), $rules, [
            'required' => ':attributeを入力してください。',
            'string' => ':attributeを正しく入力してください。',
            'integer' => ':attributeは整数で入力してください。',
            'store_name.required' => '店舗を選択してください。',
            'store_name.exists' => '所属する店舗を選択してください。',
            'category.exists' => '所属する会社のクーポン分類を選択してください。',
            'coupon_name.max' => 'クーポン名は190文字以内で入力してください。',
            'min' => ':attributeは:min円以上にしてください。',
            'max' => ':attributeは:max以下にしてください。',
            'store_pay_price.lte' => '店舗支払金額は定価以下にしてください。',
            'cource_time.min' => 'コース時間は:min分以上にしてください。',
            'date_format' => ':attributeを正しい日時で入力してください。',
            'file' => '画像ファイルを選択してください。',
            'mimetypes' => '画像ファイルを選択してください。',
            'images*.max' => 'ファイルサイズが1GBを超えています。',
            'uploaded' => '画像をアップロードできませんでした。ファイルを確認してください。',
        ], [
            'store_name' => '店舗', 'category' => 'クーポン分類', 'coupon_name' => 'クーポン名',
            'price' => '定価', 'store_pay_price' => '店舗支払金額', 'detail' => '説明',
            'cource_time' => 'コース時間', 'cource_start' => 'コース開始時間',
            'start_date' => '掲載期間開始日時', 'end_date' => '掲載期間終了日時',
        ]);
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo($formUrl);
        }

        // 入力は分単位。開始はその分の00秒、掲載終了は59秒まで含める。
        $data = $validator->validated();
        $start = Carbon::parse($data['start_date'])->startOfMinute();
        $end = Carbon::parse($data['end_date'])->second(59);
        $course = Carbon::parse($data['cource_start'])->startOfMinute();
        $now = now();
        $errors = [];
        if ($start > $end) {
            $errors['end_date'] = '掲載期間終了日時は開始日時より後にしてください。';
        } elseif ($end <= $now->copy()->addMinutes(30)) {
            $errors['end_date'] = '掲載期間終了日時は現在時刻より30分以上後に設定してください。';
        }
        if ($course <= $now->copy()->addHour()) {
            $errors['cource_start'] = 'コース開始時間は現在時刻より1時間以上後に設定してください。';
        } elseif ($course <= $end->copy()->addMinutes(30)) {
            $errors['cource_start'] = 'コース開始時間は掲載期間終了日時より30分以上後に設定してください。';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors)->redirectTo($formUrl);
        }

        return Coupons::pricing((int) $data['price'], (int) $data['store_pay_price']) + [
            'coupon_name' => $data['coupon_name'],
            'store_id' => $data['store_name'],
            'category_id' => $data['category'] ?? 0,
            'cource_time' => $data['cource_time'],
            'cource_start' => $course->toDateTimeString(),
            'day_of_the_week' => $course->dayOfWeek,
            'detail' => $data['detail'],
            'expire_start_date' => $start->toDateTimeString(),
            'expire_end_date' => $end->toDateTimeString(),
            'updated_by' => $user->id,
        ];
    }

    private function buildCouponImageArray(Request $request, ?Coupons $existingCoupon, string $formUrl): array
    {
        $images = [];
        $newPaths = [];
        $deleted = $request->input('delete_images', []);
        foreach (Coupons::imageInputs() as $input => $field) {
            $path = is_array($deleted) && in_array($field, $deleted, true) ? null : ($existingCoupon->{$field} ?? null);
            if ($file = $request->file($input)) {
                try {
                    // 書き込み途中で失敗したファイルも回収できるよう、先に新規パスだけを記録する。
                    $name = $file->hashName();
                    $path = 'coupon_image/'.$name;
                    $newPaths[] = $path;
                    foreach (['pub_images', 's3'] as $disk) {
                        $storage = Storage::disk($disk);
                        // ローカル環境で両方が同じフォルダを指す場合は、二重に書き込まない。
                        if ($disk === 's3' && config('filesystems.disks.s3.driver') === 'local'
                            && $storage->path('') === Storage::disk('pub_images')->path('')) {
                            continue;
                        }
                        if (!$storage->putFileAs('coupon_image', $file, $name)) {
                            throw new \RuntimeException("クーポン画像を{$disk}に保存できませんでした。");
                        }
                    }
                } catch (\Throwable $e) {
                    Coupons::deleteUnusedImages($newPaths);
                    report($e);
                    throw ValidationException::withMessages([
                        'images' => 'クーポン画像を保存できませんでした。画像を選び直して、もう一度お試しください。',
                    ])->redirectTo($formUrl);
                }
            }
            if ($path) {
                $images[] = $path;
            }
        }

        // 削除後に残る画像を先頭から詰め、残りの列は空にする。
        return array_combine(Coupons::IMAGE_FIELDS, array_pad($images, count(Coupons::IMAGE_FIELDS), null));
    }

    public function delete(Request $request)
    {
        $user = Auth::guard('store_user')->user();
        $id = $request->validate(['ci' => 'required|integer|min:1'])['ci'];
        $coupon = Coupons::whereKey($id)->where('company_id', $user->company_id)->firstOrFail();
        if (!$coupon->deleteIfAvailable()) {
            return redirect()->route('store.coupon.detail', ['ci' => $id])
                ->with('coupon_error', '購入済みまたは決済手続き中のクーポンは削除できません。');
        }

        return redirect()->route('store.coupon');
    }

    public function detail(Request $request)
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報

        if(!isset($request['ci'])) {
            abort(404);
        }

        $coupon_id = $request['ci'];
        $coupon_data = Coupons::forManagement()->addSelect('coupon_categories.category_name')
            ->leftJoin('coupon_categories', function ($join) {
                $join->on('coupons.category_id', '=', 'coupon_categories.id')
                    ->on('coupons.company_id', '=', 'coupon_categories.company_id');
            })
            ->where('coupons.company_id', $user->company_id)->where('stores.company_id', $user->company_id)
            ->where('coupons.id', $coupon_id)->firstOrFail();

        $purchase_coupon_data = $coupon_data->purchaseRecords()
            ->where('purchase_coupons.company_id', $user->company_id)->get();
        return view('store.coupon.detail', compact('user', 'coupon_data', 'purchase_coupon_data') + $coupon_data->changeOptions());
    }

    //クーポン分類
    public function category(Request $request)
    {
        $user = Auth::guard('store_user')->user();
        $stores = Stores::select()->where('company_id', $user->company_id)->get();

        $coupon_categories = CouponCategories::select('coupon_categories.*')
            ->where('coupon_categories.company_id', $user->company_id)
            ->orderBy('coupon_categories.created_at', 'DESC')
            ->paginate(10);

        return view('store.coupon.category', compact('user', 'stores', 'coupon_categories'));
    }

    //分類登録
    public function categoryStore(Request $request)
    {
        $user = Auth::guard('store_user')->user();
        $stores = Stores::select()->where('company_id', $user->company_id)->get();

        $request->validate([
            'category_name' => 'required|string|max:100',
        ], [
            'category_name.required' => '分類名を入力してください。',
            'category_name.max' => '分類名は100文字以内で入力してください。',
        ]);

        $user = Auth::guard('store_user')->user();

        CouponCategories::create([
            'company_id'    => $user->company_id,
            'category_name' => $request->category_name,
            'created_by' => $user->id,
        ]);

        return redirect()->route('store.coupon.category')->with('success', 'クーポン分類を追加しました。');
    }

    //分類編集
    public function categoryUpdate(Request $request, $id)
    {
        $user = Auth::guard('store_user')->user();
        $stores = Stores::select()->where('company_id', $user->company_id)->get();
        
        $request->validate([
            'category_name' => 'required|string|max:100',
        ], [
            'category_name.required' => '分類名を入力してください。',
            'category_name.max' => '分類名は100文字以内で入力してください。',
        ]);

        $user = Auth::guard('store_user')->user();

        $category = CouponCategories::where('company_id', $user->company_id)->find($id);

        if (!$category) {
            return redirect()->route('store.coupon.category')->with('error', '対象のクーポン分類が見つかりませんでした。');
        }

        $category->category_name = $request->category_name;
        $category->updated_by = $user->id;
        $category->save();

        return redirect()->route('store.coupon.category')->with('success', 'クーポン分類を更新しました。');
    }

    //分類削除
    public function categoryDelete($id)
    {
        $user = Auth::guard('store_user')->user();
        $stores = Stores::select()->where('company_id', $user->company_id)->get();

        $category = CouponCategories::where('company_id', $user->company_id)->find($id);

        if (!$category) {
            return redirect()->route('store.coupon.category')->with('error', '対象のクーポン分類が見つかりませんでした。');
        }

        $category->delete();

        return redirect()->route('store.coupon.category')->with('success', 'クーポン分類を削除しました。');
    }
}
