<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\Validator;
use App\Policies\TenderPolicy;
use App\Repositories\CategoryRepository;
use App\Repositories\TenderRepository;

final class TenderController extends Controller
{
    private TenderRepository $tenders;
    private CategoryRepository $categories;

    public function __construct()
    {
        $db = Database::connection();
        $this->tenders = new TenderRepository($db);
        $this->categories = new CategoryRepository($db);
    }

    /** GET / - public list of tenders (search and filters come in the next step). */
    public function index(): string
    {
        return $this->render('tenders/index', [
            'title' => 'Tenderi',
        ]);
    }

    /** GET /tenders/{id} - public details page. */
    public function show(int $id): string
    {
        $tender = $this->tenders->findById($id) ?? throw HttpException::notFound('Tender nije pronađen.');

        return $this->render('tenders/show', [
            'title'     => $tender['title'],
            'tender'    => $tender,
            'canManage' => TenderPolicy::canManage($tender, Auth::id()),
        ]);
    }

    /** GET /tenders/create */
    public function create(): string
    {
        $this->requireAuth();

        return $this->renderForm('create', ['old' => [], 'errors' => []]);
    }

    /** POST /tenders/create */
    public function store(): string
    {
        $companyId = $this->requireAuth();

        $validator = Validator::make($_POST, $this->rules());
        if ($validator->fails()) {
            return $this->renderForm('create', [
                'old'    => $validator->validated(),
                'errors' => $validator->errors(),
            ], status: 422);
        }

        $id = $this->tenders->create($companyId, $validator->validated());
        Session::flash('success', 'Tender je objavljen.');

        return $this->redirect('/tenders/' . $id);
    }

    /** GET /tenders/{id}/edit */
    public function edit(int $id): string
    {
        $tender = $this->findOwnedTender($id, $this->requireAuth());

        return $this->renderForm('edit', ['tender' => $tender, 'old' => $tender, 'errors' => []]);
    }

    /** POST /tenders/{id}/edit */
    public function update(int $id): string
    {
        $companyId = $this->requireAuth();
        $tender = $this->findOwnedTender($id, $companyId);

        $validator = Validator::make($_POST, $this->rules());
        if ($validator->fails()) {
            return $this->renderForm('edit', [
                'tender' => $tender,
                'old'    => $validator->validated(),
                'errors' => $validator->errors(),
            ], status: 422);
        }

        $this->tenders->update($id, $companyId, $validator->validated());
        Session::flash('success', 'Izmene su sačuvane.');

        return $this->redirect('/tenders/' . $id);
    }

    /** POST /tenders/{id}/close - stops accepting offers, keeps the tender visible. */
    public function close(int $id): string
    {
        $companyId = $this->requireAuth();
        $this->findOwnedTender($id, $companyId);

        if ($this->tenders->close($id, $companyId)) {
            Session::flash('success', 'Tender je zatvoren.');
        } else {
            Session::flash('error', 'Tender je već zatvoren.');
        }

        return $this->redirect('/tenders/' . $id);
    }

    /** POST /tenders/{id}/delete */
    public function delete(int $id): string
    {
        $companyId = $this->requireAuth();
        $this->findOwnedTender($id, $companyId);

        $this->tenders->delete($id, $companyId);
        Session::flash('success', 'Tender je obrisan.');

        return $this->redirect('/dashboard');
    }

    /**
     * Loads a tender and makes sure the logged-in company owns it.
     * 404 if it does not exist, 403 if it belongs to someone else.
     * (Tenders are public anyway, so 403 does not reveal anything secret.)
     */
    private function findOwnedTender(int $id, int $companyId): array
    {
        $tender = $this->tenders->findById($id) ?? throw HttpException::notFound('Tender nije pronađen.');

        if (!TenderPolicy::canManage($tender, $companyId)) {
            throw HttpException::forbidden('Možete menjati samo tendere svoje firme.');
        }

        return $tender;
    }

    /** @return array<string, string> */
    private function rules(): array
    {
        return [
            'title'       => 'required|min:5|max:200',
            // Only ids that really exist in the categories table are accepted.
            'category_id' => 'required|in:' . implode(',', $this->categories->ids()),
            'city'        => 'required|min:2|max:100',
            // DECIMAL(14,2) holds at most 999 999 999 999.99
            'budget'      => 'numeric|min_value:0|max_value:999999999999',
            'deadline'    => 'required|date|after_today',
            'description' => 'required|min:20|max:5000',
        ];
    }

    /** @param 'create'|'edit' $mode */
    private function renderForm(string $mode, array $data, int $status = 200): string
    {
        $tender = $data['tender'] ?? null;

        return $this->render('tenders/form', [
            ...$data,
            'title'      => $mode === 'create' ? 'Novi tender' : 'Izmena tendera',
            'action'     => $mode === 'create' ? '/tenders/create' : '/tenders/' . $tender['id'] . '/edit',
            'submit'     => $mode === 'create' ? 'Objavi tender' : 'Sačuvaj izmene',
            'cancelUrl'  => $mode === 'create' ? '/dashboard' : '/tenders/' . $tender['id'],
            'categories' => $this->categories->all(),
        ], $status);
    }
}
