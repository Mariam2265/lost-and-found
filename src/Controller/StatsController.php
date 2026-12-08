<?php

namespace App\Controller;

use App\Repository\ItemRepository;
use App\Service\StatisticsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class StatsController extends AbstractController
{
    #[Route('/admin/stats', name: 'app_admin_stats', methods: ['GET'])]
    public function index(StatisticsService $stats): Response
    {
        $data = $stats->all();

        return $this->render('admin/stats.html.twig', [
            'summary' => $data['summary'],
            'charts' => $data['charts'],
        ]);
    }

    #[Route('/admin/export/items.csv', name: 'app_admin_export_items', methods: ['GET'])]
    public function export(ItemRepository $items): StreamedResponse
    {
        // Protection against "CSV injection": a cell starting with = + - @ could run as a formula in Excel.
        $safe = static fn (mixed $value): string => preg_match('/^[=+\-@\t\r]/', (string) $value)
            ? "'" . $value
            : (string) $value;

        $response = new StreamedResponse(function () use ($items, $safe): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 marker so Excel reads accents correctly

            fputcsv($out, [
                'ID', 'Title', 'Type', 'Category', 'Place', 'Event date', 'Reported on',
                'Review', 'Returned', 'Reporter', 'Email', 'Claims',
            ], ';');

            foreach ($items->findBy([], ['id' => 'ASC']) as $item) {
                fputcsv($out, [
                    $item->getId(),
                    $safe($item->getTitle()),
                    $item->getStatus(),
                    $safe($item->getCategory()),
                    $safe($item->getLocation()),
                    $item->getEventDate()?->format('Y-m-d'),
                    $item->getCreatedAt()?->format('Y-m-d H:i'),
                    $item->getReviewStatus(),
                    $item->isResolved() ? 'yes' : 'no',
                    $safe($item->getContactName()),
                    $safe($item->getContactEmail()),
                    count($item->getClaims()),
                ], ';');
            }

            fclose($out);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set(
            'Content-Disposition',
            'attachment; filename="lost-and-found-items-' . date('Y-m-d') . '.csv"'
        );

        return $response;
    }
}