<?php

use App\Http\Controllers\Panel\Auth\LoginController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\PageController as PanelPageController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PortfolioController;
use App\Http\Controllers\Public\ServicesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web pública
|--------------------------------------------------------------------------
| Las mismas URLs que tenía la web Next.js, para no perder enlaces ni SEO.
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/about-me', AboutController::class)->name('about');
Route::get('/services', ServicesController::class)->name('services');
Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio');
Route::get('/project/{slug}', [PortfolioController::class, 'show'])->name('project.show');

/*
|--------------------------------------------------------------------------
| Panel privado (/panel)
|--------------------------------------------------------------------------
| Un único usuario (tú). No hay registro: el usuario se crea con
| `php artisan rastler:user`.
*/

Route::prefix('panel')->name('panel.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::resource('pages', PanelPageController::class)->except('show');
    });
});

/*
|--------------------------------------------------------------------------
| Páginas creadas desde el panel (/{slug})
|--------------------------------------------------------------------------
| Siempre al final, para no tapar ninguna ruta anterior.
*/

Route::get('/{slug}', PageController::class)
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('page.show');
