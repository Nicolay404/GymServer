#!/usr/bin/env bash
# CS-005: 20 ventas simultáneas de la última unidad. Crea y borra la base forja_pruebas.
set -euo pipefail
db() { docker exec -i forja-db sh -c 'psql -q -t -A -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" "$@"' psql "$@"; }
db -d postgres -c "DROP DATABASE IF EXISTS forja_pruebas"
db -d postgres -c "CREATE DATABASE forja_pruebas"
db -d forja_pruebas < database/schema.sql > /dev/null
id=$(db -d forja_pruebas -c "INSERT INTO products (sku,name,category,price,cost,stock) VALUES ('PRUEBA-1','Prueba','supplement',2,1,1) RETURNING id" | head -n1)
docker exec -i forja-servidor sh -c 'cat > /tmp/venta.php' < tests/venta_concurrente.php
out=$(docker exec -e DB_NAME=forja_pruebas forja-servidor sh -c "for i in \$(seq 20); do php /tmp/venta.php $id & done; wait")
stock=$(db -d forja_pruebas -c "SELECT stock FROM products WHERE id=$id")
db -d postgres -c "DROP DATABASE forja_pruebas"
ok=$(grep -c '^VENDIDO' <<< "$out")
echo "vendidas=$ok rechazadas=$((20 - ok)) stock_final=$stock"
test "$ok" = 1 && test "$stock" = 0
