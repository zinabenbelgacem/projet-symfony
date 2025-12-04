<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use App\Repository\LivreRepository;
use App\Repository\AuteurRepository;
use App\Entity\Livre;
use Doctrine\ORM\EntityManagerInterface;

use Stripe\Stripe;
use Stripe\Checkout\Session;
use Psr\Log\LoggerInterface;
class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_accueil')]
    public function index(
        CategorieRepository $catRepo,
        SessionInterface $session,
        EditeurRepository $editRepo,
        LivreRepository $livreRepo,
        AuteurRepository $auteurRepository,
        ParameterBagInterface $params
    ): Response
    {
        $cart = $session->get('cart', []);
        $cartCount = array_sum(array_column($cart, 'quantite'));
        $stripePublicKey = $params->get('STRIPE_PUBLIC_KEY');

        return $this->render('accueil/index.html.twig', [
            'categories' => $catRepo->findAll(),
            'editeurs' => $editRepo->findAll(),
            'livres' => $livreRepo->findAll(),
            'auteurs' => $auteurRepository->findAll(),
            'isConnected' => $this->getUser() !== null,
            'cartCount' => $cartCount,
            'stripe_public_key' => $params->get('STRIPE_PUBLIC_KEY'),

        ]);
    }
    #[Route('/panier', name: 'panier')]
    public function panier(SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);
        $cartCount = array_sum(array_column($cart, 'quantite'));
        $total = 0;
        foreach ($cart as $item) {
            $total += $item['prix'] * $item['quantite'];
        }

        return $this->render('panier/index.html.twig', [
            'cart' => $cart,
            'cartCount' => $cartCount,
            'total' => $total
        ]);
    }
    
// src/Controller/AccueilController.php

#[Route('/favoris', name: 'app_favoris')]
public function favoris(): Response
{
    $user = $this->getUser();
    if (!$user) {
        return $this->redirectToRoute('login');
    }

    // Transforme la Collection en tableau pour Twig
    $favoris = $user->getFavoris()->toArray();

    return $this->render('favoris/index.html.twig', [
        'livres' => $favoris,
    ]);
}

#[Route('/favoris/remove/{id}', name: 'app_favori_remove', methods: ['POST'])]
public function removeFavori(Livre $livre, EntityManagerInterface $em): JsonResponse
{
    $user = $this->getUser();
    if (!$user) {
        return new JsonResponse(['error' => 'Utilisateur non connecté'], 403);
    }

    if ($user->getFavoris()->contains($livre)) {
        $user->getFavoris()->removeElement($livre);
        $em->persist($user);
        $em->flush();
    }

    return new JsonResponse(['success' => true]);
}
#[Route('/favoris/add/{id}', name: 'app_favori_add', methods: ['POST'])]
public function addFavori(Livre $livre, EntityManagerInterface $em): JsonResponse
{
    $user = $this->getUser();
    if (!$user) {
        return new JsonResponse(['error' => 'Utilisateur non connecté'], 403);
    }

    if (!$user->getFavoris()->contains($livre)) {
        $user->addFavori($livre);
        $em->persist($user);
        $em->flush();
    }

    return new JsonResponse(['success' => true]);
}


#[Route('/api/livres', name: 'api_livres')]
public function apiLivres(LivreRepository $repo): JsonResponse
{
    $livres = $repo->findAll();

    $data = [];

    foreach ($livres as $livre) {
        $data[] = [
            'id' => $livre->getId(),
            'titre' => $livre->getTitre(),
            'categorie' => $livre->getCategorie()?->getDesignation(),
        ];
    }

    return new JsonResponse($data);
}

 #[Route('/profil', name: 'app_profil')] 
 public function profil(): Response { 
    return $this->render('profil/index.html.twig'); } 
    #[Route('/parametres', name: 'app_parametres')]
  public function parametres(): Response { return $this->render('parametres/index.html.twig'); }
   

   
}
