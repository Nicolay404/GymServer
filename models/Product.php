<?php

/**
 * Modelo de Producto (Módulo 6) - SERVIDOR
 */

require_once __DIR__ . '/BaseModel.php';

class Product extends BaseModel
{
    protected string $table = 'products';
    protected array $fillable = [
        'sku', 'name', 'category', 'brand', 'price', 'cost', 'stock', 'min_stock', 'expiration_date', 'status',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll(
            "SELECT p.*,
                    CASE WHEN p.expiration_date < CURRENT_DATE THEN 'Vencido'
                         WHEN p.stock = 0 THEN 'Agotado'
                         WHEN p.stock <= p.min_stock THEN 'Reponer'
                         ELSE NULL END AS stock_alert,
                    COALESCE((SELECT SUM(s.quantity) FROM product_sales s WHERE s.product_id = p.id), 0) AS sold
               FROM products p
              ORDER BY p.status, p.name"
        );
    }

    /**
     * Venta: descuenta stock de forma atómica y registra la venta.
     * Devuelve null si fue exitosa o el motivo del rechazo.
     */
    public function sell(int $productId, int $qty, ?int $memberId): ?string
    {
        $this->db->beginTransaction();
        try {
            $p = $this->fetchOne('SELECT * FROM products WHERE id = :id FOR UPDATE', ['id' => $productId]);
            if (!$p || $p['status'] !== 'active') {
                $this->db->rollBack();
                return 'Producto no disponible.';
            }
            if (!empty($p['expiration_date']) && $p['expiration_date'] < date('Y-m-d')) {
                $this->db->rollBack();
                return 'Producto vencido: no se puede vender.';
            }
            if ((int) $p['stock'] < $qty) {
                $this->db->rollBack();
                return 'Stock insuficiente (disponible: ' . (int) $p['stock'] . ').';
            }
            $this->run('UPDATE products SET stock = stock - :q WHERE id = :id', ['q' => $qty, 'id' => $productId]);
            $this->run(
                'INSERT INTO product_sales (product_id, member_id, quantity, unit_price, total)
                 VALUES (:p, :m, :q, :u, :t)',
                [
                    'p' => $productId, 'm' => $memberId, 'q' => $qty,
                    'u' => $p['price'], 't' => round((float) $p['price'] * $qty, 2),
                ]
            );
            $this->db->commit();
            return null;
        } catch (Throwable $t) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($t->getMessage());
            return 'No se pudo registrar la venta.';
        }
    }
}
