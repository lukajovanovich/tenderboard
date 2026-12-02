<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Repositories\CompanyRepository;

final class DashboardController extends Controller
{
    /** GET /dashboard - the logged-in company's home page. "Moji tenderi" comes in the next step. */
    public function index(): string
    {
        $companyId = $this->requireAuth();

        $company = (new CompanyRepository(Database::connection()))->findById($companyId);

        // The company was deleted while still logged in: end that session.
        if ($company === null) {
            Auth::logout();

            return $this->redirect('/login');
        }

        return $this->render('dashboard/index', [
            'title'   => 'Moj nalog',
            'company' => $company,
        ]);
    }
}
