<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateMemberSession;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('guest:store_user')->except('logout');
        $this->middleware('guest:admin_user')->except('logout');
    }

    protected function validateLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:8',
        ], [
            'email.required' => 'メールアドレスを入力してください。',
            'email.email' => 'メールアドレス形式ではありません。',
            'password.required' => 'パスワードは8文字以上で入力してください。',
            'password.min' => 'パスワードは8文字以上で入力してください。',
        ]);
    }

    public function login(Request $request)
    {
        $loggedIn = Auth::guard('web')->attemptWhen(
            $this->credentials($request),
            fn ($user) => (int) $user->status !== 1,
            $request->boolean('remember')
        );

        $this->validateLogin($request);

        if ($loggedIn) {
            if (Auth::guard('web')->attempt($this->credentials($request), $request->boolean('remember'))) {
                // 店舗・管理者と共有する戻り先は一度だけ取り出し、マイエリアと購入確認に限って条件を引き継ぐ。
                $intended = $request->session()->pull('url.intended', '');
                $page = Str::before($intended, '?');
                parse_str((string) parse_url($intended, PHP_URL_QUERY), $params);
                if (($page === route('couponlist') && ($params['search'] ?? '') === 'area')
                    || ($page === route('checkout') && !empty($params['cid']))) {
                    return redirect($intended);
                }

                return redirect('/');
            }
        }

        return back()->withInput($request->only('email', 'remember'))->withErrors([
            'login_error' => 'ログイン情報に誤りがあります。',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        AuthenticateMemberSession::clearSession($request);

        return redirect('/');
    }
}
