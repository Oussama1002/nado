<?php

use App\Http\Controllers\Client\Auth\RegisterController;
use App\Http\Controllers\Client\Auth\LoginController as ClientAuthController;
use App\Http\Controllers\Client\Auth\LogoutController;
use App\Http\Controllers\Client\ClientDashboardController;
use App\Http\Controllers\Client\ClientAnnonceController;
use App\Http\Controllers\Client\EquipeController;
use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;


use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\RadioController;
use App\Http\Controllers\DemandeController;
use App\Http\Controllers\Admin\DemandeAdminController;
use App\Http\Controllers\Admin\StoriesController;
use App\Http\Controllers\Admin\SocialPostController;

use App\Http\Controllers\AccessoiresController;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    PlanController,
    SellController,
    FavoriteController,
    ContactController,
    ServicesController,
    FinancementController,
    RepriseController,
    VenteController,
    BuyController,
    NadoAutoEnchereController,
    ComparisonController,
    Admin\AnnoncesController,
    Admin\PublicationController,
    Admin\AdminNadoAutoEnchereController,

    Admin\EntretienController,

    Admin\AvisTextController,
    Admin\FinancementSettingsController,
    Admin\AvisVdController,
    Admin\BrandsController,
    Admin\ColorController,
    Admin\ClientController,

    Admin\FinanceController,
    Admin\ImgSlideController,
    Admin\ModelsController,
    Admin\OffreController,
    Admin\RepriseVenteController,
    Admin\UserController,
    Admin\VenteAdminController,
    Admin\VideoAdsController,
    Admin\VilleController,
    Admin\AutoEnchereController,
    Admin\NadoAutoEnchereBidController,
    Admin\SettingsController,
    Admin\SongController,
    Admin\ExportController
};
use Illuminate\Support\Facades\Auth;

// At the bottom of web.php or where routes are defined

// Public Routes

// Language switch (FR / AR). Stores the choice in session + a 1-year cookie,
// then returns to the page the visitor came from. See App\Http\Middleware\SetLocale.
Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED, true)) {
        session(['locale' => $locale]);
        cookie()->queue(cookie('locale', $locale, 60 * 24 * 365));
    }

    return redirect()->back(fallback: '/');
})->name('locale.switch');

Route::get('/admin/annonces/approval', [AnnoncesController::class, 'approval'])->name('admin.annonces.approval');
Route::get('/admin/annonces/showAnnonce/{id}', [AnnoncesController::class, 'showAnnonce'])
    ->middleware(['auth:admin', 'module.access'])
    ->name('admin.annonces.showAnnonce');
Route::get('/', [FrontController::class, 'index']);
Route::get('/articles/{slug}', [FrontController::class, 'articleShow'])
    ->name('articles.show');
Route::get('/articles', [FrontController::class, 'articlesList'])
    ->name('articles.index');

// L'estimation est reservee aux clients connectes.
Route::middleware(['auth:client'])->group(function () {
    Route::get('/estimate-value', [App\Http\Controllers\FrontController::class, 'estimateView'])
        ->name('estimate.page');
    Route::post('/estimate-value', [App\Http\Controllers\FrontController::class, 'estimate'])
        ->name('estimate.value');
});

// Client Auth Routes
Route::get('/client/login', [ClientAuthController::class, 'showLoginForm'])->name('client.login');
Route::post('/client/login', [ClientAuthController::class, 'login'])
     ->middleware('throttle:10,1') // max 10 tentatives/minute/IP (anti brute-force)
     ->name('client.login.submit');

// nadoautoenchere login (end any existing client session first)
// (moved below near nadoautoenchere routes)

Route::get('/client/register', [RegisterController::class, 'showRegistrationForm'])->name('client.register');
Route::post('/client/register', [RegisterController::class, 'register'])->name('client.register.submit');
Route::post('/client/register/phone', [RegisterController::class, 'registerWithPhone'])->name('client.register.phone');

// Email verification — same model as password reset: signed link emailed to the client.
Route::get('/client/verify/pending', [RegisterController::class, 'showVerifyPending'])
    ->name('client.verify.pending');
Route::get('/client/verify/email/{id}', [RegisterController::class, 'verifyEmail'])
    ->middleware('signed')
    ->name('client.verify.email');
Route::post('/client/verify/resend', [RegisterController::class, 'resendVerification'])
    ->middleware('throttle:6,1')
    ->name('client.verify.resend');

// Client password reset
Route::get('/client/forgot-password', [\App\Http\Controllers\Client\Auth\ClientPasswordResetController::class, 'showLinkRequestForm'])->name('client.password.request');
Route::post('/client/forgot-password', [\App\Http\Controllers\Client\Auth\ClientPasswordResetController::class, 'sendResetLinkEmail'])->name('client.password.email');
Route::get('/client/reset-password/{token}', [\App\Http\Controllers\Client\Auth\ClientPasswordResetController::class, 'showResetForm'])->name('client.password.reset');
Route::post('/client/reset-password', [\App\Http\Controllers\Client\Auth\ClientPasswordResetController::class, 'reset'])->name('client.password.update');

