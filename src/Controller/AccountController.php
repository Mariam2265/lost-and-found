<?php

namespace App\Controller;

use App\Entity\Claim;
use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Form\ProfileType;
use App\Form\PublicClaimType;
use App\Repository\ClaimRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, Security $security): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $profile = $this->createForm(ProfileType::class, $user);
        $profile->handleRequest($request);
        if ($profile->isSubmitted()) {
            if ($profile->isValid()) {
                $em->flush();
                $security->login($user, 'form_login', 'main');
                $this->addFlash('success', 'Your profile was updated.');

                return $this->redirectToRoute('app_profile');
            }
            // Do not keep an invalid email on the logged-in user.
            $em->refresh($user);
        }

        $password = $this->createForm(ChangePasswordType::class);
        $password->handleRequest($request);
        if ($password->isSubmitted() && $password->isValid()) {
            $user->setPassword($hasher->hashPassword($user, $password->get('newPassword')->getData()));
            $em->flush();
            $security->login($user, 'form_login', 'main');
            $this->addFlash('success', 'Your password was changed.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('account/profile.html.twig', ['profile' => $profile, 'password' => $password]);
    }

    #[Route('/my-claims', name: 'app_my_claims', methods: ['GET'])]
    public function claims(ClaimRepository $claims): Response
    {
        return $this->render('account/claims.html.twig', [
            'claims' => $claims->findBy(['claimant' => $this->getUser()], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/my-claims/{id}/edit', name: 'app_my_claim_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Claim $claim, Request $request, EntityManagerInterface $em): Response
    {
        $this->checkEditable($claim);
        $form = $this->createForm(PublicClaimType::class, $claim);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Your claim was updated.');

            return $this->redirectToRoute('app_my_claims');
        }

        return $this->render('account/claim_edit.html.twig', ['claim' => $claim, 'form' => $form]);
    }

    #[Route('/my-claims/{id}/cancel', name: 'app_my_claim_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(Claim $claim, Request $request, EntityManagerInterface $em): Response
    {
        $this->checkEditable($claim);
        if (!$this->isCsrfTokenValid('cancel'.$claim->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $em->remove($claim);
        $em->flush();
        $this->addFlash('success', 'Your claim was cancelled.');

        return $this->redirectToRoute('app_my_claims');
    }

    private function checkEditable(Claim $claim): void
    {
        if ($claim->getClaimant() !== $this->getUser() || !$claim->isPending()) {
            throw $this->createAccessDeniedException('You cannot change this claim.');
        }
    }
}
