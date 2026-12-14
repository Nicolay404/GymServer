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
        if (!empty($_SESSION['user'])) {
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

        $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            $this->render('auth/login', [
                'error' => 'Demasiados intentos. Espere ' . ($lockedUntil - time()) . ' segundos.',
                'username' => $username,
            ]);
            return;
        }

        $user = ($username !== '' && $plain !== '') ? (new User())->verify($username, $plain) : null;
        if ($user === null) {
            $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= self::MAX_ATTEMPTS) {
                $_SESSION['login_locked_until'] = time() + self::LOCK_SECONDS;
                $_SESSION['login_attempts'] = 0;
            }
            audit('login_failed', 'user', null);
            $this->render('auth/login', ['error' => 'Usuario o contraseña incorrectos.', 'username' => $username]);
            return;
        }

        // Evita fijación de sesión
        session_regenerate_id(true);
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'role' => (string) $user['role'],
        ];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        audit('login', 'user', (int) $user['id']);
        $this->redirect('dashboard');
    }

    /** POST: cierra la sesión. */
    public function logout(): void
    {
        audit('logout', 'user', (int) ($_SESSION['user']['id'] ?? 0));
        $_SESSION = [];
        session_regenerate_id(true);
        $this->redirect('auth');
    }
}