// WhatsApp OTP verification
Route::get('/client/verify-whatsapp', [\App\Http\Controllers\Client\Auth\VerifyWhatsAppController::class, 'show'])->name('client.verify.whatsapp');
Route::post('/client/verify-whatsapp', [\App\Http\Controllers\Client\Auth\VerifyWhatsAppController::class, 'verify'])->name('client.verify.whatsapp.submit');
Route::post('/client/verify-whatsapp/resend', [\App\Http\Controllers\Client\Auth\VerifyWhatsAppController::class, 'resend'])->name('client.verify.whatsapp.resend');
// Inside auth:client group
Route::middleware(['auth:client'])->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
    // Photo principale (affichée sur la carte + 1re du détail). Doit précéder la resource.
    Route::post('annonces/{id}/primary-image', [ClientAnnonceController::class, 'setPrimaryImage'])->name('annonces.setPrimary');
    Route::resource('annonces', ClientAnnonceController::class); // <-- this should exist
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites');
    Route::get('/mes-demandes', [ClientDashboardController::class, 'myDemandes'])->name('mes-demandes');
    Route::post('/mes-demandes/{id}/renew', [ClientDashboardController::class, 'renewDemande'])->whereNumber('id')->name('demandes.renew');
    // Le client peut modifier / supprimer SA propre demande (scoping par client_id dans le contrôleur).
    Route::get('/mes-demandes/{id}/edit', [ClientDashboardController::class, 'editDemande'])->whereNumber('id')->name('demandes.edit');
    Route::put('/mes-demandes/{id}', [ClientDashboardController::class, 'updateDemande'])->whereNumber('id')->name('demandes.update');
    Route::delete('/mes-demandes/{id}', [ClientDashboardController::class, 'destroyDemande'])->whereNumber('id')->name('demandes.destroy');

    // Tokens (crédits) — solde, historique, recharge (paiement branché en phase 2)
    Route::get('/tokens', [\App\Http\Controllers\Client\TokenController::class, 'index'])->name('tokens');
    Route::post('/tokens/checkout', [\App\Http\Controllers\Client\TokenController::class, 'checkout'])
        ->middleware('throttle:10,60')->name('tokens.checkout');
    // Fidelity refill (one-shot when the balance hits 0) — see TokenService::grantLoyaltyBonus.
    Route::post('/tokens/loyalty-bonus', [\App\Http\Controllers\Client\TokenController::class, 'claimLoyaltyBonus'])
        ->middleware('throttle:5,60')->name('tokens.loyalty');
    Route::resource('equipe', \App\Http\Controllers\Client\EquipeController::class);
    Route::resource('nadoautoencheresbid', \App\Http\Controllers\Client\ClientNadoAutoEncheresBidController::class);

    Route::put('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/', [FrontController::class, 'index'])->name('home');
    // Bids routes
    Route::get('/nadoautoencheres/bids', [ClientNadoAutoEncheresBidController::class, 'index'])
        ->name('nadoautoencheresbid.index');
    // Recherche entreprises (AJAX)
    Route::get('search-companies', [\App\Http\Controllers\NadoAutoEnchereController::class, 'searchCompanies'])
        ->name('companies.search');

    Route::get('/export', [ClientNadoAutoEncheresBidController::class, 'export'])
        ->name('nadoautoencheresbid.export');

    Route::delete('/nadoautoencheres/bids/{id}', [ClientNadoAutoEncheresBidController::class, 'destroy'])
        ->name('nadoautoencheresbid.destroy');

    // Discussion routes
    Route::post('discussions/start', [\App\Http\Controllers\Client\DiscussionController::class, 'startOrGet'])->name('discussions.start');
    Route::get('discussions', [\App\Http\Controllers\Client\DiscussionController::class, 'index'])->name('discussions.index');
    Route::get('discussions/{discussion}', [\App\Http\Controllers\Client\DiscussionController::class, 'show'])->name('discussions.show');
    Route::post('discussions/{discussion}/send', [\App\Http\Controllers\Client\DiscussionController::class, 'sendMessage'])->name('discussions.send');
    Route::get('discussions/{discussion}/messages', [\App\Http\Controllers\Client\DiscussionController::class, 'messages'])->name('discussions.messages');
});

// Route::prefix('admin')->group(function () {
//     Route::get('nadoautoenchere/create', [NadoAutoEnchereController::class, 'create'])->name('admin.nadoautoenchere.create');
//     Route::post('nadoautoenchere', [NadoAutoEnchereController::class, 'store'])->name('admin.nadoautoenchere.store');
//     Route::get('nadoautoenchere/{id}/edit', [NadoAutoEnchereController::class, 'edit'])->name('admin.nadoautoenchere.edit');
//     Route::put('nadoautoenchere/{id}', [NadoAutoEnchereController::class, 'update'])->name('admin.nadoautoenchere.update');
//     Route::delete('nadoautoenchere/{id}', [NadoAutoEnchereController::class, 'destroy'])->name('admin.nadoautoenchere.destroy');

//    });
// Public route (no auth)
Route::get('/nadoautoenchere/prelogin', [NadoAutoEnchereController::class, 'prelogin'])
    ->name('nadoautoenchere.prelogin');

Route::get('/nadoautoenchere/register', [NadoAutoEnchereController::class, 'register'])
    ->name('nadoautoenchere.register');

// Client déjà connecté → accès enchères sans réinscription (upgrade du compte).
Route::post('/nadoautoenchere/upgrade', [NadoAutoEnchereController::class, 'upgrade'])
    ->middleware('auth:client')
    ->name('nadoautoenchere.upgrade');

Route::get('/nadoautoenchere/login', function () {
    // ensure clean session when switching to enchere login
    if (Auth::guard('client')->check()) {
        Auth::guard('client')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }
    // Clear any stored redirect (e.g. from vente modal → client login)
    // so the enchere login always goes to prelogin after auth
    request()->session()->forget('url.intended');
    return view('nadoautoenchere.login');
})->name('nadoautoenchere.login');

// Alias submit route for the enchere login page
Route::post('/nadoautoenchere/login', [ClientAuthController::class, 'login'])
    ->name('nadoautoenchere.login.submit');

Route::get('/nadoautoenchere/vendre', function () {
    $brandsData = \App\Models\Brand::with('modeles')->orderBy('name')->get()->map(function ($b) {
        return [
            'id'      => $b->id,
            'name'    => $b->name,
            'modeles' => $b->modeles->map(function ($m) {
                return ['id' => $m->id, 'name' => $m->name];
            })->values(),
        ];
    })->values();
    return view('nadoautoenchere.vendre', ['brandsJson' => json_encode($brandsData)]);
})->name('nadoautoenchere.vendre');

// Persiste une demande de vente (véhicules soumis depuis le modal vendre).
Route::post('/nadoautoenchere/vendre/submit', [NadoAutoEnchereController::class, 'storeSellRequest'])
    ->middleware(['auth:client', 'throttle:10,60'])->name('nadoautoenchere.vendre.submit');

// ✅ Use controller with middleware
Route::middleware(['flotte.enchere'])->group(function () {
    Route::get('/nadoautoenchere/categories', [NadoAutoEnchereController::class, 'categories'])->name('nadoautoenchere.categories');
    Route::get('/client/filter-categories', [App\Http\Controllers\NadoAutoEnchereController::class, 'filterCategories'])
        ->name('nadoautoenchere.filterCategories');

    Route::get('/nadoautoenchere', [NadoAutoEnchereController::class, 'index'])->name('nadoautoenchere.index');
    // Favori d'enchère (toggle). Doit précéder la route générique {id}.
    Route::post('/nadoautoenchere/{id}/favorite', [NadoAutoEnchereController::class, 'favorite'])
        ->whereNumber('id')->name('nadoautoenchere.favorite');
    // Endpoint JSON léger pour le polling live du front (doit précéder {id} générique).
    Route::get('/nadoautoenchere/{id}/state', [NadoAutoEnchereController::class, 'state'])
        ->whereNumber('id')->name('nadoautoenchere.state');
    Route::get('/nadoautoenchere/{id}', [NadoAutoEnchereController::class, 'show'])->name('nadoautoenchere.show');
    Route::post('/nadoautoenchere/{id}/proposer-prix', [NadoAutoEnchereController::class, 'proposerPrix'])
        ->name('nadoautoenchere.proposerPrix');
    // Add a prefix to the PDF route
    Route::get('/nadoautoenchere/pdf/{pdf}', [NadoAutoEnchereController::class, 'showPdf'])
        ->name('nadoautoenchere.pdf');
});

