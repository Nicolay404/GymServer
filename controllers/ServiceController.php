<?php

/**
 * Módulo 1: Servicios del gimnasio (SERVIDOR)
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../models/Lookup.php';

class ServiceController extends CrudController
{
    private Service $services;

    public function __construct()
    {
        $this->services = new Service();
    }

    protected function model(): BaseModel
    {
        return $this->services;
    }

    protected function key(): string
    {
        return 'service';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Servicios',
            'singular' => 'Servicio',
            'number' => '07',
            'subtitle' => 'Catálogo de servicios adicionales: entrenamiento personal, nutrición y bienestar.',
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Servicio', 'type' => 'text', 'required' => true, 'maxlength' => 100,
                'list' => true],
            ['name' => 'category', 'label' => 'Categoría', 'type' => 'select', 'required' => true,
                'options' => ['training' => 'Entrenamiento', 'nutrition' => 'Nutrición', 'wellness' => 'Bienestar',
                    'other' => 'Otro'], 'list' => true, 'format' => 'option'],
            ['name' => 'price', 'label' => 'Precio (USD)', 'type' => 'money', 'required' => true, 'min' => 0,
                'step' => '0.01', 'list' => true, 'format' => 'money'],
            ['name' => 'duration_minutes', 'label' => 'Duración (min)', 'type' => 'number', 'required' => true,
                'min' => 5, 'max' => 480, 'default' => 60, 'list' => true, 'format' => 'mono'],
            ['name' => 'instructor_id', 'label' => 'Responsable', 'type' => 'select',
                'options' => (new Lookup())->instructors(), 'help' => 'Obligatorio para servicios de entrenamiento.',
                'list' => true, 'list_key' => 'instructor_name'],
            ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'maxlength' => 500],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'active',
                'options' => ['active' => 'Activo', 'inactive' => 'Inactivo'], 'list' => true, 'format' => 'badge'],
        ];
    }

    protected function businessRules(array $data, ?int $id): array
    {
        $errors = [];
        if (!empty($data['name']) && $this->services->existsValue('name', $data['name'], $id)) {
            $errors['name'] = 'Ya existe un servicio con ese nombre.';
        }
        if (($data['category'] ?? '') === 'training' && empty($data['instructor_id'])) {
            $errors['instructor_id'] = 'Los servicios de entrenamiento requieren un instructor.';
        } elseif (
            !empty($data['instructor_id'])
            && !$this->services->instructorIsActive((int) $data['instructor_id'])
        ) {
            $errors['instructor_id'] = 'El instructor seleccionado no está activo.';
        }
        return $errors;
    }

    protected function summary(array $rows): array
    {
        $active = count(array_filter($rows, fn ($r) => $r['status'] === 'active'));
        return [
            ['label' => 'Servicios activos', 'value' => (string) $active, 'tone' => 'accent'],
            ['label' => 'En catálogo', 'value' => (string) count($rows), 'tone' => ''],
        ];
    }
}
