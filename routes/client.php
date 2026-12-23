<?php

/*
|--------------------------------------------------------------------------
| Routes espace client (/client/*) — chargées APRÈS routes/web.php
|--------------------------------------------------------------------------
| Ce fichier ne contient QUE les routes qui n'existent pas déjà dans le groupe
| `client.` de routes/web.php (connexion, inscription, dashboard, annonces,
| équipe, enchères, discussions… sont définis là-bas).
|
| Ne jamais redéclarer ici une route de web.php : ce fichier étant chargé en
| dernier, une route avec la même méthode + URI REMPLACE silencieusement celle
| de web.php (middlewares compris — c'est ainsi que le throttle du login et
| l'auth de plusieurs actions client avaient été perdus).
*/

use App\Http\Controllers\Client\Auth\LogoutController;
use App\Http\Controllers\Client\ClientAnnonceController;
use App\Http\Controllers\Client\ClientNadoAutoEnchereController;
use App\Http\Controllers\Client\ClientNadoAutoEncheresBidController;
use App\Models\Brand;
use Illuminate\Support\Facades\Route;

Route::prefix('client')->name('client.')->group(function () {

    // AJAX public : modèles par marque (route model binding).
    Route::get('models-by-brand/{brand}', function (Brand $brand) {
        return $brand->modeles()->select('id', 'name')->get();
    });

    Route::middleware('auth:client')->group(function () {

        Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');

        // Véhicules Auto Enchère déposés par le client (scopés par téléphone
        // dans le contrôleur). Étaient sous guest:client → inaccessibles aux
        // clients connectés.
        Route::get('/nadoautoencheres', [ClientNadoAutoEnchereController::class, 'index'])
            ->name('nadoautoencheres.index');
        Route::get('/nadoautoencheres/{id}/edit', [ClientNadoAutoEnchereController::class, 'edit'])
            ->whereNumber('id')->name('nadoautoencheres.edit');
        Route::match(['put', 'patch'], '/nadoautoencheres/{id}', [ClientNadoAutoEnchereController::class, 'update'])
            ->whereNumber('id')->name('nadoautoencheres.update');
        Route::delete('/nadoautoencheres/{id}', [ClientNadoAutoEnchereController::class, 'destroy'])
            ->whereNumber('id')->name('nadoautoencheres.destroy');

        // Mes enchères (offres du client).
        Route::get('mes-bids', [ClientNadoAutoEncheresBidController::class, 'show'])
            ->name('nadoautoencheresbid.mybids');

        // Upload temporaire des photos (formulaire annonce client).
        Route::post('/annonces/upload-temp', [ClientAnnonceController::class, 'uploadTemp'])
            ->name('annonces.uploadTemp');
    });
});
