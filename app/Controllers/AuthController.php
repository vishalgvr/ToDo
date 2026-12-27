<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use App\Models\UserSetting;

final class AuthController
{
    public function showLogin(Request $request): void
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user) {
                $settings = UserSetting::getForUser((int) $user['id']);
                Response::redirect('/' . ($settings['default_view'] === 'my-day' ? '' : $settings['default_view']));
            }
        }

        $hasUsers = false;
        try {
            $hasUsers = User::countAll() > 0;
        } catch (\Throwable) {
            Response::redirect('/install.php');
        }

        echo View::render('auth/login', [
            'pageTitle' => 'Sign In — TaskFlow',
            'error' => Session::flash('auth_error'),
            'success' => Session::flash('auth_success'),
            'oldEmail' => Session::flash('old_email', ''),
            'canRegister' => !$hasUsers || (bool) app_config('allow_registration', false),
            'firstSetup' => !$hasUsers,
        ], 'layouts/auth');
    }

    public function login(Request $request): void
    {
        if (!Csrf::verifyRequest($request)) {
            Session::flash('auth_error', 'Security token expired. Please try again.');
            Response::redirect('/login');
        }

        $email = strtolower(Validator::cleanString((string) $request->input('email', ''), 191));
        $password = (string) $request->input('password', '');
        Session::flash('old_email', $email);

        if ($email === '' || $password === '') {
            Session::flash('auth_error', 'Please enter both your email address and password.');
            Response::redirect('/login');
        }

        $user = User::findByEmail($email);
        if (!$user || !(bool) $user['is_active'] || !password_verify($password, (string) $user['password_hash'])) {
            // Brief constant-time delay against brute force
            usleep(250000);
            Session::flash('auth_error', 'Invalid email address or password.');
            Response::redirect('/login');
        }

        Auth::login((int) $user['id']);
        $settings = UserSetting::getForUser((int) $user['id']);
        $defaultView = (string) ($settings['default_view'] ?? 'my-day');
        $target = match ($defaultView) {
            'important' => '/important',
            'planned' => '/planned',
            'all' => '/all',
            'completed' => '/completed',
            'calendar' => '/calendar',
            'dashboard' => '/dashboard',
            default => '/my-day',
        };
        Response::redirect($target);
    }

    public function showRegister(Request $request): void
    {
        if (Auth::check()) {
            Response::redirect('/my-day');
        }

        $hasUsers = User::countAll() > 0;
        $allowReg = !$hasUsers || (bool) app_config('allow_registration', false);
        if (!$allowReg) {
            Session::flash('auth_error', 'Registration is disabled for this personal workspace.');
            Response::redirect('/login');
        }

        echo View::render('auth/register', [
            'pageTitle' => $hasUsers ? 'Create Account — TaskFlow' : 'Create Your TaskFlow Account',
            'error' => Session::flash('auth_error'),
            'oldName' => Session::flash('old_name', ''),
            'oldEmail' => Session::flash('old_email', ''),
            'firstSetup' => !$hasUsers,
        ], 'layouts/auth');
    }

    public function register(Request $request): void
    {
        if (!Csrf::verifyRequest($request)) {
            Session::flash('auth_error', 'Security token expired. Please try again.');
            Response::redirect('/register');
        }

        $hasUsers = User::countAll() > 0;
        if ($hasUsers && !(bool) app_config('allow_registration', false)) {
            Session::flash('auth_error', 'Registration is disabled.');
            Response::redirect('/login');
        }

        $name = Validator::cleanString((string) $request->input('name', ''), 120);
        $email = strtolower(Validator::cleanString((string) $request->input('email', ''), 191));
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirmation', '');

        Session::flash('old_name', $name);
        Session::flash('old_email', $email);

        if ($name === '' || mb_strlen($name) < 2) {
            Session::flash('auth_error', 'Please enter your full name (at least 2 characters).');
            Response::redirect('/register');
        }
        if (!Validator::validEmail($email)) {
            Session::flash('auth_error', 'Please enter a valid email address.');
            Response::redirect('/register');
        }
        if (strlen($password) < 8) {
            Session::flash('auth_error', 'Password must be at least 8 characters long.');
            Response::redirect('/register');
        }
        if ($password !== $confirm) {
            Session::flash('auth_error', 'Passwords do not match.');
            Response::redirect('/register');
        }
        if (User::findByEmail($email) !== null) {
            Session::flash('auth_error', 'An account with this email address already exists.');
            Response::redirect('/register');
        }

        $role = $hasUsers ? 'user' : 'admin';
        $userId = User::create($name, $email, $password, $role);
        Auth::login($userId);

        Session::flash('toast_success', 'Welcome to TaskFlow! Your workspace is ready.');
        Response::redirect('/my-day');
    }

    public function logout(Request $request): void
    {
        if ($request->method() === 'POST' && !Csrf::verifyRequest($request)) {
            Response::redirect('/my-day');
        }
        Auth::logout();
        Session::start((int) app_config('session_lifetime', 7200));
        Session::flash('auth_success', 'You have been signed out safely.');
        Response::redirect('/login');
    }
}
