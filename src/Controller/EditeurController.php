<?php

namespace App\Controller;

use App\Entity\Editeur;
use App\Form\EditeurType;
use App\Repository\EditeurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;

#[Route('/editeur')]
final class EditeurController extends AbstractController
{
    #[Route(name: 'app_editeur_index', methods: ['GET'])]
    public function index(EditeurRepository $editeurRepository): Response
    {
        return $this->render('editeur/index.html.twig', [
            'editeurs' => $editeurRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_editeur_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $editeur = new Editeur();
        $form = $this->createForm(EditeurType::class, $editeur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($editeur);
            $entityManager->flush();

            return $this->redirectToRoute('app_editeur_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('editeur/new.html.twig', [
            'editeur' => $editeur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_editeur_show', methods: ['GET'])]
    public function show(Editeur $editeur): Response
    {
        return $this->render('editeur/show.html.twig', [
            'editeur' => $editeur,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_editeur_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Editeur $editeur, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(EditeurType::class, $editeur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_editeur_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('editeur/edit.html.twig', [
            'editeur' => $editeur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_editeur_delete', methods: ['POST'])]
    public function delete(Request $request, Editeur $editeur, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$editeur->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($editeur);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_editeur_index', [], Response::HTTP_SEE_OTHER);
    }











  #[Route('/api/list', name: 'app_editeur_api_list', methods: ['GET'])]
public function apiList(EditeurRepository $editeurRepository): JsonResponse
{
    try {
        $editeurs = $editeurRepository->findAll();
        
        $data = [];
        foreach ($editeurs as $editeur) {
            // Vérification de l'existence des méthodes
            if (!method_exists($editeur, 'getId') || 
                !method_exists($editeur, 'getNom') ||
                !method_exists($editeur, 'getPays') ||
                !method_exists($editeur, 'getAdresse') ||
                !method_exists($editeur, 'getTelephone')) {
                throw new \Exception('Méthodes getter manquantes dans l\'entité Editeur');
            }
            
            $data[] = [
                'id' => $editeur->getId(),
                'nom' => $editeur->getNom() ?? '',
                'pays' => $editeur->getPays() ?? '',
                'adresse' => $editeur->getAdresse() ?? '',
                'telephone' => $editeur->getTelephone() ?? '',
            ];
        }
        
        return $this->json($data);
        
    } catch (\Exception $e) {
        // Log l'erreur
        error_log('Erreur API Editeur: ' . $e->getMessage());
        
        return $this->json([
            'error' => 'Erreur serveur',
            'message' => $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

    #[Route('/api/{id}', name: 'app_editeur_api_show', methods: ['GET'])]
    public function apiShow(int $id, EditeurRepository $editeurRepository): JsonResponse
    {
        $editeur = $editeurRepository->find($id);
        
        if (!$editeur) {
            return $this->json(['error' => 'Éditeur non trouvé'], Response::HTTP_NOT_FOUND);
        }
        
        return $this->json([
            'id' => $editeur->getId(),
            'nom' => $editeur->getNom(),
            'pays' => $editeur->getPays(),
            'adresse' => $editeur->getAdresse(),
            'telephone' => $editeur->getTelephone(),
        ]);
    }

    #[Route('/api/create', name: 'app_editeur_api_create', methods: ['POST'])]
    public function apiCreate(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $editeur = new Editeur();
        $editeur->setNom($data['nom']);
        $editeur->setPays($data['pays']);
        $editeur->setAdresse($data['adresse']);
        $editeur->setTelephone($data['telephone']);
        
        $entityManager->persist($editeur);
        $entityManager->flush();
        
        return $this->json([
            'id' => $editeur->getId(),
            'nom' => $editeur->getNom(),
            'pays' => $editeur->getPays(),
            'adresse' => $editeur->getAdresse(),
            'telephone' => $editeur->getTelephone(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/api/update/{id}', name: 'app_editeur_api_update', methods: ['PUT'])]
    public function apiUpdate(Request $request, int $id, EditeurRepository $editeurRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $editeur = $editeurRepository->find($id);
        
        if (!$editeur) {
            return $this->json(['error' => 'Éditeur non trouvé'], Response::HTTP_NOT_FOUND);
        }
        
        $data = json_decode($request->getContent(), true);
        $editeur->setNom($data['nom']);
        $editeur->setPays($data['pays']);
        $editeur->setAdresse($data['adresse']);
        $editeur->setTelephone($data['telephone']);
        
        $entityManager->flush();
        
        return $this->json([
            'id' => $editeur->getId(),
            'nom' => $editeur->getNom(),
            'pays' => $editeur->getPays(),
            'adresse' => $editeur->getAdresse(),
            'telephone' => $editeur->getTelephone(),
        ]);
    }

    #[Route('/api/delete/{id}', name: 'app_editeur_api_delete', methods: ['DELETE'])]
    public function apiDelete(int $id, EditeurRepository $editeurRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $editeur = $editeurRepository->find($id);
        
        if (!$editeur) {
            return $this->json(['error' => 'Éditeur non trouvé'], Response::HTTP_NOT_FOUND);
        }
        
        $entityManager->remove($editeur);
        $entityManager->flush();
        
        return $this->json(['success' => true], Response::HTTP_NO_CONTENT);
    }
}
