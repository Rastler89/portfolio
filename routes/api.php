<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API de gestoría
|--------------------------------------------------------------------------
|
| La web pública y el panel van por routes/web.php con Inertia; esta es la
| única API HTTP. Cuelga de /api/office/v1 y se autentica con la cabecera
| X-Api-Key (middleware auth.apikey, pendiente de implementar).
|
*/

Route::prefix('office/v1')
    ->name('office.')
    ->middleware('throttle:office')
    ->group(function () {
        // ->middleware('auth.apikey') cuando exista la tabla api_keys
    });
