<?php

/**
 * Controlador de Pagos (SERVIDOR)
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Lookup.php';

class PaymentController extends CrudController
{
    private Payment $payments;

    public function __construct()
    {
        $this->payments = new Payment();
    }

    protected function model(): BaseModel
    {
        return $this->payments;
    }

    protected function key(): string
    {
        return 'payment';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Pagos',
            'singular' => 'Pago',
            'number' => '06',
            'subtitle' => 'Cobros de membresías. Cada pago extiende la vigencia del miembro.',
        ];
    }

    protected function fields(): array
    {
        $types = [];
        $prices = [];
        foreach ($this->payments->getMembershipTypes() as $t) {
            $types[(string) $t['id']] = $t['name'] . ' · ' . money($t['price']) . ' · ' . $t['duration_days'] . ' días';
            $prices[(string) $t['id']] = number_format((float) $t['price'], 2, '.', '');
        }
        return [
            ['name' => 'member_id', 'label' => 'Miembro', 'type' => 'select', 'required' => true,
                'options' => (new Lookup())->members(), 'list' => true, 'list_key' => 'member_name'],
            ['name' => 'membership_type_id', 'label' => 'Plan', 'type' => 'select', 'required' => true,
                'options' => $types, 'option_data' => $prices, 'list' => true, 'list_key' => 'membership_type_name'],
            ['name' => 'amount', 'label' => 'Monto (USD)', 'type' => 'money', 'required' => true, 'min' => 0,
                'step' => '0.01', 'list' => true, 'format' => 'money'],
            ['name' => 'payment_date', 'label' => 'Fecha de pago', 'type' => 'date', 'required' => true,
                'default' => date('Y-m-d'), 'list' => true, 'format' => 'date'],
            ['name' => 'valid_until', 'label' => 'Cubre hasta', 'form' => false, 'list' => true, 'format' => 'date'],
            ['name' => 'payment_method', 'label' => 'Método', 'type' => 'select', 'required' => true,
                'default' => 'cash',
                'options' => ['cash' => 'Efectivo', 'card' => 'Tarjeta', 'transfer' => 'Transferencia'],
                'list' => true, 'format' => 'option'],
            ['name' => 'notes', 'label' => 'Notas', 'type' => 'textarea', 'maxlength' => 500],
        ];
    }

    protected function summary(array $rows): array
    {
        $month = date('Y-m');
        $total = 0.0;
        foreach ($rows as $r) {
            if (strpos((string) $r['payment_date'], $month) === 0) {
                $total += (float) $r['amount'];
            }
        }
        return [
            ['label' => 'Cobrado este mes', 'value' => money($total), 'tone' => 'accent'],
            ['label' => 'Pagos registrados', 'value' => (string) count($rows), 'tone' => ''],
        ];
    }
}
