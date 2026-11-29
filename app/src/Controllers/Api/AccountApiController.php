<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Repositories\AccountRepository;

/** GDPR self-service: download everything we store about you, or delete your account. */
class AccountApiController extends ApiController
{
    /** GET /api/account/export */
    public function export($vars = []): void
    {
        $user = $this->requireAuthUser();
        $data = (new AccountRepository())->exportData((int) $user->id);
        header('Content-Disposition: attachment; filename="ride-lab-my-data.json"');
        $this->jsonResponse([
            'exported_at' => gmdate('c'),
            'note' => 'Everything Ride Lab stores about your account. Shop link clicks are not linked to you, so they are not included.',
        ] + $data);
    }

    /** DELETE /api/account  {"password": "..."} */
    public function destroy($vars = []): void
    {
        $user = $this->requireAuthUser();
        $body = JsonInput::parseBody();
        $password = (string) ($body['password'] ?? '');
        if ($password === '' || !password_verify($password, (string) $user->password_hash)) {
            $this->jsonError('Password is not correct.', 403);
        }
        if (($user->role ?? 'user') === 'admin') {
            $this->jsonError('Admin accounts cannot be deleted here.', 403);
        }

        $repo = new AccountRepository();
        $images = $repo->bikeImageUrls((int) $user->id);
        $repo->deleteUser((int) $user->id);
        foreach ($images as $url) {
            MyBikesApiController::unlinkUploadedBikeImage($url);
        }
        $this->jsonResponse(['message' => 'Your account and its data have been deleted.']);
    }
}
