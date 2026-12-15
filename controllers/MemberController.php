<?php

/**
 * Controlador de Miembros (SERVIDOR)
 * Incluye derechos LOPDP: consentimiento, acceso (show) y portabilidad (export).
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Member.php';

class MemberController extends CrudController
{
    private Member $members;

    public function __construct()
    {
        $this->members = new Member();
    }

    protected function model(): BaseModel
    {
        return $this->members;
    }

    protected function key(): string
    {
        return 'member';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Miembros',
            'singular' => 'Miembro',
            'number' => '04',
            'subtitle' => 'Personas inscritas, estado y vigencia de su membresía.',
            'purpose' => 'Usamos nombre, email y teléfono solo para gestionar tu membresía y '
                . 'contactarte por temas del gimnasio. No pedimos datos que no necesitamos.',
            'hasShow' => true,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nombre completo', 'type' => 'text', 'required' => true,
                'maxlength' => 100, 'list' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true,
                'maxlength' => 100, 'list' => true],
            ['name' => 'phone', 'label' => 'Teléfono', 'type' => 'tel', 'maxlength' => 20, 'list' => true],
            ['name' => 'registration_date', 'label' => 'Fecha de inscripción', 'type' => 'date',
                'required' => true, 'default' => date('Y-m-d'), 'list' => true, 'format' => 'date'],
            ['name' => 'valid_until', 'label' => 'Membresía hasta', 'form' => false, 'list' => true,
                'format' => 'validity'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'active',
                'options' => ['active' => 'Activo', 'inactive' => 'Inactivo', 'suspended' => 'Suspendido'],
                'list' => true, 'format' => 'badge'],
            ['name' => 'privacy_consent', 'label' => 'Acepto la Política de Privacidad y el tratamiento de mis '
                . 'datos personales para la gestión de mi membresía.', 'type' => 'checkbox', 'required' => true,
                'help' => 'Requerido por la LOPDP (Ecuador). Puede revocarse escribiendo al gimnasio.',
                'link' => url('privacy')],
        ];
    }

    protected function businessRules(array $data, ?int $id): array
    {
        $errors = [];
        if (!empty($data['email']) && $this->members->emailExists((string) $data['email'], $id)) {
            $errors['email'] = 'El email ya está registrado.';
        }
        return $errors;
    }

    protected function beforeSave(array $data, ?int $id): array
    {
        if ($id === null || !empty($data['privacy_consent'])) {
            $current = $id ? $this->members->getById($id) : false;
            if (!$current || empty($current['consent_date'])) {
                $data['consent_date'] = date('Y-m-d H:i:s');
            }
        }
        return $data;
    }

    protected function rowActions(array $row): array
    {
        return [['label' => 'Ficha', 'url' => url('member', 'show', ['id' => $row['id']])]];
    }

    /** GET: ficha con todos los datos del miembro (derecho de acceso). */
    public function show(): void
    {
        $id = $this->intParam();
        $profile = $id ? $this->members->fullProfile($id) : [];
        if (empty($profile['member'])) {
            flash('error', 'Miembro no encontrado.');
            $this->redirect('member');
        }
        if (current_role() !== 'admin') {
            // LOPDP art. 26: datos de salud y planes técnicos solo visibles para admin
            $profile['routines'] = [];
            $profile['diets'] = [];
        }
        audit('view', 'member', $id);
        $this->render('members/show', ['profile' => $profile, 'id' => $id]);
    }

    /** GET: descarga JSON con los datos del miembro (portabilidad). */
    public function export(): void
    {
        $id = $this->intParam();
        $profile = $id ? $this->members->fullProfile($id) : [];
        if (empty($profile['member'])) {
            http_response_code(404);
            die('No encontrado');
        }
        audit('export', 'member', $id);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="miembro-' . $id . '.json"');
        print json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
