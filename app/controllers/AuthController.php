<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Mailer;
use App\Core\Validator;
use App\Models\Lot;
use App\Models\User;

class AuthController extends Controller
{
    public function showRegister(): void
    {
        $this->render('auth/register', [
            'title'          => 'Create your account',
            'errors'         => [],
            'availableLots'  => Lot::available(),
        ]);
    }

    public function register(): void
    {
        Csrf::requireValid();

        $errors = Validator::check($_POST, [
            'name'             => ['required', 'max:100'],
            'email'            => ['required', 'email', 'max:190'],
            'lot_id'           => ['required', 'int'],
            'phone'            => ['max:30'],
            'password'         => ['required', 'min:8'],
            'password_confirm' => ['required', 'matches:password'],
        ]);

        $email = trim((string) ($_POST['email'] ?? ''));
        $lotId = (int) ($_POST['lot_id'] ?? 0);

        if (!isset($errors['email']) && User::findByEmail($email) !== null) {
            $errors['email'] = 'An account with this email already exists.';
        }

        // The gate: only a real, unclaimed, active community lot lets you in.
        if (!isset($errors['lot_id']) && !Lot::isClaimable($lotId)) {
            $errors['lot_id'] = 'That lot is not available — pick an unclaimed community lot.';
        }

        if ($errors !== []) {
            flash_old($_POST);
            $this->render('auth/register', [
                'title'         => 'Create your account',
                'errors'        => $errors,
                'availableLots' => Lot::available(),
            ]);

            return;
        }

        $lot = Lot::find($lotId);
        $lotText = lot_label((int) $lot['phase'], (int) $lot['lot_number']);

        try {
            $userId = User::create([
                'name'     => trim((string) $_POST['name']),
                'email'    => $email,
                'password' => (string) $_POST['password'],
                'lot_id'   => $lotId,
                'phone'    => trim((string) ($_POST['phone'] ?? '')),
            ]);
        } catch (\RuntimeException $e) {
            // Lost the race for this lot (or email) between pre-check and insert.
            flash_old($_POST);
            $this->render('auth/register', [
                'title'         => 'Create your account',
                'errors'        => ['lot_id' => $e->getMessage()],
                'availableLots' => Lot::available(),
            ]);

            return;
        }

        // Required notification 1: welcome email on successful registration.
        $appName = (string) app_config()['app']['name'];
        Mailer::send(
            $email,
            "Welcome to {$appName}!",
            '<h2>Welcome to ' . e($appName) . ', ' . e(trim((string) $_POST['name'])) . '!</h2>'
            . '<p>Your account has been created successfully. You can now browse the store and '
            . 'order groceries delivered straight to <strong>' . e($lotText) . '</strong>.</p>'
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
