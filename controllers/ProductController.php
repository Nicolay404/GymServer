<?php

/**
 * Módulo 6: Productos del gimnasio - inventario y venta (SERVIDOR)
 */

require_once __DIR__ . '/CrudController.php';
require_once __DIR__ . '/../models/Product.php';

class ProductController extends CrudController
{
    private Product $products;

    public function __construct()
    {
        $this->products = new Product();
    }

    protected function model(): BaseModel
    {
        return $this->products;
    }

    protected function key(): string
    {
        return 'product';
    }

    protected function meta(): array
    {
        return [
            'title' => 'Productos',
            'singular' => 'Producto',
            'number' => '09',
            'subtitle' => 'Inventario de suplementos, bebidas y accesorios. Venta con control de stock.',
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'sku', 'label' => 'SKU', 'type' => 'text', 'required' => true, 'maxlength' => 30,
                'list' => true, 'format' => 'mono'],
            ['name' => 'name', 'label' => 'Producto', 'type' => 'text', 'required' => true, 'maxlength' => 100,
                'list' => true],
            ['name' => 'category', 'label' => 'Categoría', 'type' => 'select', 'required' => true,
                'options' => ['supplement' => 'Suplemento', 'beverage' => 'Bebida', 'accessory' => 'Accesorio',
                    'apparel' => 'Ropa'], 'list' => true, 'format' => 'option'],
            ['name' => 'brand', 'label' => 'Marca', 'type' => 'text', 'maxlength' => 50],
            ['name' => 'price', 'label' => 'Precio venta', 'type' => 'money', 'required' => true, 'min' => 0,
                'step' => '0.01', 'list' => true, 'format' => 'money'],
            ['name' => 'cost', 'label' => 'Costo', 'type' => 'money', 'min' => 0, 'step' => '0.01'],
            ['name' => 'stock', 'label' => 'Stock', 'type' => 'number', 'required' => true, 'min' => 0,
                'max' => 100000, 'default' => 0, 'list' => true, 'format' => 'mono'],
            ['name' => 'min_stock', 'label' => 'Stock mínimo', 'type' => 'number', 'required' => true, 'min' => 0,
                'max' => 100000, 'default' => 5],
            ['name' => 'expiration_date', 'label' => 'Vence', 'type' => 'date', 'list' => true, 'format' => 'date'],
            ['name' => 'sold', 'label' => 'Vendidos', 'form' => false, 'list' => true, 'format' => 'mono'],
            ['name' => 'stock_alert', 'label' => 'Alerta', 'form' => false, 'list' => true, 'format' => 'alert'],
            ['name' => 'status', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'default' => 'active',
                'options' => ['active' => 'Activo', 'inactive' => 'Inactivo'], 'list' => true, 'format' => 'badge'],
        ];
    }

    protected function businessRules(array $data, ?int $id): array
    {
        $errors = [];
        if (!empty($data['sku']) && $this->products->existsValue('sku', $data['sku'], $id)) {
            $errors['sku'] = 'Ese SKU ya existe.';
        }
        if (
            isset($data['cost'], $data['price'])
            && is_numeric($data['cost']) && is_numeric($data['price'])
            && (float) $data['price'] < (float) $data['cost']
        ) {
            $errors['price'] = 'El precio de venta no puede ser menor que el costo.';
        }
        return $errors;
    }

    protected function rowActions(array $row): array
    {
        if ($row['status'] !== 'active' || (int) $row['stock'] === 0 || $row['stock_alert'] === 'Vencido') {
            return [];
        }
        return [['label' => 'Vender', 'post' => 'sell', 'tone' => 'primary', 'qty' => (int) $row['stock']]];
    }

    protected function summary(array $rows): array
    {
        $value = 0.0;
        $alerts = 0;
        foreach ($rows as $r) {
            $value += (float) $r['price'] * (int) $r['stock'];
            $alerts += $r['stock_alert'] ? 1 : 0;
        }
        return [
            ['label' => 'Valor del inventario', 'value' => money($value), 'tone' => 'accent'],
            ['label' => 'Productos', 'value' => (string) count($rows), 'tone' => ''],
            ['label' => 'Con alerta', 'value' => (string) $alerts, 'tone' => $alerts ? 'warn' : ''],
        ];
    }

    /** POST: vende N unidades (descuenta stock en una transacción). */
    public function sell(): void
    {
        $id = $this->intParam();
        $qty = filter_var(
            $_POST['quantity'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1000]]
        );
        if (!$id || $qty === false) {
            flash('error', 'Cantidad inválida.');
            $this->redirect('product');
            return;
        }
        $error = $this->products->sell($id, (int) $qty, null);
        if ($error === null) {
            audit('sell', 'product', $id);
            flash('success', 'Venta registrada: ' . (int) $qty . ' unidad(es).');
        } else {
            flash('error', $error);
        }
        $this->redirect('product', 'index', ['hl' => $id]);
    }
}