Route::get('/', [FrontController::class, 'index'])->name('index');
Route::resource('/vendre', SellController::class);
Route::resource('/contactez-nous', ContactController::class);
Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
// Show index.blade.php (with the two boxes and button)
// Page d’intro (juste le bouton)
Route::get('/reprise', [App\Http\Controllers\RepriseController::class, 'index'])->name('reprise.index');
Route::get('/reprise/{id}', [App\Http\Controllers\RepriseController::class, 'destroy'])->name('reprise.destroy');

Route::get('/reprise/store', [App\Http\Controllers\RepriseController::class, 'store'])->name('reprise.reprise');

Route::get('/get-models', [App\Http\Controllers\RepriseController::class, 'getModels'])->name('get.models');

// Public
Route::get('/nadoautoenchere', [NadoAutoEnchereController::class, 'publicIndex'])->name('nadoautoenchere.index');
// Route::get('/nadoautoenchere/{id}', [NadoAutoEnchereController::class, 'show'])->name('nadoautoenchere.show');

// Page du formulaire (avec les données)
//  Route::get('/reprise/formulaire', [App\Http\Controllers\RepriseController::class, 'form'])->name('reprise.form'); 
Route::get('/reprises/formulaire', [App\Http\Controllers\RepriseController::class, 'form'])->name('reprise.form');




Route::get('/vente', [VenteController::class, 'index'])->name('vente.index');
Route::get('/vente/formulaire', [VenteController::class, 'form'])->name('vente.form');
Route::get('/vente/particulier', [VenteController::class, 'particulier'])->name('vente.particulier');
Route::get('/vente/pro', [VenteController::class, 'pro'])->name('vente.pro');
Route::post('/vente/pro/store', [VenteController::class, 'storePro'])->name('vente.pro.store');
Route::get('/get-models', [App\Http\Controllers\VenteController::class, 'getModels'])->name('get.models');
Route::post('/vente/store', [VenteController::class, 'store'])->name('vente.store')->middleware('auth:client');

// Pré-remplissage IA depuis la carte grise (gated : flag + auth + rate-limit).
Route::post('/vente/carte-grise/extract', [\App\Http\Controllers\CarteGriseController::class, 'extract'])
    ->middleware(['auth:client', 'throttle:20,60'])
    ->name('cartegrise.extract');

// Vérification situation légale (opposition NARSA) — flux guidé (gated : flag + auth:client).
Route::middleware(['auth:client'])->group(function () {
    Route::get('/verification-legale', [\App\Http\Controllers\LegalCheckController::class, 'form'])
        ->name('legalcheck.form');
    Route::post('/verification-legale', [\App\Http\Controllers\LegalCheckController::class, 'store'])
        ->middleware('throttle:10,60')
        ->name('legalcheck.store');

    // Demande différée : le service NARSA intégré est en panne ("Une erreur est
    // survenue, réessayez plus tard"). Le vendeur laisse son matricule et on lui
    // envoie le résultat par email dès que le service est de nouveau disponible.
    Route::post('/verification-legale/demande', [\App\Http\Controllers\LegalCheckController::class, 'requestDeferred'])
        ->middleware('throttle:10,60')
        ->name('legalcheck.request');
});

// Fresh CSRF token for long-lived forms (vente modal) — avoids 419 when the
// session was regenerated in another tab (login/logout) or has expired
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store');
})->name('csrf.token');

// Increment a story's view counter when it is opened (homepage stories).
Route::post('/stories/{story}/view', function (\App\Models\Story $story) {
    $story->increment('views');
    return response()->json(['views' => $story->views])->header('Cache-Control', 'no-store');
})->name('stories.view');

Route::get('/a-propos', function () {
    $stories = \App\Models\Story::query()
        ->where('expires_at', '>', now())
        ->orderByDesc('id')
        ->limit(12)
        ->get();

    return view('about', compact('stories'));
})->name('about.index');
Route::get('/accessoires', [AccessoiresController::class, 'index'])->name('accessoires.index');

// Nado Radio — page lifestyle opt-in, gated par le flag radio.enabled (OFF → 404).
Route::get('/nado-radio', [RadioController::class, 'index'])->name('nado-radio.index');
// Ancienne URL publique : servait l'aperçu ADMIN (annonces inactives incluses)
// à n'importe qui. Désormais : 301 vers la fiche publique si l'annonce est
// active, 404 sinon. L'aperçu admin reste sur /admin/annonces/{id}.
Route::get('/annonces/{id}', function ($id) {
    $annonce = \App\Models\Annonces::where('active', 1)->findOrFail($id);
    $brand  = $annonce->brand?->name ?? (is_numeric($annonce->mark) ? '' : (string) $annonce->mark);
    $modele = $annonce->modeleRelation?->name ?? (is_numeric($annonce->modele) ? '' : (string) $annonce->modele);

    return redirect()->route('achat.detail', [
        'marque' => str_replace(' ', '', $brand) ?: 'voiture',
        'modele' => str_replace(' ', '', $modele) ?: 'occasion',
        'id'     => $annonce->id,
    ], 301);
})->whereNumber('id')->name('annonces.show');

Route::resource('/services', ServicesController::class);
Route::resource('/financement', FinancementController::class);
Route::resource('/reprise', RepriseController::class);
Route::resource('/nadoautoenchere', NadoAutoEnchereController::class);

Route::resource('/vente', VenteController::class);

Route::resource('/comparison', ComparisonController::class);
Route::resource('annonce', SellController::class)->middleware('auth');

Route::get('/achat/voiture/{marque}_{modele}_{id}.html', [BuyController::class, 'show'])->name('achat.detail');
//Route::get('/achat/incrementviews/{id}', [AchatController::class, 'incrementViews'])->name('achat.incrementviews');

Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');

Route::post('/annonces/{id}/proposer-prix', [AnnoncesController::class, 'proposerPrix'])->name('annonces.proposerPrix')->middleware('auth:client');;
Route::post('/nadoautoenchere/{id}/proposer-prix', [NadoAutoEnchereController::class, 'proposerPrix'])->name('nadoautoenchere.proposerPrix');


