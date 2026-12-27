<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use App\Models\UserSetting;

final class SettingsController
{
    public function index(Request $request): void
    {
        $userId = Auth::requireWeb();
        $data = BaseAppController::sharedData($userId, 'settings');
        $data['pageTitle'] = 'Settings — TaskFlow';
        $data['heading'] = 'Settings';
        $data['subheading'] = 'Customize your workspace, preferences, and account security';
        $data['hideRightSidebar'] = true;

        echo View::render('settings/index', $data, 'layouts/main');
    }

    public function updatePreferences(Request $request): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $settings = UserSetting::updateForUser($userId, $request->all());

        Response::json([
            'success' => true,
            'message' => 'Preferences saved.',
            'settings' => $settings,
        ]);
    }

    public function updateProfile(Request $request): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $name = Validator::cleanString((string) $request->input('name', ''), 120);
        $email = strtolower(Validator::cleanString((string) $request->input('email', ''), 191));

        if ($name === '' || mb_strlen($name) < 2) {
            Response::json(['success' => false, 'message' => 'Name must be at least 2 characters.'], 422);
        }
        if (!Validator::validEmail($email)) {
            Response::json(['success' => false, 'message' => 'Please enter a valid email address.'], 422);
        }

        $existing = User::findByEmail($email);
        if ($existing && (int) $existing['id'] !== $userId) {
            Response::json(['success' => false, 'message' => 'That email address is already in use.'], 422);
        }

        User::updateProfile($userId, $name, $email);

        Response::json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'user' => User::findById($userId),
        ]);
    }

    public function updatePassword(Request $request): void
    {
        $userId = Auth::requireApi();
        if (!Csrf::verifyRequest($request)) {
            Response::json(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }

        $current = (string) $request->input('current_password', '');
        $newPassword = (string) $request->input('new_password', '');
        $confirm = (string) $request->input('new_password_confirmation', '');

        if (!User::verifyPassword($userId, $current)) {
            Response::json(['success' => false, 'message' => 'Your current password is incorrect.'], 422);
        }
        if (strlen($newPassword) < 8) {
            Response::json(['success' => false, 'message' => 'New password must be at least 8 characters.'], 422);
        }
        if ($newPassword !== $confirm) {
            Response::json(['success' => false, 'message' => 'New passwords do not match.'], 422);
        }

        User::updatePassword($userId, $newPassword);

        Response::json([
            'success' => true,
            'message' => 'Password changed successfully.',
        ]);
    }
}
