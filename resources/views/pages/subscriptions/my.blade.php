@extends('layouts.connected')

@section('title', 'Mes abonnements - Olten')

@php
    /*
     | Mes abonnements : formules actives ou expirees du membre.
     | Donnees fournies par SubscriptionController::mySubscriptions
     | ($subscriptions pagine, $status, $counts) ; la vue ne fait que les
     | mettre en forme. Styles propres (prefixe msub-) :
     | assets/css/my-subscriptions.css.
     */
    $tabs = [
        'active'  => ['Actifs',  'fa-solid fa-circle-check'],
        'expired' => ['Expirés', 'fa-solid fa-clock-rotate-left'],
    ];

    // Habillage de chaque formule, repere par son slug
    $plans = [
        'free'     => ['is-free',     'fa-solid fa-seedling'],
        'standard' => ['is-standard', 'fa-solid fa-star'],
        'premium'  => ['is-premium',  'fa-solid fa-gem'],
        'vip'      => ['is-vip',      'fa-solid fa-crown'],
    ];
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/my-subscriptions.css') }}?v={{ @filemtime(public_path('assets/css/my-subscriptions.css')) ?: 1 }}">
@endpush

@section('content')
<div class="sp-page msub">

    {{-- Fil d'ariane --}}
    <nav class="sp-crumbs" aria-label="Fil d'ariane">
        <a href="{{ url('/') }}">Accueil</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span class="is-current">Mes abonnements</span>
    </nav>

    {{-- En-tete --}}
    <header class="sp-head">
        <div>
            <h1 class="sp-title">Mes abonnements</h1>
            <p class="sp-subtitle">
                Vos formules, leur période de validité, et le renouvellement en un clic.
            </p>
        </div>

        <a href="{{ route('subscriptions.index') }}" class="sp-btn-primary">
            <i class="fa-solid fa-plus"></i>
            Choisir un nouvel abonnement
        </a>
    </header>

    {{-- Panneau : meme modele que les autres listes de l'espace (Mes annonces...) --}}
    <section class="sp-panel">

        <div class="sp-toolbar">
            <div>
                <h2 class="sp-toolbar-title">
                    {{ $status === 'active' ? 'Mes abonnements actifs' : 'Mes abonnements expirés' }}
                </h2>
                <span class="sp-count">
                    {{ $subscriptions->total() }} abonnement{{ $subscriptions->total() > 1 ? 's' : '' }}
                </span>
            </div>
        </div>

        <div class="sp-tabs">
            @foreach ($tabs as $value => [$label, $icon])
                <a href="{{ route('subscriptions.my', ['status' => $value]) }}"
                   class="sp-tab {{ $status === $value ? 'is-active' : '' }}"
                   @if ($status === $value) aria-current="page" @endif>
                    {{ $label }}
                    <span class="sp-tab-count">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </div>

        <div class="msub-body">
    @if ($subscriptions->count())

        <div class="msub-grid">
            @foreach ($subscriptions as $item)
                @php $plan = $item->subscription; @endphp

                @continue(! $plan)

                @php
                    [$tone, $icon] = $plans[$plan->slug] ?? ['is-standard', 'fa-solid fa-id-card'];
                    $active  = $status === 'active';

                    // Avancement de la periode : jours ecoules sur la duree totale
                    $total   = max(1, $item->starts_at->diffInDays($item->expires_at));
                    $left    = $active ? (int) ceil(now()->diffInDays($item->expires_at, false)) : 0;
                    $percent = $active ? min(100, max(4, round(100 * ($total - $left) / $total))) : 100;
                    $soon    = $active && $left <= 7;
                @endphp

                <article class="msub-card {{ $tone }} {{ $active ? '' : 'is-expired' }}">

                    <div class="msub-card-top">
                        <span class="msub-plan-icon"><i class="{{ $icon }}"></i></span>

                        <span class="msub-status {{ $active ? ($soon ? 'is-soon' : 'is-on') : 'is-off' }}">
                            @if (! $active)
                                <i class="fa-solid fa-clock-rotate-left"></i> Expiré
                            @elseif ($soon)
                                <i class="fa-solid fa-hourglass-half"></i> Expire bientôt
                            @else
                                <i class="fa-solid fa-circle-check"></i> Actif
                            @endif
                        </span>
                    </div>

                    <h3 class="msub-name">{{ $plan->name }}</h3>

                    <div class="msub-price">
                        {{ number_format($plan->price, 2, ',', ' ') }} €
                        <small>/ mois</small>
                    </div>

                    {{-- Periode de validite --}}
                    <div class="msub-period">
                        <div class="msub-period-head">
                            <span>
                                @if ($active)
                                    {{ $left > 1 ? 'Encore ' . $left . ' jours' : ($left === 1 ? 'Dernier jour demain' : 'Dernier jour') }}
                                @else
                                    Terminé depuis le {{ $item->expires_at->translatedFormat('d M Y') }}
                                @endif
                            </span>
                            @if ($active)
                                <span>{{ $percent }} %</span>
                            @endif
                        </div>

                        <div class="msub-progress" role="progressbar"
                             aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}"
                             aria-label="Période écoulée">
                            <span style="width: {{ $percent }}%"></span>
                        </div>

                        <dl class="msub-dates">
                            <div>
                                <dt><i class="fa-regular fa-calendar"></i> Début</dt>
                                <dd>{{ $item->starts_at->translatedFormat('d M Y') }}</dd>
                            </div>
                            <div>
                                <dt><i class="fa-regular fa-calendar-xmark"></i> {{ $active ? 'Expire le' : 'Expiré le' }}</dt>
                                <dd>{{ $item->expires_at->translatedFormat('d M Y') }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="msub-card-foot">
                        @if ($active)
                            <span class="msub-valid">
                                <i class="fa-solid fa-shield-halved"></i>
                                Votre formule est valide
                            </span>
                        @else
                            <form action="{{ route('subscriptions.select', $plan->slug) }}" method="POST">
                                @csrf
                                <button type="submit" class="msub-renew">
                                    <i class="fa-solid fa-rotate-right"></i>
                                    Renouveler cette formule
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @if ($subscriptions->hasPages())
            <div class="sp-pagination msub-pagination">
                {{ $subscriptions->links() }}
            </div>
        @endif

    @else

        <div class="msub-empty">
            @if ($status === 'active')
                <x-empty-state
                    title="Aucun abonnement actif"
                    text="Vous n'avez actuellement aucun abonnement actif. Découvrez nos formules pour profiter des services Olten."
                    :action-url="route('subscriptions.index')"
                    action-label="Choisir un abonnement" />
            @else
                <x-empty-state
                    title="Aucun abonnement expiré"
                    text="Vous n'avez aucun ancien abonnement à afficher pour le moment." />
            @endif
        </div>

    @endif
        </div>
    </section>

</div>
@endsection
