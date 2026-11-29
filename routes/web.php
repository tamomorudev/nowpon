<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Store\StoreLoginController;
use App\Http\Controllers\Store\StoreRegisterController;
use App\Http\Controllers\Store\StoreHomeController;
use App\Http\Controllers\Store\StoreShopController;
use App\Http\Controllers\Admin\AdminLoginController;
use App\Http\Controllers\Admin\AdminRegisterController;
use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ContactController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/*
Route::get('/', function () {
    return view('welcome');
});
*/
Route::get('/', [App\Http\Controllers\TopController::class, 'index'])->name('top');
Route::get('site/list', [App\Http\Controllers\SiteController::class, 'list'])->name('site_list');
Route::get('site/cart', [App\Http\Controllers\SiteController::class, 'cart'])->name('cart');
Route::match(['GET','POST'], 'site/couponlist', [App\Http\Controllers\SiteController::class, 'couponlist'])->name('couponlist');
Route::get('site/coupondetail', [App\Http\Controllers\SiteController::class, 'coupondetail'])->name('coupondetail');

// 利用規約
Route::get('site/terms', [App\Http\Controllers\SiteController::class, 'terms'])->name('terms');
// プライバシーポリシー
Route::get('site/privacypolicy', [App\Http\Controllers\SiteController::class, 'privacypolicy'])->name('privacypolicy');
// お問い合わせ
Route::get('site/contact', [ContactController::class, 'create'])->name('contact');
Route::post('site/contact', [ContactController::class, 'store'])->name('contact.submit');
//駅取得
Route::post('/check_station', [StoreShopController::class, 'checkStation'])->name('check_station');
Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');   // 画面表示
    Route::put('/account', [AccountController::class, 'update'])->name('account.update'); // 更新

    //購入
    Route::get('site/checkout', [App\Http\Controllers\SiteController::class, 'checkout'])->name('checkout');
    Route::match(['get', 'post'], '/site/checkout_complete', 'App\Http\Controllers\SiteController@checkoutComplete')->name('checkout.complete');
    //決済
    Route::post('/site/checkout/charge', [App\Http\Controllers\SiteController::class, 'charge'])->name('checkout.charge');
    Route::get('/site/checkout/3ds_callback', [App\Http\Controllers\SiteController::class, 'threeDsCallback'])->name('checkout.3ds_callback');

    //履歴・キャンセル
    Route::get('/site/purchase_history', [App\Http\Controllers\SiteController::class, 'purchaseHistory'])->name('purchaseHistory');
    Route::post('/site/purchase_cancel', [App\Http\Controllers\SiteController::class, 'purchaseCancel'])->name('purchase.cancel');
    Route::get('/site/purchase_cancel_complete', [App\Http\Controllers\SiteController::class, 'purchaseCancelComplete'])->name('purchase.cancel_complete');
});

Route::group(['prefix' => 'store'], function () {
    // 登録(ストア側registerはなし)
    //Route::get('register', [StoreRegisterController::class, 'create'])->name('store.register');
    //Route::post('register', [StoreRegisterController::class, 'store']);

    // ログイン
    Route::get('login', [StoreLoginController::class, 'showLoginPage'])
        ->name('store.login');

    Route::post('login', [StoreLoginController::class, 'login']);
    Route::post('logout', [StoreLoginController::class, 'logout'])->name('store.logout');

    // 以下ストアユーザー認証必須のルーティング
    Route::middleware(['auth:store_user'])->group(function () {

        // ダッシュボード
        Route::get('/', 'App\Http\Controllers\Store\StoreHomeController@index')->name('store.home');
        Route::get('/home', 'App\Http\Controllers\Store\StoreHomeController@index')->name('store.home2');
        // 店舗
        Route::get('/shop', 'App\Http\Controllers\Store\StoreShopController@index')->name('store.shop.index');
        Route::post('/shop/delete', 'App\Http\Controllers\Store\StoreShopController@delete')->name('store.shop.delete');
        Route::get('/shop/detail', 'App\Http\Controllers\Store\StoreShopController@detail')->name('store.shop.detail');
        Route::match(['get', 'post'], '/shop/create', 'App\Http\Controllers\Store\StoreShopController@create')->name('store.shop.create');
        Route::match(['get', 'post'], '/shop/edit', 'App\Http\Controllers\Store\StoreShopController@edit')->name('store.shop.edit');
        Route::get('/account', 'App\Http\Controllers\Store\StoreShopController@account')->name('store.account.index');
        Route::match(['get', 'post'], '/account/edit', 'App\Http\Controllers\Store\StoreShopController@accountEdit')->name('store.account.edit');
        Route::post('/account/delete', 'App\Http\Controllers\Store\StoreShopController@accountDelete')->name('store.account.delete');
        Route::match(['get', 'post'], '/account/create', 'App\Http\Controllers\Store\StoreShopController@accountCreate')->name('store.account.create');
        // クーポン
        Route::get('/coupon', 'App\Http\Controllers\Store\StoreCouponController@index')->name('store.coupon');
        Route::get('/coupon/detail', 'App\Http\Controllers\Store\StoreCouponController@detail')->name('store.coupon.detail');
        Route::match(['get', 'post'], '/coupon/create', 'App\Http\Controllers\Store\StoreCouponController@create')->name('store.coupon.create');
        Route::match(['get', 'post'], '/coupon/edit', 'App\Http\Controllers\Store\StoreCouponController@edit')->name('store.coupon.edit');
        Route::post('/coupon/delete', 'App\Http\Controllers\Store\StoreCouponController@delete')->name('store.coupon.delete');
        Route::match(['get', 'post'], '/coupon/category', 'App\Http\Controllers\Store\StoreCouponController@category')->name('store.coupon.category');
        Route::post('/coupon/category/store', 'App\Http\Controllers\Store\StoreCouponController@categoryStore')->name('store.coupon.category.store');
        Route::post('/coupon/category/update/{id}', 'App\Http\Controllers\Store\StoreCouponController@categoryUpdate')->name('store.coupon.category.update');
        Route::post('/coupon/category/delete/{id}', 'App\Http\Controllers\Store\StoreCouponController@categoryDelete')->name('store.coupon.category.delete');
        // マスタ
        Route::match(['get', 'post'], '/cource', 'App\Http\Controllers\Store\StoreShopController@courceCreate')->name('store.shop.cource');
        //Route::get('/cource', 'App\Http\Controllers\Store\StoreShopController@courceCreate')->name('store.shop.cource');

    });

    Route::post('/shop/check_station', 'App\Http\Controllers\Store\StoreShopController@checkStation')->name('store.shop.check_station');
});

