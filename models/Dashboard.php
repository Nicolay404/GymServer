<?php

/**
 * Modelo del Dashboard (SERVIDOR)
 * Solo consultas agregadas (COUNT/SUM) para no cargar listas completas.
 */

require_once __DIR__ . '/BaseModel.php';

class Dashboard extends BaseModel
{
    protected string $table = 'members';

    /**
     * @return array<string, mixed>
     */
    public function kpis(): array
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM members WHERE status = 'active') AS active_members,
                (SELECT COUNT(*) FROM members WHERE registration_date >= date_trunc('month', CURRENT_DATE))
                    AS new_members,
                (SELECT COALESCE(SUM(amount), 0) FROM payments
                  WHERE payment_date >= date_trunc('month', CURRENT_DATE)) AS revenue_month,
                (SELECT COALESCE(SUM(amount), 0) FROM payments
                  WHERE payment_date >= date_trunc('month', CURRENT_DATE) - INTERVAL '1 month'
                    AND payment_date < date_trunc('month', CURRENT_DATE)) AS revenue_prev,
                (SELECT COALESCE(SUM(total), 0) FROM product_sales
                  WHERE sale_date >= date_trunc('month', CURRENT_DATE)) AS sales_month,
                (SELECT COUNT(*) FROM access_logs WHERE check_in::DATE = CURRENT_DATE AND access_granted)
                    AS access_today,
                (SELECT COUNT(*) FROM access_logs WHERE check_in::DATE = CURRENT_DATE AND NOT access_granted)
                    AS denied_today,
                (SELECT COUNT(*) FROM access_logs WHERE access_granted AND check_out IS NULL
                    AND check_in::DATE = CURRENT_DATE) AS inside_now"
        );
        return $row ?: [];
    }

    /**
     * Miembros activos cuya membresía vence en los próximos 7 días.
     *
     * @return array<int, array<string, mixed>>
     */
    public function expiringSoon(): array
    {
        return $this->fetchAll(
            "SELECT m.id, m.name, v.valid_until
               FROM members m
               JOIN (SELECT p.member_id, MAX(p.payment_date + mt.duration_days) AS valid_until
                       FROM payments p JOIN membership_types mt ON mt.id = p.membership_type_id
                      GROUP BY p.member_id) v ON v.member_id = m.id
              WHERE m.status = 'active' AND v.valid_until BETWEEN CURRENT_DATE AND CURRENT_DATE + 7
              ORDER BY v.valid_until"
        );
    }

    /**
     * Accesos de hoy por hora (06:00 a 22:00).
     *
     * @return array<int, int> [hora => cantidad]
     */
    public function hourlyToday(): array
    {
        $out = array_fill_keys(range(6, 22), 0);
        $rows = $this->fetchAll(
            'SELECT EXTRACT(HOUR FROM check_in)::INT AS h, COUNT(*) AS c
               FROM access_logs WHERE check_in::DATE = CURRENT_DATE AND access_granted
              GROUP BY 1'
        );
        foreach ($rows as $r) {
            if (isset($out[(int) $r['h']])) {
                $out[(int) $r['h']] = (int) $r['c'];
            }
        }
        return $out;
    }

    /**
     * Distribución habitual por hora (últimos 30 días) cuando hoy aún no hay accesos.
     *
     * @return array<int, int> [hora => cantidad]
     */
    public function hourlyTypical(): array
    {
        $out = array_fill_keys(range(6, 22), 0);
        $rows = $this->fetchAll(
            "SELECT EXTRACT(HOUR FROM check_in)::INT AS h, COUNT(*) AS c
               FROM access_logs WHERE check_in >= CURRENT_DATE - INTERVAL '30 days' AND access_granted
              GROUP BY 1"
        );
        foreach ($rows as $r) {
            if (isset($out[(int) $r['h']])) {
                $out[(int) $r['h']] = (int) $r['c'];
            }
        }
        return $out;
    }

    /**
     * Ingresos diarios de los últimos 30 días (para el sparkline).
     *
     * @return array<int, float>
     */
    public function revenueSeries(): array
    {
        $rows = $this->fetchAll(
            "SELECT d::DATE AS day, COALESCE(SUM(p.amount), 0) AS total
               FROM generate_series(CURRENT_DATE - 29, CURRENT_DATE, INTERVAL '1 day') d
               LEFT JOIN payments p ON p.payment_date = d::DATE
              GROUP BY d ORDER BY d"
        );
        return array_map(fn ($r) => (float) $r['total'], $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function upcomingClasses(): array
    {
        return $this->fetchAll(
            "SELECT name, instructor, schedule_time, schedule_days, capacity
               FROM classes ORDER BY (schedule_time < LOCALTIME), schedule_time LIMIT 4"
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentPayments(): array
    {
        return $this->fetchAll(
            'SELECT p.id, p.amount, p.payment_date, p.payment_method, m.name AS member_name, mt.name AS plan
               FROM payments p JOIN members m ON m.id = p.member_id
               JOIN membership_types mt ON mt.id = p.membership_type_id
              ORDER BY p.payment_date DESC, p.id DESC LIMIT 5'
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lockers(): array
    {
        return $this->fetchAll('SELECT code, status FROM lockers ORDER BY code');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function topProducts(): array
    {
        return $this->fetchAll(
            'SELECT p.name, SUM(s.quantity) AS qty, SUM(s.total) AS total
               FROM product_sales s JOIN products p ON p.id = s.product_id
              GROUP BY p.name ORDER BY total DESC LIMIT 4'
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lowStock(): array
    {
        return $this->fetchAll(
            "SELECT id, name, stock, min_stock FROM products
              WHERE status = 'active' AND stock <= min_stock ORDER BY stock"
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function deniedToday(): array
    {
        return $this->fetchAll(
            'SELECT a.check_in, a.denial_reason, m.name
               FROM access_logs a JOIN members m ON m.id = a.member_id
              WHERE a.check_in::DATE = CURRENT_DATE AND NOT a.access_granted
              ORDER BY a.check_in DESC LIMIT 5'
        );
    }
}
