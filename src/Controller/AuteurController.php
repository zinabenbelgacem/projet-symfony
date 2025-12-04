<?php

namespace App\Controller;

use App\Entity\Auteur;
use App\Form\AuteurType;
use App\Repository\AuteurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse; // ⚠️ AJOUTEZ CET IMPORT

#[Route('/auteur')]
final class AuteurController extends AbstractController
{
    #[Route(name: 'app_auteur_index', methods: ['GET'])]
    public function index(AuteurRepository $auteurRepository): Response
    {
        return $this->render('auteur/index.html.twig', [
            'auteurs' => $auteurRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_auteur_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $auteur = new Auteur();
        $form = $this->createForm(AuteurType::class, $auteur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($auteur);
            $entityManager->flush();

            return $this->redirectToRoute('app_auteur_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('auteur/new.html.twig', [
            'auteur' => $auteur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_auteur_show', methods: ['GET'])]
    public function show(Auteur $auteur): Response
    {
        return $this->render('auteur/show.html.twig', [
            'auteur' => $auteur,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_auteur_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Auteur $auteur, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AuteurType::class, $auteur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_auteur_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('auteur/edit.html.twig', [
            'auteur' => $auteur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_auteur_delete', methods: ['POST'])]
    public function delete(Request $request, Auteur $auteur, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$auteur->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($auteur);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_auteur_index', [], Response::HTTP_SEE_OTHER);
    }







#[Route('/api/list', name: 'app_auteur_api_list', methods: ['GET'])]
public function apiList(AuteurRepository $auteurRepository): JsonResponse
{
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
    
    return $this->json($data);
}

#[Route('/api/{id}', name: 'app_auteur_api_show', methods: ['GET'])]
public function apiShow(int $id, AuteurRepository $auteurRepository): JsonResponse
{
    $auteur = $auteurRepository->find($id);
    
    if (!$auteur) {
        return $this->json(['error' => 'Auteur non trouvé'], Response::HTTP_NOT_FOUND);
    }
    
    return $this->json([
        'id' => $auteur->getId(),
        'nom' => $auteur->getNom(),
        'prenom' => $auteur->getPrenom(),
        'date_naissance' => $auteur->getDateNaissance() ? $auteur->getDateNaissance()->format('Y-m-d') : null,
    ]);
}

#[Route('/api/create', name: 'app_auteur_api_create', methods: ['POST'])]
public function apiCreate(Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    $data = json_decode($request->getContent(), true);
    
    $auteur = new Auteur();
    $auteur->setNom($data['nom']);
    $auteur->setPrenom($data['prenom']);
    
    // Ajouter la date de naissance si fournie
    if (isset($data['date_naissance']) && $data['date_naissance']) {
        $dateNaissance = new \DateTime($data['date_naissance']);
        $auteur->setDateNaissance($dateNaissance);
    }
    
    $entityManager->persist($auteur);
    $entityManager->flush();
    
    return $this->json([
        'id' => $auteur->getId(),
        'nom' => $auteur->getNom(),
        'prenom' => $auteur->getPrenom(),
        'date_naissance' => $auteur->getDateNaissance() ? $auteur->getDateNaissance()->format('Y-m-d') : null,
    ], Response::HTTP_CREATED);
}

#[Route('/api/update/{id}', name: 'app_auteur_api_update', methods: ['PUT'])]
public function apiUpdate(Request $request, int $id, AuteurRepository $auteurRepository, EntityManagerInterface $entityManager): JsonResponse
{
    $auteur = $auteurRepository->find($id);
    
    if (!$auteur) {
        return $this->json(['error' => 'Auteur non trouvé'], Response::HTTP_NOT_FOUND);
    }
    
    $data = json_decode($request->getContent(), true);
    $auteur->setNom($data['nom']);
    $auteur->setPrenom($data['prenom']);
    
    // Mettre à jour la date de naissance
    if (isset($data['date_naissance'])) {
        if ($data['date_naissance']) {
            $dateNaissance = new \DateTime($data['date_naissance']);
            $auteur->setDateNaissance($dateNaissance);
        } else {
            $auteur->setDateNaissance(null);
        }
    }
    
    $entityManager->flush();
    
    return $this->json([
        'id' => $auteur->getId(),
        'nom' => $auteur->getNom(),
        'prenom' => $auteur->getPrenom(),
        'date_naissance' => $auteur->getDateNaissance() ? $auteur->getDateNaissance()->format('Y-m-d') : null,
    ]);
}

#[Route('/api/delete/{id}', name: 'app_auteur_api_delete', methods: ['DELETE'])]
public function apiDelete(int $id, AuteurRepository $auteurRepository, EntityManagerInterface $entityManager): JsonResponse
{
    $auteur = $auteurRepository->find($id);
    
    if (!$auteur) {
        return $this->json(['error' => 'Auteur non trouvé'], Response::HTTP_NOT_FOUND);
    }
    
    $entityManager->remove($auteur);
    $entityManager->flush();
    
    return $this->json(['success' => true], Response::HTTP_NO_CONTENT);
}
}
