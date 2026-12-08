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
use App\Http\Controllers\Panel\PortalAccessController;
use App\Http\Controllers\Panel\PortfolioProjectController;
use App\Http\Controllers\Panel\Print\CalculatorController;
use App\Http\Controllers\Panel\Print\DashboardController as PrintDashboardController;
use App\Http\Controllers\Panel\Print\DesignController;
use App\Http\Controllers\Panel\Print\MaterialController;
use App\Http\Controllers\Panel\Print\OrderController;
use App\Http\Controllers\Panel\Print\PrinterController;
use App\Http\Controllers\Panel\RequestController as PanelRequestController;
use App\Http\Controllers\Panel\ServiceController;
use App\Http\Controllers\Panel\SettingsController;
use App\Http\Controllers\Panel\TestimonialController;
use App\Http\Controllers\Portal\Auth\LoginController as PortalLoginController;
use App\Http\Controllers\Portal\Auth\PasswordController as PortalPasswordController;
use App\Http\Controllers\Portal\DashboardController as PortalDashboardController;
use App\Http\Controllers\Portal\OrderController as PortalOrderController;
use App\Http\Controllers\Portal\ProjectController as PortalProjectController;
use App\Http\Controllers\Portal\RequestController as PortalRequestController;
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
    Route::middleware('guest:web')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth:web')->group(function () {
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
        Route::get('clients/{client}/portal', [PortalAccessController::class, 'index'])->name('clients.portal');
        Route::post('clients/{client}/portal', [PortalAccessController::class, 'store'])->name('clients.portal.store');
        Route::post('clients/{client}/portal/{user}/invite', [PortalAccessController::class, 'resend'])->name('clients.portal.invite');
        Route::patch('clients/{client}/portal/{user}/toggle', [PortalAccessController::class, 'toggle'])->name('clients.portal.toggle');
        Route::delete('clients/{client}/portal/{user}', [PortalAccessController::class, 'destroy'])->name('clients.portal.destroy');
        Route::resource('expenses', ExpenseController::class)->except('show')->parameters(['expenses' => 'record']);

        // Impresión 3D
        Route::prefix('print')->name('print.')->group(function () {
            Route::get('/', PrintDashboardController::class)->name('dashboard');
            Route::get('calculator', [CalculatorController::class, 'show'])->name('calculator');
            Route::put('settings', [CalculatorController::class, 'saveSettings'])->name('settings');
            Route::resource('orders', OrderController::class)->except('show');
            Route::patch('orders/{order}/state', [OrderController::class, 'patch'])->name('orders.state');
            Route::post('orders/{order}/send-quote', [OrderController::class, 'sendQuote'])->name('orders.send-quote');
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

        // Solicitudes de los clientes (portal) que se convierten en tareas
        Route::get('requests', [PanelRequestController::class, 'index'])->name('requests.index');
        Route::get('requests/{clientRequest}', [PanelRequestController::class, 'show'])->name('requests.show');
        Route::patch('requests/{clientRequest}', [PanelRequestController::class, 'update'])->name('requests.update');
        Route::post('requests/{clientRequest}/comments', [PanelRequestController::class, 'comment'])->name('requests.comment');
        Route::post('requests/{clientRequest}/tasks', [PanelRequestController::class, 'storeTask'])->name('requests.tasks.store');
    });
});

/*
|--------------------------------------------------------------------------
| Portal de clientes (/clientes)
|--------------------------------------------------------------------------
| Guard «client» (tabla client_users), separado del panel. Sin registro:
| el acceso se da desde la ficha del cliente en el panel.
*/

Route::prefix('clientes')->name('portal.')->group(function () {
    Route::middleware('guest:client')->group(function () {
        Route::get('login', [PortalLoginController::class, 'create'])->name('login');
        Route::post('login', [PortalLoginController::class, 'store'])->name('login.store');
        Route::get('recuperar', [PortalPasswordController::class, 'forgot'])->name('password.forgot');
        Route::post('recuperar', [PortalPasswordController::class, 'sendLink'])->middleware('throttle:10,1')->name('password.email');
    });

    Route::get('acceso/{clientUser}', [PortalPasswordController::class, 'edit'])->name('password.edit');
    Route::post('acceso/{clientUser}', [PortalPasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');

    Route::middleware('auth:client')->group(function () {
        Route::post('logout', [PortalLoginController::class, 'destroy'])->name('logout');
        Route::get('/', PortalDashboardController::class)->name('dashboard');

        Route::get('pedidos', [PortalOrderController::class, 'index'])->name('orders.index');
        Route::get('pedidos/nuevo', [PortalOrderController::class, 'create'])->name('orders.create');
        Route::post('pedidos', [PortalOrderController::class, 'store'])->middleware('throttle:20,1')->name('orders.store');
        Route::get('pedidos/{order}', [PortalOrderController::class, 'show'])->name('orders.show');
        Route::post('pedidos/{order}/aceptar', [PortalOrderController::class, 'accept'])->name('orders.accept');
        Route::post('pedidos/{order}/rechazar', [PortalOrderController::class, 'reject'])->name('orders.reject');

        Route::get('proyectos', [PortalProjectController::class, 'index'])->name('projects.index');

        Route::get('solicitudes', [PortalRequestController::class, 'index'])->name('requests.index');
        Route::get('solicitudes/nueva', [PortalRequestController::class, 'create'])->name('requests.create');
        Route::post('solicitudes', [PortalRequestController::class, 'store'])->middleware('throttle:20,1')->name('requests.store');
        Route::get('solicitudes/{uuid}', [PortalRequestController::class, 'show'])->name('requests.show');
        Route::post('solicitudes/{uuid}/mensajes', [PortalRequestController::class, 'comment'])->middleware('throttle:30,1')->name('requests.comment');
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
