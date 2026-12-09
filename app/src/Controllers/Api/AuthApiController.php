<?php

namespace App\Controllers\Api;

use App\Config;
use App\Framework\JsonInput;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use App\Services\Mailer;
use App\Services\PremiumHelper;
use App\Services\RateLimiter;
use App\Services\UserService;

class AuthApiController extends ApiController
{
    private UserService $userService;

    public function __construct()
    {
        parent::__construct();
        $this->userService = new UserService();
    }

    private const MIN_PASSWORD = 8;
    private const LOGIN_WINDOW = 900;
    private const RESET_TTL = 3600;

    public function register($vars = []): void
    {
        RateLimiter::hit('register', 5, 3600) || $this->jsonError('Too many sign-ups from here. Please try again in an hour.', 429);
        $body = JsonInput::parseBody();
        $username = trim((string) ($body['username'] ?? ''));
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        if ($username === '' || $email === '' || $password === '') {
            $this->jsonError('username, email and password are required', 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonError('Please enter a valid email address', 400);
        }
        if (strlen($password) < self::MIN_PASSWORD) {
            $this->jsonError(sprintf('Password must be at least %d characters', self::MIN_PASSWORD), 400);
        }

        $user = $this->userService->register($username, $email, $password);
        if ($user === null) {
            $this->jsonError('Username or email already exists', 409);
        }

        $token = $this->jwt->createToken($user);
        $this->jsonResponse([
            'token' => $token,
            'user' => $this->userPublic($user),
        ], 201);
    }

    public function login($vars = []): void
    {
        $body = JsonInput::parseBody();
        $username = trim((string) ($body['username'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        if ($username === '' || $password === '') {
            $this->jsonError('username and password are required', 400);
        }
        // Per address: slows down guessing one account; per visitor: slows down trying many.
        $tooMany = !RateLimiter::hit('login_account', 8, self::LOGIN_WINDOW, $username)
            | !RateLimiter::hit('login', 30, self::LOGIN_WINDOW);
        if ($tooMany) {
            $this->jsonError('Too many login attempts. Please wait 15 minutes, or reset your password.', 429);
        }

        $user = $this->userService->login($username, $password);
        if ($user === null) {
            $this->jsonError('Invalid username or password', 401);
        }
        RateLimiter::clear('login_account', self::LOGIN_WINDOW, $username);

        $token = $this->jwt->createToken($user);
        $this->jsonResponse([
            'token' => $token,
            'user' => $this->userPublic($user),
        ]);
    }

    /**
     * POST /api/auth/forgot {email}. Always the same answer, so it does not reveal which emails have an account.
     */
    public function forgot($vars = []): void
    {
        RateLimiter::hit('forgot', 5, 3600) || $this->jsonError('Too many requests from here. Please try again in an hour.', 429);
        $body = JsonInput::parseBody();
        $email = trim((string) ($body['email'] ?? ''));
        $lang = strtolower(substr((string) ($body['lang'] ?? 'en'), 0, 2));
        $answer = ['message' => 'If an account uses that email, we have sent it a link to choose a new password. The link works for one hour.'];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse($answer);
        }
        $user = (new UserRepository())->findByEmail($email);
        if ($user !== null && RateLimiter::hit('forgot_account', 3, 3600, $email)) {
            $token = bin2hex(random_bytes(32));
            (new PasswordResetRepository())->create((int) $user->id, hash('sha256', $token), self::RESET_TTL);
            $link = Config::appPublicUrl() . '/reset-password?token=' . $token;
            [$subject, $text] = self::resetMail($lang, $user->username, $link);
            Mailer::send($user->email, $subject, $text);
        }
        $this->jsonResponse($answer);
    }

    /** Password-reset email in the language the person was using. Meaning stays the same in every language. */
    private static function resetMail(string $lang, string $name, string $link): array
    {
        $mails = [
            'zh' => ['重设 Ride Lab 密码', "{name}，你好：\n\n有人（希望是你）要重设 Ride Lab 账户的密码。\n一小时内打开这个链接，设一个新密码：\n\n{link}\n\n如果不是你本人操作，忽略这封邮件即可，密码不会变。\n\nRide Lab"],
            'es' => ['Elige una contraseña nueva de Ride Lab', "Hola {name}:\n\nAlguien (esperamos que tú) ha pedido cambiar la contraseña de tu cuenta de Ride Lab.\nElige una nueva aquí. El enlace vale una hora:\n\n{link}\n\nSi no has sido tú, ignora este correo. La contraseña no cambia.\n\nRide Lab"],
            'de' => ['Neues Ride-Lab-Passwort wählen', "Hallo {name},\n\njemand (hoffentlich du) möchte das Passwort deines Ride-Lab-Kontos zurücksetzen.\nHier kannst du innerhalb einer Stunde ein neues wählen:\n\n{link}\n\nWenn du das nicht warst, ignoriere diese Mail. Dein Passwort bleibt dann gleich.\n\nRide Lab"],
            'fr' => ['Choisis un nouveau mot de passe Ride Lab', "Bonjour {name},\n\nquelqu'un (toi, normalement) a demandé à changer le mot de passe de ton compte Ride Lab.\nChoisis-en un nouveau ici. Le lien marche pendant une heure :\n\n{link}\n\nSi ce n'est pas toi, ignore ce message. Ton mot de passe ne change pas.\n\nRide Lab"],
            'nl' => ['Kies een nieuw Ride Lab-wachtwoord', "Hallo {name},\n\niemand (hopelijk jij) wil het wachtwoord van je Ride Lab-account opnieuw instellen.\nKies hier een nieuw wachtwoord. De link werkt een uur:\n\n{link}\n\nHeb je hier niet om gevraagd? Negeer deze mail. Je wachtwoord blijft hetzelfde.\n\nRide Lab"],
            'it' => ['Scegli una nuova password Ride Lab', "Ciao {name},\n\nqualcuno (speriamo tu) ha chiesto di reimpostare la password del tuo account Ride Lab.\nScegline una nuova qui. Il link vale un'ora:\n\n{link}\n\nSe non sei stato tu, ignora questa mail. La password resta quella di prima.\n\nRide Lab"],
            'ja' => ['Ride Labのパスワードを再設定', "{name} さん\n\nRide Labアカウントのパスワード再設定がリクエストされました。\n1時間以内にこのリンクから新しいパスワードを設定してください。\n\n{link}\n\n身に覚えがない場合は、このメールを無視してください。パスワードは変わりません。\n\nRide Lab"],
        ];
        [$subject, $text] = $mails[$lang] ?? [
            'Choose a new Ride Lab password',
            "Hello {name},\n\nSomeone (hopefully you) asked to reset the password on your Ride Lab account.\nChoose a new one here. The link works for one hour:\n\n{link}\n\nIf you didn't ask for this, ignore this email. Your password stays the same.\n\nRide Lab",
        ];
        return [$subject, str_replace(['{name}', '{link}'], [$name, $link], $text)];
    }

    /** POST /api/auth/reset {token, password} → logs the user in with the new password. */
    public function reset($vars = []): void
    {
        RateLimiter::hit('reset', 20, 3600) || $this->jsonError('Too many attempts. Please try again later.', 429);
        $body = JsonInput::parseBody();
        $token = (string) ($body['token'] ?? '');
        $password = (string) ($body['password'] ?? '');
        if (strlen($password) < self::MIN_PASSWORD) {
            $this->jsonError(sprintf('Password must be at least %d characters', self::MIN_PASSWORD), 400);
        }
        $resets = new PasswordResetRepository();
        $userId = preg_match('/^[a-f0-9]{64}$/', $token) ? $resets->findUserId(hash('sha256', $token)) : null;
        if ($userId === null) {
            $this->jsonError('This link has expired or was already used. Ask for a new one.', 400);
        }
        (new UserRepository())->updatePasswordHash($userId, password_hash($password, PASSWORD_DEFAULT));
        $resets->deleteForUser($userId);
        $user = $this->userService->findById($userId);
        $this->jsonResponse(['token' => $this->jwt->createToken($user), 'user' => $this->userPublic($user)]);
    }

    public function me($vars = []): void
    {
        $user = $this->requireAuthUser();
        $this->jsonResponse(['user' => $this->userPublic($user)]);
    }

    /**
     * Logout is client-side: discard the JWT. This endpoint documents that contract.
     */
    public function logout($vars = []): void
    {
        $this->requireAuthUser();
        $this->jsonResponse([
            'message' => 'Token discarded on the client. No server-side session is kept.',
        ]);
    }

    private function userPublic(\App\Models\UserModel $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role ?? 'user',
            'premium' => PremiumHelper::isPremium($user),
            'premium_until' => $user->premium_until,
            'report_credits' => $user->report_credits,
        ];
    }
}
