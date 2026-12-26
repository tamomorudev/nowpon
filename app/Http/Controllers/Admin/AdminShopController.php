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
use Illuminate\View\View;
use App\Models\Stores;
use App\Models\StoreServices;
use App\Models\StoreUser;

class AdminShopController extends Controller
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
    public function index()
    {
        $user = Auth::guard('admin_user')->user(); //ユーザー情報
        $stores = Stores::select()->paginate(50); //stores情報

        return view('admin.shop.index', compact('user', 'stores'));
    }

    public function detail(Request $request)
    {
        $user = Auth::guard('store_user')->user(); //ユーザー情報

        if(!isset($request['si'])) {
            abort(404);
        }

        $store_id = $request['si'];
        $store_data = Stores::select()->where('id', $store_id)->first(); //stores情報

        if(!$store_data) {
            abort(404);
        }

        return view('admin.shop.detail', compact('user', 'store_data'));
    }

    public function account()
    {
        $user = Auth::guard('admin_user')->user(); //ユーザー情報
        $store_users = StoreUser::select()->paginate(50); //storeuser
        return view('admin.shop.account', compact('user', 'store_users'));
    }

    public function cource()
    {
        $user = Auth::guard('admin_user')->user(); //ユーザー情報
        $stores = Stores::select()->paginate(50); //stores情報
        
        return view('admin.shop.cource', compact('user'));
    }

    public function accountCreate(Request $request)
    {
        $user = Auth::guard('admin_user')->user();  //ユーザー情報
        $store_user = StoreUser::where('company_id', $user->company_id);

        if ($_POST) {
            if ($request->isMethod('post')) {
                $validated_data = Validator::make($request->all(), [
                    'name' => [
                        'required', 'string', 'max:20',
                        \Illuminate\Validation\Rule::unique('store_users', 'name')->where('delete_flg', 0)
                    ],
                    'user_id' => [
                        'required', 'string', 'max:50',
                        'regex:/^[a-zA-Z0-9!-~]+$/',
                        \Illuminate\Validation\Rule::unique('store_users', 'store_user_id')->where('delete_flg', 0)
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
                    return redirect()->route('admin.account.create')
                        ->withErrors($validated_data)
                        ->withInput();
                } else {
                    //company_id生成
                    $company_id = null;
                    for ($i = 0; $i < 20; $i++) {
                        $check_candidate = random_int(10000, 99999);

                        if (!StoreUser::withoutGlobalScopes()->where('company_id', $check_candidate)->exists()) {
                            $company_id = $check_candidate;
                            break;
                        }
                    }

                    //20回で一旦エラー
                    if ($company_id === null) {
                        throw new \RuntimeException('company_idを生成できませんでした。');
                    }

                    $store_user = StoreUser::create([
                        'name' => $request['name'],
                        'store_user_id' => $request['user_id'],
                        'email' => $request['email'],
                        'password' => Hash::make($request['password']),
                        'company_id' => (int)$company_id,
                        'parent_user_id' => 0,
                    ]);

                    return redirect('/admin/account');
                }
            } else {
                $error = true;
                return view('admin.shop.account_create', compact('error', 'user'));
            }
        }

        return view('admin.shop.account_create', compact('user'));
    }

    public function accountDelete(Request $request)
    {
        $user = Auth::guard('admin_user')->user();
        $request->validate(['ui' => 'required|integer|min:1']);
        $store_user = StoreUser::findOrFail($request->input('ui'));

        $store_user->delete_flg = 1;
        $store_user->remember_token = null;
        $store_user->updated_by = $user->id;
        $store_user->save();
        return redirect()->route('admin.account.index')->with('account_success', '店舗ユーザーを削除しました。');
    }

}