Route::middleware(['auth'])->group(function () {
    Route::get('/client/profile', [ProfileController::class, 'index'])->name('client.profile');
});
// User Profile
Route::middleware(['auth'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'index'])->name('profile');
});
Route::middleware('auth:client')->group(function () {
    Route::post('/annonce/{id}/favorite', [FavoriteController::class, 'toggle'])->name('favorite.toggle');

    // Recherches sauvegardées (discovery.saved_searches)
    Route::get('/mes-recherches', [\App\Http\Controllers\Client\SavedSearchController::class, 'index'])->name('saved-searches.index');
    Route::post('/mes-recherches', [\App\Http\Controllers\Client\SavedSearchController::class, 'store'])->name('saved-searches.store');
    Route::post('/mes-recherches/{id}/rename', [\App\Http\Controllers\Client\SavedSearchController::class, 'rename'])->whereNumber('id')->name('saved-searches.rename');
    Route::post('/mes-recherches/{id}/toggle', [\App\Http\Controllers\Client\SavedSearchController::class, 'toggle'])->whereNumber('id')->name('saved-searches.toggle');
    Route::delete('/mes-recherches/{id}', [\App\Http\Controllers\Client\SavedSearchController::class, 'destroy'])->whereNumber('id')->name('saved-searches.destroy');
});

Route::middleware('auth')->get('/annonce', function () {
    return redirect()->route('annonces.index');
})->name('dashboard');
Route::get('/admin/autoenchere/nav', function () {
    return view('admin.layouts.autoenchere_navigation');
})->middleware('auth:admin')->name('admin.autoenchere.nav');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/clients/approval', [ClientApprovalController::class, 'index'])->name('admin.clients.approval');
    Route::patch('/admin/clients/{id}/update-type', [ClientController::class, 'updateType'])
        ->name('admin.clients.updateType');

    Route::post('/admin/clients/approve/{id}', [ClientApprovalController::class, 'approve'])->name('admin.clients.approve');

    Route::get('/admin/clients/{id}', [ClientController::class, 'show'])->whereNumber('id')->name('admin.clients.show');
    Route::delete('/admin/clients/{id}', [ClientController::class, 'destroy'])->whereNumber('id')->name('admin.clients.destroy');
});



Route::get('clients', [ClientController::class, 'index'])->name('clients.index');

