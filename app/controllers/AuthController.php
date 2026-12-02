<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Mailer;
use App\Core\Validator;
use App\Models\User;

class AuthController extends Controller
{
    public function showRegister(): void
    {
        $this->render('auth/register', ['title' => 'Create your account', 'errors' => []]);
    }

    public function register(): void
    {
        Csrf::requireValid();

        $errors = Validator::check($_POST, [
            'name'             => ['required', 'max:100'],
            'email'            => ['required', 'email', 'max:190'],
            'unit_number'      => ['required', 'max:20'],
            'phone'            => ['max:30'],
            'password'         => ['required', 'min:8'],
            'password_confirm' => ['required', 'matches:password'],
        ]);

        $email = trim((string) ($_POST['email'] ?? ''));

        if (!isset($errors['email']) && User::findByEmail($email) !== null) {
            $errors['email'] = 'An account with this email already exists.';
        }

        if ($errors !== []) {
            flash_old($_POST);
            $this->render('auth/register', [
                'title'  => 'Create your account',
                'errors' => $errors,
            ]);

            return;
        }

        $userId = User::create([
            'name'        => trim((string) $_POST['name']),
            'email'       => $email,
            'password'    => (string) $_POST['password'],
            'unit_number' => trim((string) $_POST['unit_number']),
            'phone'       => trim((string) ($_POST['phone'] ?? '')),
        ]);

        // Required notification 1: welcome email on successful registration.
        $appName = (string) app_config()['app']['name'];
        Mailer::send(
            $email,
            "Welcome to {$appName}!",
            '<h2>Welcome to ' . e($appName) . ', ' . e(trim((string) $_POST['name'])) . '!</h2>'
            . '<p>Your account has been created successfully. You can now browse the store and '
            . 'order groceries delivered straight to unit <strong>' . e(trim((string) $_POST['unit_number'])) . '</strong>.</p>'
            . '<p><a href="' . e(url('/products')) . '">Start shopping</a></p>'
        );

        flash('success', 'Your account was created. Welcome to the community store — please log in.');
        redirect('/login');
    }

    public function showLogin(): void
    {
        $this->render('auth/login', ['title' => 'Log in']);
    }

    public function login(): void
    {
        Csrf::requireValid();

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '' || !Auth::attempt($email, $password)) {
            flash_old($_POST);
            $this->render('auth/login', [
                'title' => 'Log in',
                'error' => 'Invalid email or password.',
            ]);

            return;
        }

        flash('success', 'Welcome back, ' . (Auth::user()['name'] ?? '') . '!');
        redirect(Auth::isAdmin() ? '/admin' : '/products');
    }

    public function logout(): void
    {
        Csrf::requireValid();
        Auth::logout();
        redirect('/login');
    }
}
