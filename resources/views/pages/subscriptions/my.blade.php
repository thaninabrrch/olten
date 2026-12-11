
@extends('layouts.connected')

@section('title', 'Mes abonnements - Olten')

@section('content')

@php
    $tabs = [
        'active' => 'Actifs',
        'expired' => 'Expirés',
    ];
@endphp

<div class="sp-page">

    {{-- Fil d'ariane --}}
    <nav class="sp-crumbs" aria-label="Fil d'ariane">
        <a href="{{ url('/') }}">Accueil</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span class="is-current">Mes abonnements</span>
    </nav>

    {{-- En-tête --}}
    <header class="sp-head">
        <div>
            <h1 class="sp-title">Mes abonnements</h1>
            <p class="sp-subtitle">
                Consultez et gérez vos abonnements Olten.
            </p>
        </div>

        <a href="{{ route('subscriptions.index') }}" class="sp-act is-edit">
            <i class="fa-solid fa-plus"></i>
            Choisir un nouvel abonnement
        </a>
    </header>

    {{-- Information --}}
    <div class="sp-note">
        <i class="fa-solid fa-circle-info"></i>
        Retrouvez ici tous vos abonnements, leur statut et leurs dates
        de validité. Vous pouvez renouveler un abonnement expiré à tout moment.
    </div>

    {{-- Panneau --}}
    <section class="sp-panel">

        {{-- Barre supérieure --}}
        <div class="sp-toolbar">
            <div>
                <h2 class="sp-toolbar-title">
                    {{ $status === 'active' ? 'Mes abonnements actifs' : 'Mes abonnements expirés' }}
                </h2>

                <span class="sp-count">
                    {{ $subscriptions->total() }}
                    abonnement{{ $subscriptions->total() > 1 ? 's' : '' }}
                </span>
            </div>
        </div>

        {{-- Onglets --}}
        <div class="sp-tabs">

            @foreach($tabs as $value => $label)

                <a href="{{ route('subscriptions.my', ['status' => $value]) }}"
                   class="sp-tab {{ $status === $value ? 'is-active' : '' }}">

                    {{ $label }}

                    <span class="sp-tab-count">
                        {{ $counts[$value] }}
                    </span>

                </a>

            @endforeach

        </div>

        {{-- Liste des abonnements --}}
        @if($subscriptions->count())

            <div class="sp-subscriptions-grid">

                @foreach($subscriptions as $item)

                    @php
                        $plan = $item->subscription;
                    @endphp

                    @if($plan)

                        <article class="sp-subscription-item">

                            {{-- En-tête de la carte --}}
                            <div class="sp-subscription-item-head">

                                <div class="sp-subscription-plan-icon">
                                    <i class="fa-solid fa-id-card"></i>
                                </div>

                                <span class="sp-tag {{ $status === 'active' ? 'is-success' : 'is-danger' }}">

                                    @if($status === 'active')
                                        <i class="fa-solid fa-circle-check"></i>
                                        Actif
                                    @else
                                        <i class="fa-solid fa-clock"></i>
                                        Expiré
                                    @endif

                                </span>

                            </div>

                            {{-- Formule --}}
                            <div class="sp-subscription-plan">

                                <h3>{{ $plan->name }}</h3>

                                <div class="sp-subscription-amount">
                                    {{ number_format($plan->price, 2, ',', ' ') }} €
                                    <small>/ mois</small>
                                </div>

                            </div>

                            {{-- Informations --}}
                            <div class="sp-subscription-info">

                                <div>
                                    <span>Date de début</span>
                                    <strong>{{ $item->starts_at->format('d/m/Y') }}</strong>
                                </div>

                                <div>
                                    <span>Date d'expiration</span>
                                    <strong>{{ $item->expires_at->format('d/m/Y') }}</strong>
                                </div>

                            </div>

                            {{-- Actions --}}
                            <div class="sp-subscription-item-footer">

                                @if($status === 'expired')

                                    <form action="{{ route('subscriptions.select', $plan->slug) }}"
                                          method="POST">

                                        @csrf

                                        <button type="submit" class="sp-act is-edit">
                                            <i class="fa-solid fa-rotate-right"></i>
                                            Renouveler mon abonnement
                                        </button>

                                    </form>

                                @else

                                    <span class="sp-subscription-valid">
                                        <i class="fa-solid fa-shield-check"></i>
                                        Votre formule est valide
                                    </span>

                                @endif

                            </div>

                        </article>

                    @endif

                @endforeach

            </div>

            {{-- Pagination --}}
            @if($subscriptions->hasPages())

                <div class="sp-pagination">
                    {{ $subscriptions->links() }}
                </div>

            @endif

        @else

            {{-- Aucun résultat --}}
            <div class="sp-empty">

                @if($status === 'active')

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

    </section>

</div>

@endsection
