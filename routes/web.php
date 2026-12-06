<?php

use App\Http\Controllers\Panel\Auth\LoginController;
use App\Http\Controllers\Panel\ClientController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\Dev\ProjectController as DevProjectController;
use App\Http\Controllers\Panel\Dev\TaskController;
use App\Http\Controllers\Panel\Dev\TimeEntryController;
use App\Http\Controllers\Panel\ExpenseController;
use App\Http\Controllers\Panel\ExperienceController;
use App\Http\Controllers\Panel\MediaController;
use App\Http\Controllers\Panel\MenuItemController;
use App\Http\Controllers\Panel\PageController as PanelPageController;
use App\Http\Controllers\Panel\PortfolioProjectController;
use App\Http\Controllers\Panel\Print\CalculatorController;
use App\Http\Controllers\Panel\Print\DashboardController as PrintDashboardController;
use App\Http\Controllers\Panel\Print\DesignController;
use App\Http\Controllers\Panel\Print\MaterialController;
use App\Http\Controllers\Panel\Print\OrderController;
use App\Http\Controllers\Panel\Print\PrinterController;
use App\Http\Controllers\Panel\ServiceController;
use App\Http\Controllers\Panel\SettingsController;
use App\Http\Controllers\Panel\TestimonialController;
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

        // CMS: todo lo que antes estaba en data.tsx
        foreach ([
            'pages' => PanelPageController::class,
            'portfolio' => PortfolioProjectController::class,
            'services' => ServiceController::class,
            'experiences' => ExperienceController::class,
            'testimonials' => TestimonialController::class,
            'menu' => MenuItemController::class,
        ] as $name => $controller) {
            Route::resource($name, $controller)->except('show')->parameters([$name => 'record']);
        }

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');

        // Compartido por todos los módulos
        Route::resource('clients', ClientController::class)->except('show')->parameters(['clients' => 'record']);
        Route::resource('expenses', ExpenseController::class)->except('show')->parameters(['expenses' => 'record']);

        // Impresión 3D
        Route::prefix('print')->name('print.')->group(function () {
            Route::get('/', PrintDashboardController::class)->name('dashboard');
            Route::get('calculator', [CalculatorController::class, 'show'])->name('calculator');
            Route::put('settings', [CalculatorController::class, 'saveSettings'])->name('settings');
            Route::resource('orders', OrderController::class)->except('show');
            Route::patch('orders/{order}/state', [OrderController::class, 'patch'])->name('orders.state');
            Route::resource('printers', PrinterController::class)->except('show')->parameters(['printers' => 'record']);
            Route::post('materials/update-prices', [MaterialController::class, 'updatePrices'])->name('materials.prices');
            Route::resource('materials', MaterialController::class)->except('show')->parameters(['materials' => 'record']);
            Route::resource('designs', DesignController::class)->except('show')->parameters(['designs' => 'record']);
        });

        // Desarrollo web
        Route::prefix('dev')->name('dev.')->group(function () {
            Route::resource('projects', DevProjectController::class)->except('show')->parameters(['projects' => 'record']);
            Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
            Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
            Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
            Route::patch('tasks/{task}/move', [TaskController::class, 'move'])->name('tasks.move');
            Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
            Route::post('tasks/{task}/timer', [TimeEntryController::class, 'start'])->name('timer.start');
            Route::post('tasks/{task}/time', [TimeEntryController::class, 'store'])->name('time.store');
            Route::post('timer/stop', [TimeEntryController::class, 'stop'])->name('timer.stop');
        });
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
