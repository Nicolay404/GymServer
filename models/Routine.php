<?php

/**
 * Modelo de Rutina de ejercicios (Módulo 3) - SERVIDOR
 */

require_once __DIR__ . '/BaseModel.php';

class Routine extends BaseModel
{
    protected string $table = 'routines';
    protected array $fillable = [
        'name', 'goal', 'level', 'member_id', 'instructor_id', 'start_date', 'end_date', 'status',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll(
            'SELECT r.*, m.name AS member_name, i.name AS instructor_name,
                    (SELECT COUNT(*) FROM routine_exercises e WHERE e.routine_id = r.id) AS exercise_count
               FROM routines r
               JOIN members m ON m.id = r.member_id
               LEFT JOIN instructors i ON i.id = r.instructor_id
              ORDER BY r.status, r.id DESC'
        );
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getDetail(int $id)
    {
        return $this->fetchOne(
            'SELECT r.*, m.name AS member_name, i.name AS instructor_name
               FROM routines r JOIN members m ON m.id = r.member_id
               LEFT JOIN instructors i ON i.id = r.instructor_id
              WHERE r.id = :id',
            ['id' => $id]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function exercises(int $routineId): array
    {
        return $this->fetchAll(
            'SELECT * FROM routine_exercises WHERE routine_id = :id ORDER BY day_of_week, id',
            ['id' => $routineId]
        );
    }

    /**
     * @param array<string, mixed> $d
     */
    public function addExercise(int $routineId, array $d): bool
    {
        return $this->run(
            'INSERT INTO routine_exercises
                (routine_id, day_of_week, exercise_name, sets, reps, weight_kg, rest_seconds, notes)
             VALUES (:r, :d, :n, :s, :reps, :w, :rest, :notes)',
            [
                'r' => $routineId, 'd' => $d['day_of_week'], 'n' => $d['exercise_name'], 's' => $d['sets'],
                'reps' => $d['reps'], 'w' => $d['weight_kg'], 'rest' => $d['rest_seconds'], 'notes' => $d['notes'],
            ]
        );
    }

    public function deleteExercise(int $routineId, int $exerciseId): bool
    {
        return $this->run(
            'DELETE FROM routine_exercises WHERE id = :id AND routine_id = :r',
            ['id' => $exerciseId, 'r' => $routineId]
        );
    }

    /**
     * Regla: un miembro tiene como máximo una rutina activa.
     */
    public function closeOtherActive(int $memberId, int $keepId): void
    {
        $this->run(
            "UPDATE routines SET status = 'completed', end_date = COALESCE(end_date, CURRENT_DATE)
              WHERE member_id = :m AND id <> :k AND status = 'active'",
            ['m' => $memberId, 'k' => $keepId]
        );
    }

    public function memberIsActive(int $memberId): bool
    {
        return (bool) $this->fetchValue(
            "SELECT COUNT(*) FROM members WHERE id = :id AND status = 'active'",
            ['id' => $memberId]
        );
    }
}
