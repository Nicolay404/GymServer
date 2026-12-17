<?php

/**
 * Módulo 4: Alimentación - dieta semanal (SERVIDOR)
 * Dato sensible de salud: exige consentimiento explícito (LOPDP art. 25-26).
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/DietPlan.php';
require_once __DIR__ . '/../models/Lookup.php';

class DietController extends CrudController
{
    private DietPlan $plans;

    public function __construct()
    {
        $this->plans = new DietPlan();
    }

    protected function model(): BaseModel
    {
        return $this->plans;
    }

    protected function key(): string
    {
        return 'diet';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Dieta semanal',
            'singular' => 'Plan de alimentación',
            'number' => '11',
            'subtitle' => 'Planes nutricionales por semana con comidas por día y control calórico.',
            'purpose' => 'Los datos de alimentación son datos de salud (sensibles). Solo se usan para elaborar '
                . 'el plan nutricional del miembro y no se comparten con terceros.',
            'hasShow' => true,
        ];
    }

    protected function fields(): array
    {
        $lookup = new Lookup();
        return [
            ['name' => 'name', 'label' => 'Nombre del plan', 'type' => 'text', 'required' => true,
                'maxlength' => 100, 'list' => true],
            ['name' => 'member_id', 'label' => 'Miembro', 'type' => 'select', 'required' => true,
                'options' => $lookup->members(true), 'list' => true, 'list_key' => 'member_name'],
            ['name' => 'instructor_id', 'label' => 'Nutricionista / instructor', 'type' => 'select',
                'options' => $lookup->instructors(), 'list' => true, 'list_key' => 'instructor_name'],
            ['name' => 'goal', 'label' => 'Objetivo', 'type' => 'select', 'required' => true,
                'options' => self::goals(), 'list' => true, 'format' => 'option'],
            ['name' => 'daily_calories', 'label' => 'Calorías diarias objetivo', 'type' => 'number',
                'required' => true, 'min' => 1000, 'max' => 6000, 'default' => 2000, 'list' => true,
                'format' => 'mono'],
            ['name' => 'week_start', 'label' => 'Semana que inicia (lunes)', 'type' => 'date', 'required' => true,
                'default' => date('Y-m-d', (int) strtotime('monday this week')), 'list' => true, 'format' => 'date'],
            ['name' => 'meal_count', 'label' => 'Comidas', 'form' => false, 'list' => true, 'format' => 'count'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'active',
                'options' => ['active' => 'Activo', 'inactive' => 'Inactivo'], 'list' => true, 'format' => 'badge'],
            ['name' => 'health_consent', 'label' => 'El miembro autoriza expresamente el tratamiento de sus datos '
                . 'de salud y alimentación para elaborar su plan nutricional.', 'type' => 'checkbox',
                'required' => true, 'link' => url('privacy'),
                'help' => 'Consentimiento explícito y separado para datos sensibles (LOPDP art. 26).'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function goals(): array
    {
        return ['weight_loss' => 'Pérdida de grasa', 'muscle_gain' => 'Ganancia muscular',
            'maintenance' => 'Mantenimiento'];
    }

    /**
     * @return array<string, string>
     */
    public static function mealTypes(): array
    {
        return ['breakfast' => 'Desayuno', 'snack_am' => 'Media mañana', 'lunch' => 'Almuerzo',
            'snack_pm' => 'Media tarde', 'dinner' => 'Cena'];
    }

    protected function businessRules(array $data, ?int $id): array
    {
        $errors = [];
        $week = (string) ($data['week_start'] ?? '');
        if ($week !== '' && $this->isDate($week)) {
            if (date('N', (int) strtotime($week)) !== '1') {
                $errors['week_start'] = 'La semana debe iniciar un lunes.';
            } elseif (!empty($data['member_id']) && $this->plans->weekTaken((int) $data['member_id'], $week, $id)) {
                $errors['week_start'] = 'El miembro ya tiene un plan para esa semana.';
            }
        }
        return $errors;
    }

    protected function beforeSave(array $data, ?int $id): array
    {
        if ($id === null) {
            $data['health_consent_date'] = date('Y-m-d H:i:s');
        }
        return $data;
    }

    protected function rowActions(array $row): array
    {
        return [['label' => 'Ver semana', 'url' => url('diet', 'show', ['id' => $row['id']])]];
    }

    /** GET: cuadrícula semanal de comidas. */
    public function show(): void
    {
        $id = $this->intParam();
        $plan = $id ? $this->plans->getDetail($id) : false;
        if (!$plan) {
            flash('error', 'Plan no encontrado.');
            $this->redirect('diet');
            return;
        }
        audit('view', 'diet', $id);
        $errors = $GLOBALS['estado']['item_errors'] ?? [];
        unset($GLOBALS['estado']['item_errors']);
        $this->render('diets/show', [
            'plan' => $plan,
            'goals' => self::goals(),
            'types' => self::mealTypes(),
            'meals' => $this->plans->meals($id),
            'errors' => $errors,
        ]);
    }

    /** POST: agrega o reemplaza una comida del día. */
    public function addItem(): void
    {
        $id = $this->intParam();
        if (!$id || !$this->plans->getById($id)) {
            $this->redirect('diet');
            return;
        }
        $d = [
            'day_of_week' => (int) ($_POST['day_of_week'] ?? 0),
            'meal_type' => (string) ($_POST['meal_type'] ?? ''),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'calories' => ($_POST['calories'] ?? '') === '' ? null : (int) $_POST['calories'],
            'protein_g' => ($_POST['protein_g'] ?? '') === '' ? null : (float) $_POST['protein_g'],
        ];
        $errors = [];
        if ($d['day_of_week'] < 1 || $d['day_of_week'] > 7) {
            $errors[] = 'Día inválido.';
        }
        if (!array_key_exists($d['meal_type'], self::mealTypes())) {
            $errors[] = 'Tipo de comida inválido.';
        }
        if ($d['description'] === '' || mb_strlen($d['description']) > 500) {
            $errors[] = 'Describa la comida (máx. 500 caracteres).';
        }
        if ($d['calories'] !== null && ($d['calories'] < 0 || $d['calories'] > 3000)) {
            $errors[] = 'Calorías entre 0 y 3000.';
        }
        if ($d['protein_g'] !== null && ($d['protein_g'] < 0 || $d['protein_g'] > 300)) {
            $errors[] = 'Proteína entre 0 y 300 g.';
        }
        if ($errors) {
            $GLOBALS['estado']['item_errors'] = $errors;
        } else {
            $this->plans->addMeal($id, $d);
            audit('add_meal', 'diet', $id);
            flash('success', 'Comida guardada.');
        }
        $this->redirect('diet', 'show', ['id' => $id]);
    }

    /** POST: elimina una comida. */
    public function deleteItem(): void
    {
        $id = $this->intParam();
        $this->plans->deleteMeal($id, $this->intParam('item_id'));
        flash('success', 'Comida eliminada.');
        $this->redirect('diet', 'show', ['id' => $id]);
    }
}
