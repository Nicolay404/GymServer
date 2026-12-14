<?php

/**
 * Modelo de Clase grupal (SERVIDOR - acceso a datos)
 * Nota: se llama GymClass porque "Class" es palabra reservada en PHP.
 */

require_once __DIR__ . '/BaseModel.php';

class GymClass extends BaseModel
{
    protected string $table = 'classes';
    protected array $fillable = ['name', 'instructor', 'schedule_time', 'schedule_days', 'capacity', 'description'];
    protected string $orderBy = 'schedule_time ASC';
}
