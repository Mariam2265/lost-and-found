<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $profile = $this->createForm(ProfileType::class, $user);
        $profile->handleRequest($request);
        if ($profile->isSubmitted()) {
            if ($profile->isValid()) {
                $em->flush();
                $this->addFlash('success', 'Your profile was updated.');

                return $this->redirectToRoute('app_profile', [], Response::HTTP_SEE_OTHER);
            }
            // Do not keep rejected values on the logged-in user.
            $em->refresh($user);
        }

        $password = $this->createForm(ChangePasswordType::class);
        $password->handleRequest($request);
        if ($password->isSubmitted() && $password->isValid()) {
            $user->setPassword($hasher->hashPassword($user, $password->get('newPassword')->getData()));
            $em->flush();
            $this->addFlash('success', 'Your password was changed.');

            return $this->redirectToRoute('app_profile', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/index.html.twig', ['profile' => $profile, 'password' => $password]);
    }
}
