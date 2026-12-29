<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Config;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Response;
use App\Model\CategoryRepository;
use App\Model\EventRepository;

final class EventController extends Controller
{
    public function index(): Response
    {
        $repo = new EventRepository();
        $catRepo = new CategoryRepository();

        $catBrut = $this->requete->query('categorie');
        $categorieId = is_numeric($catBrut) && (int) $catBrut > 0 ? (int) $catBrut : null;

        $parPage = max(1, (int) Config::get('evenements.par_page', 6));
        $total = $repo->compterPubliesAVenir($categorieId);
        $totalPages = max(1, (int) ceil($total / $parPage));

        $pageBrute = $this->requete->query('page', '1');
        $page = is_numeric($pageBrute) ? (int) $pageBrute : 1;
        $page = max(1, min($page, $totalPages));

        $events = $repo->publiesAVenir($categorieId, $parPage, ($page - 1) * $parPage);

        return $this->afficher('evenements/liste.html.twig', [
            'events'       => $events,
            'categories'   => $catRepo->toutes(),
            'categorie_id' => $categorieId,
            'page'         => $page,
            'total_pages'  => $totalPages,
        ]);
    }

    public function show(string $id): Response
    {
        $event = (new EventRepository())->parId((int) $id)
            ?? throw new HttpException(404, 'Cet événement n\'existe pas.');

        return $this->afficher('evenements/detail.html.twig', ['event' => $event]);
    }
}
