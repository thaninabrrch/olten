<?php

namespace App\Http\Controllers;
use App\Models\Subscription;
use App\Models\UserSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\Checkout\Session;

class SubscriptionController extends Controller
{
    /**
     * Afficher les offres disponibles.
     */
    public function index()
    {
        $subscriptions = Subscription::orderBy('price')->get();

        return view('subscriptions.index', compact('subscriptions'));
    }

    /**
     * Choisir une offre.
     */
    public function select($slug)
    {
        $subscription = Subscription::where('slug', $slug)->firstOrFail();

        return redirect()->route(
            'subscriptions.payment',
            $subscription->slug
        );
    }

    /**
     * Créer la session de paiement Stripe.
     */
    public function payment($slug)
    {
        $user = Auth::user();

        $subscription = Subscription::where('slug', $slug)->firstOrFail();

        Stripe::setApiKey(config('services.stripe.secret'));

        $session = Session::create([
            'mode' => 'subscription',

            'customer_email' => $user->email,

            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'eur',

                        'product_data' => [
                            'name' => 'Abonnement Olten - ' . $subscription->name,
                        ],

                        'unit_amount' => (int) round($subscription->price * 100),

                        'recurring' => [
                            'interval' => 'month',
                        ],
                    ],

                    'quantity' => 1,
                ],
            ],

            'success_url' => route('subscriptions.success')
                . '?session_id={CHECKOUT_SESSION_ID}',

            'cancel_url' => route('subscriptions.cancel'),

            'metadata' => [
                'user_id' => (string) $user->id,
                'subscription_id' => (string) $subscription->id,
            ],
        ]);

        return redirect()->away($session->url);
    }

    /**
     * Confirmer le paiement et enregistrer le nouvel abonnement.
     */
    public function success(Request $request)
    {
        $user = Auth::user();

        if (!$request->session_id) {
            return redirect()->route('subscriptions.index')
                ->with('error', 'Session de paiement invalide.');
        }

        Stripe::setApiKey(config('services.stripe.secret'));

        try {
            $session = Session::retrieve($request->session_id);

            // Vérifier que le paiement est confirmé.
            if ($session->payment_status !== 'paid') {
                return redirect()->route('subscriptions.index')
                    ->with('error', 'Le paiement n’a pas été confirmé.');
            }

            // Vérifier que la session appartient bien à l'utilisateur connecté.
            if (($session->metadata->user_id ?? null) != $user->id) {
                return redirect()->route('subscriptions.index')
                    ->with('error', 'Cette session de paiement ne vous appartient pas.');
            }

            $subscriptionId = $session->metadata->subscription_id ?? null;

            $subscription = Subscription::find($subscriptionId);

            if (!$subscription) {
                return redirect()->route('subscriptions.index')
                    ->with('error', 'Abonnement introuvable.');
            }

            // Enregistrer le nouvel abonnement sans supprimer les anciens.
            DB::transaction(function () use ($user, $subscription, $session) {

                $startsAt = now();
                $expiresAt = $startsAt->copy()->addMonth();

                UserSubscription::firstOrCreate(
                    [
                        'stripe_session_id' => $session->id,
                    ],
                    [
                        'user_id' => $user->id,
                        'subscription_id' => $subscription->id,
                        'starts_at' => $startsAt,
                        'expires_at' => $expiresAt,
                    ]
                );

                // Garder également les informations de l'abonnement actuel
                // dans la table users pour le reste de l'application.
                $user->update([
                    'subscription_id' => $subscription->id,
                    'subscription_expired_at' => $expiresAt,
                ]);
            });

            return view('subscriptions.success', [
                'subscription' => $subscription,
            ]);

        } catch (\Exception $e) {

            Log::error('Erreur validation abonnement Stripe : ' . $e->getMessage());

            return redirect()->route('subscriptions.index')
                ->with('error', 'Une erreur est survenue lors de la validation du paiement.');
        }
    }

    /**
     * Annulation du paiement.
     */
    public function cancel()
    {
        return redirect()->route('subscriptions.index')
            ->with('error', 'Le paiement a été annulé.');
    }

    /**
     * Afficher les abonnements de l'utilisateur.
     */
    public function mySubscriptions(Request $request)
    {
        $user = Auth::user();

        $status = $request->query('status', 'active');

        if (!in_array($status, ['active', 'expired'])) {
            $status = 'active';
        }

        $baseQuery = UserSubscription::with('subscription')
            ->where('user_id', $user->id);

        // Compter les abonnements actifs et expirés.
        $counts = [
            'active' => (clone $baseQuery)
                ->whereNotNull('expires_at')
                ->where('expires_at', '>', now())
                ->count(),

            'expired' => (clone $baseQuery)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->count(),
        ];

        // Filtrer selon l'onglet sélectionné.
        $query = UserSubscription::with('subscription')
            ->where('user_id', $user->id);

        if ($status === 'expired') {
            $query->whereNotNull('expires_at')
                ->where('expires_at', '<=', now());
        } else {
            $query->whereNotNull('expires_at')
                ->where('expires_at', '>', now());
        }

        $subscriptions = $query
            ->latest('starts_at')
            ->paginate(6)
            ->withQueryString();

        return view('pages.subscriptions.my', compact(
            'subscriptions',
            'status',
            'counts'
        ));
    }
}