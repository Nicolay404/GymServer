<?php

/**
 * Módulo 3: Rutinas de ejercicios (SERVIDOR)
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/Lookup.php';

class RoutineController extends CrudController
{
    private Routine $routines;

    public function __construct()
    {
        $this->routines = new Routine();
    }

    protected function model(): BaseModel
    {
        return $this->routines;
    }

    protected function key(): string
    {
        return 'routine';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Rutinas',
            'singular' => 'Rutina',
            'createLabel' => 'Nueva rutina',
            'number' => '10',
            'subtitle' => 'Planes de entrenamiento por miembro, con ejercicios por día.',
            'hasShow' => true,
        ];
    }

    protected function fields(): array
    {
        $lookup = new Lookup();
        return [
            ['name' => 'name', 'label' => 'Nombre de la rutina', 'type' => 'text', 'required' => true,
                'maxlength' => 100, 'list' => true],
            ['name' => 'member_id', 'label' => 'Miembro', 'type' => 'select', 'required' => true,
                'options' => $lookup->members(true), 'list' => true, 'list_key' => 'member_name'],
            ['name' => 'instructor_id', 'label' => 'Instructor', 'type' => 'select',
                'options' => $lookup->instructors(), 'list' => true, 'list_key' => 'instructor_name'],
            ['name' => 'goal', 'label' => 'Objetivo', 'type' => 'select', 'required' => true,
                'options' => self::goals(), 'list' => true, 'format' => 'option'],
            ['name' => 'level', 'label' => 'Nivel', 'type' => 'select', 'required' => true,
                'options' => self::levels(), 'list' => true, 'format' => 'option'],
            ['name' => 'start_date', 'label' => 'Inicio', 'type' => 'date', 'required' => true,
                'default' => date('Y-m-d'), 'list' => true, 'format' => 'date'],
            ['name' => 'end_date', 'label' => 'Fin', 'type' => 'date'],
            ['name' => 'exercise_count', 'label' => 'Ejercicios', 'form' => false, 'list' => true,
                'format' => 'count'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'active',
                'options' => ['active' => 'Activa', 'completed' => 'Completada', 'cancelled' => 'Cancelada'],
                'list' => true, 'format' => 'badge'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function goals(): array
    {
        return ['hypertrophy' => 'Hipertrofia', 'strength' => 'Fuerza', 'weight_loss' => 'Pérdida de peso',
            'endurance' => 'Resistencia', 'general' => 'Acondicionamiento general'];
    }

    /**
     * @return array<string, string>
     */
    public static function levels(): array
    {
        return ['beginner' => 'Principiante', 'intermediate' => 'Intermedio', 'advanced' => 'Avanzado'];
    }

    protected function businessRules(array $data, ?int $id): array
    {
        $errors = [];
        if (!empty($data['member_id']) && !$this->routines->memberIsActive((int) $data['member_id'])) {
            $errors['member_id'] = 'El miembro no está activo.';
        }
        if (!empty($data['end_date']) && !empty($data['start_date']) && $data['end_date'] < $data['start_date']) {
            $errors['end_date'] = 'La fecha de fin debe ser posterior al inicio.';
        }
        return $errors;
    }

    /**
     * Regla: un miembro tiene como máximo una rutina activa (al crear o editar).
     * Se cierran las otras ANTES de guardar; el índice único ux_routine_active
     * lo garantiza también en la base de datos.
     */
    protected function beforeSave(array $data, ?int $id): array
    {
        if (($data['status'] ?? '') === 'active' && !empty($data['member_id'])) {
            $this->routines->closeOtherActive((int) $data['member_id'], $id ?? 0);
        }
        return $data;
    }

    protected function rowActions(array $row): array
    {
        return [['label' => 'Ejercicios', 'url' => url('routine', 'show', ['id' => $row['id']])]];
    }

    /** GET: detalle con ejercicios agrupados por día. */
    public function show(): void
    {
        $id = $this->intParam();
        $routine = $id ? $this->routines->getDetail($id) : false;
        if (!$routine) {
            flash('error', 'Rutina no encontrada.');
            $this->redirect('routine');
            return;
        }
        $errors = $GLOBALS['estado']['item_errors'] ?? [];
        unset($GLOBALS['estado']['item_errors']);
        $this->render('routines/show', [
            'routine' => $routine,
            'goals' => self::goals(),
            'levels' => self::levels(),
            'exercises' => $this->routines->exercises($id),
            'errors' => $errors,
        ]);
    }

    /** POST: agrega un ejercicio a la rutina. */
    public function addItem(): void
    {
        $id = $this->intParam();
        if (!$id || !$this->routines->getById($id)) {
            $this->redirect('routine');
            return;
        }
        $d = [
            'day_of_week' => (int) ($_POST['day_of_week'] ?? 0),
            'exercise_name' => trim((string) ($_POST['exercise_name'] ?? '')),
            'sets' => (int) ($_POST['sets'] ?? 0),
            'reps' => (int) ($_POST['reps'] ?? 0),
            'weight_kg' => ($_POST['weight_kg'] ?? '') === '' ? null : (float) $_POST['weight_kg'],
            'rest_seconds' => (int) ($_POST['rest_seconds'] ?? 60),
            'notes' => trim((string) ($_POST['notes'] ?? '')) ?: null,
        ];
        $errors = [];
        if ($d['day_of_week'] < 1 || $d['day_of_week'] > 7) {
            $errors[] = 'Día inválido.';
        }
        if ($d['exercise_name'] === '' || mb_strlen($d['exercise_name']) > 100) {
            $errors[] = 'Indique el nombre del ejercicio (máx. 100 caracteres).';
        }
        if ($d['sets'] < 1 || $d['sets'] > 10) {
            $errors[] = 'Series entre 1 y 10.';
        }
        if ($d['reps'] < 1 || $d['reps'] > 100) {
            $errors[] = 'Repeticiones entre 1 y 100.';
        }
        if ($d['weight_kg'] !== null && ($d['weight_kg'] < 0 || $d['weight_kg'] > 999)) {
            $errors[] = 'Peso inválido.';
        }
        if ($d['rest_seconds'] < 0 || $d['rest_seconds'] > 600) {
            $errors[] = 'Descanso entre 0 y 600 segundos.';
        }
        if ($errors) {
            $GLOBALS['estado']['item_errors'] = $errors;
        } else {
            $this->routines->addExercise($id, $d);
            audit('add_exercise', 'routine', $id);
            flash('success', 'Ejercicio agregado.');
        }
        $this->redirect('routine', 'show', ['id' => $id]);
    }

    /** POST: elimina un ejercicio. */
    public function deleteItem(): void
    {
        $id = $this->intParam();
        $this->routines->deleteExercise($id, $this->intParam('item_id'));
        flash('success', 'Ejercicio eliminado.');
        $this->redirect('routine', 'show', ['id' => $id]);
    }
}