// Admin Routes
// 🟢 Admin Auth Routes
Route::prefix('admin')->name('admin.')->middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});
Route::middleware(['auth:admin', 'module.access'])->group(function () {
    // Estimations soumises par les clients
    Route::get('/admin/estimations', [App\Http\Controllers\Admin\EstimationController::class, 'index'])
        ->name('admin.estimations.index');
    Route::get('/admin/estimations/{id}', [App\Http\Controllers\Admin\EstimationController::class, 'show'])
        ->name('admin.estimations.show');
    Route::delete('/admin/estimations/{id}', [App\Http\Controllers\Admin\EstimationController::class, 'destroy'])
        ->name('admin.estimations.destroy');

    Route::get('/admin/users', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/ventes', [VenteController::class, 'index'])->name('ventes.index');
    Route::get('/reprises', [RepriseVenteController::class, 'index'])->name('reprises.index');
    Route::get('/finances', [FinanceController::class, 'index'])->name('finances.index');
    Route::get('/FinancementSettings/edit', [FinancementSettingsController::class, 'edit'])->name('FinancementSettings.edit');
    Route::put('/FinancementSettings', [FinancementSettingsController::class, 'update'])->name('FinancementSettings.update');
    Route::get('/FinancementSettings', [FinancementSettingsController::class, 'index'])->name('FinancementSettings.index');
    Route::delete('/reprises/{id}', [RepriseVenteController::class, 'destroy'])->name('reprises.destroy');

    Route::get('/offres', [OffreController::class, 'index'])->name('offres.index');
    Route::get('/colors', [ColorController::class, 'index'])->name('colors.index');
    Route::get('/villes', [VilleController::class, 'index'])->name('villes.index');
    Route::get('/brands', [BrandsController::class, 'index'])->name('brands.index');
    Route::get('/annonces', [AnnoncesController::class, 'index'])->name('annonces.index');
    Route::get('/models', [ModelsController::class, 'index'])->name('models.index');
    Route::get('/autoenchere', [AutoEnchereController::class, 'index'])->name('autoenchere.index');
    Route::get('/admin/nadoautoencherebid/export', [NadoAutoEnchereBidController::class, 'export'])
        ->name('admin.nadoautoencherebid.export');


    Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('clients/approval', [ClientController::class, 'approval'])->name('clients.approval');
    Route::post('clients/{id}/approve', [ClientController::class, 'approve'])->name('clients.approve');
    Route::delete('clients/{id}', [ClientController::class, 'destroy'])->name('clients.destroy');
    Route::get('entretiens', [EntretienController::class, 'index'])->name('entretiens.index');
    Route::get('entretiens/create/{annonce}', [EntretienController::class, 'create'])->name('entretiens.create');

    Route::post('entretiens/create/{annonce}', [\App\Http\Controllers\Admin\EntretienController::class, 'create'])->name('entretiens.create');
});
Route::post('/admin/annonces/toggle-homepage', [App\Http\Controllers\Admin\AnnoncesController::class, 'toggleHomepage'])
    ->middleware(['auth:admin', 'module.access'])
    ->name('admin.annonces.toggleHomepage');
// ⬇️ place this before the resource
Route::get('/achat/models-by-brand/{brandId}', [BuyController::class, 'getModelsByBrand'])
    ->name('achat.models.by.brand');

// then the resource route
Route::resource('/achat', BuyController::class);

// 🟢 Admin Protected Routes
Route::prefix('admin')->name('admin.')->middleware('auth:admin')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Blog articles management
    Route::patch('articles/{id}/toggle', [\App\Http\Controllers\Admin\ArticleController::class, 'toggleActive'])
        ->name('articles.toggle');
    // In-editor image upload (TinyMCE drag & drop / file picker)
    Route::post('articles/upload-image', [\App\Http\Controllers\Admin\ArticleController::class, 'uploadImage'])
        ->name('articles.uploadImage');
    Route::resource('articles', \App\Http\Controllers\Admin\ArticleController::class)->except(['show']);
    // AJAX uniqueness probe for the admin form — must stay above Route::resource('annonces')
    Route::get('annonces/check-matricule', [AnnoncesController::class, 'checkMatricule'])->name('annonces.checkMatricule');
    // Archive (soft-deleted annonces) — must stay above Route::resource('annonces')
    Route::get('annonces/archive', [AnnoncesController::class, 'archive'])->name('annonces.archive');
    Route::patch('annonces/{id}/restore', [AnnoncesController::class, 'restore'])->name('annonces.restore');
    Route::delete('annonces/{id}/force-delete', [AnnoncesController::class, 'forceDelete'])->name('annonces.forceDelete');
    // Photos : suppression d'une photo + définition de l'image principale (carte + détail).
    Route::post('annonces/{id}/deleteImage', [AnnoncesController::class, 'deleteImage'])->name('annonces.deleteImage');
    Route::post('annonces/{id}/primary-image', [AnnoncesController::class, 'setPrimaryImage'])->name('annonces.setPrimary');

    // Fiche véhicule (vue DMS : récap, deal, PV, dépenses, docs)
    // Doit rester AU-DESSUS de Route::resource('annonces') pour ne pas être avalé par {annonce}.
    Route::get('annonces/stock', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'stockIndex'])
        ->name('annonces.stock');
    Route::get('annonces/{id}/fiche', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'show'])
        ->name('annonces.fiche');

    // Deal financier + acheteur (update inline)
    Route::post('annonces/{id}/fiche/deal', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'updateDeal'])
        ->name('annonces.fiche.deal.update');

    // PV de réception
    Route::get('annonces/{id}/fiche/pv/new', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'createInspection'])
        ->name('annonces.fiche.pv.create');
    Route::post('annonces/{id}/fiche/pv', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'storeInspection'])
        ->name('annonces.fiche.pv.store');
    Route::delete('annonces/{id}/fiche/pv/{pvId}', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'destroyInspection'])
        ->name('annonces.fiche.pv.destroy');
    Route::get('annonces/{id}/fiche/pv/{pvId}/rapport', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'showInspectionReport'])
        ->name('annonces.fiche.pv.rapport');
    Route::post('annonces/{id}/fiche/pv/{pvId}/whatsapp', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'sendInspectionWhatsapp'])
        ->name('annonces.fiche.pv.whatsapp');

    // Dépenses
    Route::post('annonces/{id}/fiche/expense', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'storeExpense'])
        ->name('annonces.fiche.expense.store');
    Route::delete('annonces/{id}/fiche/expense/{expenseId}', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'destroyExpense'])
        ->name('annonces.fiche.expense.destroy');

    // Documents imprimables (navigateur → Imprimer / Enregistrer en PDF)
    Route::get('annonces/{id}/fiche/document/{type}', [\App\Http\Controllers\Admin\VehicleFicheController::class, 'document'])
        ->name('annonces.fiche.document');

    Route::resource('annonces', AnnoncesController::class);

    // Argus Nado — ops dashboard
    Route::get('argus',              [\App\Http\Controllers\Admin\ArgusAdminController::class, 'index'])->name('argus.index');
    Route::get('argus/thin',         [\App\Http\Controllers\Admin\ArgusAdminController::class, 'thin'])->name('argus.thin');
    Route::post('argus/flush-cache', [\App\Http\Controllers\Admin\ArgusAdminController::class, 'flush'])->name('argus.flush');
    Route::post('argus/refresh-now', [\App\Http\Controllers\Admin\ArgusAdminController::class, 'refresh'])->name('argus.refresh');

    Route::resource('ville', VilleController::class); // <-- this line
    Route::resource('entretiens', EntretienController::class); // <-- this line
    Route::get('/FinancementSettings', [FinancementSettingsController::class, 'index'])->name('FinancementSettings.index');
    Route::put('/FinancementSettings', [FinancementSettingsController::class, 'update'])->name('FinancementSettings.update');
    // Doit précéder la resource : résolution AJAX d'un lien Google Maps (admin form)
    Route::post('nadoautoenchere/resolve-maps', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'resolveMaps'])
        ->name('nadoautoenchere.resolveMaps');
    Route::post('nadoautoenchere/{id}/toggle-active', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'toggleActive'])
        ->name('nadoautoenchere.toggleActive');
    // Gestion enchère compétitive (doivent précéder la resource).
    Route::get('nadoautoenchere/{id}/manage', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'manage'])
        ->whereNumber('id')->name('nadoautoenchere.manage');
    Route::post('nadoautoenchere/{id}/set-auction', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'setAuction'])
        ->whereNumber('id')->name('nadoautoenchere.setAuction');
    Route::post('nadoautoenchere/{id}/action', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'auctionAction'])
        ->whereNumber('id')->name('nadoautoenchere.action');
    Route::post('nadoautoenchere/{id}/declare-winner', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'declareWinner'])
        ->whereNumber('id')->name('nadoautoenchere.declareWinner');
    // Demandes de vente (véhicules soumis par les vendeurs).
    Route::get('nadoautoenchere-sell-requests', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'sellRequests'])
        ->name('nadoautoenchere.sellRequests');
    Route::post('nadoautoenchere-sell-requests/{id}/status', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'sellRequestStatus'])
        ->whereNumber('id')->name('nadoautoenchere.sellRequests.status');
    Route::delete('nadoautoenchere-sell-requests/{id}', [\App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class, 'sellRequestDestroy'])
        ->whereNumber('id')->name('nadoautoenchere.sellRequests.destroy');
    Route::resource('nadoautoenchere', \App\Http\Controllers\Admin\AdminNadoAutoEnchereController::class);

    Route::resource('videoads', VideoAdsController::class); // <-- this line
    Route::resource('imgslider', ImgSlideController::class); // <-- this line
    Route::post('songs/settings', [SongController::class, 'updateSettings'])->name('songs.settings'); // réglages Nado Radio
    Route::resource('songs', SongController::class); // Nado Radio catalogue
    Route::get('export/{module}', [ExportController::class, 'export'])->name('export'); // export Excel générique
    Route::resource('models', ModelsController::class); // <-- this line
    Route::resource('avistext', AvisTextController::class); // <-- this line
    Route::resource('avis-vd', AvisVdController::class); // legacy slug
    // Backwards-compatible routes used by views (admin.avisvideos.*)
    Route::resource('avisvideos', AvisVdController::class)->names('avisvideos');
    Route::resource('offres', OffreController::class); // <-- this line
    Route::get('admin/autoenchere/{id}', [AutoEnchereController::class, 'show'])->name('admin.autoenchere.show');
    Route::get('publications/', [PublicationController::class, 'index'])->name('publications.index');
    Route::get('publications/create', [PublicationController::class, 'create'])->name('publications.create');
    Route::post('publications/', [PublicationController::class, 'store'])->name('publications.store');
    Route::get('publications/{publication}/edit', [PublicationController::class, 'edit'])->name('publications.edit');

    Route::get('colors/edit', [ColorController::class, 'edit'])->name('colors.edit');
    Route::put('publications/{publication}', [PublicationController::class, 'update'])->name('publications.update');
    Route::delete('publications/{publication}', [PublicationController::class, 'destroy'])->name('publications.destroy');
    Route::post('publications/reorder', [PublicationController::class, 'reorder'])->name('publications.reorder');
    Route::resource('autoenchere', AutoEnchereController::class);
    Route::resource('nadoautoencherebid', NadoAutoEnchereBidController::class);

    Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
    // Clients Auto Enchère (type flotte&enchere) — liste dédiée côté enchère.
    Route::get('enchere-clients', [ClientController::class, 'encheresClients'])->name('nadoautoenchere.clients');
    Route::post('enchere-clients/{id}/approve', [ClientController::class, 'approveEnchere'])->name('nadoautoenchere.clients.approve');
    Route::get('clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::get('clients/store', [ClientController::class, 'store'])->name('clients.store');
    Route::resource('clients', \App\Http\Controllers\Admin\ClientController::class)->except(['edit', 'update']);

    Route::get('entretiens/create/{annonce}', [EntretienController::class, 'create'])->name('entretiens.create');
    Route::get('entretiens', [\App\Http\Controllers\Admin\EntretienController::class, 'index'])->name('entretiens.index');
    Route::get('/clients/{id}', [ClientController::class, 'show'])->whereNumber('id')->name('clients.show');
    Route::get('annonces/approval', [AnnoncesController::class, 'approval'])->name('annonces.approval');
    Route::patch('annonces/{id}/approve', [AnnoncesController::class, 'approve'])->name('annonces.approve');
    Route::get('clients/approval', [ClientController::class, 'approval'])->name('clients.approval');
    Route::post('clients/{id}/approve', [ClientController::class, 'approve'])->name('clients.approve');
    Route::delete('clients/{id}', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::get('/clients/{id}/verify', [ClientController::class, 'verify'])
        ->name('clients.verify');


    Route::patch('/clients/{client}/verify', [ClientController::class, 'toggleVerification'])
        ->name('admin.clients.toggleVerification');

    // Accès illimité (tokens illimités) — doit être sous le guard admin (auth:admin).
    Route::patch('/clients/{id}/unlimited', [ClientController::class, 'toggleUnlimited'])
        ->name('admin.clients.toggleUnlimited');




    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // all your admin resources go here:
    Route::post('/annonces/{id}/verify', [AnnoncesController::class, 'verify'])->name('annonces.verify');
    Route::resource('annonces', AnnoncesController::class);
    Route::resource('avis-text', AvisTextController::class);
    Route::resource('avis-vd', AvisVdController::class);
    Route::resource('brands', BrandsController::class);
    Route::post('stories/{id}/pin', [StoriesController::class, 'pin'])->name('stories.pin');
    Route::resource('stories', StoriesController::class);
    Route::resource('social-posts', SocialPostController::class)->except(['show']);
    Route::resource('colors', ColorController::class);
    Route::resource('finances', FinanceController::class);
    // Route::resource('FinancementSettings', FinancementSettingsController::class);

    Route::resource('img-slides', ImgSlideController::class);
    Route::resource('models', ModelsController::class);
    Route::resource('offres', OffreController::class);
    Route::resource('reprises', RepriseVenteController::class);
    Route::resource('users', UserController::class);
    Route::resource('ventes', VenteAdminController::class);
    Route::resource('video-ads', VideoAdsController::class);
    Route::resource('villes', VilleController::class);
    Route::get('/admin/users', [UserController::class, 'index'])->name('users.index');

    Route::get('/clients/{id}/verify', [ClientController::class, 'verify'])
        ->name('clients.verify');
    Route::get('client-approvals', [ClientApprovalController::class, 'index'])->name('client.approvals');
    Route::post('client-approve/{id}', [ClientApprovalController::class, 'approve'])->name('client.approve');

    // Discussions
    Route::get('discussions', [\App\Http\Controllers\Admin\DiscussionController::class, 'index'])->name('discussions.index');
    Route::get('discussions/{discussion}', [\App\Http\Controllers\Admin\DiscussionController::class, 'show'])->name('discussions.show');
    Route::post('discussions/{discussion}/send', [\App\Http\Controllers\Admin\DiscussionController::class, 'sendMessage'])->name('discussions.send');
    Route::get('discussions/{discussion}/messages', [\App\Http\Controllers\Admin\DiscussionController::class, 'messages'])->name('discussions.messages');
    Route::patch('discussions/{discussion}/close', [\App\Http\Controllers\Admin\DiscussionController::class, 'close'])->name('discussions.close');
    Route::patch('discussions/{discussion}/reopen', [\App\Http\Controllers\Admin\DiscussionController::class, 'reopen'])->name('discussions.reopen');
});
/*
|--------------------------------------------------------------------------
| Configuration marketplace (doc 02 — §6.bis)
| Panneau admin : prix, taux, durées, feature-flags. Zéro valeur en dur.
|--------------------------------------------------------------------------
*/
Route::prefix('admin/settings')->name('admin.settings.')
    ->middleware(['auth:admin', 'module.access'])
    ->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::post('/toggle/{key}', [SettingsController::class, 'toggle'])->name('toggle');

        // L'ancienne page /admin/settings/whatsapp est remplacée par Intégrations.
        Route::get('/whatsapp', fn () => redirect()->route('admin.integrations.index'));

        Route::get('/{group}', [SettingsController::class, 'group'])->name('group');
        Route::post('/{group}', [SettingsController::class, 'update'])->name('update');
    });


