<?php

/**
 * Prospectos (SERVIDOR): solicitudes de clase de prueba del sitio comercial.
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Lead.php';

class LeadController extends CrudController
{
    private Lead $leads;

    public function __construct()
    {
        $this->leads = new Lead();
    }

    protected function model(): BaseModel
    {
        return $this->leads;
    }

    protected function key(): string
    {
        return 'lead';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Prospectos',
            'singular' => 'Prospecto',
            'number' => '12',
            'subtitle' => 'Solicitudes de clase de prueba recibidas desde el sitio comercial.',
            'purpose' => 'Los datos de contacto se usan solo para coordinar la clase de prueba.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function interests(): array
    {
        return ['general' => 'Entrenamiento general', 'strength' => 'Fuerza / musculación',
            'weight_loss' => 'Bajar de peso', 'classes' => 'Clases grupales', 'nutrition' => 'Nutrición'];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'maxlength' => 100,
                'list' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'maxlength' => 100,
                'list' => true],
            ['name' => 'phone', 'label' => 'Teléfono', 'type' => 'tel', 'maxlength' => 20, 'list' => true],
            ['name' => 'interest', 'label' => 'Interés', 'type' => 'select', 'required' => true,
                'default' => 'general', 'options' => self::interests(), 'list' => true, 'format' => 'option'],
            ['name' => 'created_at', 'label' => 'Recibido', 'form' => false, 'list' => true, 'format' => 'datetime'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'new',
                'options' => ['new' => 'Nuevo', 'contacted' => 'Contactado', 'converted' => 'Convertido',
                    'discarded' => 'Descartado'], 'list' => true, 'format' => 'option'],
            ['name' => 'consent', 'label' => 'La persona aceptó la política de privacidad para ser contactada.',
                'type' => 'checkbox', 'required' => true, 'link' => url('privacy')],
        ];
    }

    protected function beforeSave(array $data, ?int $id): array
    {
        if ($id === null) {
            $data['consent_date'] = date('Y-m-d H:i:s');
        }
        return $data;
    }

    protected function rowActions(array $row): array
    {
        $digits = preg_replace('/\D+/', '', (string) ($row['phone'] ?? '')) ?? '';
        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            $digits = '593' . substr($digits, 1);
        }
        if (strlen($digits) < 10) {
            return [];
        }
        $interests = self::interests();
        $topic = $interests[(string) ($row['interest'] ?? 'general')] ?? 'entrenamiento';
        $text = 'Hola ' . (string) $row['name']
            . ', te escribimos de FORJA Centro de Entrenamiento para coordinar tu clase de prueba gratis ('
            . $topic . '). ¿Qué día y hora te queda mejor?';
        return [[
            'label' => 'WhatsApp ↗',
            'url' => 'https://wa.me/' . $digits . '?text=' . rawurlencode($text),
            'external' => true,
            'tone' => 'secondary',
        ]];
    }

    protected function summary(array $rows): array
    {
        $new = count(array_filter($rows, fn ($r) => $r['status'] === 'new'));
        $conv = count(array_filter($rows, fn ($r) => $r['status'] === 'converted'));
        $rate = count($rows) ? round($conv * 100 / count($rows)) : 0;
        return [
            ['label' => 'Por contactar', 'value' => (string) $new, 'tone' => 'accent'],
            ['label' => 'Conversión', 'value' => $rate . '%', 'tone' => 'ok'],
        ];
    }
}
