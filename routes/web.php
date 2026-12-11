<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Owner\ProfileController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\AdController;
use App\Http\Controllers\Admin\AdadController;
use App\Http\Controllers\Owner\MessageController;
use App\Http\Controllers\Owner\FavoriteController;
use App\Http\Controllers\Owner\StatsController;
use App\Http\Controllers\Owner\AdReportController;
use App\Http\Controllers\Seller\ProductController;
use App\Http\Controllers\Seller\SellerController;
use App\Http\Controllers\Seller\SellerOrderController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\TripBookingController;
use App\Http\Controllers\ServiceProposalController;
use App\Http\Controllers\AiDescriptionController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CovoiturageAdminController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\DocumentAdminController;
use App\Http\Controllers\Admin\SubCategoryController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\livrer\DocumentController as LivreurDocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TripReservationsController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServicePageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\CovoiturageController;
use App\Http\Controllers\VehicleController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Controllers\livrer\DeliveryAdController;
use App\Http\Controllers\livrer\AdsLivreurController;
use App\Models\LivraisonColis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\NotificationPreferenceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TripAlertController;
use App\Http\Controllers\Admin\SubscriptionsController;
use App\Http\Controllers\Admin\RefundController;

/*
|--------------------------------------------------------------------------
| Anciennes URLs de maquette des pages service
|--------------------------------------------------------------------------
| Elles rendaient une vue sans donnees. Elles pointent desormais vers le
| vrai service correspondant, qui passe par ServicePageController et donc
| par le slug (voir la route catch-all `services.show` en bas de fichier).
*/
Route::redirect('/service-standard', '/vente');
Route::redirect('/location-voiture', '/location');
Route::redirect('/covoiturage-service', '/covoiturage');

/*
|--------------------------------------------------------------------------
| Recherche globale
|--------------------------------------------------------------------------
| La barre du header poste ici. A declarer avant la route catch-all
| `/{slug}` de fin de fichier, qui prendrait sinon « recherche » pour le
| slug d'un service.
*/
Route::get('/recherche', [SearchController::class, 'index'])->name('search');
Route::get('/recherche/suggestions', [SearchController::class, 'suggest'])->name('search.suggest');

// Vitrine « Nos services » : tous les services de la plateforme.
// A declarer avant la route catch-all `/{slug}` de fin de fichier.
Route::get('/services', [ServicePageController::class, 'index'])->name('services.index');

// Liste des trajets d'une liaison (/covoiturage/trajets?from=Paris&to=Lyon).
// A declarer avant la route catch-all `/{slug}/{category}` de fin de fichier,
// qui prendrait sinon « trajets » pour une categorie du service covoiturage.
Route::get('/covoiturage/trajets', [ServicePageController::class, 'trips'])->name('covoiturage.trips');
Route::get('/covoiturage/trajet/{covoiturage}', [ServicePageController::class, 'trip'])->name('covoiturage.trip');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        Route::get('/settings', [SettingController::class, 'index'])
            ->name('settings.index');

    });
Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/creer-site', function () {
    return view('pages.creer_site');
})->name('creer.site');

// Service Formation annoncé sur l'accueil, pas encore ouvert.
// A declarer avant la route catch-all `/{slug}` de fin de fichier.
Route::view('/formation', 'pages.formation')->name('formation');
Route::get('/contact', [ContactController::class, 'index'])
    ->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->name('contact.store');

// Pages légales (liens dans le pied de page). A déclarer avant la route
// catch-all `/{slug}` de fin de fichier, qui prendrait sinon « cgu » pour le
// slug d'un service.
Route::view('/mentions-legales', 'pages.legal.mentions')->name('legal.mentions');
Route::view('/cgu', 'pages.legal.cgu')->name('legal.cgu');
Route::view('/cgv', 'pages.legal.cgv')->name('legal.cgv');
Route::view('/confidentialite', 'pages.legal.confidentialite')->name('legal.privacy');
Route::get('/annonce-details', function () {
    return view('pages.annonces_pages.annonces_details');
})->name('annonces.details');
Route::view('/categories', 'pages.annonces_pages.categories_annonces')
->name('categories');
Route::get('/categories/{slug}', [HomeController::class, 'show'])->name('categories.show');

