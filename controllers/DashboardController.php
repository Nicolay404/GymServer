<?php

/**
 * Dashboard (SERVIDOR): resume la operación del día para el CLIENTE.
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Dashboard.php';

class DashboardController extends BaseController
{
    public function index(): void
    {
        $d = new Dashboard();
        $hourly = $d->hourlyToday();
        $hourlyIsTypical = array_sum($hourly) === 0;
        if ($hourlyIsTypical) {
            $typical = $d->hourlyTypical();
            if (array_sum($typical) > 0) {
                $hourly = $typical;
            }
        }
        $this->render('dashboard/index', [
            'kpi' => $d->kpis(),
            'expiring' => $d->expiringSoon(),
            'hourly' => $hourly,
            'hourlyIsTypical' => $hourlyIsTypical,
            'revenue' => $d->revenueSeries(),
            'classes' => $d->upcomingClasses(),
            'payments' => $d->recentPayments(),
            'lockers' => $d->lockers(),
            'top' => $d->topProducts(),
            'lowStock' => $d->lowStock(),
            'denied' => $d->deniedToday(),
        ]);
    }
}
