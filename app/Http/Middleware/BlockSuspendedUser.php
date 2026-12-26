<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BlockSuspendedUser
{
    public function handle(Request $request, Closure $next)
    {
        // 管理画面・店舗画面では何もしない
        if ($request->is('admin', 'admin/*', 'store', 'store/*')) {
            return $next($request);
        }

        $user = Auth::guard('web')->user();

        if (!$user || (int) $user->status !== 1) {
            return $next($request);
        }

        // ログイン後にstatus = 1になったユーザーは強制ログアウト
        Auth::guard('web')->logout();
        AuthenticateMemberSession::clearSession($request);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'このアカウントは利用できません。'], 403);
        }

        return redirect()->route('login')->withErrors([
            'login_error' => 'このアカウントは利用できません。',
        ]);
    }
}
