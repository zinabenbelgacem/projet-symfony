<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Form\LivreType;
use App\Repository\LivreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use App\Repository\AuteurRepository;

#[Route('/livre')]
final class LivreController extends AbstractController
{
    #[Route(name: 'app_livre_index', methods: ['GET'])]
    public function index(LivreRepository $livreRepository): Response
    {
        return $this->render('livre/index.html.twig', [
            'livres' => $livreRepository->findAll(),
        ]);
    }


#[Route('/api/categories', name: 'app_livre_api_categories', methods: ['GET'])]
public function apiCategories(CategorieRepository $categorieRepository): JsonResponse
{
    try {
        $categories = $categorieRepository->findAll();
        
        $data = [];
        foreach ($categories as $categorie) {
            $data[] = [
                'id' => $categorie->getId(),
                'designation' => $categorie->getDesignation(),
            ];
        }
        
        return $this->json([
            'success' => true,
            'data' => $data
        ]);
        
    } catch (\Exception $e) {
        return $this->json([
            'success' => false,
            'error' => 'Erreur lors du chargement des catégories',
            'message' => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

#[Route('/api/editeurs', name: 'app_livre_api_editeurs', methods: ['GET'])]
public function apiEditeurs(EditeurRepository $editeurRepository): JsonResponse
{
    try {
        $editeurs = $editeurRepository->findAll();
        
        $data = [];
        foreach ($editeurs as $editeur) {
            $data[] = [
                'id' => $editeur->getId(),
                'nom' => $editeur->getNom(),
                'pays' => $editeur->getPays(),
                'adresse' => $editeur->getAdresse(),
                'telephone' => $editeur->getTelephone(),
            ];
        }
        
        return $this->json([
            'success' => true,
            'data' => $data
        ]);
        
    } catch (\Exception $e) {
        return $this->json([
            'success' => false,
            'error' => 'Erreur lors du chargement des éditeurs',
            'message' => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

#[Route('/api/auteurs', name: 'app_livre_api_auteurs', methods: ['GET'])]
public function apiAuteurs(AuteurRepository $auteurRepository): JsonResponse
{
    try {
        $auteurs = $auteurRepository->findAll();
        
        $data = [];
        foreach ($auteurs as $auteur) {
            $data[] = [
                'id' => $auteur->getId(),
                'nom' => $auteur->getNom(),
                'prenom' => $auteur->getPrenom(),
                'date_naissance' => $auteur->getDateNaissance() ? $auteur->getDateNaissance()->format('Y-m-d') : null,
            ];
        }
        
        return $this->json([
            'success' => true,
            'data' => $data
        ]);
        
    } catch (\Exception $e) {
        return $this->json([
            'success' => false,
            'error' => 'Erreur lors du chargement des auteurs',
            'message' => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

    #[Route('/new', name: 'app_livre_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $livre = new Livre();
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($livre);
            $entityManager->flush();

            return $this->redirectToRoute('app_livre_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('livre/new.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_livre_show', methods: ['GET'])]
    public function show(Livre $livre): Response
    {
        return $this->render('livre/show.html.twig', [
            'livre' => $livre,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_livre_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Livre $livre, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_livre_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('livre/edit.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_livre_delete', methods: ['POST'])]
    public function delete(Request $request, Livre $livre, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$livre->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($livre);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_livre_index', [], Response::HTTP_SEE_OTHER);
    }








    // === ROUTES API (JSON) ===

  #[Route('/api', name: 'app_livre_api', methods: ['GET'])]
    public function apiIndex(): JsonResponse
    {
        return $this->json([
            'message' => 'API Livre',
            'endpoints' => [
                'GET /api/list' => 'Liste tous les livres',
                'GET /api/{id}' => 'Affiche un livre',
                'POST /api/create' => 'Crée un nouveau livre',
                'PUT /api/update/{id}' => 'Modifie un livre',
                'DELETE /api/delete/{id}' => 'Supprime un livre'
            ]
        ]);
    }

#[Route('/api/list', name: 'app_livre_api_list', methods: ['GET'])]
public function apiList(LivreRepository $livreRepository): JsonResponse
{
    try {
        $livres = $livreRepository->findAll();
        
        $data = [];
        foreach ($livres as $livre) {
            $auteursData = [];
            foreach ($livre->getAuteurs() as $auteur) {
                $auteursData[] = [
                    'id' => $auteur->getId(),
                    'nom' => $auteur->getNom(),
                    'prenom' => $auteur->getPrenom(),
                ];
            }
            
            $data[] = [
                'id' => $livre->getId(),
                'titre' => $livre->getTitre(),
                'prixUnitaire' => $livre->getPrixUnitaire(),
                'quantite' => $livre->getQuantite(),
                'isbn' => $livre->getIsbn(),
                'datePublication' => $livre->getDatePublication()->format('Y-m-d'),
                'categorie' => $livre->getCategorie() ? [
                    'id' => $livre->getCategorie()->getId(),
                    'nom' => $livre->getCategorie()->getDesignation(),
                ] : null,
                'editeur' => $livre->getEditeur() ? [
                    'id' => $livre->getEditeur()->getId(),
                    'nom' => $livre->getEditeur()->getNom(),
                ] : null,
                'auteurs' => $auteursData,
            ];
        }
        
        return $this->json([
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ]);
        
    } catch (\Exception $e) {
        return $this->json([
            'success' => false,
            'error' => 'Erreur serveur',
            'message' => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
    

    #[Route('/api/create', name: 'app_livre_api_create', methods: ['POST'])]
    public function apiCreate(
        Request $request, 
        EntityManagerInterface $entityManager,
        CategorieRepository $categorieRepository,
        EditeurRepository $editeurRepository,
        AuteurRepository $auteurRepository
    ): JsonResponse {
        try {
            $data = json_decode($request->getContent(), true);
            
            // Validation des données requises
            if (!isset($data['titre']) || empty($data['titre'])) {
                return $this->json([
                    'success' => false,
                    'error' => 'Le titre est requis'
                ], Response::HTTP_BAD_REQUEST);
            }
            
            $livre = new Livre();
            $livre->setTitre($data['titre']);
            $livre->setPrixUnitaire($data['prixUnitaire'] ?? 0);
            $livre->setQuantite($data['quantite'] ?? 0);
            $livre->setIsbn($data['isbn'] ?? '');
            $livre->setDatePublication(new \DateTime($data['datePublication'] ?? 'now'));
            
            // Gestion de la catégorie (obligatoire dans votre entité)
            if (isset($data['categorie_id']) && $data['categorie_id']) {
                $categorie = $categorieRepository->find($data['categorie_id']);
                if ($categorie) {
                    $livre->setCategorie($categorie);
                } else {
                    return $this->json([
                        'success' => false,
                        'error' => 'Catégorie non trouvée'
                    ], Response::HTTP_BAD_REQUEST);
                }
            } else {
                return $this->json([
                    'success' => false,
                    'error' => 'La catégorie est obligatoire'
                ], Response::HTTP_BAD_REQUEST);
            }
            
            // Gestion de l'éditeur (obligatoire dans votre entité)
            if (isset($data['editeur_id']) && $data['editeur_id']) {
                $editeur = $editeurRepository->find($data['editeur_id']);
                if ($editeur) {
                    $livre->setEditeur($editeur);
                } else {
                    return $this->json([
                        'success' => false,
                        'error' => 'Éditeur non trouvé'
                    ], Response::HTTP_BAD_REQUEST);
                }
            } else {
                return $this->json([
                    'success' => false,
                    'error' => 'L\'éditeur est obligatoire'
                ], Response::HTTP_BAD_REQUEST);
            }
            
            // Gestion des auteurs
            if (isset($data['auteurs_ids']) && is_array($data['auteurs_ids'])) {
                foreach ($data['auteurs_ids'] as $auteurId) {
                    $auteur = $auteurRepository->find($auteurId);
                    if ($auteur) {
                        $livre->addAuteur($auteur);
                    }
                }
            }
            
            $entityManager->persist($livre);
            $entityManager->flush();
            
            // Retourner le livre créé avec ses relations
            $auteursData = [];
            foreach ($livre->getAuteurs() as $auteur) {
                $auteursData[] = [
                    'id' => $auteur->getId(),
                    'nom' => $auteur->getNom(),
                    'prenom' => $auteur->getPrenom(),
                ];
            }
            
            return $this->json([
                'success' => true,
                'message' => 'Livre créé avec succès',
                'data' => [
                    'id' => $livre->getId(),
                    'titre' => $livre->getTitre(),
                    'prixUnitaire' => $livre->getPrixUnitaire(),
                    'quantite' => $livre->getQuantite(),
                    'isbn' => $livre->getIsbn(),
                    'datePublication' => $livre->getDatePublication()->format('Y-m-d'),
                    'categorie' => $livre->getCategorie() ? [
                        'id' => $livre->getCategorie()->getId(),
                        'nom' => $livre->getCategorie()->getNom(),
                    ] : null,
                    'editeur' => $livre->getEditeur() ? [
                        'id' => $livre->getEditeur()->getId(),
                        'nom' => $livre->getEditeur()->getNom(),
                    ] : null,
                    'auteurs' => $auteursData,
                ]
            ], Response::HTTP_CREATED);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la création',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/update/{id}', name: 'app_livre_api_update', methods: ['PUT'])]
    public function apiUpdate(
        Request $request, 
        int $id, 
        LivreRepository $livreRepository,
        EntityManagerInterface $entityManager,
        CategorieRepository $categorieRepository,
        EditeurRepository $editeurRepository,
        AuteurRepository $auteurRepository
    ): JsonResponse {
        try {
            $livre = $livreRepository->find($id);
            
            if (!$livre) {
                return $this->json([
                    'success' => false,
                    'error' => 'Livre non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }
            
            $data = json_decode($request->getContent(), true);
            
            // Validation des données requises
            if (!isset($data['titre']) || empty($data['titre'])) {
                return $this->json([
                    'success' => false,
                    'error' => 'Le titre est requis'
                ], Response::HTTP_BAD_REQUEST);
            }
            
            $livre->setTitre($data['titre']);
            $livre->setPrixUnitaire($data['prixUnitaire'] ?? $livre->getPrixUnitaire());
            $livre->setQuantite($data['quantite'] ?? $livre->getQuantite());
            $livre->setIsbn($data['isbn'] ?? $livre->getIsbn());
            
            if (isset($data['datePublication'])) {
                $livre->setDatePublication(new \DateTime($data['datePublication']));
            }
            
            // Gestion de la catégorie
            if (array_key_exists('categorie_id', $data)) {
                if ($data['categorie_id']) {
                    $categorie = $categorieRepository->find($data['categorie_id']);
                    if ($categorie) {
                        $livre->setCategorie($categorie);
                    } else {
                        return $this->json([
                            'success' => false,
                            'error' => 'Catégorie non trouvée'
                        ], Response::HTTP_BAD_REQUEST);
                    }
                } else {
                    return $this->json([
                        'success' => false,
                        'error' => 'La catégorie est obligatoire'
                    ], Response::HTTP_BAD_REQUEST);
                }
            }
            
            // Gestion de l'éditeur
            if (array_key_exists('editeur_id', $data)) {
                if ($data['editeur_id']) {
                    $editeur = $editeurRepository->find($data['editeur_id']);
                    if ($editeur) {
                        $livre->setEditeur($editeur);
                    } else {
                        return $this->json([
                            'success' => false,
                            'error' => 'Éditeur non trouvé'
                        ], Response::HTTP_BAD_REQUEST);
                    }
                } else {
                    return $this->json([
                        'success' => false,
                        'error' => 'L\'éditeur est obligatoire'
                    ], Response::HTTP_BAD_REQUEST);
                }
            }
            
            // Gestion des auteurs
            if (array_key_exists('auteurs_ids', $data)) {
                // Supprimer tous les auteurs actuels
                foreach ($livre->getAuteurs() as $auteur) {
                    $livre->removeAuteur($auteur);
                }
                
                // Ajouter les nouveaux auteurs
                if (is_array($data['auteurs_ids'])) {
                    foreach ($data['auteurs_ids'] as $auteurId) {
                        $auteur = $auteurRepository->find($auteurId);
                        if ($auteur) {
                            $livre->addAuteur($auteur);
                        }
                    }
                }
            }
            
            $entityManager->flush();
            
            // Retourner le livre mis à jour avec ses relations
            $auteursData = [];
            foreach ($livre->getAuteurs() as $auteur) {
                $auteursData[] = [
                    'id' => $auteur->getId(),
                    'nom' => $auteur->getNom(),
                    'prenom' => $auteur->getPrenom(),
                ];
            }
            
            return $this->json([
                'success' => true,
                'message' => 'Livre modifié avec succès',
                'data' => [
                    'id' => $livre->getId(),
                    'titre' => $livre->getTitre(),
                    'prixUnitaire' => $livre->getPrixUnitaire(),
                    'quantite' => $livre->getQuantite(),
                    'isbn' => $livre->getIsbn(),
                    'datePublication' => $livre->getDatePublication()->format('Y-m-d'),
                    'categorie' => $livre->getCategorie() ? [
                        'id' => $livre->getCategorie()->getId(),
                        'nom' => $livre->getCategorie()->getNom(),
                    ] : null,
                    'editeur' => $livre->getEditeur() ? [
                        'id' => $livre->getEditeur()->getId(),
                        'nom' => $livre->getEditeur()->getNom(),
                    ] : null,
                    'auteurs' => $auteursData,
                ]
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la modification',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/api/delete/{id}', name: 'app_livre_api_delete', methods: ['DELETE'])]
    public function apiDelete(int $id, LivreRepository $livreRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $livre = $livreRepository->find($id);
            
            if (!$livre) {
                return $this->json([
                    'success' => false,
                    'error' => 'Livre non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }
            
            $entityManager->remove($livre);
            $entityManager->flush();
            
            return $this->json([
                'success' => true,
                'message' => 'Livre supprimé avec succès'
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la suppression',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

#[Route('/api/{id}', name: 'app_livre_api_show', methods: ['GET'])]
    public function apiShow(int $id, LivreRepository $livreRepository): JsonResponse
    {
        try {
            $livre = $livreRepository->find($id);
            
            if (!$livre) {
                return $this->json([
                    'success' => false,
                    'error' => 'Livre non trouvé'
                ], Response::HTTP_NOT_FOUND);
            }
            
            $auteursData = [];
            foreach ($livre->getAuteurs() as $auteur) {
                $auteursData[] = [
                    'id' => $auteur->getId(),
                    'nom' => $auteur->getNom(),
                    'prenom' => $auteur->getPrenom(),
                    'date_naissance' => $auteur->getDateNaissance() ? $auteur->getDateNaissance()->format('Y-m-d') : null,
                ];
            }
            
            return $this->json([
                'success' => true,
                'data' => [
                    'id' => $livre->getId(),
                    'titre' => $livre->getTitre(),
                    'prixUnitaire' => $livre->getPrixUnitaire(),
                    'quantite' => $livre->getQuantite(),
                    'isbn' => $livre->getIsbn(),
                    'datePublication' => $livre->getDatePublication()->format('Y-m-d'),
                    'categorie' => $livre->getCategorie() ? [
                        'id' => $livre->getCategorie()->getId(),
                    'designation' => $livre->getCategorie()->getDesignation(), // ← CORRECTION ICI
                    ] : null,
                    'editeur' => $livre->getEditeur() ? [
                        'id' => $livre->getEditeur()->getId(),
                        'nom' => $livre->getEditeur()->getNom(),
                        'pays' => $livre->getEditeur()->getPays(),
                        'adresse' => $livre->getEditeur()->getAdresse(),
                        'telephone' => $livre->getEditeur()->getTelephone(),
                    ] : null,
                    'auteurs' => $auteursData,
                ]
            ]);
            
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur serveur',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

}
