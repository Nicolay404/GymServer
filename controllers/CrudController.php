<?php

/**
 * Controlador CRUD genérico (SERVIDOR)
 *
 * Cada módulo describe sus campos de forma declarativa (fields()) y este
 * controlador resuelve listar, crear, editar, eliminar y validar.
 * Las vistas reutilizables views/crud/index.php y views/crud/form.php
 * generan el HTML que recibe el CLIENTE.
 *
 * Definición de un campo:
 *  name, label, type (text|email|tel|number|money|date|datetime|time|select|textarea|checkbox),
 *  required, options [valor => etiqueta], min, max, step, maxlength, default, help,
 *  list (mostrar en tabla), format (money|date|datetime|badge|option|bool|mono),
 *  list_key (columna alternativa para la tabla), form (false = solo tabla).
 */

require_once __DIR__ . '/BaseController.php';

abstract class CrudController extends BaseController
{
    abstract protected function model(): BaseModel;

    /** Clave del router (p.ej. 'service'). */
    abstract protected function key(): string;

    /**
     * title, singular, number, subtitle, purpose, hasShow, canEdit
     *
     * @return array<string, mixed>
     */
    abstract protected function meta(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    abstract protected function fields(): array;

    /**
     * Reglas de negocio propias del módulo (además de la validación genérica).
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    protected function businessRules(array $data, ?int $id): array
    {
        return [];
    }

    /**
     * Acciones extra por fila: ['label','url'] o ['label','post','confirm','tone'].
     *
     * @param array<string, mixed> $row
     * @return array<int, array<string, mixed>>
     */
    protected function rowActions(array $row): array
    {
        return [];
    }

    /**
     * Ajustes antes de guardar (p.ej. fechas de consentimiento).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function beforeSave(array $data, ?int $id): array
    {
        return $data;
    }

    /**
     * Hook tras crear (p.ej. cerrar rutinas anteriores).
     *
     * @param array<string, mixed> $data
     */
    protected function afterCreate(int $id, array $data): void
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function listRows(): array
    {
        return $this->model()->getAll();
    }

    /**
     * Resumen opcional encima de la tabla: [['label','value','tone']].
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, string>>
     */
    protected function summary(array $rows): array
    {
        return [];
    }

    // ------------------------------------------------------------
    // Acciones HTTP
    // ------------------------------------------------------------

    /** GET: lista de registros. */
    public function index(): void
    {
        $rows = $this->listRows();
        $this->render('crud/index', [
            'meta' => $this->fullMeta(),
            'fields' => array_values(array_filter($this->fields(), fn ($f) => !empty($f['list']))),
            'rows' => $rows,
            'summary' => $this->summary($rows),
            'rowActions' => fn (array $row) => $this->rowActions($row),
        ]);
    }

    /** GET: formulario de creación. */
    public function create(): void
    {
        $values = [];
        foreach ($this->formFields() as $f) {
            $values[$f['name']] = $f['default'] ?? '';
        }
        $this->showForm($values, [], null);
    }

    /** POST: guarda un nuevo registro. */
    public function store(): void
    {
        $data = $this->collect();
        $errors = $this->validate($data) + $this->businessRules($data, null);

        if (!empty($errors)) {
            $this->showForm($_POST, $errors, null);
            return;
        }

        try {
            $id = $this->model()->create($this->beforeSave($data, null));
            $this->afterCreate($id, $data);
            audit('create', $this->key(), $id);
            flash('success', 'Registro creado correctamente.');
            $this->redirect($this->key(), 'index', ['hl' => $id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->showForm($_POST, ['_form' => $this->dbErrorMessage($e)], null);
        }
    }

    /**
     * Bloquea la edición en módulos que son bitácoras (p.ej. Accesos).
     */
    private function guardEditable(): void
    {
        if (empty($this->fullMeta()['canEdit'])) {
            flash('error', 'Estos registros no se pueden modificar.');
            $this->redirect($this->key());
        }
    }

    /** GET: formulario de edición. */
    public function edit(): void
    {
        $this->guardEditable();
        $id = $this->intParam();
        $row = $id ? $this->model()->getById($id) : false;
        if (!$row) {
            flash('error', 'Registro no encontrado.');
            $this->redirect($this->key());
        }
        $this->showForm($row, [], $id);
    }

    /** POST: actualiza un registro. */
    public function update(): void
    {
        $this->guardEditable();
        $id = $this->intParam();
        if (!$id || !$this->model()->getById($id)) {
            flash('error', 'Registro no encontrado.');
            $this->redirect($this->key());
        }

        $data = $this->collect();
        $errors = $this->validate($data) + $this->businessRules($data, $id);

        if (!empty($errors)) {
            $this->showForm($_POST + ['id' => $id], $errors, $id);
            return;
        }

        try {
            $this->model()->update($id, $this->beforeSave($data, $id));
            audit('update', $this->key(), $id);
            flash('success', 'Cambios guardados.');
            $this->redirect($this->key(), 'index', ['hl' => $id]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->showForm($_POST + ['id' => $id], ['_form' => $this->dbErrorMessage($e)], $id);
        }
    }

    /** POST: elimina un registro (nunca por GET). */
    public function delete(): void
    {
        $id = $this->intParam();
        try {
            if ($id && $this->model()->delete($id)) {
                audit('delete', $this->key(), $id);
                flash('success', 'Registro eliminado.');
            } else {
                flash('error', 'No se pudo eliminar el registro.');
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            flash('error', 'No se puede eliminar: el registro está siendo usado por otros datos.');
        }
        $this->redirect($this->key());
    }

    // ------------------------------------------------------------
    // API REST: mismas reglas y validación que los formularios
    // ------------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public function apiList(): array
    {
        return $this->listRows();
    }

    /** @return array<string, mixed>|false */
    public function apiGet(int $id)
    {
        return $this->model()->getById($id);
    }

    public function apiDelete(int $id): void
    {
        $this->model()->delete($id);
    }

    /** Los módulos con reglas propias en store() no se escriben por la API. */
    public function apiWritable(?int $id): bool
    {
        if ($id !== null) {
            return !empty($this->fullMeta()['canEdit']);
        }
        return (new ReflectionMethod($this, 'store'))->getDeclaringClass()->getName() === self::class;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{0: int, 1: array<string, string>}
     */
    public function apiSave(array $input, ?int $id): array
    {
        $_POST = array_map(fn ($v) => is_bool($v) ? ($v ? '1' : '') : (is_scalar($v) ? (string) $v : ''), $input);
        $data = $this->collect();
        $errors = $this->validate($data) + $this->businessRules($data, $id);
        if ($errors) {
            return [0, $errors];
        }
        if ($id === null) {
            $id = $this->model()->create($this->beforeSave($data, null));
            $this->afterCreate($id, $data);
        } else {
            $this->model()->update($id, $this->beforeSave($data, $id));
        }
        return [$id, []];
    }

    /** @return array<int, array<string, mixed>> */
    public function apiFields(): array
    {
        return $this->formFields();
    }

    // ------------------------------------------------------------
    // Internos
    // ------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    protected function fullMeta(): array
    {
        return array_merge([
            'key' => $this->key(),
            'subtitle' => '',
            'purpose' => '',
            'hasShow' => false,
            'canEdit' => true,
            'number' => '00',
        ], $this->meta());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function formFields(): array
    {
        return array_values(array_filter($this->fields(), fn ($f) => ($f['form'] ?? true) !== false));
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    protected function showForm(array $values, array $errors, ?int $id): void
    {
        // SERVIDOR: datos rechazados -> 422 (ADR CS-005)
        if ($errors) {
            http_response_code(422);
        }
        $this->render('crud/form', [
            'meta' => $this->fullMeta(),
            'fields' => $this->formFields(),
            'values' => $values,
            'errors' => $errors,
            'id' => $id,
        ]);
    }

    /**
     * SERVIDOR: toma del POST solo los campos declarados y normaliza tipos.
     *
     * @return array<string, mixed>
     */
    protected function collect(): array
    {
        $data = [];
        foreach ($this->formFields() as $f) {
            $name = $f['name'];
            $type = $f['type'] ?? 'text';
            if ($type === 'checkbox') {
                $data[$name] = !empty($_POST[$name]);
                continue;
            }
            $raw = $_POST[$name] ?? '';
            $raw = is_string($raw) ? trim($raw) : '';
            $data[$name] = $raw === '' ? null : $raw;
        }
        return $data;
    }

    /**
     * SERVIDOR: validación genérica según la definición de cada campo.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    protected function validate(array $data): array
    {
        $errors = [];
        foreach ($this->formFields() as $f) {
            $name = $f['name'];
            $type = $f['type'] ?? 'text';
            $value = $data[$name] ?? null;
            $label = $f['label'];

            if (!empty($f['required']) && ($value === null || $value === false)) {
                $errors[$name] = $type === 'checkbox'
                    ? 'Debe aceptar para continuar.'
                    : "{$label} es obligatorio.";
                continue;
            }
            if ($value === null || $type === 'checkbox') {
                continue;
            }

            $str = (string) $value;
            if (isset($f['maxlength']) && mb_strlen($str) > (int) $f['maxlength']) {
                $errors[$name] = "Máximo {$f['maxlength']} caracteres.";
            } elseif ($type === 'email' && !filter_var($str, FILTER_VALIDATE_EMAIL)) {
                $errors[$name] = 'El email no es válido.';
            } elseif ($type === 'tel' && !preg_match('/^[0-9+\-\s]{7,20}$/', $str)) {
                $errors[$name] = 'Teléfono no válido.';
            } elseif (in_array($type, ['number', 'money'], true)) {
                if (!is_numeric($str)) {
                    $errors[$name] = "{$label} debe ser numérico.";
                } elseif (isset($f['min']) && (float) $str < (float) $f['min']) {
                    $errors[$name] = "{$label} debe ser al menos {$f['min']}.";
                } elseif (isset($f['max']) && (float) $str > (float) $f['max']) {
                    $errors[$name] = "{$label} no puede superar {$f['max']}.";
                }
            } elseif ($type === 'date' && !$this->isDate($str)) {
                $errors[$name] = 'Fecha no válida.';
            } elseif ($type === 'time' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $str)) {
                $errors[$name] = 'Hora no válida.';
            } elseif ($type === 'select' && !array_key_exists($str, $f['options'] ?? [])) {
                $errors[$name] = 'Seleccione una opción válida.';
            }
        }
        return $errors;
    }

    protected function isDate(string $value): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    protected function dbErrorMessage(PDOException $e): string
    {
        $code = (string) $e->getCode();
        if ($code === '23505') {
            return 'Ya existe un registro con esos datos únicos.';
        }
        if ($code === '23514' || $code === '23503') {
            return 'Los datos no cumplen las reglas de la base de datos.';
        }
        return 'No se pudo guardar. Intente de nuevo.';
    }
}