Route::group(['prefix' => 'admin'], function () {
    // 登録
    Route::get('register', [AdminRegisterController::class, 'create'])
        ->name('admin.register');

    Route::post('register', [AdminRegisterController::class, 'store']);

    // ログイン
    Route::get('login', [AdminLoginController::class, 'showLoginPage'])
        ->name('admin.login');

    Route::post('login', [AdminLoginController::class, 'login']);
    Route::post('logout', [AdminLoginController::class, 'logout'])->name('admin.logout');

    // 以下adminユーザー認証必須のルーティング
    Route::middleware(['auth:admin_user'])->group(function () {

        // ダッシュボード
        Route::get('/', 'App\Http\Controllers\Admin\AdminHomeController@index')->name('admin.home');
        Route::get('/home', 'App\Http\Controllers\Admin\AdminHomeController@index')->name('admin.home2');

        // 店舗
        Route::get('/shop', 'App\Http\Controllers\Admin\AdminShopController@index')->name('admin.shop.index');
        Route::get('/shop/detail', 'App\Http\Controllers\Admin\AdminShopController@detail')->name('admin.shop.detail');
        Route::get('/account', 'App\Http\Controllers\Admin\AdminShopController@account')->name('admin.account.index');
        Route::match(['get', 'post'], '/account_create', 'App\Http\Controllers\Admin\AdminShopController@accountCreate')->name('admin.account.create');
        Route::post('/account/delete', 'App\Http\Controllers\Admin\AdminShopController@accountDelete')->name('admin.account.delete');

        // ユーザー
        Route::get('/user', 'App\Http\Controllers\Admin\AdminUserController@index')->name('admin.user.index');
        Route::get('/user/detail', 'App\Http\Controllers\Admin\AdminUserController@detail')->name('admin.user.detail');

        // お知らせ
        Route::get('/information', 'App\Http\Controllers\Admin\AdminInformationController@index')->name('admin.information.index');
        Route::match(['get', 'post'], '/information/create', 'App\Http\Controllers\Admin\AdminInformationController@create')->name('admin.information.create');
        Route::match(['get', 'post'], '/information/edit', 'App\Http\Controllers\Admin\AdminInformationController@edit')->name('admin.information.edit');
        Route::post('/information/delete', 'App\Http\Controllers\Admin\AdminInformationController@delete')->name('admin.information.delete');

        // クーポン
        Route::get('/coupon', 'App\Http\Controllers\Admin\AdminCouponController@index')->name('admin.coupon');
        Route::get('/coupon/detail', 'App\Http\Controllers\Admin\AdminCouponController@detail')->name('admin.coupon.detail');
        Route::post('/coupon/delete', 'App\Http\Controllers\Admin\AdminCouponController@delete')->name('admin.coupon.delete');
        // 特集
        Route::get('/special_future', 'App\Http\Controllers\Admin\AdminSpecialFutureController@index')->name('admin.special_future');
        Route::match(['get', 'post'], '/special_future/create', 'App\Http\Controllers\Admin\AdminSpecialFutureController@create')->name('admin.special_future.create');
        Route::match(['get', 'post'], '/special_future/edit', 'App\Http\Controllers\Admin\AdminSpecialFutureController@edit')->name('admin.special_future.edit');
        Route::post('/special_future/detail_image', 'App\Http\Controllers\Admin\AdminSpecialFutureController@uploadDetailImage')->name('admin.special_future.detail_image');
        Route::post('/special_future/delete', 'App\Http\Controllers\Admin\AdminSpecialFutureController@delete')->name('admin.special_future.delete');
        // マスタ
        Route::match(['get', 'post'], '/store_images', 'App\Http\Controllers\Admin\AdminMasterController@store_images')->name('admin.master.store_images');
        Route::post('/store_images_delete', 'App\Http\Controllers\Admin\AdminMasterController@store_images_delete')->name('admin.master.store_images_delete');
        Route::match(['get', 'post'], '/coupon_images', 'App\Http\Controllers\Admin\AdminMasterController@coupon_images')->name('admin.master.coupon_images');
        Route::post('/coupon_images_delete', 'App\Http\Controllers\Admin\AdminMasterController@coupon_images_delete')->name('admin.master.coupon_images_delete');
        //Route::get('/cource', 'App\Http\Controllers\Store\StoreShopController@courceCreate')->name('store.shop.cource');
    });
});
