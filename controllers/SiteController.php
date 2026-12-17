<?php

/**
 * Sitio comercial público (rol "comercial"): lo que ve cualquier visitante.
 * Sigue siendo Cliente-Servidor: el SERVIDOR consulta PostgreSQL y entrega HTML.
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/LeadController.php';
require_once __DIR__ . '/../models/Site.php';
require_once __DIR__ . '/../models/Lead.php';

class SiteController extends BaseController
{
    /** GET: landing comercial. */
    public function index(): void
    {
        $this->renderHome([], []);
    }

    /** POST: solicitud de clase de prueba (genera un prospecto). */
    public function trial(): void
    {
        $in = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'interest' => (string) ($_POST['interest'] ?? 'general'),
            'consent' => !empty($_POST['consent']),
        ];
        $errors = [];
        if ($in['name'] === '' || mb_strlen($in['name']) > 100) {
            $errors['name'] = 'Escribe tu nombre.';
        }
        if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($in['email']) > 100) {
            $errors['email'] = 'Escribe un email válido.';
        }
        if ($in['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $in['phone'])) {
            $errors['phone'] = 'Teléfono no válido.';
        }
        if (!array_key_exists($in['interest'], LeadController::interests())) {
            $errors['interest'] = 'Elige una opción.';
        }
        if (!$in['consent']) {
            $errors['consent'] = 'Necesitamos tu consentimiento para contactarte.';
        }
        // Honeypot anti-bots: campo oculto que una persona nunca llena
        if (!empty($_POST['website'])) {
            $errors['name'] = 'Solicitud rechazada.';
        }

        $leads = new Lead();
        if (!$errors && $leads->recentFromEmail($in['email'])) {
            $errors['email'] = 'Ya recibimos tu solicitud. Te contactaremos pronto.';
        }
        if ($errors) {
            http_response_code(422); // datos rechazados (ADR CS-005)
            $this->renderHome($errors, $in);
            return;
        }

        $id = $leads->create($in + ['phone' => $in['phone'] ?: null, 'consent_date' => date('Y-m-d H:i:s')]);
        audit('create', 'lead', $id);
        $GLOBALS['estado']['trial_ok'] = $in['name'];
        header('Location: ' . url('home') . '#unete');
        exit;
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function renderHome(array $errors, array $old): void
    {
        $site = new Site();
        $ok = $GLOBALS['estado']['trial_ok'] ?? null;
        unset($GLOBALS['estado']['trial_ok']);
        $hourly = $site->hourly();
        $hourlyIsTypical = array_sum($hourly) === 0;
        if ($hourlyIsTypical) {
            $typical = $site->hourlyTypical();
            if (array_sum($typical) > 0) {
                $hourly = $typical;
            }
        }
        $waDigits = preg_replace('/\D+/', '', (string) getenv('WHATSAPP_NUMBER')) ?? '';
        $waText = 'Hola FORJA, quiero agendar mi primera clase de prueba gratis.';
        $whatsappUrl = strlen($waDigits) >= 10
            ? 'https://wa.me/' . $waDigits . '?text=' . rawurlencode($waText)
            : '';

        $this->render('site/home', [
            'stats' => $site->stats(),
            'services' => $site->services(),
            'classes' => $site->classes(),
            'plans' => $site->plans(),
            'products' => $site->products(),
            'coaches' => $site->coaches(),
            'hourly' => $hourly,
            'hourlyIsTypical' => $hourlyIsTypical,
            'interests' => LeadController::interests(),
            'whatsappUrl' => $whatsappUrl,
            'errors' => $errors,
            'old' => $old,
            'trialOk' => $ok,
        ]);
    }
}
