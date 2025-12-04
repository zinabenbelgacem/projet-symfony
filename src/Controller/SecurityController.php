<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Core\User\UserInterface;

class SecurityController extends AbstractController
{
    #[Route('/register', name: 'register')]
    public function register(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        
        $error = null;

        if ($request->isMethod('POST')) {

            $email = $request->request->get('email');
            $password = $request->request->get('password');

            // check if user exists
            $existing = $em->getRepository(User::class)->findOneBy(['email' => $email]);
            if ($existing) {
                $error = "This email is already used.";
            } else {
                // create user
                $user = new User();
                $user->setEmail($email);

                // assign roles
                if ($email === "benbelgasemzina@gmail.com") {
                    $user->setRoles(['ROLE_ADMIN']);
                } else {
                    $user->setRoles(['ROLE_USER']);
                }

                $hashedPassword = $passwordHasher->hashPassword($user, $password);
                $user->setPassword($hashedPassword);

                $em->persist($user);
                $em->flush();

                return $this->redirectToRoute('login');
            }
        }

        return $this->render('security/register.html.twig', [
            'error' => $error
        ]);
    }
#[Route('/login', name: 'login')]
public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $user = $this->getUser();

        if ($user) {
            $email = $user->getUserIdentifier();
            $roles = $user->getRoles();
            dd($email, $roles);
            if (in_array('ROLE_ADMIN', $roles, true)) {
                return $this->redirectToRoute('admin');
            }

            return $this->redirectToRoute('app_accueil');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }
// Dans SecurityController ou un autre contrôleur
#[Route('/redirect-after-login', name: 'redirect_after_login')]
public function redirectAfterLogin(): Response
{
    $user = $this->getUser();
    
    if (!$user) {
        return $this->redirectToRoute('login');
    }

    $roles = $user->getRoles();

    if (in_array('ROLE_ADMIN', $roles, true)) {
        return $this->redirectToRoute('admin');
    }

    return $this->redirectToRoute('app_accueil');
}
   #[Route('/logout', name: 'logout')]
    public function logout(): Response
    {
        // Redirection vers la page d'accueil après déconnexion
        return $this->redirectToRoute('app_accueil');
    }
    
    #[Route('/api/register', name: 'api_register', methods:['POST'])]
public function registerr(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher): Response
{
    $data = json_decode($request->getContent(), true);
    $email = $data['email'] ?? null;
    $password = $data['password'] ?? null;

    if (!$email || !$password) {
        return $this->json(['error' => 'Email and password are required'], 400);
    }

    $existing = $em->getRepository(User::class)->findOneBy(['email' => $email]);
    if ($existing) {
        return $this->json(['error' => 'This email is already used.'], 400);
    }

    $user = new User();
    $user->setEmail($email);
    $user->setRoles($email === "benbelgasemzina@gmail.com" ? ['ROLE_ADMIN'] : ['ROLE_USER']);
    $user->setPassword($passwordHasher->hashPassword($user, $password));

    $em->persist($user);
    $em->flush();

    return $this->json(['success' => true]);
}

#[Route('/api/me', name: 'api_me', methods: ['GET'])]
public function me(): JsonResponse
{
    $user = $this->getUser();

    if (!$user) {
        return $this->json(['error' => 'Not authenticated'], 401);
    }

    return $this->json([
        'email' => $user->getUserIdentifier(),
        'roles' => $user->getRoles()
    ]);
}

#[Route('/api/login', name: 'api_login', methods: ['POST'])]
public function apiLogin(
    Request $request,
    UserPasswordHasherInterface $passwordHasher,
    EntityManagerInterface $em
): JsonResponse {
    $data = json_decode($request->getContent(), true);
    $email = $data['email'] ?? null;
    $password = $data['password'] ?? null;

    if (!$email || !$password) {
        return $this->json(['error' => 'Email and password required'], 400);
    }

    $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

    if (!$user || !$passwordHasher->isPasswordValid($user, $password)) {
        return $this->json(['error' => 'Invalid credentials'], 401);
    }

    // Retourner email + rôle pour Angular
    return $this->json([
        'email' => $user->getUserIdentifier(),
        'roles' => $user->getRoles(),
        'message' => 'Login successful'
    ]);
}




}