/*
|--------------------------------------------------------------------------
| Admin — Intégrations (Meta + WhatsApp, multi-numéros)
|--------------------------------------------------------------------------
*/
Route::prefix('admin/integrations')->name('admin.integrations.')
    ->middleware(['auth:admin', 'module.access'])
    ->group(function () {
        Route::get('/',                 [\App\Http\Controllers\Admin\IntegrationsController::class, 'index'])->name('index');
        Route::post('/whatsapp',        [\App\Http\Controllers\Admin\IntegrationsController::class, 'saveWhatsApp'])->name('whatsapp.save');
        Route::post('/whatsapp/test',   [\App\Http\Controllers\Admin\IntegrationsController::class, 'testWhatsApp'])->name('whatsapp.test');
        Route::post('/numbers',         [\App\Http\Controllers\Admin\IntegrationsController::class, 'storeNumber'])->name('numbers.store');
        Route::post('/numbers/import',  [\App\Http\Controllers\Admin\IntegrationsController::class, 'importNumbers'])->name('numbers.import');
        Route::post('/numbers/{number}/default', [\App\Http\Controllers\Admin\IntegrationsController::class, 'setDefaultNumber'])->name('numbers.default');
        Route::delete('/numbers/{number}',       [\App\Http\Controllers\Admin\IntegrationsController::class, 'destroyNumber'])->name('numbers.destroy');
    });

