<?php

/**
 * Módulo 5: Control de accesos (SERVIDOR)
 * Al registrar la entrada, el SERVIDOR valida estado y vigencia de la membresía.
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/AccessLog.php';
require_once __DIR__ . '/../models/Lookup.php';

class AccessController extends CrudController
{
    private AccessLog $logs;

    public function __construct()
    {
        $this->logs = new AccessLog();
    }

    protected function model(): BaseModel
    {
        return $this->logs;
    }

    protected function key(): string
    {
        return 'access';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Accesos',
            'singular' => 'Acceso',
            'number' => '02',
            'subtitle' => 'Registro de entradas y salidas. El sistema valida la membresía en cada ingreso.',
            'purpose' => 'Registramos solo quién entra y a qué hora, para control de aforo y seguridad.',
            'canEdit' => false,
            'createLabel' => 'Registrar entrada',
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'member_id', 'label' => 'Miembro', 'type' => 'select', 'required' => true,
                'options' => (new Lookup())->members(), 'list' => true, 'list_key' => 'member_name',
                'help' => 'El servidor verificará si el miembro está activo y con membresía vigente.'],
            ['name' => 'check_in', 'label' => 'Entrada', 'form' => false, 'list' => true, 'format' => 'datetime'],
            ['name' => 'check_out', 'label' => 'Salida', 'form' => false, 'list' => true, 'format' => 'datetime'],
            ['name' => 'duration', 'label' => 'Permanencia', 'form' => false, 'list' => true, 'format' => 'mono'],
            ['name' => 'state', 'label' => 'Resultado', 'form' => false, 'list' => true, 'format' => 'badge'],
            ['name' => 'denial_reason', 'label' => 'Motivo', 'form' => false, 'list' => true],
        ];
    }

    /** POST: registra la entrada aplicando la regla de negocio. */
    public function store(): void
    {
        $data = $this->collect();
        $errors = $this->validate($data);
        $memberId = (int) ($data['member_id'] ?? 0);

        if (!$errors && $this->logs->hasOpenEntry($memberId)) {
            $errors['member_id'] = 'Este miembro ya está dentro. Registre primero su salida.';
        }
        if ($errors) {
            $this->showForm($_POST, $errors, null);
            return;
        }

        $reason = $this->logs->denialReason($memberId);
        try {
            $id = $this->logs->register($memberId, $reason);
        } catch (PDOException $e) {
            // ux_access_open: dos envíos simultáneos no pueden abrir dos entradas
            $this->showForm($_POST, ['member_id' => 'Este miembro ya está dentro.'], null);
            return;
        }
        audit($reason === null ? 'check_in' : 'check_in_denied', 'access', $id);

        if ($reason === null) {
            flash('success', 'Acceso permitido. ¡Buen entrenamiento!');
        } else {
            flash('error', 'Acceso denegado: ' . $reason . '.');
        }
        $this->redirect('access', 'index', ['hl' => $id]);
    }

    protected function rowActions(array $row): array
    {
        if ($row['state'] !== 'inside') {
            return [];
        }
        return [['label' => 'Registrar salida', 'post' => 'checkout', 'tone' => 'primary']];
    }

    protected function summary(array $rows): array
    {
        $today = date('Y-m-d');
        $todayRows = array_filter($rows, fn ($r) => strpos((string) $r['check_in'], $today) === 0);
        $inside = count(array_filter($todayRows, fn ($r) => $r['state'] === 'inside'));
        $denied = count(array_filter($todayRows, fn ($r) => $r['state'] === 'denied'));
        return [
            ['label' => 'Entrenando ahora', 'value' => (string) $inside, 'tone' => 'accent'],
            ['label' => 'Ingresos hoy', 'value' => (string) (count($todayRows) - $denied), 'tone' => 'ok'],
            ['label' => 'Denegados hoy', 'value' => (string) $denied, 'tone' => $denied ? 'bad' : ''],
        ];
    }

    /** POST: registra la salida. */
    public function checkout(): void
    {
        $id = $this->intParam();
        if ($id && $this->logs->checkout($id)) {
            audit('check_out', 'access', $id);
            flash('success', 'Salida registrada.');
        } else {
            flash('error', 'No hay una entrada abierta para registrar la salida.');
        }
        $this->redirect('access');
    }
}
