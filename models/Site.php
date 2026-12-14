<?php

/**
 * Datos públicos del sitio comercial (SERVIDOR).
 * Solo expone información comercial: nunca datos personales de miembros.
 */

require_once __DIR__ . '/BaseModel.php';

class Site extends BaseModel
{
    protected string $table = 'services';

    /**
     * @return array<string, int>
     */
    public function stats(): array
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM members WHERE status = 'active') AS members,
                (SELECT COUNT(*) FROM classes) AS classes,
                (SELECT COUNT(*) FROM instructors WHERE status = 'active') AS coaches,
                (SELECT COUNT(*) FROM access_logs WHERE access_granted AND check_out IS NULL
                    AND check_in::DATE = CURRENT_DATE) AS inside_now,
                (SELECT COUNT(*) FROM access_logs WHERE access_granted AND check_in::DATE = CURRENT_DATE) AS today"
        );
        return array_map('intval', $row ?: []);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function services(): array
    {
        return $this->fetchAll(
            "SELECT s.name, s.category, s.price, s.duration_minutes, s.description, i.name AS coach
               FROM services s LEFT JOIN instructors i ON i.id = s.instructor_id
              WHERE s.status = 'active' ORDER BY s.category, s.name"
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function classes(): array
    {
        return $this->fetchAll(
            'SELECT name, instructor, schedule_time, schedule_days, capacity, description
               FROM classes ORDER BY schedule_time'
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function plans(): array
    {
        return $this->fetchAll('SELECT name, price, duration_days, description FROM membership_types ORDER BY price');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function products(): array
    {
        return $this->fetchAll(
            "SELECT p.sku, p.name, p.category, p.brand, p.price, p.stock,
                    COALESCE((SELECT SUM(quantity) FROM product_sales s WHERE s.product_id = p.id), 0) AS sold
               FROM products p
              WHERE p.status = 'active' AND (p.expiration_date IS NULL OR p.expiration_date >= CURRENT_DATE)
              ORDER BY sold DESC, p.name LIMIT 6"
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function coaches(): array
    {
        return $this->fetchAll(
            "SELECT name, specialization, hire_date FROM instructors WHERE status = 'active' ORDER BY hire_date"
        );
    }

    /**
     * @return array<int, int> [hora => accesos hoy]
     */
    public function hourly(): array
    {
        $out = array_fill_keys(range(6, 22), 0);
        foreach (
            $this->fetchAll(
                'SELECT EXTRACT(HOUR FROM check_in)::INT AS h, COUNT(*) AS c FROM access_logs
                  WHERE access_granted AND check_in::DATE = CURRENT_DATE GROUP BY 1'
            ) as $r
        ) {
            if (isset($out[(int) $r['h']])) {
                $out[(int) $r['h']] = (int) $r['c'];
            }
        }
        return $out;
    }

    /**
     * Distribución habitual por hora (últimos 30 días) cuando hoy aún no hay ingresos.
     *
     * @return array<int, int> [hora => accesos]
     */
    public function hourlyTypical(): array
    {
        $out = array_fill_keys(range(6, 22), 0);
        foreach (
            $this->fetchAll(
                "SELECT EXTRACT(HOUR FROM check_in)::INT AS h, COUNT(*) AS c FROM access_logs
                  WHERE access_granted AND check_in >= CURRENT_DATE - INTERVAL '30 days' GROUP BY 1"
            ) as $r
        ) {
            if (isset($out[(int) $r['h']])) {
                $out[(int) $r['h']] = (int) $r['c'];
            }
        }
        return $out;
    }
}