// ─── Pages légales (publiques) — requises par Meta / RGPD ───
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');

/*
|--------------------------------------------------------------------------
| WhatsApp — webhook public (Meta → nous) + boîte de réception admin
|--------------------------------------------------------------------------
*/
// ─── Argus Nado (public pricing) — gated by argus.enabled.
Route::middleware('feature:argus.enabled')->group(function () {
    Route::get('/argus', [\App\Http\Controllers\ArgusController::class, 'index'])->name('argus.index');

    // Estimation wizard + endpoints (Phase 2)
    Route::get('/argus/estimation', [\App\Http\Controllers\ArgusEstimationController::class, 'show'])->name('argus.estimation');
    Route::post('/argus/estimation/compute', [\App\Http\Controllers\ArgusEstimationController::class, 'compute'])
        ->middleware('throttle:30,1')->name('argus.estimation.compute');
    Route::get('/argus/quick-estimate', [\App\Http\Controllers\ArgusEstimationController::class, 'quickEstimate'])
        ->middleware('throttle:60,1')->name('argus.quick');

    // Compare page (Phase 5) — must come before /{brand} so the slug doesn't swallow it.
    Route::get('/argus/comparer', [\App\Http\Controllers\ArgusController::class, 'compare'])->name('argus.compare');

    Route::get('/argus/{brand}', [\App\Http\Controllers\ArgusController::class, 'brand'])->name('argus.brand');
    Route::get('/argus/{brand}/{model}', [\App\Http\Controllers\ArgusController::class, 'model'])->name('argus.model');
});

Route::get('/whatsapp/webhook',  [\App\Http\Controllers\WhatsAppWebhookController::class, 'verify']);
Route::post('/whatsapp/webhook', [\App\Http\Controllers\WhatsAppWebhookController::class, 'receive']);

Route::prefix('admin/whatsapp')->name('admin.whatsapp.')
    ->middleware(['auth:admin', 'module.access'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\WhatsAppInboxController::class, 'index'])->name('index');
        Route::post('/start', [\App\Http\Controllers\Admin\WhatsAppInboxController::class, 'start'])->name('start');

        // Journal des diffusions (WhatsApp + Facebook) — lecture seule.
        // Doit précéder la route param /{conversation}.
        Route::get('broadcasts',              [\App\Http\Controllers\Admin\BroadcastController::class, 'index'])->name('broadcasts.index');

        // Pros WhatsApp — carnet des numéros destinataires de diffusions
        // (nouvelles demandes acheteur, mais aussi push d'annonces ou d'enchères).
        // Doit précéder la route param /{conversation} pour que "pros" ne soit pas
        // capturé comme un ID de conversation.
        Route::get('pros',                    [\App\Http\Controllers\Admin\ProWhatsappRecipientController::class, 'index'])->name('pros.index');
        Route::get('pros/create',             [\App\Http\Controllers\Admin\ProWhatsappRecipientController::class, 'create'])->name('pros.create');
        Route::post('pros',                   [\App\Http\Controllers\Admin\ProWhatsappRecipientController::class, 'store'])->name('pros.store');
        Route::get('pros/{pro}/edit',         [\App\Http\Controllers\Admin\ProWhatsappRecipientController::class, 'edit'])->name('pros.edit');
        Route::put('pros/{pro}',              [\App\Http\Controllers\Admin\ProWhatsappRecipientController::class, 'update'])->name('pros.update');
        Route::post('pros/{pro}/toggle',      [\App\Http\Controllers\Admin\ProWhatsappRecipientController::class, 'toggle'])->name('pros.toggle');
        Route::delete('pros/{pro}',           [\App\Http\Controllers\Admin\ProWhatsappRecipientController::class, 'destroy'])->name('pros.destroy');

        // Templates (modèles) gérés directement sur Meta.
        Route::get('/templates', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'index'])->name('templates.index');
        // Diagnostics des notifications WhatsApp proactives — utilisé pour vérifier
        // que les auto-notifs (demandes, légal, OTP…) partent réellement à Meta.
        Route::get('/templates/diagnostics', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'diagnostics'])->name('templates.diagnostics');
        Route::post('/templates/diagnostics', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'runDiagnostic'])->name('templates.diagnostics.run');
        Route::get('/templates/create', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'create'])->name('templates.create');
        Route::post('/templates', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'store'])->name('templates.store');
        Route::get('/templates/drafts/{draft}/edit', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'editDraft'])->name('templates.drafts.edit');
        Route::put('/templates/drafts/{draft}', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'updateDraft'])->name('templates.drafts.update');
        Route::post('/templates/drafts/{draft}/submit', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'submit'])->name('templates.drafts.submit');
        Route::delete('/templates/drafts/{draft}', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'destroyDraft'])->name('templates.drafts.destroy');
        Route::delete('/templates/{name}', [\App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'destroy'])->name('templates.destroy');

        Route::get('/{conversation}', [\App\Http\Controllers\Admin\WhatsAppInboxController::class, 'show'])->name('show');
        Route::post('/{conversation}/reply', [\App\Http\Controllers\Admin\WhatsAppInboxController::class, 'reply'])->name('reply');
        Route::post('/{conversation}/send-template', [\App\Http\Controllers\Admin\WhatsAppInboxController::class, 'sendTemplate'])->name('send-template');
    });

/*
|--------------------------------------------------------------------------
| Revue admin — Vérifications situation légale (opposition NARSA)
|--------------------------------------------------------------------------
*/
Route::prefix('admin/legal-checks')->name('admin.legalchecks.')
    ->middleware(['auth:admin', 'module.access'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LegalCheckController::class, 'index'])->name('index');
        Route::get('/{legalCheck}', [\App\Http\Controllers\Admin\LegalCheckController::class, 'show'])->name('show');
        Route::get('/{legalCheck}/screenshot', [\App\Http\Controllers\Admin\LegalCheckController::class, 'screenshot'])->name('screenshot');
        Route::post('/{legalCheck}/confirm', [\App\Http\Controllers\Admin\LegalCheckController::class, 'confirm'])->name('confirm');
        Route::post('/{legalCheck}/reject', [\App\Http\Controllers\Admin\LegalCheckController::class, 'reject'])->name('reject');
    });

