<?php

use Illuminate\Support\Facades\Route;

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

Route::middleware(['web'])->namespace('\App\Http\Controllers')->group(function () {

    Route::get('/intro', 'LandingpageController@index');
    Route::get('/', 'HomeController@index');
    Route::get('/home', 'HomeController@index')->name('home');
    Route::post('/install/check-db', 'HomeController@checkConnectDatabase');

    // Social Login
    Route::get('social-login/{provider}', 'Auth\LoginController@socialLogin');
    Route::get('social-callback/{provider}', 'Auth\LoginController@socialCallBack');

    Route::get('social-callback/{provider}/success', 'Auth\LoginController@emptyWithToken')->name('social.callback.token'); // For API only

    // Logs
    Route::get(config('admin.admin_route_prefix') . '/logs', '\Rap2hpoutre\LaravelLogViewer\LogViewerController@index')->middleware(['auth', 'dashboard', 'system_log_view'])->name('admin.logs');

    Route::get('/install', 'InstallerController@redirectToRequirement')->name('LaravelInstaller::welcome');
    Route::get('/install/environment', 'InstallerController@redirectToWizard')->name('LaravelInstaller::environment');
    Route::get('/konekta/price-indicator/{model}/{id}', function ($model, $id) {
        $tables = \App\Support\KonektaPriceHistory::TABLES;
        if (!isset($tables[$model]) || !ctype_digit((string) $id)) abort(404);
        $row = \Illuminate\Support\Facades\DB::table($tables[$model])->where('id', (int) $id)->first();
        if (!$row) abort(404);
        $history = \Illuminate\Support\Facades\DB::table('kn_price_history')
            ->where('object_model', $model)->where('object_id', (int) $id)
            ->whereDate('date', '>=', now()->subDays(59)->toDateString());
        $count = (clone $history)->count();
        $average = (float) ((clone $history)->avg('price') ?? 0);
        $price = \App\Support\KonektaPriceHistory::currentPrice($model, (int) $id);
        $threshold = max(1, min(50, (float) setting_item('konekta_price_badge_threshold', '5')));
        $automatic = (bool) setting_item('konekta_price_badge_enabled', '1') && $count >= 30 && $average > 0 && $price <= $average * (1 - $threshold / 100);
        $manual = (bool) ($row->kn_special_price ?? false);
        return response()->json(['show' => $manual || $automatic, 'manual' => $manual, 'automatic' => $automatic, 'history_days' => $count, 'average' => $average]);
    })->where('model', 'hotel|space|tour|boat|event|car');

    Route::fallback([\Modules\Core\Controllers\FallbackController::class, 'FallBack']);

    // Hide page update default
    Route::get('/update', 'InstallerController@redirectToHome');
    Route::get('/update/overview', 'InstallerController@redirectToHome');
    Route::get('/update/database', 'InstallerController@redirectToHome');
});
