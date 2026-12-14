<?php

/**
 * Política de privacidad (LOPDP Ecuador) - página informativa (SERVIDOR).
 */

require_once __DIR__ . '/BaseController.php';

class PrivacyController extends BaseController
{
    public function index(): void
    {
        $this->render('privacy/index', []);
    }
}
