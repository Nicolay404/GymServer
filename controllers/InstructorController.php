<?php

/**
 * Controlador de Instructores (SERVIDOR)
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Instructor.php';

class InstructorController extends CrudController
{
    private Instructor $instructors;

    public function __construct()
    {
        $this->instructors = new Instructor();
    }

    protected function model(): BaseModel
    {
        return $this->instructors;
    }

    protected function key(): string
    {
        return 'instructor';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Instructores',
            'singular' => 'Instructor',
            'number' => '05',
            'subtitle' => 'Equipo de entrenadores y especialistas.',
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'maxlength' => 100,
                'list' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'maxlength' => 100,
                'list' => true],
            ['name' => 'phone', 'label' => 'Teléfono', 'type' => 'tel', 'maxlength' => 20, 'list' => true],
            ['name' => 'specialization', 'label' => 'Especialización', 'type' => 'text', 'maxlength' => 100,
                'list' => true],
            ['name' => 'hire_date', 'label' => 'Fecha de contratación', 'type' => 'date', 'required' => true,
                'default' => date('Y-m-d'), 'list' => true, 'format' => 'date'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'active',
                'options' => ['active' => 'Activo', 'inactive' => 'Inactivo'], 'list' => true, 'format' => 'badge'],
        ];
    }

    protected function businessRules(array $data, ?int $id): array
    {
        if (!empty($data['email']) && $this->instructors->existsValue('email', $data['email'], $id)) {
            return ['email' => 'El email ya está registrado.'];
        }
        return [];
    }
}
