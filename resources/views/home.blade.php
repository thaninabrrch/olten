@extends('layouts.main')

@section('title', 'Accueil - Olten.fr')

@section('content')
<!----HERO SECTION------>
<section class="hero-section">
    <div class="hero-content">

        <span class="hero-badge">
            <i class="fas fa-bolt"></i>
            <span>On loue tout entre nous<span class="hero-badge-more"> • Le réflexe collaboratif de proximité.</span></span>
        </span>

        <h1>
            <span>LOUEZ, VENDEZ, COVOITUREZ</span>
            <span>&amp; FAITES LIVRER</span>
            <span class="highlight">ENTRE NOUS.</span>
        </h1>

        <p>
            Louez, vendez, achetez, faites livrer vos colis, trouvez un trajet
            ou développez votre activité grâce aux services proposés par
            <strong>Olten.fr</strong>.
        </p>

        <!-- Stats -->
        {{-- Chiffres cles : bandeau sur ordinateur. Sur mobile il laisse la
             place a la bande defilante sous les boutons (hero-ticker). --}}
        @php
            $heroStats = [
                ['fa-solid fa-bullhorn',      '+45 000', 'Annonces actives'],
                ['fa-solid fa-shield-halved', '100%',    'Vérifié & sécurisé'],
                ['fa-solid fa-euro-sign',     '0€',      'Frais cachés'],
                ['fa-solid fa-headset',       '24/7',    'Support client'],
            ];
        @endphp
        <div class="hero-stats">
            @foreach ($heroStats as [$icon, $value, $label])
                <div class="hero-stat">
                    <span class="hero-stat-value">{{ $value }}</span>
                    <span class="hero-stat-label">{{ $label }}</span>
                </div>
            @endforeach
        </div>

        <!-- Boutons d'action -->
        <div class="hero-actions">
            <a href="{{ route('ads.create') }}" class="hero-btn hero-btn-primary" data-auth-required>
                <i class="fa-solid fa-plus"></i>
                <span>Déposer une annonce</span>
            </a>
            <a href="{{ route('services.index') }}" class="hero-btn hero-btn-ghost">
                <span>Explorer nos services</span>
            </a>
        </div>

        {{-- Abonnements : un lien discret sous les deux actions principales,
             plutot qu'un troisieme bouton qui leur faisait concurrence --}}
        <p class="hero-pro">
            @if(auth()->check()
                && auth()->user()->subscription_id
                && auth()->user()->subscription_expired_at
                && now()->lt(auth()->user()->subscription_expired_at))
                Vous avez un abonnement actif.
                <a href="{{ route('subscriptions.my') }}">Consulter mes abonnements <i class="fa-solid fa-arrow-right"></i></a>
            @else
                Vous êtes un professionnel ?
                <a href="{{ route('subscriptions.index') }}">Voir les abonnements <i class="fa-solid fa-arrow-right"></i></a>
            @endif
        </p>

        {{-- Bande defilante (mobile) : les memes chiffres, en boucle. La liste
             est ecrite deux fois pour que la boucle ne montre pas de trou ;
             la copie est cachee aux lecteurs d'ecran. --}}
        <div class="hero-ticker">
            <div class="hero-ticker-track">
                @foreach ([false, true] as $copie)
                    <ul class="hero-ticker-list" @if($copie) aria-hidden="true" @endif>
                        @foreach ($heroStats as [$icon, $value, $label])
                            <li><i class="{{ $icon }}"></i> <strong>{{ $value }}</strong> {{ mb_strtolower($label) }}</li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>

    </div>
</section>

<!----------Piliers de services-------------->
@if($services->isNotEmpty())
    <section class="categories-section services-section">
        <div class="services-inner">

            <div class="section-header section-header--left">
                <div class="section-heading">
                    <span class="section-eyebrow section-eyebrow--plain">Navigation rapide</span>
                    <h2 class="section-title">
                        Explorez nos services
                    </h2>
                </div>

                {{-- Affichées par le script seulement si la ligne déborde --}}
                <div class="services-nav" data-rail-nav hidden>
                    <button type="button" class="carousel-btn" data-rail-prev
                            aria-controls="services-rail" aria-label="Services précédents">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" class="carousel-btn" data-rail-next
                            aria-controls="services-rail" aria-label="Services suivants">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="services-rail" data-rail>
                <div class="services-grid" id="services-rail" data-rail-track>
                    @foreach($services as $service)
                        @php
                            // Image téléversée en back-office ; sans elle, fond uni
                            $cover = $service->cover_url;
                        @endphp

                        <a href="{{ route('services.show', $service->slug) }}"
                           class="service-tile"
                           @if($cover) style="--tile-image: url('{{ $cover }}');" @endif>

                            <span class="service-tile-icon" aria-hidden="true">
                                <i class="{{ $service->icon_class }}"></i>
                            </span>

                            {{-- Revelee au survol : la carte mene a la page du service --}}
                            <span class="service-tile-arrow" aria-hidden="true">
                                <i class="fas fa-arrow-right"></i>
                            </span>

                            <span class="service-tile-body">
                                <span class="service-tile-name">{{ $service->display_name }}</span>
                                @if($service->tagline)
                                    <span class="service-tile-desc">{{ $service->tagline }}</span>
                                @endif
                            </span>
                        </a>
                    @endforeach

                    {{-- Formation n'est pas encore un service : la carte l'annonce et
                         mene a la page d'attente. Elle s'efface d'elle-meme le jour
                         ou le service est cree en back-office ($formationSoon,
                         AppServiceProvider). --}}
                    @if($formationSoon)
                        <a href="{{ route('formation') }}" class="service-tile"
                           style="--tile-image: url('{{ asset('assets/images/services/formation.jpg') }}');">
                            <span class="service-tile-icon" aria-hidden="true">
                                <i class="fas fa-graduation-cap"></i>
                            </span>

                            <span class="service-tile-badge">Bientôt</span>

                            <span class="service-tile-arrow" aria-hidden="true">
                                <i class="fas fa-arrow-right"></i>
                            </span>

                            <span class="service-tile-body">
                                <span class="service-tile-name">Formation</span>
                                <span class="service-tile-desc">Apprendre &amp; transmettre</span>
                            </span>
                        </a>
                    @endif
                </div>
            </div>

            <div class="services-rail-footer" data-rail-footer hidden>
                <div class="services-progress" aria-hidden="true"><span data-rail-thumb></span></div>
                <span class="services-hint">
                    <i class="fas fa-arrows-left-right" aria-hidden="true"></i>
                    Glissez pour voir tous les services
                </span>
            </div>

            <div class="services-all">
                <a href="{{ route('services.index') }}" class="hero-btn hero-btn-ghost">
                    Voir tous les services
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>

        </div>
    </section>
@else
    <x-empty-state compact
        title="Aucun service disponible pour le moment"
        text="Les services de la plateforme apparaîtront ici dès qu'ils seront publiés." />
@endif

<!---------- Plus récent annonce / produit -------------->
<section class="annonces-section annonces-section--white">

    <div class="section-header section-header--left">
        <div class="section-heading">
            <span class="section-eyebrow section-eyebrow--plain">Opportunités vérifiées</span>
            <h2 class="section-title">
                Les Annonces Populaires du Moment
            </h2>
        </div>

        @if($latestItems->isNotEmpty())
            <a href="{{ route('search') }}" class="section-link">
                Voir tout
                <i class="fas fa-arrow-right"></i>
            </a>
        @endif
    </div>

    @if($latestItems->isNotEmpty())

        <div class="annonces-grid">
            @foreach($latestItems as $latest)
                @if($latest->type === 'ad')

                    @php
                        $ad = $latest->item;

                        $isExpired = $ad->expires_at &&
                            \Carbon\Carbon::parse($ad->expires_at)->toDateString() < now()->toDateString();

                        // La description vient d'un editeur riche : on retire
                        // les balises et les entites avant de l'afficher.
                        $excerpt = trim(preg_replace(
                            '/\s+/u',
                            ' ',
                            str_replace("\u{00A0}", ' ', html_entity_decode(
                                strip_tags((string) ($ad->summary ?: $ad->description)),
                                ENT_QUOTES | ENT_HTML5,
                                'UTF-8'
                            ))
                        ));
                    @endphp

                    {{-- ================= ANNONCE ================= --}}
                    <a href="{{ route('ads.show', $ad->id) }}"
                            class="annonce-card {{ $isExpired ? 'expired-card' : '' }}">

                        <div class="card-image-container">

                            <img
                                src="{{ $ad->images->first()
                                    ? asset('storage/' . $ad->images->first()->path)
                                    : asset('assets/images/no-image.jpg') }}"
                                alt="{{ $ad->title }}"
                                class="card-image"
                            >

                            <span class="category-badge">
                                {{ $ad->category->nom ?? 'Catégorie non définie' }}
                            </span>

                            <button
                                type="button"
                                class="favorite-btn"
                                aria-label="Ajouter aux favoris"
                                data-type="ad"
                                data-id="{{ $ad->id }}"
                                data-favorited="{{ auth()->check() && auth()->user()->hasFavorited($ad) ? 'true' : 'false' }}"
                            >
                                <i class="{{ auth()->check() && auth()->user()->hasFavorited($ad) ? 'fas fa-heart' : 'far fa-heart' }}"></i>
                            </button>

                        </div>

                        <div class="card-content">

                            <div class="card-meta">
                                @if(filled($ad->address))
                                    <span class="card-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        {{ $ad->address }}
                                    </span>
                                @endif

                                @if($isExpired)
                                    <span class="expired">Expirée</span>
                                @elseif($ad->delivery_active)
                                    <span class="card-delivery">
                                        <i class="fas fa-truck"></i>
                                        Livraison dispo
                                    </span>
                                @endif
                            </div>

                            <h3 class="card-title">{{ $ad->title }}</h3>

                            @if(filled($excerpt))
                                <p class="card-desc">{{ \Illuminate\Support\Str::limit($excerpt, 160) }}</p>
                            @endif

                            <div class="card-footer">
                                {{-- Unite selon l'offre : « / jour », « / km » (livraison), rien pour une vente --}}
                                <span class="card-price-block">
                                    <span class="card-price-label">{{ \Illuminate\Support\Str::lower($ad->priceLabel()) }}</span>
                                    <span class="card-price">
                                        {{ number_format($ad->price_per_day, 2) }} €@if($ad->priceSuffix())<small>{{ $ad->priceSuffix() }}</small>@endif
                                    </span>
                                </span>

                                <span class="card-cta">Voir détails</span>
                            </div>

                        </div>

                    </a>

                @else

                    @php
                        $product = $latest->item;

                        // La description vient d'un editeur riche : on retire
                        // les balises et les entites avant de l'afficher.
                        $excerpt = trim(preg_replace(
                            '/\s+/u',
                            ' ',
                            str_replace("\u{00A0}", ' ', html_entity_decode(
                                strip_tags((string) $product->description),
                                ENT_QUOTES | ENT_HTML5,
                                'UTF-8'
                            ))
                        ));
                    @endphp

                    {{-- ================= PRODUIT ================= --}}

                    <a href="{{ route('products.show', $product->id) }}" class="annonce-card">

                        <div class="card-image-container">

                            <img
                                src="{{ $product->images->first()
                                    ? asset('storage/' . $product->images->first()->image)
                                    : asset('assets/images/no-image.jpg') }}"
                                alt="{{ $product->name }}"
                                class="card-image"
                            >

                            <span class="category-badge">
                                {{ $product->category->nom ?? 'Catégorie non définie' }}
                            </span>

                            <button
                                type="button"
                                class="favorite-btn"
                                aria-label="Ajouter aux favoris"
                                data-type="product"
                                data-id="{{ $product->id }}"
                                data-favorited="{{ auth()->check() && auth()->user()->hasFavoritedProduct($product) ? 'true' : 'false' }}"
                            >
                                <i class="{{ auth()->check() && auth()->user()->hasFavoritedProduct($product) ? 'fas fa-heart' : 'far fa-heart' }}"></i>
                            </button>

                        </div>

                        <div class="card-content">

                            <div class="card-meta">
                                @if(filled($product->address))
                                    <span class="card-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        {{ $product->address }}
                                    </span>
                                @endif

                                @if($product->delivery_available)
                                    <span class="card-delivery">
                                        <i class="fas fa-truck"></i>
                                        Livraison dispo
                                    </span>
                                @endif
                            </div>

                            <h3 class="card-title">{{ $product->name }}</h3>

                            @if(filled($excerpt))
                                <p class="card-desc">{{ \Illuminate\Support\Str::limit($excerpt, 160) }}</p>
                            @endif

                            <div class="card-footer">
                                <span class="card-price-block">
                                    <span class="card-price-label">à partir de</span>
                                    <span class="card-price">
                                        {{ number_format($product->price, 2) }} €
                                    </span>
                                </span>

                                <span class="card-cta">Voir détails</span>
                            </div>

                        </div>

                    </a>

                @endif
            @endforeach
        </div>

    @else

        <x-empty-state
            :action-url="route('ads.create')"
            action-label="Publier la première annonce"
            action-auth
            text="Soyez le premier à publier un service, une location, un trajet en covoiturage ou un objet à vendre sur la plateforme Olten." />

    @endif

</section>

<!---------- Trajets du jour -------------->
@php
    // Même carte que les annonces ci-dessus ; le lien « Voir tout » ouvre la
    // page covoiturage filtrée sur la date du jour.
    $today      = today()->toDateString();
    $tripsUrl   = route('services.show', [
        'slug'       => \App\Models\Covoiturage::SERVICE_SLUG,
        'start_date' => $today,
        'end_date'   => $today,
    ]);
@endphp

<section class="annonces-section annonces-section--white home-trips">

    <div class="section-header section-header--left">
        <div class="section-heading">
            <span class="section-eyebrow section-eyebrow--plain">Covoiturage</span>
            <h2 class="section-title">
                Les Trajets du Jour
            </h2>
        </div>

        @if($todayTrips->isNotEmpty())
            <a href="{{ $tripsUrl }}" class="section-link">
                Voir tous les trajets du jour{{ $todayTripsTotal > $todayTrips->count() ? ' (' . $todayTripsTotal . ')' : '' }}
                <i class="fas fa-arrow-right"></i>
            </a>
        @endif
    </div>

    @if($todayTrips->isNotEmpty())

        <div class="annonces-grid">
            @foreach($todayTrips as $trip)
                @php
                    $driver    = $trip->conducteur;
                    $vehicle   = $driver?->vehicle;
                    $seatsLeft = $trip->seats_left;
                    // Prix d'une place frais de service compris : ce que paie le passager
                    $price     = $trip->passenger_price;
                    $departure = \Illuminate\Support\Str::substr((string) $trip->heure_depart, 0, 5);
                    $duration  = (int) ($trip->selected_route['duration'] ?? 0);
                @endphp

                <a href="{{ route('covoiturage.trip', $trip->covoiturage_id) }}" class="annonce-card">

                    <div class="card-image-container">
                        <img
                            src="{{ \App\Support\RouteImage::for($trip->depart_ville, $trip->destination_ville) }}"
                            alt="{{ $trip->depart_ville }} → {{ $trip->destination_ville }}"
                            class="card-image"
                            loading="lazy"
                        >

                        <span class="category-badge">
                            <i class="fa-regular fa-clock"></i>
                            {{ $departure ? 'Départ ' . $departure : "Aujourd'hui" }}
                        </span>
                    </div>

                    <div class="card-content">

                        <div class="card-meta">
                            <span class="card-location">
                                <i class="fas fa-user"></i>
                                {{ $driver->name ?? 'Conducteur' }}
                            </span>

                            <span class="card-delivery">
                                <i class="fas fa-user-group"></i>
                                {{ $seatsLeft }} place{{ $seatsLeft > 1 ? 's' : '' }} restante{{ $seatsLeft > 1 ? 's' : '' }}
                            </span>
                        </div>

                        <h3 class="card-title">{{ $trip->depart_ville }} → {{ $trip->destination_ville }}</h3>

                        <p class="card-desc">
                            {{ $trip->retour ? 'Aller-retour' : 'Aller simple' }}
                            @if($duration > 0)
                                · {{ intdiv($duration, 3600) }}h{{ str_pad((string) intdiv($duration % 3600, 60), 2, '0', STR_PAD_LEFT) }} de route
                            @endif
                            @if($vehicle)
                                · {{ \Illuminate\Support\Str::title(trim($vehicle->marque . ' ' . $vehicle->modele)) }}
                            @endif
                        </p>

                        <div class="card-footer">
                            <span class="card-price-block">
                                <span class="card-price-label">la place</span>
                                <span class="card-price">
                                    {{ number_format($price, 2, ',', ' ') }} €
                                </span>
                            </span>

                            <span class="card-cta">Voir détails</span>
                        </div>

                    </div>

                </a>
            @endforeach
        </div>

    @else

        <x-empty-state compact
            title="Aucun trajet aujourd'hui"
            text="Aucun conducteur ne part aujourd'hui pour le moment. Les trajets des prochains jours vous attendent."
            :action-url="route('services.show', \App\Models\Covoiturage::SERVICE_SLUG)"
            action-label="Voir les trajets à venir" />

    @endif

</section>

<!----------À PROPOS D'OLTEN-------------->
<section  id="about" class="about-section">
    <div class="about-container">
        <div class="about-text">
            <span class="section-eyebrow section-eyebrow--plain">À propos d'Olten</span>
            <h2>Qu'est-ce qu'Olten ?<br>L'abréviation de vos échanges de confiance.</h2>
            <p>
                Louez, vendez, achetez, faites livrer vos colis, trouvez un trajet
                ou développez votre activité grâce aux services proposés par Olten.fr.
                Né d'une idée simple, <strong>Olten</strong> (contraction de l'esprit
                collaboratif « On L'out Tout Entre Nous ») est bien plus qu'un site de
                petites annonces classique : c'est un véritable écosystème unifié en France.
            </p>
            <ul class="about-checklist">
                <li>
                    <i class="fas fa-check"></i>
                    <div class="about-checklist-text">
                        <strong>Une seule plateforme polyvalente</strong>
                        <span>Plus besoin de multiplier les applications : louer une voiture, covoiturer ou vendre un objet se fait sur le même espace.</span>
                    </div>
                </li>
                <li>
                    <i class="fas fa-check"></i>
                    <div class="about-checklist-text">
                        <strong>Proximité &amp; Économie Circulaire</strong>
                        <span>Encouragez les circuits courts, donnez une seconde vie aux objets et réalisez des économies avec vos voisins.</span>
                    </div>
                </li>
            </ul>
        </div>
        <div class="about-image">
            <div class="about-image-frame">
                <img src="{{ asset('assets/images/about-us.avif') }}" alt="À propos d'Olten">

                <div class="about-image-caption">
                    <span class="about-caption-icon">
                        <i class="fas fa-handshake"></i>
                    </span>
                    <span class="about-caption-text">
                        <strong>L'esprit Olten</strong>
                        <span>« Connecter les gens pour faciliter chaque moment du quotidien. »</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<!----------L'ÉCOSYSTÈME OLTEN-------------->
<section class="ecosystem-section">
    <div class="ecosystem-header">
        <span class="section-eyebrow section-eyebrow--plain">L'écosystème Olten</span>
        <h2>Pourquoi notre plateforme transforme vos habitudes</h2>
        <p class="ecosystem-subtitle">Un modèle pensé pour la liberté, la sécurité et la synergie entre les citoyens et les professionnels.</p>
    </div>

    <div class="ecosystem-grid">
        <div class="ecosystem-card">
            <div class="ecosystem-icon">
                <i class="fas fa-leaf"></i>
            </div>
            <h3>Économie Circulaire &amp; Durable</h3>
            <p>Réduisez le gaspillage en louant ou achetant du matériel déjà présent près de chez vous au lieu d'acheter du neuf inutilement.</p>
        </div>

        <div class="ecosystem-card">
            <div class="ecosystem-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h3>Sécurité &amp; Profils Vérifiés</h3>
            <p>Chaque membre dispose d'un profil noté et d'identités vérifiées. Échangez et réservez l'esprit totalement tranquille.</p>
        </div>

        <div class="ecosystem-card">
            <div class="ecosystem-icon">
                <i class="fas fa-globe"></i>
            </div>
            <h3>Synergie Particuliers &amp; Pros</h3>
            <p>Que vous soyez un citoyen cherchant un covoiturage ou un artisan répondant à un appel d'offres local, Olten réunit tout le monde.</p>
        </div>
    </div>
</section>

<!----------CENTRE D'ASSISTANCE - FAQ-------------->
<section id="faq" class="faq-section">
    <div class="faq-header">
        <span class="faq-badge">
            <i class="fas fa-headset"></i>
            Centre d'assistance
        </span>
        <h2>Foire Aux Questions (FAQ)</h2>
        <p>Tout ce que vous devez savoir pour louer, covoiturer, vendre et échanger en toute confiance sur Olten.fr.</p>
    </div>

    <div class="faq-list">
        <div class="faq-item active">
            <button class="faq-question" type="button">
                <span class="faq-number">01</span>
                <span class="faq-text">Est-ce que le dépôt d'annonce est gratuit sur Olten.fr ?</span>
                <i class="fas fa-chevron-down faq-toggle-icon"></i>
            </button>
            <div class="faq-answer">
                <p>Oui, le dépôt d'annonce de base est 100% gratuit pour tous les particuliers sur l'ensemble de nos catégories (Vente, Location, Covoiturage, Livraison, Prestations et Appels d'offres). Vous profitez d'une visibilité optimale immédiate dès la validation de votre annonce.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question" type="button">
                <span class="faq-number">02</span>
                <span class="faq-text">Comment sont garantis les paiements et les transactions ?</span>
                <i class="fas fa-chevron-down faq-toggle-icon"></i>
            </button>
            <div class="faq-answer">
                <p>Toutes les transactions passent par notre système de paiement sécurisé. Les fonds sont bloqués jusqu'à la confirmation de la bonne réalisation de la prestation ou de la livraison, garantissant une protection totale pour l'acheteur comme pour le vendeur.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question" type="button">
                <span class="faq-number">03</span>
                <span class="faq-text">Quelle est l'origine exacte du nom "Olten" ?</span>
                <i class="fas fa-chevron-down faq-toggle-icon"></i>
            </button>
            <div class="faq-answer">
                <p>Olten est né d'une contraction de l'esprit collaboratif "On L'out Tout Entre Nous", reflétant notre volonté de créer un véritable écosystème d'entraide et d'échange entre les membres de la plateforme.</p>
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question" type="button">
                <span class="faq-number">04</span>
                <span class="faq-text">Puis-je utiliser Olten en tant que professionnel ?</span>
                <i class="fas fa-chevron-down faq-toggle-icon"></i>
            </button>
            <div class="faq-answer">
                <p>Absolument. Olten accueille aussi bien les particuliers que les professionnels, notamment via nos catégories Prestations de services et Appels d'offres, pensées pour connecter artisans et clients locaux.</p>
            </div>
        </div>
    </div>
</section>

<!----------CTA - Déposer une annonce-------------->
<section class="cta-section">
    <div class="cta-content">
        <h2>Prêt à publier votre première annonce&nbsp;?</h2>
        <p>
            Rejoignez des milliers de membres actifs dès aujourd'hui sur Olten.fr.
            C'est simple, rapide et sans engagement.
        </p>
    </div>
    <a href="{{ route('ads.create') }}" class="cta-btn" data-auth-required>
        <i class="fas fa-plus"></i>
        Déposer une annonce gratuite
    </a>
</section>
@endsection

@push('scripts')
<script>
    /*
     * Ligne de services : flèches, fondus des bords et barre de progression.
     * Tout reste masqué tant que la ligne tient à l'écran ; le défilement
     * natif (doigt, pavé tactile) marche aussi sans ce script.
     */
    (function () {
        const rail = document.querySelector('[data-rail]');
        if (!rail) return;

        const track  = rail.querySelector('[data-rail-track]');
        const nav    = document.querySelector('[data-rail-nav]');
        const footer = document.querySelector('[data-rail-footer]');
        const prev   = nav.querySelector('[data-rail-prev]');
        const next   = nav.querySelector('[data-rail-next]');
        const thumb  = footer.querySelector('[data-rail-thumb]');
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

        function update() {
            const max        = track.scrollWidth - track.clientWidth;
            const scrollable = max > 2;

            rail.classList.toggle('is-scrollable', scrollable);
            nav.hidden    = !scrollable;
            footer.hidden = !scrollable;
            if (!scrollable) return;

            const x       = track.scrollLeft;
            const atStart = x <= 2;
            const atEnd   = x >= max - 2;
            const ratio   = track.clientWidth / track.scrollWidth;

            rail.classList.toggle('at-start', atStart);
            rail.classList.toggle('at-end', atEnd);
            prev.disabled = atStart;
            next.disabled = atEnd;

            // Le curseur occupe la part visible de la ligne et glisse sur le reste
            thumb.style.width     = (ratio * 100) + '%';
            thumb.style.transform = 'translateX(' + ((x / max) * (1 / ratio - 1) * 100) + '%)';
        }

        // Un clic avance d'environ un écran, en gardant une tuile de repère
        function step(direction) {
            track.scrollBy({
                left: direction * track.clientWidth * 0.8,
                behavior: motion.matches ? 'auto' : 'smooth',
            });
        }

        prev.addEventListener('click', () => step(-1));
        next.addEventListener('click', () => step(1));
        track.addEventListener('scroll', update, { passive: true });
        new ResizeObserver(update).observe(track);
        update();
    })();
</script>
@endpush
