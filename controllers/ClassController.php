<?php

/**
 * Controlador de Clases grupales (SERVIDOR)
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/GymClass.php';

class ClassController extends CrudController
{
    private GymClass $classes;

    public function __construct()
    {
        $this->classes = new GymClass();
    }

    protected function model(): BaseModel
    {
        return $this->classes;
    }

    protected function key(): string
    {
        return 'class';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Clases',
            'singular' => 'Clase',
            'createLabel' => 'Nueva clase',
            'number' => '03',
            'subtitle' => 'Horario de clases grupales y su capacidad.',
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'maxlength' => 100,
                'list' => true],
            ['name' => 'instructor', 'label' => 'Instructor', 'type' => 'text', 'required' => true,
                'maxlength' => 100, 'list' => true],
            ['name' => 'schedule_time', 'label' => 'Hora', 'type' => 'time', 'required' => true, 'list' => true,
                'format' => 'time'],
            ['name' => 'schedule_days', 'label' => 'Días', 'type' => 'text', 'required' => true, 'maxlength' => 50,
                'help' => 'Ej: Lunes, Miércoles, Viernes', 'list' => true],
            ['name' => 'capacity', 'label' => 'Capacidad', 'type' => 'number', 'required' => true, 'min' => 1,
                'max' => 200, 'list' => true, 'format' => 'mono'],
            ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea'],
        ];
    }
}
