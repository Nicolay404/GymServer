<?php

/**
 * Modelo de Plan de alimentación semanal (Módulo 4) - SERVIDOR
 * Contiene datos de salud (sensibles): solo se guardan con consentimiento explícito.
 */

require_once __DIR__ . '/BaseModel.php';

class DietPlan extends BaseModel
{
    protected string $table = 'diet_plans';
    protected array $fillable = [
        'member_id', 'instructor_id', 'name', 'goal', 'daily_calories', 'week_start', 'status',
        'health_consent', 'health_consent_date',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll(
            'SELECT d.*, m.name AS member_name, i.name AS instructor_name,
                    (SELECT COUNT(*) FROM diet_meals x WHERE x.diet_plan_id = d.id) AS meal_count
               FROM diet_plans d
               JOIN members m ON m.id = d.member_id
               LEFT JOIN instructors i ON i.id = d.instructor_id
              ORDER BY d.week_start DESC, d.id DESC'
        );
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getDetail(int $id)
    {
        return $this->fetchOne(
            'SELECT d.*, m.name AS member_name, i.name AS instructor_name
               FROM diet_plans d JOIN members m ON m.id = d.member_id
               LEFT JOIN instructors i ON i.id = d.instructor_id
              WHERE d.id = :id',
            ['id' => $id]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function meals(int $planId): array
    {
        return $this->fetchAll(
            'SELECT * FROM diet_meals WHERE diet_plan_id = :id ORDER BY day_of_week, id',
            ['id' => $planId]
        );
    }

    /**
     * @param array<string, mixed> $d
     */
    public function addMeal(int $planId, array $d): bool
    {
        return $this->run(
            'INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories, protein_g)
             VALUES (:p, :d, :t, :descr, :c, :pr)
             ON CONFLICT (diet_plan_id, day_of_week, meal_type)
             DO UPDATE SET description = EXCLUDED.description, calories = EXCLUDED.calories,
                           protein_g = EXCLUDED.protein_g',
            [
                'p' => $planId, 'd' => $d['day_of_week'], 't' => $d['meal_type'],
                'descr' => $d['description'], 'c' => $d['calories'], 'pr' => $d['protein_g'],
            ]
        );
    }

    public function deleteMeal(int $planId, int $mealId): bool
    {
        return $this->run(
            'DELETE FROM diet_meals WHERE id = :id AND diet_plan_id = :p',
            ['id' => $mealId, 'p' => $planId]
        );
    }

    public function weekTaken(int $memberId, string $weekStart, ?int $excludeId): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM diet_plans WHERE member_id = :m AND week_start = :w AND id <> :x',
            ['m' => $memberId, 'w' => $weekStart, 'x' => $excludeId ?? 0]
        ) > 0;
    }
}
