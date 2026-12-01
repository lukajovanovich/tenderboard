<?php

declare(strict_types=1);

namespace App\Controllers;

final class TenderController extends Controller
{
    /** GET / - public list of tenders (search and filters come in a later step). */
    public function index(): string
    {
        return $this->render('tenders/index', [
            'title' => 'Tenderi',
        ]);
    }
}
