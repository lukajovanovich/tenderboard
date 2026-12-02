<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Repositories\CompanyRepository;
use App\Repositories\TenderRepository;

final class DashboardController extends Controller
{
    /** GET /dashboard - the logged-in company's data and its tenders ("Moji tenderi"). */
    public function index(): string
    {
        $companyId = $this->requireAuth();
        $db = Database::connection();

        $company = (new CompanyRepository($db))->findById($companyId);

        // The company was deleted while still logged in: end that session.
        if ($company === null) {
            Auth::logout();

            return $this->redirect('/login');
        }

        return $this->render('dashboard/index', [
            'title'   => 'Moj nalog',
            'company' => $company,
            'tenders' => (new TenderRepository($db))->findByCompany($companyId),
        ]);
    }
}
