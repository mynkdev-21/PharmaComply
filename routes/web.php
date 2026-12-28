<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Backup;
use App\Http\Controllers\Install;
use App\Http\Controllers\Product;
use App\Http\Controllers\Site;
use App\Http\Middleware\Installed;
use App\Models\Entry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], 'install', Install::class)->middleware('throttle:30,1,setup')->block(120, 5);
Route::middleware(Installed::class)->group(function () {
    Route::get('/', [Site::class, 'show'])->name('pharmacy.home');
    Route::redirect('pharmacy', '/', 301);
    Route::redirect('home', '/', 301);
    Route::get('downloads/{file}', [Product::class, 'download'])->name('product.download');
    Route::get('docs/{document}', [Product::class, 'document'])->name('product.document');
    Route::get('previews/{image}.png', [Product::class, 'preview'])->name('product.preview');

    Route::view('login', 'login')->name('login');
    Route::post('login', function (Request $r) {
        if (! Auth::attempt($r->validate(['email' => 'required|email', 'password' => 'required|string']))) {
            return back()->withErrors('Invalid email or password.');
        }
        $r->session()->regenerate();
        // Bind the session immediately, even if the browser never follows the redirect.
        $r->session()->put('password_hash_'.Auth::getDefaultDriver(), Auth::guard()->hashPasswordForCookie($r->user()->getAuthPassword()));
        Entry::audit('Signed in');

        return redirect('/admin');
    })->middleware('throttle:5,1,login');
    Route::prefix('admin')->middleware(['auth', 'auth.session', 'can:manage'])->group(function () {
        Route::post('logout', function (Request $r) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return redirect('/login');
        });
        Route::get('/', [Admin::class, 'dashboard']);
        Route::match(['get', 'post'], 'account', [Admin::class, 'account']);
        Route::get('alerts', [Admin::class, 'alerts']);
        Route::get('qr', [Admin::class, 'qr']);
        Route::get('backups', [Backup::class, 'index']);
        Route::get('backups/{id}', [Backup::class, 'download']);
        Route::post('backups/{id}', [Backup::class, 'save']);
        Route::get('{table}/csv', [Admin::class, 'export']);
        Route::post('{table}/csv', [Admin::class, 'import']);
        Route::post('adjust/{id}', [Admin::class, 'adjust']);
        Route::get('{table}/{id?}', [Admin::class, 'index']);
        Route::post('{table}/{id?}', [Admin::class, 'save']);
        Route::delete('{table}/{id}', [Admin::class, 'remove']);
    });
    Route::get('asset/{table}/{id}/{field}', [Site::class, 'asset'])->middleware('auth.session');
    Route::get('sitemap.xml', [Site::class, 'map']);
    Route::get('robots.txt', fn () => response("User-agent: *\nDisallow: /admin\nSitemap: ".view()->shared('settings')->public_url.'/sitemap.xml', 200, ['Content-Type' => 'text/plain']));
    Route::get('medicines/{id}/{slug}', [Site::class, 'detail']);
    Route::get('/{page}', [Site::class, 'show']);
});
