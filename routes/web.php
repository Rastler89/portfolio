<?php

use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\HomeController;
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
| Pendiente: autenticación y pantallas del CMS, Impresión 3D, Desarrollo Web
| y Facturación.
*/