Route::get('/compte-en-attente', function () { return view('auth.pending-approval');})->name('account.pending');
Route::get('/verify-email', function () { return view('auth.verify-email');})->name('account.verify');
Route::get('/abonnements', [SubscriptionController::class, 'index'])->name('subscriptions.index');

Route::middleware('auth')->group(function () {
    Route::post('/contact/owner', [ContactController::class, 'ownerMessage'])->name('contact.owner');
    Route::post('/ads/{ad}/favorite', [FavoriteController::class, 'toggle'])->name('ads.favorite');
    Route::post('/products/{product}/favorite', [FavoriteController::class, 'toggleProduct'])->name('products.favorite');
    Route::get('/favoris', [FavoriteController::class, 'index'])->name('favoris');
    Route::post('/abonnements/{slug}/choisir', [SubscriptionController::class, 'select'])->name('subscriptions.select');
    Route::get('/abonnements/{subscription}/paiement', [SubscriptionController::class, 'payment'])->name('subscriptions.payment');
    Route::get('/abonnements/paiement/success', [SubscriptionController::class, 'success'])->name('subscriptions.success');
    Route::get('/abonnements/paiement/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::get('/mes-abonnements', [SubscriptionController::class, 'mySubscriptions'])->name('subscriptions.my');

    // Cloche du header : notifications du membre (alertes trajet, horaires modifiés...)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/ouvrir', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/tout-lire', [NotificationController::class, 'readAll'])->name('notifications.readAll');

    // Alertes trajet : « prévenez-moi quand un Paris → Lyon est publié »
    Route::get('/mes-alertes-trajet', [TripAlertController::class, 'index'])->name('trips.alerts.index');
    Route::post('/alertes-trajet', [TripAlertController::class, 'store'])->name('trips.alerts.store');
    Route::delete('/alertes-trajet/{alert}', [TripAlertController::class, 'destroy'])->name('trips.alerts.destroy');
});

Route::middleware('auth', 'verified', 'approved')->group(function () {
    Route::get('/annonces/deposer-une-annonce', [AdController::class, 'create'])->name('ads.create');
    // Meme page, service covoiturage : elle accueille l'assistant de trajet.
    // Meme garde que /covoiturage/create : sans permis valide, la page
    // d'attente remplace l'assistant.
    Route::get('/annonces/deposer-une-annonce/covoiturage', [AdController::class, 'createTrip'])
        ->middleware('documents.approved:publish')
        ->name('ads.create.trip');
    Route::post('/ads', [AdController::class, 'store'])->name('ads.store');
    Route::get('/ads/reverse-geocode', [AdController::class, 'reverseGeocode'])->name('ads.reverse-geocode');
    Route::get('/annonces/mes-annonces', [AdController::class, 'index'])->name('ads.index');
    Route::get('/mes-reservations-recues', [BookingController::class, 'receivedBookings'])->name('bookings.receivedBookings');
    Route::patch('/bookings/{booking}/accept', [BookingController::class, 'accept'])->name('bookings.accept');
    Route::patch('/bookings/{booking}/reject', [BookingController::class, 'reject'])->name('bookings.reject');
    Route::get('/annonces/{ad}/ical', [AdController::class, 'exportICal'])->name('ads.ical');
    Route::get('/annonces/{ad}/modifier', [AdController::class, 'edit'])->name('ads.edit');
    Route::put('/annonces/{ad}/modifier', [AdController::class, 'update'])->name('ads.update');
    Route::delete('/annonces/{ad}/supprimer', [AdController::class, 'destroy'])->name('ads.destroy');
    Route::delete('/ads/images/{image}', [AdController::class, 'destroyImgs'])->name('ads.images.destroy');
    Route::get('/stats/ads', [StatsController::class, 'adsStats'])->name('stats.ads');
    Route::get('/statistiques', function () {return view('pages.locateur.statistiques');})->name('statistiques');

    // Prestations de services : une annonce publiee dans une categorie du
    // service est une demande. Les prestataires y repondent par une
    // proposition chiffree, le client compare puis choisit.
    Route::get('/mes-propositions', [ServiceProposalController::class, 'index'])->name('proposals.index');
    Route::get('/annonces/{ad}/propositions', [ServiceProposalController::class, 'compare'])->name('ads.proposals');
    Route::post('/annonces/{ad}/propositions', [ServiceProposalController::class, 'store'])->name('proposals.store');
    Route::put('/propositions/{proposal}', [ServiceProposalController::class, 'update'])->name('proposals.update');
    Route::post('/propositions/{proposal}/retirer', [ServiceProposalController::class, 'withdraw'])->name('proposals.withdraw');
    Route::post('/propositions/{proposal}/choisir', [ServiceProposalController::class, 'select'])->name('proposals.select');

    // « Rediger avec l'IA » des formulaires d'annonce et de produit. Le niveau
    // gratuit de Gemini a un quota partage par tout le site : 15 demandes par
    // minute et par membre au plus.
    Route::post('/ia/description', [AiDescriptionController::class, 'suggest'])
        ->middleware('throttle:15,1')
        ->name('ai.description');
});

// Espace livraison du livreur. « documents.approved:deliver » exige un permis
// de conduire valide par l'administrateur : sans lui, tout le groupe est
// remplace par une page d'attente.
//
// La page « Demandes de livraison » (/demandes-de-livraison, plus bas) n'est
// PAS dans ce groupe : elle appartient au proprietaire qui recrute un livreur
// pour ses biens, pas au livreur. Elle reste donc ouverte sans permis.
Route::middleware('auth', 'verified', 'approved', 'role:livreur', 'documents.approved:deliver')->group(function () {
    Route::get('/espace-livraison/missions', [DeliveryAdController::class, 'missions'])->name('livreur.missions');
    Route::get('/espace-livraison/demandes', [DeliveryAdController::class, 'demandes'])->name('livreur.demandes');
    Route::get('/espace-livraison/livraisons-en-cours', [DeliveryAdController::class, 'livraisons'])->name('livreur.livraisons');
    Route::post('/espace-livraison/livraison/{delivery}/finaliser', [DeliveryAdController::class, 'finaliserMission'])->name('livreur.livraison.finaliser');
    Route::post('/espace-livraison/{delivery}/pickup', [DeliveryAdController::class, 'pickupDelivery'])->name('livreur.livraison.pickup');
    Route::post('/espace-livraison/{delivery}/start', [DeliveryAdController::class, 'startDelivery'])->name('livreur.livraison.start');
    Route::get('/livraison.termine', [DeliveryAdController::class, 'historiqueTermine'])->name('liv_termine');
    Route::post('/delivery/ads/{ad}/{type}/request', [DeliveryAdController::class, 'sendRequest'])->name('delivery.ads.request');
});

Route::middleware('auth', 'verified', 'approved')->group(function () {
    Route::post('/profile/toggle-vtc', [ProfileController::class, 'toggleVtc'])->name('profile.toggleVtc');
    Route::post('/profile/toggleLivreur', [ProfileController::class, 'toggleLivreur'])->name('profile.toggleLivreur');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Archives : annonces expirees, produits epuises ou hors ligne, trajets passes
    Route::get('/archives', [ArchiveController::class, 'index'])->name('archives');
    Route::get('/profile', [ProfileController::class, 'profile'])->name('profile');
    Route::get('/profile/modifer', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile/modifer', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/supprimer', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/notifications', [NotificationPreferenceController::class, 'update'])->name('profile.notifications.update');
});

Route::middleware('auth', 'verified', 'approved')->group(function () {
    Route::get('/mes-reservations', [BookingController::class, 'myBookings'])->name('bookings.myBookings');
    Route::get('/mes-messages', function () {
        return view('pages.locateur.messages');
    })->name('messages');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{user}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{user}', [MessageController::class, 'store'])->name('messages.store');
    Route::post('/ads/{ad}/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/confirm', [BookingController::class, 'confirm'])->name('bookings.confirm');
    Route::post('/bookings/pay', [BookingController::class, 'pay'])->name('bookings.pay');
    Route::post('/ads/{ad}/report', [AdReportController::class, 'store'])->middleware('auth')->name('ads.report');
    Route::get('/portefeuille', [WalletController::class, 'index'])->name('walt.index');
    Route::prefix('livreur')->group(function () {
        Route::post('/documents/upload', [LivreurDocumentController::class, 'store'])->name('documents.upload');
        Route::get('/documents', [LivreurDocumentController::class, 'index'])->name('livreur.documents');
    });
    Route::get('/demandes-de-livraison', [AdsLivreurController::class, 'index'])->name('livreur.ads.index');
    // « Mes trajets » du conducteur. L'URL /covoiturage est reservee a la
    // page publique du service (voir `services.show`), qui doit rester
    // accessible aux visiteurs non connectes.
    Route::get('/mes-trajets', [CovoiturageController::class, 'index'])
        ->name('covoiturage.index');
    // Publier un trajet exige un permis de conduire valide par l'administrateur
    // (et plus de carte VTC) : sans validation, le formulaire est remplace par
    // une page d'attente et l'endpoint de publication est refuse.
    Route::get('/covoiturage/create', [CovoiturageController::class, 'create'])
        ->middleware('documents.approved:publish')
        ->name('covoiturage.create');
    Route::post('/covoiturage/publish', [CovoiturageController::class, 'publish'])
        ->middleware('auth', 'documents.approved:publish');
    Route::get('/trajet/{covoiturage}', [CovoiturageController::class, 'show'])
        ->name('trajet.show');
    Route::delete('/covoiturage/{id}', [CovoiturageController::class, 'destroy'])
        ->name('covoiturage.destroy');
    Route::get('/covoiturage/{id}/edit', [CovoiturageController::class, 'edit'])
    ->name('covoiturage.edit');
    Route::post('/covoiturage/{covoiturage}/dupliquer', [CovoiturageController::class, 'dupliquer'])->name('covoiturage.dupliquer');
    Route::put('/covoiturage/{id}', [CovoiturageController::class, 'update'])
        ->name('covoiturage.update');
    Route::get('/covoiturage/{id}/options', [CovoiturageController::class, 'editOptions'])->name('covoiturage.options.edit');
    Route::post('/covoiturage/{id}/options', [CovoiturageController::class, 'updateOptions'])->name('covoiturage.options.update');
    Route::get('/covoiturage/{id}/prix', [CovoiturageController::class, 'editPrice'])
    ->name('covoiturage.prix.edit');
    Route::post('/covoiturage/{id}/prix', [CovoiturageController::class, 'updatePrice'])
        ->name('covoiturage.prix.update');
    Route::get('/covoiturage/{id}/edititen', [CovoiturageController::class, 'edititen'])
    ->name('covoiturage.edititen.edit');
    Route::get('/covoiturage/{id}/edit-date-time', [CovoiturageController::class, 'editDateTime'])
        ->name('covoiturage.edit-date-time');
    Route::post('/covoiturage/{id}/update-date-time', [CovoiturageController::class, 'updateDateTime'])
        ->name('covoiturage.update-date-time');

    Route::get('/covoiturage/{covoiturage}/edit-route', [CovoiturageController::class, 'editRoute'])
        ->name('covoiturage.edit-route');

    Route::post('/covoiturage/{covoiturage}/update-route', [CovoiturageController::class, 'updateRoute'])
        ->name('covoiturage.update-route');
    Route::get('/covoiturage/{id}/edit-retour', [CovoiturageController::class, 'editRetour'])
        ->name('covoiturage.edit-retour');
    Route::put('/covoiturage/{id}/update-retour', [CovoiturageController::class, 'updateRetour'])
        ->name('covoiturage.update-retour');
    Route::delete('/covoiturage/{id}/retour', [CovoiturageController::class, 'destroyRetour'])->name('covoiturage.destroy-retour');
    Route::put('/covoiturage/{id}/toggle-retour', [CovoiturageController::class, 'toggleRetour']);
    Route::get('/covoiturage/{id}/add-retour', [CovoiturageController::class, 'addRetour'])
    ->name('covoiturage.add-retour');
    Route::post('/covoiturage/{id}/store-retour', [CovoiturageController::class, 'storeRetour'])
        ->name('covoiturage.store-retour');
    Route::get('/covoiturage/{id}/edit-mode', [CovoiturageController::class, 'editMode'])
    ->name('covoiturage.editMode');

    Route::post('/covoiturage/{id}/update-mode', [CovoiturageController::class, 'updateMode'])
        ->name('covoiturage.updateMode');
    Route::get('/vehicle/edit', [VehicleController::class, 'edit'])->name('vehicle.edit');
    Route::post('/vehicle/update', [VehicleController::class, 'update'])->name('vehicle.update');

    Route::get('mes-commandes', [SellerOrderController::class, 'orders'])->name('orders');
    Route::get('/mes-commandes/{order}', [SellerOrderController::class, 'show'])->name('orders.show');
    Route::post('/{delivery}/rate', [DeliveryAdController::class, 'rateDelivery'])->name('delivery.rate');
    Route::get('/mes-reservations/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/trajets/{trip}/reserver', [TripBookingController::class, 'checkout'])->name('covoiturage.checkout');
    Route::post('/trajets/{trip}/payer',   [TripBookingController::class, 'pay'])->name('trips.pay');
    Route::get('/reservations/{booking}',  [TripBookingController::class, 'showtripe'])->name('bookings.showtripe');
    Route::post('/reservations/{booking}/annuler', [TripBookingController::class, 'cancel'])->name('bookings.cancel');
    // Validation manuelle : le conducteur accepte ou refuse une demande
    Route::post('/reservations/{booking}/accepter', [TripBookingController::class, 'approve'])->name('bookings.approve');
    Route::post('/reservations/{booking}/refuser', [TripBookingController::class, 'refuse'])->name('bookings.refuse');
    Route::get('/mes-trajets-reserves', [TripReservationsController::class, 'index'])->name('trips.myBookings');
    Route::get('/mes-trajets-reserves/{booking}', [TripReservationsController::class, 'show'])->name('trips.myBookings.show');
    // Côté conducteur : les réservations reçues sur ses trajets
    Route::get('/mes-trajets/reservations', [TripReservationsController::class, 'received'])->name('trips.received');
    Route::get('/bookings/{ad}/confirm-livraison', [BookingController::class, 'confirmLivraison'])->name('bookings.confirm.livraison');
});
//visualiser le détails d'une annonce meme pour un utilisateur visteur non connecté
Route::get('/annonces/{ad}/détails', [AdController::class, 'show'])->name('ads.show');
// Login admin public
Route::get('admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
// Routes admin protégées : « auth » exige une session, « admin » exige le rôle
// admin (403 sinon). Un visiteur non connecté est redirigé vers admin.login
// (voir redirectGuestsTo dans bootstrap/app.php).
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    // covoiturage
    Route::get('rides', [CovoiturageAdminController::class, 'index'])->name('rides.index');
    // Remboursements, tous services confondus
    Route::get('remboursements', [RefundController::class, 'index'])->name('refunds.index');
    Route::patch('rides/{ride}/toggle-status', [CovoiturageAdminController::class, 'toggleStatus'])->name('rides.toggle-status');
    // Catégories
    Route::get('/categorie', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    // Dashboard
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    // Sous-catégories
    Route::resource('subcategories', SubCategoryController::class);

    // Services
    Route::get('services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('services/create', [ServiceController::class, 'create'])->name('services.create');
    Route::post('services', [ServiceController::class, 'store'])->name('services.store');
    Route::get('services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
    Route::put('services/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');


    // Messages de contact
    Route::get('contact-messages', [ContactMessageController::class, 'index'])->name('contact_messages.index');
    Route::get('contact-messages/{contactMessage}', [ContactMessageController::class, 'show'])->name('contact_messages.show');
    Route::delete('contact-messages/{contactMessage}', [ContactMessageController::class, 'destroy'])->name('contact_messages.destroy');
    // Gestion des utilisateurs
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/admin/users/{user}/verify', [UserController::class, 'verify'])->name('users.verify');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    // carte VTC
    Route::get('documents', [DocumentAdminController::class, 'index'])->name('documents.index');
    Route::post('documents/{document}/approve', [DocumentAdminController::class, 'approve'])->name('documents.approve');
    Route::post('documents/{document}/reject', [DocumentAdminController::class, 'reject'])->name('documents.reject');
    // annonce
    Route::get('/ads/admin', [AdadController::class, 'index'])->name('admin.ads.index');
    Route::patch('ads/{ad}/approve', [AdadController::class, 'approve'])->name('ads.approve');
    Route::patch('ads/{ad}/reject', [AdadController::class, 'reject'])->name('ads.reject');
    // Rapport de test PDF

    // gestion des abonnements
    Route::get('/subscriptions', 
        [SubscriptionsController::class, 'index']
    )->name('subscriptions.index');

    Route::get('/subscriptions/create', 
        [SubscriptionsController::class, 'create']
    )->name('subscriptions.create');

    Route::get('/subscriptions/users-search', 
        [SubscriptionsController::class, 'searchUsers']
    )->name('subscriptions.users.search');

    Route::post('/subscriptions/gift', 
        [SubscriptionsController::class, 'gift']
    )->name('subscriptions.gift');
    
    // Logout admin
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

// vendeur
Route::prefix('vendeur')
    ->name('seller.')
    ->middleware(['auth', 'approved'])
    ->group(function () {
        Route::resource('produits', ProductController::class);
        Route::delete('product-images/{id}', [ProductController::class, 'deleteImage'])->name('seller.product.image.delete');
        Route::get('ventes', [SellerController::class, 'sales'])->name('sales');
        Route::get('ventes/{sale}', [SellerController::class, 'showSale'])->name('sales.show');
        Route::post('ventes/{sale}/delivered', [SellerController::class, 'markAsDelivered'])->name('sales.delivered');
        Route::get('ventes/{sale}/invoice', [SellerController::class, 'invoice'])->name('sales.invoice');
        Route::post('ventes/{sale}/paid', [SellerController::class, 'markAsPaid'])->name('sales.paid');
        Route::get('commandes-clients', [SellerOrderController::class, 'clientOrders'])->name('clientOrders');
    });
Route::get('/produit/{product}', [ProductController::class, 'show'])->name('products.show');

Route::prefix('produits')
    ->name('products.')
    ->middleware(['auth', 'verified', 'approved'])
    ->group(function () {
        Route::get('confirm', [ProductController::class, 'confirm'])->name('confirm')->middleware('auth');
        Route::post('pay', [ProductController::class, 'pay'])->name('pay')->middleware('auth');
        // Retour après l'achat d'un produit : la commande est déjà enregistrée
        // (ProductController::pay), l'acheteur la retrouve dans « Mes commandes ».
        Route::get('success', function () {
            return redirect()->route('orders')->with('success', 'Paiement accepté : votre commande est enregistrée.');
        })->name('success');
        Route::post('{product}/acheter', [ProductController::class, 'purchase'])->name('purchase')->middleware('auth');
    });

// route accessibles uniquement avec abonnments (premium et standard)
Route::middleware(['auth', 'verified', 'approved', 'subscription:standard,premium'])->group(function () {
    Route::post('/demandes/{demande}/accept', [AdsLivreurController::class, 'acceptDemande'])->name('delivery.request.accept');
    Route::post('/demandes/{demande}/refuse', [AdsLivreurController::class, 'refuseDemande'])->name('delivery.request.refuse');
    Route::post('/demandes/{demande}/annuler', [AdsLivreurController::class, 'annulerMission'])->name('demande.annuler');
    Route::patch('/bookings/{booking}/accept', [BookingController::class, 'accept'])->name('bookings.accept');
    Route::patch('/bookings/{booking}/reject', [BookingController::class, 'reject'])->name('bookings.reject');
    Route::post('/vendeur/commandes-clients/{order}/cancel', [SellerOrderController::class, 'cancelOrder'])->name('orders.cancel');
    Route::post('/vendeur/commandes-clients/{order}/confirmer', [SellerOrderController::class, 'confirmOrder'])->name('orders.confirm');
});
/*
|--------------------------------------------------------------------------
| Pages service (catch-all : a garder en dernier)
|--------------------------------------------------------------------------
| Le slug du service choisit le design :
|   /covoiturage              -> design covoiturage
|   /location                 -> design location
|   /vente, /livraison, ...   -> page service standard
|
| Et la categorie du service se lit dans le chemin :
|   /vente/telephones-tablettes
*/
Route::get('/{slug}', [ServicePageController::class, 'show'])->name('services.show');
Route::get('/{slug}/{category}', [ServicePageController::class, 'show'])->name('services.category');

require __DIR__.'/auth.php';
