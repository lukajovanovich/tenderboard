<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Repositories\CompanyRepository;

final class AuthController extends Controller
{
    /**
     * Hash of a random password nobody knows. Used when the email does not exist,
     * so login takes the same time either way and does not reveal registered emails.
     */
    private const DUMMY_HASH = '$2y$10$8O6KrhdTDdstWKcfzrKP2uRZpwuxycEsljuz3a84DGxO4A8OH8t7m';

    private const REGISTER_RULES = [
        'name'        => 'required|min:2|max:150',
        'email'       => 'required|email|max:190',
        'city'        => 'required|min:2|max:100',
        'industry'    => 'max:100',
        'website'     => 'url|max:255',
        'description' => 'max:2000',
        // bcrypt only uses the first 72 bytes of a password, so longer ones are rejected.
        'password'    => 'no_trim|required|min:8|max:72|confirmed',
    ];

    private CompanyRepository $companies;

    public function __construct()
    {
        $this->companies = new CompanyRepository(Database::connection());
    }

    /** GET /register */
    public function showRegister(): string
    {
        if (Auth::check()) {
            return $this->redirect('/dashboard');
        }

        return $this->render('auth/register', ['title' => 'Registracija', 'old' => [], 'errors' => []]);
    }

    /** POST /register */
    public function register(): string
    {
        $validator = Validator::make($_POST, self::REGISTER_RULES);
        $data = $validator->validated();
        $errors = $validator->errors();
        $data['email'] = mb_strtolower($data['email']);

        if (!isset($errors['email']) && $this->companies->emailExists($data['email'])) {
            $errors['email'] = 'Firma sa ovom email adresom je već registrovana.';
        }

        if ($errors !== []) {
            // Show the form again with the entered values, but never send the password back.
            unset($data['password']);

            return $this->render('auth/register', [
                'title'  => 'Registracija',
                'old'    => $data,
                'errors' => $errors,
            ], status: 422);
        }

        // password_hash picks a strong algorithm (bcrypt) and a random salt for us.
        $id = $this->companies->create([
            ...$data,
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);

        Auth::login($id, $data['name']);
        Session::flash('success', 'Registracija je uspešna. Dobrodošli na TenderBoard!');

        return $this->redirect('/dashboard');
    }

    /** GET /login */
    public function showLogin(): string
    {
        if (Auth::check()) {
            return $this->redirect('/dashboard');
        }

        return $this->render('auth/login', ['title' => 'Prijava', 'old' => [], 'errors' => []]);
    }

    /** POST /login */
    public function login(): string
    {
        $validator = Validator::make($_POST, [
            'email'    => 'required|email',
            'password' => 'no_trim|required',
        ]);
        $data = $validator->validated();
        $email = mb_strtolower($data['email']);

        if ($validator->fails()) {
            return $this->loginFailed($email, $validator->errors());
        }

        $company = $this->companies->findByEmail($email);

        // Always run password_verify, even for an unknown email (see DUMMY_HASH).
        $passwordOk = password_verify($data['password'], $company['password_hash'] ?? self::DUMMY_HASH);

        if ($company === null || !$passwordOk) {
            // Same message for "no such email" and "wrong password", on purpose.
            return $this->loginFailed($email, ['form' => 'Pogrešan email ili lozinka.']);
        }

        // If PHP's default algorithm got stronger since this hash was made, upgrade it now.
        if (password_needs_rehash($company['password_hash'], PASSWORD_DEFAULT)) {
            $this->companies->updatePasswordHash($company['id'], password_hash($data['password'], PASSWORD_DEFAULT));
        }

        Auth::login($company['id'], $company['name']);
        Session::flash('success', 'Uspešno ste se prijavili.');

        return $this->redirect('/dashboard');
    }

    /** POST /logout (POST, not GET, so a link or <img> on another site cannot log you out) */
    public function logout(): string
    {
        Auth::logout();
        Session::flash('success', 'Odjavili ste se.');

        return $this->redirect('/');
    }

    private function loginFailed(string $email, array $errors): string
    {
        return $this->render('auth/login', [
            'title'  => 'Prijava',
            'old'    => ['email' => $email],
            'errors' => $errors,
        ], status: 422);
    }
}
