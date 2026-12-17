<?php

/**
 * Autenticación del panel (SERVIDOR).
 * Protege los datos personales (LOPDP art. 37): sin sesión no se accede a ningún módulo.
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends BaseController
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 60;

    /** GET: formulario de inicio de sesión. */
    public function index(): void
    {
        if (!empty($GLOBALS['estado']['user'])) {
            $this->redirect('dashboard');
            return;
        }
        $this->render('auth/login', ['error' => null, 'username' => '']);
    }

    /** POST: valida credenciales. */
    public function login(): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $plain = (string) ($_POST['password'] ?? '');

        $lockedUntil = (int) ($GLOBALS['estado']['login_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            $this->render('auth/login', [
                'error' => 'Demasiados intentos. Espere ' . ($lockedUntil - time()) . ' segundos.',
                'username' => $username,
            ]);
            return;
        }

        $user = ($username !== '' && $plain !== '') ? (new User())->verify($username, $plain) : null;
        if ($user === null) {
            $GLOBALS['estado']['login_attempts'] = (int) ($GLOBALS['estado']['login_attempts'] ?? 0) + 1;
            if ($GLOBALS['estado']['login_attempts'] >= self::MAX_ATTEMPTS) {
                $GLOBALS['estado']['login_locked_until'] = time() + self::LOCK_SECONDS;
                $GLOBALS['estado']['login_attempts'] = 0;
            }
            audit('login_failed', 'user', null);
            $this->render('auth/login', ['error' => 'Usuario o contraseña incorrectos.', 'username' => $username]);
            return;
        }

        unset($GLOBALS['estado']['login_attempts'], $GLOBALS['estado']['login_locked_until']);
        Auth::login($user);
        $GLOBALS['estado']['csrf'] = bin2hex(random_bytes(32));
        audit('login', 'user', (int) $user['id']);
        $this->redirect('dashboard');
    }

    /** POST: cierra la sesión. */
    public function logout(): void
    {
        audit('logout', 'user', (int) ($GLOBALS['estado']['user']['id'] ?? 0));
        Auth::logout();
        $GLOBALS['estado'] = [];
        $this->redirect('auth');
    }
}
