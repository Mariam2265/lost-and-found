<?php

namespace App\Controller;

use App\Entity\Item;
use App\Form\ItemType;
use App\Repository\ItemRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[\Symfony\Component\Security\Http\Attribute\IsGranted('ROLE_ADMIN')]
#[Route('/admin/item')]
class ItemController extends AbstractController
{
    use PaginatesLists;

    #[Route('/', name: 'app_item_index', methods: ['GET'])]
    public function index(Request $request, ItemRepository $itemRepository): Response
    {
        [$rows, $page, $pages] = $this->paginate(
            $itemRepository->search($request->query->get('q'), $request->query->get('status')),
            $request
        );

        return $this->render('item/index.html.twig', ['items' => $rows, 'page' => $page, 'pages' => $pages]);
    }

    #[Route('/new', name: 'app_item_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $item = new Item();
        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('photoFile')->getData();
            if ($file) {
                $item->setPhoto($uploader->upload($file));
            }
            $item->setReviewStatus(Item::REVIEW_APPROVED);
            $em->persist($item);
            $em->flush();

            $this->addFlash('success', 'Item created successfully.');

            return $this->redirectToRoute('app_item_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('item/new.html.twig', [
            'item' => $item,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_item_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Item $item): Response
    {
        return $this->render('item/show.html.twig', ['item' => $item]);
    }

    #[Route('/{id}/edit', name: 'app_item_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Item $item, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('photoFile')->getData();
            if ($file) {
                $item->setPhoto($uploader->upload($file));
            }
            $em->flush();

            $this->addFlash('success', 'Item updated successfully.');

            return $this->redirectToRoute('app_item_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('item/edit.html.twig', [
            'item' => $item,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_item_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Item $item, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $item->getId(), (string) $request->request->get('_token'))) {
            $em->remove($item);
            $em->flush();
            $this->addFlash('success', 'Item deleted successfully.');
        }

        return $this->redirectToRoute('app_item_index', [], Response::HTTP_SEE_OTHER);
    }
}