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
use App\Models\User;

class AdminUserController extends Controller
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
    public function index(Request $request)
    {
        $userName = $request->input('name');
        $userEmail = $request->input('email');
        $userStatus = $request->input('status');

        $statusMap = [
            'normal' => 0,
            'block'  => 1,
        ];

        $query = User::query();

        if ($userName !== null && $userName !== '') {
            $escapedName = addcslashes($userName, '%_\\');
            $query->where('name', 'like', "%{$escapedName}%");
        }

        if ($userEmail !== null && $userEmail !== '') {
            $escapedEmail = addcslashes($userEmail, '%_\\');
            $query->where('email', 'like', "%{$escapedEmail}%");
        }

        if (array_key_exists($userStatus, $statusMap)) {
            $query->where('status', $statusMap[$userStatus]);
        }

        $user = Auth::guard('admin_user')->user(); //ユーザー情報
        $users = $query->orderByDesc('created_at')->paginate(50)->withQueryString();

        return view('admin.user.index', compact('user', 'users'));
    }

    public function detail(Request $request)
    {
        $user = Auth::guard('admin_user')->user(); //ユーザー情報
        $users = User::select()->paginate(50);

        if(!isset($request['id'])) {
            abort(404);
        }

        $user_id = $request['id'];
        $user_data = User::where('id', $user_id)->first();

        if(!$user_data) {
            abort(404);
        }

        return view('admin.user.detail', compact('user', 'users', 'user_data'));
    }

    //ステータス変更(0正常/1ブロック)
    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer',
            'status' => 'required|in:0,1',
        ]);

        $user_data = User::findOrFail($validated['id']);
        //status更新
        $user_data->forceFill(['status' => (int) $validated['status']])->save();

        $message = (int) $validated['status'] === 1 ? 'ユーザーをブロックしました。' : 'ブロックを解除しました。';

        return redirect()
            ->route('admin.user.detail', ['id' => $user_data->id])
            ->with('success', $message);
    }

}