/*
|--------------------------------------------------------------------------
| Demandes (saved search → public forum)
|--------------------------------------------------------------------------
*/
Route::prefix('demandes')->name('demandes.')->group(function () {
    Route::get('/',                   [DemandeController::class, 'index'])->name('index');
    Route::get('/publier',            [DemandeController::class, 'create'])->name('create');
    Route::post('/',                  [DemandeController::class, 'store'])->name('store');
    Route::get('/confirmation/{id}',  [DemandeController::class, 'confirmation'])->name('confirmation');
    Route::get('/{demande}',          [DemandeController::class, 'show'])->name('show');
    // Détail d'une proposition de véhicule (page type « détail annonce »).
    Route::get('/{demande}/proposition/{reply}', [DemandeController::class, 'showProposition'])
         ->whereNumber('reply')->name('proposition.show');
    Route::post('/{demande}/propose', [DemandeController::class, 'propose'])
         ->middleware('throttle:10,60')->name('propose');
    Route::post('/{demande}/replies', [DemandeController::class, 'storeReply'])
         ->middleware(['auth:client', 'throttle:10,60'])->name('replies.store');
    Route::post('/{demande}/report',  [DemandeController::class, 'report'])
         ->middleware('throttle:5,60')->name('report');
});

Route::prefix('admin/demandes')->name('admin.demandes.')
    ->middleware(['auth:admin', 'module.access'])
    ->group(function () {
        Route::get('/',                   [DemandeAdminController::class, 'index'])->name('index');
        Route::get('/pending',            [DemandeAdminController::class, 'pending'])->name('pending');
        Route::post('/{demande}/approve', [DemandeAdminController::class, 'approve'])->name('approve');
        Route::post('/{demande}/reject',  [DemandeAdminController::class, 'reject'])->name('reject');
        Route::delete('/{demande}',       [DemandeAdminController::class, 'destroy'])->name('destroy');
    });

/*
|--------------------------------------------------------------------------
| Demandes expert (popup "Expert NADO" + formulaire contact)
|--------------------------------------------------------------------------
*/
Route::prefix('admin/demande-experts')->name('admin.demandeexperts.')
    ->middleware(['auth:admin', 'module.access'])
    ->group(function () {
        Route::get('/',                          [\App\Http\Controllers\Admin\DemandeExpertController::class, 'index'])->name('index');
        Route::get('/{demande_expert}',          [\App\Http\Controllers\Admin\DemandeExpertController::class, 'show'])->name('show');
        Route::post('/{demande_expert}/status',  [\App\Http\Controllers\Admin\DemandeExpertController::class, 'updateStatus'])->name('status');
        Route::delete('/{demande_expert}',       [\App\Http\Controllers\Admin\DemandeExpertController::class, 'destroy'])->name('destroy');
    });

// ─────────────────────── Community & content ───────────────────────
// Avis vendeurs (community.seller_reviews)
Route::prefix('vendeur')->name('sellers.')->group(function () {
    Route::get('/{seller}/avis', [\App\Http\Controllers\SellerReviewController::class, 'profile'])->whereNumber('seller')->name('profile');
    Route::post('/{seller}/avis', [\App\Http\Controllers\SellerReviewController::class, 'store'])
        ->whereNumber('seller')->middleware(['auth:client', 'throttle:10,60'])->name('review.store');
    Route::post('/avis/{review}/report', [\App\Http\Controllers\SellerReviewController::class, 'report'])
        ->middleware('throttle:5,60')->name('review.report');
});

// Q&A sur les annonces (community.listing_qa)
Route::prefix('annonces')->name('listing-qa.')->group(function () {
    Route::post('/{annonce}/questions', [\App\Http\Controllers\ListingQuestionController::class, 'store'])
        ->whereNumber('annonce')->middleware(['auth:client', 'throttle:10,60'])->name('store');
    Route::post('/questions/{question}/answer', [\App\Http\Controllers\ListingQuestionController::class, 'answer'])
        ->whereNumber('question')->middleware(['auth:client', 'throttle:20,60'])->name('answer');
});

// Guides modèles (community.model_guides)
Route::prefix('guides')->name('guides.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ModelGuideController::class, 'index'])->name('index');
    Route::get('/{slug}', [\App\Http\Controllers\ModelGuideController::class, 'show'])->name('show');
    Route::post('/{guide}/avis', [\App\Http\Controllers\ModelGuideController::class, 'storeReview'])
        ->whereNumber('guide')->middleware(['auth:client', 'throttle:10,60'])->name('review.store');
});

// Sitemap (annonces + articles + guides)
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-argus.xml', [\App\Http\Controllers\SitemapController::class, 'argus'])->name('sitemap.argus');

// Admin modération community
Route::prefix('admin/community')->name('admin.community.')
    ->middleware(['auth:admin', 'module.access'])
    ->group(function () {
        Route::get('/seller-reviews', [\App\Http\Controllers\Admin\SellerReviewController::class, 'index'])->name('seller-reviews.index');
        Route::post('/seller-reviews/{review}/approve', [\App\Http\Controllers\Admin\SellerReviewController::class, 'approve'])->name('seller-reviews.approve');
        Route::post('/seller-reviews/{review}/reject', [\App\Http\Controllers\Admin\SellerReviewController::class, 'reject'])->name('seller-reviews.reject');
        Route::delete('/seller-reviews/{review}', [\App\Http\Controllers\Admin\SellerReviewController::class, 'destroy'])->name('seller-reviews.destroy');

        Route::get('/questions', [\App\Http\Controllers\Admin\ListingQuestionController::class, 'index'])->name('questions.index');
        Route::post('/questions/{question}/approve', [\App\Http\Controllers\Admin\ListingQuestionController::class, 'approve'])->name('questions.approve');
        Route::post('/questions/{question}/reject', [\App\Http\Controllers\Admin\ListingQuestionController::class, 'reject'])->name('questions.reject');
        Route::delete('/questions/{question}', [\App\Http\Controllers\Admin\ListingQuestionController::class, 'destroy'])->name('questions.destroy');

        Route::resource('guides', \App\Http\Controllers\Admin\ModelGuideController::class)->except(['show']);
        Route::resource('episodes', \App\Http\Controllers\Admin\EpisodeController::class)->except(['show']);
    });
