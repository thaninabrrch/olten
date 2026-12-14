<header class="header">
    <!-- Logo -->
    <div class="header-left">
        <div class="logo">
            <a href="{{ url('/') }}">
                <img src="{{ asset('assets/images/logo/olten_location.png') }}" alt="Olten Logo">
            </a>
        </div>
    </div>

    {{-- Barre de recherche (PC uniquement).
         .search-bar ne porte plus que la largeur ; la capsule visuelle est le
         <form>. Les deux portaient la meme classe, ce qui dessinait un fond
         gris dans un fond gris et ecrasait le relief. Les champs, eux, sont
         inchanges.

         Elle poste sur /recherche et non plus sur l'accueil : celui-ci
         rejouait sa liste d'annonces sans annoncer ce qui avait ete cherche,
         sans compter les resultats et sans moyen de les affiner.

         Les deux champs libres portent `data-search-input` : c'est ce que
         cherche assets/js/search-suggest.js pour y brancher l'autocompletion
         (annonces, produits, trajets, categories, services et villes). Sans
         ce script, la barre reste un formulaire GET parfaitement utilisable. --}}
    <div class="search-bar">
        <form method="GET" action="{{ route('search') }}" class="search-form w-100" data-search-form>

            <div class="search-field">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" placeholder="Que recherchez-vous ?" class="search-input"
                    value="{{ request('search') }}" autocomplete="off"
                    data-search-input data-search-field="search">
            </div>

            <div class="divider"></div>

            <div class="search-field">
                <i class="fa-solid fa-location-dot"></i>
                <input type="text" name="location" placeholder="Emplacement" class="location-input"
                    value="{{ request('location') }}" autocomplete="off"
                    data-search-input data-search-field="location">
            </div>

            <div class="divider"></div>

            <div class="search-field">
                <select name="service" class="category-select">
                    <option value="">Tous les services</option>

                    @foreach ($footerServices as $service)
                        {{-- Le slug plutot que l'identifiant : l'URL partagee
                             se lit (/recherche?service=location). Le
                             controleur accepte encore les identifiants, pour
                             les liens deja dans la nature. --}}
                        <option value="{{ $service->slug }}"
                            @selected(in_array((string) request('service'), [$service->slug, (string) $service->id], true))>
                            {{ $service->display_name }}
                        </option>
                    @endforeach

                </select>
            </div>

            <button type="submit" class="search-btn">Rechercher</button>

        </form>
    </div>

    <!-- Profil / Menu / Icônes Mobile -->
    <div class="header-right">
        <button class="icon-btn search-toggle" id="searchToggle">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>

        @if (Auth::check())
            <x-notification-bell />
            <x-user-dropdown />
        @else
            <button class="icon-btn">
                <i class="far fa-user"></i>
            </button>
        @endif

        <button class="icon-btn" id="menuToggle">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>

    <!-- Bloc de recherche mobile -->
    <div class="mobile-search" id="mobileSearch">
        <div class="mobile-search-content">

            <form method="GET" action="{{ route('search') }}" data-search-form>

                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="search" placeholder="Que recherchez-vous ?" class="search-input"
                        value="{{ request('search') }}" autocomplete="off"
                        data-search-input data-search-field="search">
                </div>

                <div class="search-field">
                    <i class="fa-solid fa-location-dot"></i>
                    <input type="text" name="location" placeholder="Emplacement" class="location-input"
                        value="{{ request('location') }}" autocomplete="off"
                        data-search-input data-search-field="location">
                </div>

                <div class="search-field">
                    <select name="service" class="category-select">
                        <option value="">Tous les services</option>

                        @foreach ($footerServices as $service)
                            <option value="{{ $service->slug }}"
                                @selected(in_array((string) request('service'), [$service->slug, (string) $service->id], true))>
                                {{ $service->display_name }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <button type="submit" class="search-btn w-100">
                    Rechercher
                </button>

            </form>

        </div>
    </div>

    <!-- Sidebar -->
    <nav id="sidebar" class="sidebar">

        <div class="sidebar-header">
            <a href="/" class="sidebar-wordmark">
                <img src="{{ asset('assets/images/logo/olten_location_white.png') }}"
                     alt="Olten" class="sidebar-wordmark-icon">
            </a>
            <button type="button" class="close-btn" id="closeSidebar" aria-label="Fermer le menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="sidebar-body">

            <ul class="menu-list">

                <li class="menu-item">
                    <a href="/">Accueil</a>
                </li>

                @if($footerServices->isNotEmpty())
                    <li class="menu-item menu-group is-open">
                        <button type="button"
                                class="menu-group-toggle"
                                aria-expanded="true"
                                aria-controls="sidebarServices">
                            <span>Nos {{ $footerServices->count() }} services</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>

                        <ul class="menu-sublist" id="sidebarServices">
                            @foreach($footerServices as $service)
                                @php $isCurrent = request()->is($service->slug); @endphp
                                <li>
                                    <a href="{{ route('services.show', $service->slug) }}"
                                       class="{{ $isCurrent ? 'is-active' : '' }}"
                                       @if($isCurrent) aria-current="page" @endif>
                                        {{ $service->display_name }}
                                    </a>
                                </li>
                            @endforeach

                            {{-- Annoncée tant que le service n'existe pas ($formationSoon) --}}
                            @if($formationSoon)
                                <li>
                                    <a href="{{ route('formation') }}"
                                       class="{{ request()->routeIs('formation') ? 'is-active' : '' }}"
                                       @if(request()->routeIs('formation')) aria-current="page" @endif>
                                        Formation <span class="soon-pill">Bientôt</span>
                                    </a>
                                </li>
                            @endif

                            <li>
                                <a href="{{ route('services.index') }}"
                                   class="{{ request()->routeIs('services.index') ? 'is-active' : '' }}"
                                   @if(request()->routeIs('services.index')) aria-current="page" @endif>
                                    Voir tous les services
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif

                <li class="menu-item">
                    <a href="/contact">Contact</a>
                </li>

            </ul>

            <div class="sidebar-cta">
                <a href="{{ route('ads.create') }}" class="sidebar-cta-btn" data-auth-required>
                    <i class="fa-solid fa-plus"></i> Déposer une annonce
                </a>
                <span class="sidebar-cta-note">Gratuit et sans engagement</span>

                {{-- Meme renvoi vers les abonnements que sous les boutons de l'accueil --}}
                @php
                    $abonne = auth()->check()
                        && auth()->user()->subscription_id
                        && auth()->user()->subscription_expired_at
                        && now()->lt(auth()->user()->subscription_expired_at);
                @endphp
                <a href="{{ $abonne ? route('subscriptions.my') : route('subscriptions.index') }}" class="sidebar-pro">
                    <span class="sidebar-pro-icon"><i class="fa-solid fa-briefcase"></i></span>
                    <span class="sidebar-pro-text">
                        <small>{{ $abonne ? 'Vous avez un abonnement actif' : 'Vous êtes un professionnel ?' }}</small>
                        <strong>{{ $abonne ? 'Mes abonnements' : 'Voir les abonnements' }} <i class="fa-solid fa-arrow-right"></i></strong>
                    </span>
                </a>
            </div>

            <div class="sidebar-footer">
                <h3>Contactez-nous</h3>
                <p><a href="mailto:olten-location@outlook.fr">olten-location@outlook.fr</a></p>
                <div class="social-icons">
                    <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                </div>
            </div>

        </div>
    </nav>
</header>

<!-- Modal Connexion / Inscription -->
<div id="authModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" id="closeModal">&times;</span>

        <div class="tabs">
            <button class="tab-btn active" data-tab="login">Se connecter</button>
            <button class="tab-btn" data-tab="register">S'inscrire</button>
        </div>

        <!-- Contenu Connexion -->
        <div class="tab-content" id="login">
            <form id="login-form" method="POST" action="{{ route('login') }}">
                @csrf

                {{-- Rempli par la popin avec la page que le visiteur voulait
                     atteindre (ex. « Déposer une annonce »). --}}
                <input type="hidden" name="redirect" id="login-redirect" value="">

                <div class="input-group">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" name="email" placeholder="Nom d'utilisateur / Email" required>
                </div>
                <div class="input-group">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="Mot de passe" required>
                    <i class="fa-solid fa-eye toggle-password"></i>
                </div>

                <label>
                    <input type="checkbox" name="remember"> Se souvenir de moi
                </label>

                <div id="login-errors"></div>

                <button type="submit" class="submit-btn">Connexion</button>
                <p><a href="{{ route('password.request') }}">Vous avez perdu votre mot de passe ?</a></p>
            </form>
        </div>

        <!-- Contenu Inscription -->
        <div class="tab-content" id="register" style="display:none;">
            <form id="registerForm">
                @csrf

                <div class="input-group">
                    <i class="fa-solid fa-pen"></i>
                    <input type="text" name="first_name" placeholder="Prénom" required>
                </div>

                <div class="input-group">
                    <i class="fa-solid fa-pen"></i>
                    <input type="text" name="last_name" placeholder="Nom de famille" required>
                </div>

                <div class="input-group">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" name="email" placeholder="Adresse e-mail" required>
                </div>

                <div class="input-group">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="Mot de passe" required>
                    <i class="fa-solid fa-eye toggle-password"></i>
                </div>

                <!-- <div class="input-group">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password_confirmation" placeholder="Confirmer le mot de passe"
                        required>
                    <i class="fa-solid fa-eye toggle-password"></i>
                </div> -->

                <div class="input-group">
                    <i class="fa-solid fa-user-tag"></i>
                    <select name="role" required>
                        <option value="">Choisir un rôle</option>
                        <option value="locateur|vendeur">Utilisateur standard</option>
                        <option value="livreur">Livreur</option>
                        <option value="chauffeur_vtc">Conducteur</option>
                    </select>
                </div>

                <label>
                    <input type="checkbox" name="terms" required>
                    J'accepte les <a href="{{ route('legal.cgu') }}" target="_blank" rel="noopener">conditions générales d'utilisation</a>
                    et la <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">politique de confidentialité</a>
                </label>

                <div id="registerErrors"></div>

                <button type="submit" class="submit-btn" id="registerSubmitBtn">
                    <span class="register-btn-text">S'inscrire</span>

                    <span class="register-loader" style="display: none;">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                    </span>
                </button>
            </form>
        </div>
    </div>
</div>
<script>
    const REGISTER_URL = "{{ route('register') }}";
    const LOGIN_URL = "{{ route('login') }}";
    const LOGIN_REDIRECT = "{{ route('dashboard') }}";
    const CSRF_TOKEN = "{{ csrf_token() }}";
    window.IS_AUTHENTICATED = @json(auth()->check());
    window.SHOW_LOGIN_MODAL = @json(session('showLoginModal', false));
    window.PASSWORD_RESET_STATUS = @json(session('status', null));
</script>
<script src="{{ asset('assets/js/auth.js') }}"></script>
