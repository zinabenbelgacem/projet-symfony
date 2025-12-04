<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
#[Route('/categorie')]
final class CategorieController extends AbstractController
{
    #[Route(name: 'app_categorie_index', methods: ['GET'])]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('categorie/index.html.twig', [
            'categories' => $categorieRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($categorie);
            $entityManager->flush();

            return $this->redirectToRoute('app_categorie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('categorie/new.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_categorie_show', methods: ['GET'])]
    public function show(Categorie $categorie): Response
    {
        return $this->render('categorie/show.html.twig', [
            'categorie' => $categorie,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_categorie_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Categorie $categorie, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_categorie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('categorie/edit.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_categorie_delete', methods: ['POST'])]
    public function delete(Request $request, Categorie $categorie, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$categorie->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($categorie);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_categorie_index', [], Response::HTTP_SEE_OTHER);
    }



 #[Route('/api/list', name: 'app_categorie_api_list', methods: ['GET'])]
public function apiList(CategorieRepository $categorieRepository): JsonResponse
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
        
        // ⚠️ CORRECTION : Retournez le format ApiResponse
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
    // ⚡️ AJOUTEZ AUSSI LES AUTRES MÉTHODES API POUR CRUD COMPLET
    #[Route('/api/create', name: 'app_categorie_api_create', methods: ['POST'])]
    public function apiCreate(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $categorie = new Categorie();
        $categorie->setDesignation($data['designation']);
        
        $entityManager->persist($categorie);
        $entityManager->flush();
        
        return $this->json([
            'id' => $categorie->getId(),
            'designation' => $categorie->getDesignation(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/api/update/{id}', name: 'app_categorie_api_update', methods: ['PUT'])]
    public function apiUpdate(Request $request, int $id, CategorieRepository $categorieRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $categorie = $categorieRepository->find($id);
        
        if (!$categorie) {
            return $this->json(['error' => 'Catégorie non trouvée'], Response::HTTP_NOT_FOUND);
        }
        
        $data = json_decode($request->getContent(), true);
        $categorie->setDesignation($data['designation']);
        
        $entityManager->flush();
        
        return $this->json([
            'id' => $categorie->getId(),
            'designation' => $categorie->getDesignation(),
        ]);
    }

    #[Route('/api/delete/{id}', name: 'app_categorie_api_delete', methods: ['DELETE'])]
    public function apiDelete(int $id, CategorieRepository $categorieRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $categorie = $categorieRepository->find($id);
        
        if (!$categorie) {
            return $this->json(['error' => 'Catégorie non trouvée'], Response::HTTP_NOT_FOUND);
        }
        
        $entityManager->remove($categorie);
        $entityManager->flush();
        
        return $this->json(['success' => true], Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/{id}', name: 'app_categorie_api_show', methods: ['GET'])]
    public function apiShow(int $id, CategorieRepository $categorieRepository): JsonResponse
    {
        $categorie = $categorieRepository->find($id);
        
        if (!$categorie) {
            return $this->json(['error' => 'Catégorie non trouvée'], Response::HTTP_NOT_FOUND);
        }
        
        return $this->json([
            'id' => $categorie->getId(),
            'designation' => $categorie->getDesignation(),
        ]);
    }
}
