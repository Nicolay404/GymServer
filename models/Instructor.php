<?php

/**
 * Modelo de Instructor (SERVIDOR - acceso a datos)
 */

require_once __DIR__ . '/BaseModel.php';

class Instructor extends BaseModel
{
    protected string $table = 'instructors';
    protected array $fillable = ['name', 'email', 'phone', 'specialization', 'hire_date', 'status'];
    protected string $orderBy = 'name ASC';
}
