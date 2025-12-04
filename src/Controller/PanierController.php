<?php

namespace App\Controller;

use App\Entity\Livre;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Psr\Log\LoggerInterface;
use Stripe\Checkout\Session;

class PanierController extends AbstractController
{
    #[Route('/panier', name: 'panier')]
    public function index(SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);
        $total = 0;
        foreach ($cart as $item) {
            $total += $item['prix'] * $item['quantite'];
        }

        return $this->render('panier/index.html.twig', [
            'cart' => $cart,
            'total' => $total,
        ]);
    }

    // ==================== ROUTES API /apii ====================

    #[Route('/apii/panier', name: 'apii_panier_list', methods: ['GET'])]
    public function getCartApi(SessionInterface $session): JsonResponse
    {
        try {
            $cart = $session->get('cart', []);
            
            $total = 0;
            foreach ($cart as $item) {
                $total += $item['prix'] * $item['quantite'];
            }
            
            return $this->json([
                'success' => true,
                'cart' => array_values($cart),
                'total' => $total,
                'cart_count' => count($cart)
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

     #[Route('/apii/panier/add/{id}', name: 'api_panier_add', methods: ['POST'])]
    public function addToCartApi(SessionInterface $session, ManagerRegistry $doctrine, int $id): JsonResponse
    {
        try {
            $cart = $session->get('cart', []);

            $livre = $doctrine->getRepository(Livre::class)->find($id);
            if (!$livre) {
                return $this->json([
                    'success' => false,
                    'message' => 'Livre non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }

            if (isset($cart[$id])) {
                $cart[$id]['quantite']++;
            } else {
                $cart[$id] = [
                    'id' => $livre->getId(),
                    'quantite' => 1,
                    'titre' => $livre->getTitre(),
                    'prix' => $livre->getPrixUnitaire(),
                    'isbn' => $livre->getIsbn() ?? 0
                ];
            }

            $session->set('cart', $cart);

            $total = 0;
            foreach ($cart as $item) {
                $total += $item['prix'] * $item['quantite'];
            }

            return $this->json([
                'success' => true,
                'message' => 'Livre ajouté au panier',
                'cart' => array_values($cart),
                'total' => $total,
                'cart_count' => count($cart)
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/apii/panier/remove/{id}', name: 'apii_panier_remove', methods: ['POST'])]
    public function removeFromCartApi(int $id, SessionInterface $session): JsonResponse
    {
        try {
            $cart = $session->get('cart', []);
            
            if (isset($cart[$id])) {
                unset($cart[$id]);
                $session->set('cart', $cart);
            }

            // Calcul du total
            $total = 0;
            foreach ($cart as $item) {
                $total += $item['prix'] * $item['quantite'];
            }

            return $this->json([
                'success' => true,
                'message' => 'Livre retiré du panier',
                'cart' => array_values($cart),
                'total' => $total,
                'cart_count' => count($cart)
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/apii/panier/update/{id}', name: 'apii_panier_update', methods: ['POST'])]
    public function updateCartApi(int $id, Request $request, SessionInterface $session): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            $quantity = max(1, (int) ($data['quantite'] ?? 1));
            
            $cart = $session->get('cart', []);
            
            if (isset($cart[$id])) {
                $cart[$id]['quantite'] = $quantity;
                $session->set('cart', $cart);
            }

            // Calcul du total
            $total = 0;
            foreach ($cart as $item) {
                $total += $item['prix'] * $item['quantite'];
            }

            return $this->json([
                'success' => true,
                'message' => 'Quantité mise à jour',
                'cart' => array_values($cart),
                'total' => $total,
                'cart_count' => count($cart)
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
 #[Route('/apii/clear', name: 'apii_panier_clear', methods: ['POST'])]
    public function clearCartApii(SessionInterface $session): JsonResponse
    {
        try {
            $session->remove('cart');
            
            return $this->json([
                'success' => true,
                'message' => 'Panier vidé',
                'cart' => [],
                'total' => 0,
                'cart_count' => 0
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
   #[Route('/apii/checkout', name: 'apii_checkout_session', methods: ['POST'])]
public function createCheckoutSessionApi(SessionInterface $session, ParameterBagInterface $params, LoggerInterface $logger): JsonResponse
{
    try {
        $cart = $session->get('cart', []);
        if (empty($cart)) {
            return $this->json([
                'success' => false,
                'message' => 'Panier vide'
            ], Response::HTTP_BAD_REQUEST);
        }

        // Sauvegarder le panier temporairement pour Stripe
        $tempCart = $cart;
        
        $stripeSecretKey = $params->get('STRIPE_SECRET_KEY');
        Stripe::setApiKey($stripeSecretKey);

        $line_items = [];
        foreach ($tempCart as $item) {
            $line_items[] = [
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => [
                        'name' => $item['titre'],
                    ],
                    'unit_amount' => (int) ($item['prix'] * 100)
                ],
                'quantity' => $item['quantite']
            ];
        }

        $checkoutSession = StripeSession::create([
            'payment_method_types' => ['card'],
            'line_items' => $line_items,
            'mode' => 'payment',
            'success_url' => 'http://localhost:4200/payment/success',
            'cancel_url' => 'http://localhost:4200/payment/failed',
        ]);

        // VIDER LE PANIER IMMÉDIATEMENT APRÈS LA CRÉATION DE LA SESSION
        $session->remove('cart');
        $logger->info('Panier vidé après création de session Stripe');

        return $this->json([
            'success' => true,
            'id' => $checkoutSession->id,
            'url' => $checkoutSession->url,
            'publicKey' => $params->get('STRIPE_PUBLIC_KEY')
        ]);
        
    } catch (\Exception $e) {
        $logger->error('Erreur Stripe: ' . $e->getMessage());
        return $this->json([
            'success' => false,
            'message' => 'Erreur Stripe: ' . $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

    // IMPORTANT: Cette route est appelée par Angular pour confirmer et vider le panier
 #[Route('/apii/panier/success', name: 'apii_panier_success', methods: ['GET'])]
public function panierSuccessApi(SessionInterface $session): JsonResponse
{
    try {
        // DEBUG: Vérifier ce qu'il y a dans le panier AVANT de le vider
        $cartBefore = $session->get('cart', []);
        error_log('DEBUG - Panier avant vidage: ' . json_encode($cartBefore));
        
        // VIDER le panier
        $session->remove('cart');
        
        // DEBUG: Vérifier ce qu'il y a dans le panier APRÈS l'avoir vidé
        $cartAfter = $session->get('cart', []);
        error_log('DEBUG - Panier après vidage: ' . json_encode($cartAfter));
        
        return $this->json([
            'success' => true,
            'message' => 'Paiement reçu avec succès ! Votre commande est confirmée.',
            'session_id' => uniqid(),
            'cart_before' => $cartBefore, // Pour debug
            'cart_after' => $cartAfter    // Pour debug
        ]);
        
    } catch (\Exception $e) {
        error_log('ERROR - Erreur dans panierSuccessApi: ' . $e->getMessage());
        return $this->json([
            'success' => false,
            'message' => 'Erreur: ' . $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
    // Route alternative (pour compatibilité)
    #[Route('/apii/success', name: 'apii_success', methods: ['GET'])]
    public function successApi(SessionInterface $session): JsonResponse
    {
        return $this->panierSuccessApi($session);
    }

    #[Route('/apii/panier/test', name: 'apii_panier_test', methods: ['GET'])]
    public function testApi(SessionInterface $session): JsonResponse
    {
        return $this->json([
            'success' => true,
            'message' => 'API Panier fonctionne',
            'session_id' => $session->getId(),
            'cart' => $session->get('cart', [])
        ]);
    }

    // ==================== ROUTES ORIGINALES (conservées pour compatibilité) ====================

   #[Route('/panier/add/{id}', name:'panier_add', methods:['POST','GET'])]
public function add(SessionInterface $session, ManagerRegistry $doctrine, int $id): JsonResponse
{
    // Récupérer le panier depuis la session
    $cart = $session->get('cart', []);

    // Récupérer le livre depuis Doctrine
    $livre = $doctrine->getRepository(Livre::class)->find($id);
    if (!$livre) {
        return $this->json(['error' => 'Livre non trouvé'], 404);
    }

    // Ajouter ou incrémenter la quantité
    if (isset($cart[$id])) {
        $cart[$id]['quantite']++;
    } else {
        $cart[$id] = [
    'id' => $livre->getId(),
    'quantite' => 1,
    'titre' => $livre->getTitre(),
    'prix' => $livre->getPrixUnitaire()
];

    }

    // Sauvegarder dans la session
    $session->set('cart', $cart);

    // Calcul du total
    $total = 0;
    foreach ($cart as $item) {
        $total += $item['prix'] * $item['quantite'];
    }

    return $this->json([
        'success' => true,
        'cart' => $cart,
        'total' => $total
    ]);
}
 #[Route('/panier/remove/{id}', name: 'panier_remove')]
    public function removeFromCart(Livre $livre, SessionInterface $session): JsonResponse
    {
        $cart = $session->get('cart', []);
        if (isset($cart[$livre->getId()])) {
            unset($cart[$livre->getId()]);
        }
        $session->set('cart', $cart);
        $cartCount = array_sum(array_column($cart, 'quantite'));

        return new JsonResponse(['cartCount' => $cartCount]);
    }

    #[Route('/panier/update/{id}', name: 'panier_update')]
    public function updateCart(Livre $livre, Request $request, SessionInterface $session): JsonResponse
    {
        $quantity = max(1, (int) $request->request->get('quantite', 1));
        $cart = $session->get('cart', []);
        if (isset($cart[$livre->getId()])) {
            $cart[$livre->getId()]['quantite'] = $quantity;
        }
        $session->set('cart', $cart);
        $cartCount = array_sum(array_column($cart, 'quantite'));

        return new JsonResponse(['cartCount' => $cartCount]);
    }
#[Route('/create-checkout-session', name: 'create_checkout_session', methods:['POST'])]
public function createCheckoutSession(SessionInterface $session, ParameterBagInterface $params, LoggerInterface $logger): JsonResponse
{
    $cart = $session->get('cart', []);
    if (empty($cart)) {
        return new JsonResponse(['error' => 'Panier vide'], 400);
    }

    try {
        $stripeSecretKey = $params->get('STRIPE_SECRET_KEY');
        Stripe::setApiKey($stripeSecretKey);

        $line_items = [];
        foreach ($cart as $item) {
            if (!isset($item['titre'], $item['prix'], $item['quantite'])) {
                continue; // skip invalid item
            }
            $line_items[] = [
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => ['name' => $item['titre']],
                    'unit_amount' => (int)($item['prix'] * 100),
                ],
                'quantity' => $item['quantite'],
            ];
        }

        if (empty($line_items)) {
            return new JsonResponse(['error' => 'Panier invalide'], 400);
        }

        $checkoutSession = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => $line_items,
            'mode' => 'payment',
            'success_url' => $this->generateUrl('panier_success', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'cancel_url' => $this->generateUrl('panier', [], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);

        return new JsonResponse(['id' => $checkoutSession->id, 'publicKey' => $params->get('STRIPE_PUBLIC_KEY')]);
    } catch (\Exception $e) {
        $logger->error('Erreur Stripe: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
        return new JsonResponse(['error' => $e->getMessage()], 500);
    }
}


    #[Route('/panier/success', name: 'panier_success')]
    public function panierSuccess(SessionInterface $session): Response
    {
        $session->remove('cart'); // vider le panier après paiement
        return $this->render('panier/success.html.twig');
    }

    #[Route('/panier/clear', name: 'panier_clear', methods: ['POST'])]
    public function clearCart(SessionInterface $session): JsonResponse
    {
        try {
            $session->remove('cart');
            
            return $this->json([
                'success' => true,
                'message' => 'Panier vidé',
                'cart' => [],
                'total' => 0,
                'cart_count' => 0
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

  

}