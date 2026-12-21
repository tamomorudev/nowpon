<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AuthenticateMemberSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Auth\MustVerifyEmail;

class AccountController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::guard('web')->user();
        return view('account.index', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        // 都道府県・性別の許容キー
        $prefKeys = array_keys(config('commons.prefectures', []));
        $sexKeys  = array_keys(config('commons.sexs', []));

        // 保存値も検索キーと同じ形式に正規化する。
        $input = User::normalizeContactNumbers($request->all());

        // バリデーションルール
        $rules = [
            'name'         => ['required','string','max:30'],
            'nickname'     => ['required','string','max:30'],
            'email'        => ['required','string','email:filter','max:255', Rule::unique('users','email')->ignore($user->id)],
            'postal_code'  => ['required','digits:7','exists:zipcodes,zipcode'],
            'prefecture'   => ['required', Rule::in($prefKeys)],
            'city'         => ['required','string','max:50'],
            'phone_number' => ['required','digits_between:10,11'],
            'sex'          => ['required', Rule::in($sexKeys)],
            'birth_date'   => ['required','date','before_or_equal:today'],
            'password'     => ['nullable','string','min:8'], // 未入力なら更新しない
        ];

        $messages = [
            'required' => ':attribute は必須です。',
            'string'   => ':attribute は文字列で入力してください。',
            'max'      => ':attribute は :max 文字以下で入力してください。',
            'email'    => ':attribute の形式が正しくありません。',
            'unique'   => ':attribute は既に使用されています。',
            'date'     => ':attribute は正しい日付で入力してください。',
            'before_or_equal' => ':attribute は今日以前の日付を入力してください。',
            'digits' => ':attribute は :digits 桁で入力してください。',
            'digits_between' => ':attribute は :min 桁または :max 桁で入力してください。',
            'min'      => ':attribute は :min 文字以上で入力してください。',
            'in'       => ':attribute の選択が不正です。',
            'password.min'  => 'パスワードは8文字以上で入力してください。',
            'prefecture.in' => '都道府県の選択が不正です。',
            'sex.in'        => '性別の選択が不正です。',
            'postal_code.exists' => '存在しない、または設定できない郵便番号です。',
        ];

        // 属性名（日本語化）
        $attributes = [
            'name'         => 'ユーザー名',
            'nickname'     => 'ニックネーム',
            'email'        => 'メールアドレス',
            'postal_code'  => '郵便番号',
            'prefecture'   => '都道府県',
            'city'         => '市区町村',
            'phone_number' => '電話番号',
            'sex'          => '性別',
            'birth_date'   => '生年月日',
            'password'     => 'パスワード',
        ];

        $validator = validator($input, $rules, $messages, $attributes);
        // 入力エラーで戻るとパスワードは復元されないので、変更を希望した場合だけ再入力を促す。
        if ($request->filled('password')) {
            $validator->after(function ($validator) {
                $errors = $validator->errors();
                if ($errors->any() && !$errors->has('password')) {
                    $errors->add('password', 'パスワードも変更する場合は、もう一度入力してください。');
                }
            });
        }
        $validated = $validator->validate();

        // パスワード未入力なら更新しない
        if (empty($validated['password'] ?? '')) {
            unset($validated['password']);
        } else {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->fill($validated);
        $verifyEmail = $user instanceof MustVerifyEmail && $user->isDirty('email');
        if ($verifyEmail) {
            $user->email_verified_at = null;
        }
        $user->save();

        $status = 'プロフィールを更新しました。';
        if ($verifyEmail) {
            $user->sendEmailVerificationNotification();
            $status .= 'メールアドレスの確認メールを送信しました。';
        }

        // 次のアクセスで認証切れになる前に、変更の完了と再ログインの案内を表示する。
        if ($user->wasChanged('password')) {
            Auth::guard('web')->logoutCurrentDevice();
            AuthenticateMemberSession::clearSession($request);

            return redirect()->route('login')->with('status', $status.trans('passwords.reset', [], 'ja'));
        }

        return redirect()->route('account.index')->with('status', $status);
    }
}
