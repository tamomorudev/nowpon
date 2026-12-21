<?php

namespace App\Http\Controllers\Store;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\Stores;
use App\Models\StoreServices;
use App\Models\StoreUser;
use App\Models\Stations;
use App\Services\ImageService;

class StoreShopController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(ImageService $imageService) {
        $this->imageService = $imageService;
    }

    /**
     * Shop pages.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報
        $stores = Stores::select()->where('company_id', $user->company_id)->paginate(50); //stores情報

        return view('store.shop.index', compact('user', 'stores'));
    }

    public function delete(Request $request)
    {
        $validated = $request->validate(['si' => 'required|integer|min:1']);
        $user = Auth::guard('store_user')->user();

        return DB::transaction(function () use ($validated, $user) {
            $store = Stores::where('id', $validated['si'])
                ->where('company_id', $user->company_id)
                ->lockForUpdate()->firstOrFail();

            // 履歴・紐づけを孤立させない。公開終了や無効状態のデータも含めて保護する。
            $relations = [
                'coupons' => 'クーポン',
                'purchase_coupons' => '購入履歴',
                'store_users' => '店舗ユーザー',
                'store_services' => '店舗サービス',
                'store_user_permissions' => '店舗ユーザー権限',
                'relation_favorites' => 'お気に入り',
            ];
            foreach ($relations as $table => $label) {
                if (DB::table($table)->where('store_id', $store->id)->exists()) {
                    return redirect()->route('store.shop.index')->with('shop_error',
                        'この店舗には'.$label.'が紐づいているため削除できません。関連データは削除していません。');
                }
            }

            $name = $store->store_name;
            $store->delete();
            return redirect()->route('store.shop.index')->with('shop_success', '「'.$name.'」を削除しました。');
        });
    }

    public function create(Request $request, ImageService $imageService)
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報

        if ($user->parent_user_id !== 0) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            //$request = $request->all();
            $validated_data = Validator::make($request->all(), [
                'store_name'     => 'required',
                'email'          => 'required|email|max:190',
                'postal_code'    => 'required|digits:7|exists:zipcodes,zipcode',
                'address1'       => 'required',
                'address2'       => 'required',
                'address3'       => 'required',
                'phone_number'   => 'required|digits_between:10,11',
                'genre'          => 'required',
                'station_line'   => 'required',
                'station'        => 'required',
                'transportation' => 'required',
                'time'           => 'required',
                'google_map_embed_url' => [
                    'nullable',
                    function ($attribute, $value, $fail) {
                        if (trim((string) $value) !== '' && $this->extractGoogleMapEmbedUrl($value) === null) {
                            $fail('Google マップの「地図を埋め込む」からコピーした iframe、または Google Maps の埋め込み URL を入力してください。');
                        }
                    },
                ],
                'images'         => 'required|image',
                'url'            => 'nullable|url',
            ], [
                'store_name.required'     => '店舗名を入力してください。',
                'email.required'          => 'メールアドレスを入力してください。',
                'email.email'             => '正しいメールアドレス形式で入力してください。',
                'email.max'               => 'メールアドレスは190文字以内で入力してください。',
                'postal_code.required'    => '郵便番号を入力してください。',
                'postal_code.digits'      => '郵便番号は7桁で入力してください。',
                'postal_code.exists'      => '設定できない郵便番号です。',
                'address1.required'       => '都道府県を入力してください。',
                'address2.required'       => '市区町村を入力してください。',
                'address3.required'       => '住所を入力してください。',
                'phone_number.required'   => '電話番号を入力してください。',
                'phone_number.digits_between' => '電話番号は10桁または11桁で入力してください。',
                'genre.required'          => 'ジャンルを入力してください。',
                'station_line.required'   => '路線を選択してください。',
                'station.required'        => '駅を選択してください。',
                'transportation.required' => '交通手段を選択してください。',
                'time.required'           => '所要時間を入力してください。',
                'images.required'         => '画像を登録してください。',
                'images.image'            => '画像ファイルを選択してください。',
                'images.image'            => '画像ファイルを選択してください。',
                'url.url'                 => '有効なURL形式で入力してください。',
            ]);

            if ($validated_data->fails()) {
                return redirect()->route('store.shop.create')
                    ->withErrors($validated_data)
                    ->withInput();
            }

            //画像登録
            $result = $this->imageService->upload($request, 'store_image', 'images');
            if (isset($result['error']) && $result['error']) {
                return redirect()->route('store.shop.create')->withErrors($result['error'])->withInput();
            }
            $img_path = $result['path'];

            if (isset($request['station_line_2']) && $request['station_line_2']) {
                if (!isset($request['station_2']) || !$request['station_2'] || !isset($request['time_2']) || !$request['time_2']) {
                    return redirect()->route('store.shop.create', $request->filled('si') ? ['si' => $request->get('si')] : [])
                    ->withErrors(['station_error' => '最寄り駅2の設定に不備があります。'])
                    ->withInput();
                }
            }

            //店舗登録
            $create_shop_array = array();
            $create_shop_array['company_id'] = $user->company_id;
            $create_shop_array['store_name'] = $request['store_name'];
            $create_shop_array['email'] = $request['email'];
            $create_shop_array['postal_code'] = $request['postal_code'];
            $create_shop_array['address1'] = $request['address1'];
            $create_shop_array['address2'] = $request['address2'];
            $create_shop_array['address3'] = $request['address3'];
            $create_shop_array['url'] = $request['url'];
            $create_shop_array['google_map_embed_url'] = $this->extractGoogleMapEmbedUrl($request->input('google_map_embed_url'));
            $create_shop_array['genre'] = $request['genre'];
            $create_shop_array['line'] = $request['station_line'];
            $create_shop_array['station'] = $request['station'];
            $create_shop_array['transportation'] = $request['transportation'];
            $create_shop_array['time'] = $request['time'];
            if (isset($request['station_line_2']) && $request['station_line_2']) {
                $create_shop_array['line_2'] = $request['station_line_2'];
                $create_shop_array['station_2'] = $request['station_2'];
                $create_shop_array['transportation_2'] = $request['transportation_2'];
                $create_shop_array['time_2'] = $request['time_2'];
            }
            $create_shop_array['image'] = $img_path;
            $create_shop_array['phone_number'] = $request['phone_number'];
            $create_shop_array['created_by'] = $user->id;
            $create_shop_array['updated_by'] = $user->id;

            Stores::create($create_shop_array);

            return redirect('/store/shop');
        }

        return view('store.shop.create', compact('user'));
    }

    public function edit(Request $request)
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報

        if(!isset($request['si'])) {
            abort(404);
        }

        $store_id = $request['si'];
        $store_data = Stores::select()->where('id', $store_id)->where('company_id', $user->company_id)->first(); //stores情報

        if(!$store_data) {
            abort(404);
        }

        if ($request->isMethod('post') && isset($request['p_type']) && $request['p_type'] == 'edit') {
            //$request = $request->all();
            $image_rules = empty($store_data->image) || $request->boolean('delete_image') ? 'required|image' : 'nullable|image';

            $validated_data = Validator::make($request->all(), [
                'store_name'     => 'required',
                'email'          => 'required|email|max:190',
                'postal_code'    => 'required|digits:7|exists:zipcodes,zipcode',
                'address1'       => 'required',
                'address2'       => 'required',
                'address3'       => 'required',
                'phone_number'   => 'required|digits_between:10,11',
                'genre'          => 'required',
                'station_line'   => 'required',
                'station'        => 'required',
                'transportation' => 'required',
                'time'           => 'required',
                'google_map_embed_url' => [
                    'nullable',
                    function ($attribute, $value, $fail) {
                        if (trim((string) $value) !== '' && $this->extractGoogleMapEmbedUrl($value) === null) {
                            $fail('Google マップの「地図を埋め込む」からコピーした iframe、または Google Maps の埋め込み URL を入力してください。');
                        }
                    },
                ],
                'images'         => $image_rules,
                'url'         => 'nullable|url',
            ], [
                'store_name.required'     => '店舗名を入力してください。',
                'email.required'          => 'メールアドレスを入力してください。',
                'email.email'             => '正しいメールアドレス形式で入力してください。',
                'email.max'               => 'メールアドレスは190文字以内で入力してください。',
                'postal_code.required'    => '郵便番号を入力してください。',
                'postal_code.digits'      => '郵便番号は7桁で入力してください。',
                'postal_code.exists'      => '設定できない郵便番号です。',
                'address1.required'       => '都道府県を入力してください。',
                'address2.required'       => '市区町村を入力してください。',
                'address3.required'       => '住所を入力してください。',
                'phone_number.required'   => '電話番号を入力してください。',
                'phone_number.digits_between' => '電話番号は10桁または11桁で入力してください。',
                'genre.required'          => 'ジャンルを入力してください。',
                'station_line.required'   => '路線を選択してください。',
                'station.required'        => '駅を選択してください。',
                'transportation.required' => '交通手段を選択してください。',
                'time.required'           => '所要時間を入力してください。',
                'images.required'         => '画像を登録してください。',
                'images.image'            => '画像ファイルを選択してください。',
                'url'                     => '有効なURL形式で入力してください。',
            ]);

            if ($validated_data->fails()) {
                return redirect()->back()
                    ->withErrors($validated_data)
                    ->withInput();
            }

            $img_path = $store_data->image;

            if ($request->hasFile('images')) {
                $result = $this->imageService->upload($request, 'store_image', 'images');

                if ($result['error']) {
                    return redirect()
                        ->route('store.shop.edit', $request->filled('si') ? ['si' => $request->get('si')] : [])
                        ->withErrors($result['error'])
                        ->withInput();
                }

                $img_path = $result['path'];
            }

            if (isset($request['station_line_2']) && $request['station_line_2']) {
                if (!isset($request['station_2']) || !$request['station_2'] || !isset($request['time_2']) || !$request['time_2']) {
                    return redirect()->route('store.shop.edit', $request->filled('si') ? ['si' => $request->get('si')] : [])
                    ->withErrors(['station_error' => '最寄り駅2の設定に不備があります。'])
                    ->withInput();
                }
            }

            //店舗編集
            $create_shop_array = array();
            $create_shop_array['company_id'] = $user->company_id;
            $create_shop_array['store_name'] = $request['store_name'];
            $create_shop_array['email'] = $request['email'];
            $create_shop_array['postal_code'] = $request['postal_code'];
            $create_shop_array['address1'] = $request['address1'];
            $create_shop_array['address2'] = $request['address2'];
            $create_shop_array['address3'] = $request['address3'];
            $create_shop_array['url'] = $request['url'];
            $create_shop_array['google_map_embed_url'] = $this->extractGoogleMapEmbedUrl($request->input('google_map_embed_url'));
            $create_shop_array['genre'] = $request['genre'];
            $create_shop_array['line'] = $request['station_line'];
            $create_shop_array['station'] = $request['station'];
            $create_shop_array['transportation'] = $request['transportation'];
            $create_shop_array['time'] = $request['time'];
            if (isset($request['station_line_2']) && $request['station_line_2']) {
                $create_shop_array['line_2'] = $request['station_line_2'];
                $create_shop_array['station_2'] = $request['station_2'];
                $create_shop_array['transportation_2'] = $request['transportation_2'];
                $create_shop_array['time_2'] = $request['time_2'];
            } else {
                $create_shop_array['line_2'] = null;
                $create_shop_array['station_2'] = null;
                $create_shop_array['transportation_2'] = null;
                $create_shop_array['time_2'] = 0;
            }
            $create_shop_array['image'] = $img_path;
            $create_shop_array['phone_number'] = $request['phone_number'];
            $create_shop_array['created_by'] = $user->id;
            $create_shop_array['updated_by'] = $user->id;

            Stores::where('id', $store_data->id)->update($create_shop_array);

            return redirect('/store/shop');
        }

        return view('store.shop.edit', compact('user', 'store_data'));
    }

    /**
     * Return a Google Maps embed URL from a copied iframe or an embed URL.
     *
     * Only Google Maps embed URLs are persisted so a pasted iframe cannot add
     * arbitrary HTML to a store page.
     */
    private function extractGoogleMapEmbedUrl($value)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $url = $value;
        if (stripos($value, '<iframe') !== false) {
            if (!preg_match('/<iframe\\b[^>]*\\bsrc\\s*=\\s*(["\\\'])(.*?)\\1/i', $value, $matches)) {
                return null;
            }

            $url = html_entity_decode($matches[2], ENT_QUOTES, 'UTF-8');
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (($parts['scheme'] ?? '') !== 'https'
            || !preg_match('/(^|\\.)google\\.(com|co\\.jp)$/', $host)
            || strpos($path, '/maps/embed') !== 0) {
            return null;
        }

        return $url;
    }

    public function detail(Request $request)
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報

        if(!isset($request['si'])) {
            abort(404);
        }

        $store_id = $request['si'];
        $store_data = Stores::select()->where('id', $store_id)->where('company_id', $user->company_id)->first(); //stores情報

        if(!$store_data) {
            abort(404);
        }

        return view('store.shop.detail', compact('user', 'store_data'));
    }

    public function account()
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報
        $store_users = StoreUser::select()->where('company_id', $user->company_id)->paginate(50); //storeuser
        return view('store.shop.account', compact('user', 'store_users'));
    }

    public function accountEdit(Request $request)
    {
        $user = Auth::guard('store_user')->user();
        $request->validate(['ui' => 'required|integer|min:1']);
        $store_user = StoreUser::where('company_id', $user->company_id)->findOrFail($request->input('ui'));

        //親ユーザー(parent_user_id = 0)以外は、自分自身のみ操作可能
        if ($user->parent_user_id !== 0 && $request->input('ui') != $user->id) {
            abort(403);
        }

        //同じ会社のユーザーのみ(他社のIDを指定されても404)
        if (!StoreUser::where('company_id', $user->company_id)->findOrFail($request->input('ui'))) {
            abort(403);
        };

        if ($request->isMethod('post')) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:20',
                    \Illuminate\Validation\Rule::unique('store_users', 'name')->ignore($store_user->id)],
                'password' => 'nullable|string|min:10|max:100',
                'email' => ['nullable', 'email', 'max:190']
            ], [
                'name.required' => 'ユーザー名を入力してください。',
                'name.string'   => 'ユーザー名は文字列で入力してください。',
                'name.max'      => 'ユーザー名は20文字以内で入力してください。',
                'name.unique'   => 'このユーザー名は既に使用されています。',
                'email.email'          => 'メールアドレス形式で入力してください。',
                'email.max'            => 'メールアドレスは190文字以内で入力してください。',
                'password.min'  => 'パスワードは10文字以上で入力してください。',
                'password.max'  => 'パスワードは100文字以内で入力してください。',
            ]);
            $store_user->name = $data['name'];
            $store_user->email = $data['email'];
            if (!empty($data['password'])) {
                $store_user->password = Hash::make($data['password']);
                $store_user->remember_token = null;
            }
            $store_user->updated_by = $user->id;
            $store_user->save();
            return redirect()->route('store.account.index')->with('account_success', '店舗ユーザーを更新しました。');
        }

        return view('store.shop.account_edit', compact('user', 'store_user'));
    }

    public function accountDelete(Request $request)
    {
        $user = Auth::guard('store_user')->user();
        $request->validate(['ui' => 'required|integer|min:1']);
        $store_user = StoreUser::where('company_id', $user->company_id)->findOrFail($request->input('ui'));

        //親ユーザー(parent_user_id = 0)以外は、自分自身のみ操作可能
        if ($user->parent_user_id !== 0 && $request->input('ui') != $user->id) {
            abort(403);
        }

        //同じ会社のユーザーのみ(他社のIDを指定されても404)
        if (!StoreUser::where('company_id', $user->company_id)->findOrFail($request->input('ui'))) {
            abort(403);
        };

        if ((int) $store_user->id === (int) $user->id) {
            return redirect()->route('store.account.index')->with('account_error', 'ログイン中のユーザーは削除できません。');
        }
        $store_user->delete_flg = 1;
        $store_user->remember_token = null;
        $store_user->updated_by = $user->id;
        $store_user->save();
        return redirect()->route('store.account.index')->with('account_success', '店舗ユーザーを削除しました。');
    }

    public function accountCreate(Request $request)
    {
        $user = Auth::guard('store_user')->user();  //ユーザー情報
        $store_user = StoreUser::where('company_id', $user->company_id);

        if ($user->parent_user_id !== 0) {
            abort(404);
        }

        if ($_POST) {
            if ($request->isMethod('post')) {
                $validated_data = Validator::make($request->all(), [
                    'name' => [
                        'required', 'string', 'max:20',
                        \Illuminate\Validation\Rule::unique('store_users', 'name')->where('delete_flg', 0)
                        ->where(function ($query) use ($user) {
                            return $query->where('company_id', $user->company_id);
                        }),
                    ],
                    'user_id' => [
                        'required', 'string', 'max:50',
                        'regex:/^[a-zA-Z0-9!-~]+$/',
                        \Illuminate\Validation\Rule::unique('store_users', 'store_user_id')->where('delete_flg', 0)
                        ->where(function ($query) use ($user) {
                            return $query->where('company_id', $user->company_id);
                        }),
                    ],
                    'email' => ['nullable', 'email', 'max:190'],
                    'password' => ['required', 'string', 'min:10', 'max:100'],
                ], [
                    'name.required'     => 'ユーザー名を入力してください。',
                    'name.string'       => 'ユーザー名は文字列で入力してください。',
                    'name.max'          => 'ユーザー名は20文字以内で入力してください。',
                    'name.unique'       => 'このユーザー名は既に使用されています。',
                    'user_id.required'     => 'ユーザーIDを入力してください。',
                    'user_id.string'       => 'ユーザーIDは文字列で入力してください。',
                    'user_id.max'          => 'ユーザーIDは50文字以内で入力してください。',
                    'user_id.unique'       => 'このユーザーIDは既に使用されています。',
                    'user_id.regex'        => 'ユーザーIDは半角のアルファベット、数字、記号のみで入力してください。',
                    'email.email'          => 'メールアドレス形式で入力してください。',
                    'email.max'            => 'メールアドレスは190文字以内で入力してください。',
                    'password.required' => 'パスワードを入力してください。',
                    'password.min'      => 'パスワードは10文字以上で入力してください。',
                    'password.max'      => 'パスワードは100文字以下で入力してください。',
                    'password.string'   => 'パスワードは文字列で入力してください。',
                ]);

                if ($validated_data->fails()) {
                    return redirect()->route('store.account.create')
                        ->withErrors($validated_data)
                        ->withInput();
                } else {
                    $store_user = StoreUser::create([
                        'name' => $request['name'],
                        'store_user_id' => $request['user_id'],
                        'email' => $request['email'],
                        'password' => Hash::make($request['password']),
                        'company_id' => (int)$user->company_id,
                        'parent_user_id' => $user->id,
                    ]);

                    return redirect('/store/account');
                }
            } else {
                $error = true;
                return view('store.shop.account_create', compact('error', 'user'));
            }
        }

        return view('store.shop.account_create', compact('user'));
    }

    public function cource()
    {
        $user = Auth::user(); //ユーザー情報
        $stores = Stores::select()->where('company_id', $user->company_id)->get(); //stores情報

        return view('store.shop.cource', compact('user'));
    }

    public function courceCreate(Request $request)
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報
        $stores = Stores::select()->where('company_id', $user->company_id)->get(); //stores情報

        if ($_POST) {
            if ($request->isMethod('post')) {
                $validated_data = Validator::make($request->all(), [
                    'store_name'  => 'required',
                    'cource_name' => 'required|min:10|max:190',
                    'price'       => 'required|integer|min:1',
                    'detail'      => 'required|min:10',
                ], [
                    'store_name.required'   => '店舗名を入力してください。',
                    'cource_name.required'  => 'メニュー名を入力してください。',
                    'cource_name.min'       => 'メニュー名は10文字以上で入力してください。',
                    'cource_name.max'       => 'メニュー名は190文字以内で入力してください。',
                    'price.required'        => '定価を入力してください。',
                    'price.integer'         => '定価は整数で入力してください。',
                    'price.min'             => '定価は1以上で入力してください。',
                    'detail.required'       => '説明を入力してください。',
                    'detail.min'            => '説明は10文字以上で入力してください。',
                ]);

                if ($validated_data->fails()) {
                    return redirect()->route('store.shop.cource')
                        ->withErrors($validated_data)
                        ->withInput();
                } else {
                    $store_user = StoreServices::create([
                        'company_id' => (int)$user->company_id,
                        'store_id' => $request['store_name'],
                        'service_name' => $request['cource_name'],
                        'price' => $request['price'],
                        'detail' => $request['detail'],
                    ]);

                    return redirect('/store/cource');
                }

                return redirect('/store/cource');
            }
        }

        return view('store.shop.cource_create', compact('user','stores'));
    }

    public function checkStation(Request $request)
    {
        $type = (int)$request->input('type');

        $prefectureKey = $request->input('prefecture');
        $prefectures = config('commons.prefectures', []);
        $hasPrefecture = $request->filled('prefecture');
        if (($type === 1 || $hasPrefecture) && (!is_scalar($prefectureKey) || !array_key_exists($prefectureKey, $prefectures))) {
            return response()->json(['message' => '都道府県の選択が不正です。'], 422);
        }

        // クーポン検索では都道府県の選択前から全国の路線を探せる。
        if ($type === 1 || $type === 3) {
            $query = Stations::select('line')->where('line', '<>', '');
            if ($type === 1) {
                $query->where('prefecture', $prefectures[$prefectureKey]);
            }

            return response()->json(['lines' => $query->distinct()->orderBy('line')->get()]);
        }

        if ($type === 2) {
            $line = trim((string)$request->input('line'));
            if ($line === '' || mb_strlen($line) > 100) {
                return response()->json(['message' => '路線の選択が不正です。'], 422);
            }

            $query = Stations::select('name')->where('line', $line)->where('name', '<>', '');
            if ($hasPrefecture) {
                $query->where('prefecture', $prefectures[$prefectureKey]);
            }

            return response()->json(['stations' => $query->distinct()->orderBy('name')->get()]);
        }

        return response()->json(['message' => 'リクエストが不正です。'], 422);
    }
}
