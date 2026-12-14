<?php

/**
 * Módulo 2: Gestión de casilleros (SERVIDOR)
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Locker.php';
require_once __DIR__ . '/../models/Lookup.php';

class LockerController extends CrudController
{
    private Locker $lockers;

    public function __construct()
    {
        $this->lockers = new Locker();
    }

    protected function model(): BaseModel
    {
        return $this->lockers;
    }

    protected function key(): string
    {
        return 'locker';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Casilleros',
            'singular' => 'Casillero',
            'number' => '08',
            'subtitle' => 'Alquiler de casilleros: asignación, vencimientos y mantenimiento.',
            'purpose' => 'Solo guardamos qué miembro usa el casillero y las fechas del alquiler.',
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Código', 'type' => 'text', 'required' => true, 'maxlength' => 10,
                'help' => 'Ej: H-05 (hombres), M-02 (mujeres), G-01 (general)', 'list' => true, 'format' => 'mono'],
            ['name' => 'location', 'label' => 'Vestidor', 'type' => 'select', 'required' => true,
                'options' => ['men' => 'Hombres', 'women' => 'Mujeres', 'general' => 'General'],
                'list' => true, 'format' => 'option'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'available',
                'options' => ['available' => 'Libre', 'occupied' => 'Ocupado', 'maintenance' => 'Mantenimiento'],
                'list' => true, 'format' => 'badge'],
            ['name' => 'member_id', 'label' => 'Asignado a', 'type' => 'select',
                'options' => (new Lookup())->members(true),
                'help' => 'Solo miembros activos. Requerido si está ocupado.',
                'list' => true, 'list_key' => 'member_name'],
            ['name' => 'monthly_fee', 'label' => 'Tarifa mensual', 'type' => 'money', 'required' => true,
                'min' => 0, 'step' => '0.01', 'default' => '5.00', 'list' => true, 'format' => 'money'],
            ['name' => 'start_date', 'label' => 'Desde', 'type' => 'date', 'list' => true, 'format' => 'date'],
            ['name' => 'end_date', 'label' => 'Hasta', 'type' => 'date', 'list' => true, 'format' => 'date'],
            ['name' => 'rental_alert', 'label' => 'Alerta', 'form' => false, 'list' => true, 'format' => 'alert'],
        ];
    }

    protected function businessRules(array $data, ?int $id): array
    {
        $errors = [];
        if (!empty($data['code']) && $this->lockers->existsValue('code', $data['code'], $id)) {
            $errors['code'] = 'Ese código ya existe.';
        }
        $occupied = ($data['status'] ?? '') === 'occupied';
        $member = $data['member_id'] ?? null;
        if ($occupied && empty($member)) {
            $errors['member_id'] = 'Un casillero ocupado debe tener un miembro asignado.';
        } elseif (!$occupied && !empty($member)) {
            $errors['member_id'] = 'Para asignar un miembro, el estado debe ser "Ocupado".';
        } elseif ($occupied) {
            if (!$this->lockers->memberIsActive((int) $member)) {
                $errors['member_id'] = 'El miembro no está activo.';
            } elseif ($this->lockers->memberHasLocker((int) $member, $id)) {
                $errors['member_id'] = 'Este miembro ya tiene otro casillero asignado.';
            }
            if (empty($data['start_date']) || empty($data['end_date'])) {
                $errors['end_date'] = 'Indique las fechas del alquiler.';
            } elseif ($id === null && $data['end_date'] < date('Y-m-d')) {
                $errors['end_date'] = 'Un alquiler nuevo no puede terminar en el pasado.';
            }
        }
        if (!empty($data['start_date']) && !empty($data['end_date']) && $data['end_date'] < $data['start_date']) {
            $errors['end_date'] = 'La fecha final debe ser posterior a la inicial.';
        }
        return $errors;
    }

    protected function beforeSave(array $data, ?int $id): array
    {
        if (($data['status'] ?? '') !== 'occupied') {
            $data['member_id'] = null;
            $data['start_date'] = null;
            $data['end_date'] = null;
        }
        return $data;
    }

    protected function rowActions(array $row): array
    {
        if ($row['status'] !== 'occupied') {
            return [];
        }
        return [[
            'label' => 'Liberar', 'post' => 'release',
            'confirm' => '¿Liberar el casillero ' . $row['code'] . '?',
        ]];
    }

    protected function summary(array $rows): array
    {
        $occ = count(array_filter($rows, fn ($r) => $r['status'] === 'occupied'));
        $free = count(array_filter($rows, fn ($r) => $r['status'] === 'available'));
        $exp = count(array_filter($rows, fn ($r) => $r['rental_alert'] === 'Vencido'));
        $pct = count($rows) ? round($occ * 100 / count($rows)) : 0;
        return [
            ['label' => 'Ocupación', 'value' => $pct . '%', 'tone' => 'accent'],
            ['label' => 'Libres', 'value' => (string) $free, 'tone' => 'ok'],
            ['label' => 'Alquileres vencidos', 'value' => (string) $exp, 'tone' => $exp ? 'bad' : ''],
        ];
    }

    /** POST: libera el casillero. */
    public function release(): void
    {
        $id = $this->intParam();
        if ($id && $this->lockers->release($id)) {
            audit('release', 'locker', $id);
            flash('success', 'Casillero liberado.');
        } else {
            flash('error', 'No se pudo liberar el casillero.');
        }
        $this->redirect('locker');
    }
}
