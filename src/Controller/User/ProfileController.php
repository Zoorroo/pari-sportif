<?php

namespace App\Controller\User;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/profile')]
#[IsGranted('ROLE_USER')]
class ProfileController extends AbstractController
{
    #[Route('/update', name: 'app_profile_update', methods: ['POST'])]
    public function update(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): Response {
        if (!$this->isCsrfTokenValid('profile_update', (string) $request->request->get('_token'))) {
            return new Response('Jeton CSRF invalide.', Response::HTTP_BAD_REQUEST);
        }

        $data = $request->request->all('utilisateur');
        $firstname = trim((string) ($data['firstname'] ?? ''));
        $lastname = trim((string) ($data['lastname'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));

        if ('' === $firstname || '' === $lastname || '' === $email) {
            return new Response('Veuillez remplir tous les champs.', Response::HTTP_BAD_REQUEST);
        }

        $user = $this->getUser();
        if (!$user instanceof Utilisateur) {
            return new Response('Utilisateur non trouvé.', Response::HTTP_BAD_REQUEST);
        }

        $user->setFirstname($firstname);
        $user->setLastname($lastname);
        $user->setEmail($email);

        $errors = $validator->validate($user);
        if (count($errors) > 0) {
            return new Response((string) $errors->get(0)->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        $entityManager->flush();

        return new Response('OK', Response::HTTP_OK);
    }
}
