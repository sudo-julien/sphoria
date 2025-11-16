<?php
declare(strict_types=1);
/**
 * Sphoria – Sistema de Validación Centralizado
 * Proporciona validaciones consistentes para todos los formularios
 */

class FormValidator
{
    private array $errors = [];
    private array $data = [];

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    /**
     * Agregar un error de validación
     */
    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    /**
     * Obtener todos los errores
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Verificar si hay errores
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Validar campo requerido
     */
    public function required(string $field, string $message = null): self
    {
        $value = $this->data[$field] ?? '';
        if (empty(trim($value))) {
            $this->addError($field, $message ?? "El campo {$field} es requerido.");
        }
        return $this;
    }

    /**
     * Validar longitud mínima
     */
    public function min(string $field, int $min, string $message = null): self
    {
        $value = $this->data[$field] ?? '';
        if (strlen(trim($value)) < $min) {
            $this->addError($field, $message ?? "El campo {$field} debe tener al menos {$min} caracteres.");
        }
        return $this;
    }

    /**
     * Validar longitud máxima
     */
    public function max(string $field, int $max, string $message = null): self
    {
        $value = $this->data[$field] ?? '';
        if (strlen(trim($value)) > $max) {
            $this->addError($field, $message ?? "El campo {$field} no puede tener más de {$max} caracteres.");
        }
        return $this;
    }

    /**
     * Validar email
     */
    public function email(string $field, string $message = null): self
    {
        $value = trim($this->data[$field] ?? '');
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, $message ?? "El campo {$field} debe ser un email válido.");
        }
        return $this;
    }

    /**
     * Validar con expresión regular
     */
    public function regex(string $field, string $pattern, string $message = null): self
    {
        $value = trim($this->data[$field] ?? '');
        if (!empty($value) && !preg_match($pattern, $value)) {
            $this->addError($field, $message ?? "El campo {$field} tiene un formato inválido.");
        }
        return $this;
    }

    /**
     * Validar que dos campos coincidan
     */
    public function matches(string $field1, string $field2, string $message = null): self
    {
        $value1 = $this->data[$field1] ?? '';
        $value2 = $this->data[$field2] ?? '';
        if ($value1 !== $value2) {
            $this->addError($field2, $message ?? "Los campos {$field1} y {$field2} deben coincidir.");
        }
        return $this;
    }

    /**
     * Validar que el valor esté en una lista
     */
    public function in(string $field, array $values, string $message = null): self
    {
        $value = $this->data[$field] ?? '';
        if (!in_array($value, $values, true)) {
            $this->addError($field, $message ?? "El campo {$field} debe ser uno de: " . implode(', ', $values));
        }
        return $this;
    }

    /**
     * Validar número entero
     */
    public function integer(string $field, string $message = null): self
    {
        $value = $this->data[$field] ?? '';
        if (!empty($value) && !ctype_digit((string)$value)) {
            $this->addError($field, $message ?? "El campo {$field} debe ser un número entero.");
        }
        return $this;
    }

    /**
     * Validar número decimal
     */
    public function numeric(string $field, string $message = null): self
    {
        $value = $this->data[$field] ?? '';
        if (!empty($value) && !is_numeric($value)) {
            $this->addError($field, $message ?? "El campo {$field} debe ser un número.");
        }
        return $this;
    }

    /**
     * Validar rango numérico
     */
    public function between(string $field, float $min, float $max, string $message = null): self
    {
        $value = (float)($this->data[$field] ?? 0);
        if ($value < $min || $value > $max) {
            $this->addError($field, $message ?? "El campo {$field} debe estar entre {$min} y {$max}.");
        }
        return $this;
    }

    /**
     * Validar URL
     */
    public function url(string $field, string $message = null): self
    {
        $value = trim($this->data[$field] ?? '');
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
            $this->addError($field, $message ?? "El campo {$field} debe ser una URL válida.");
        }
        return $this;
    }

    /**
     * Validar archivo subido
     */
    public function file(string $field, array $allowedTypes = [], int $maxSize = 0, string $message = null): self
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            return $this;
        }

        $file = $_FILES[$field];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->addError($field, $message ?? "Error al subir el archivo {$field}.");
            return $this;
        }

        if (!empty($allowedTypes)) {
            $fileType = mime_content_type($file['tmp_name']);
            if (!in_array($fileType, $allowedTypes)) {
                $this->addError($field, $message ?? "El archivo {$field} debe ser de tipo: " . implode(', ', $allowedTypes));
                return $this;
            }
        }

        if ($maxSize > 0 && $file['size'] > $maxSize) {
            $maxSizeMB = round($maxSize / 1024 / 1024, 1);
            $this->addError($field, $message ?? "El archivo {$field} no puede ser mayor a {$maxSizeMB}MB.");
        }

        return $this;
    }

    /**
     * Validar checkbox marcado
     */
    public function accepted(string $field, string $message = null): self
    {
        $value = $this->data[$field] ?? false;
        if (!$value) {
            $this->addError($field, $message ?? "Debes aceptar {$field}.");
        }
        return $this;
    }

    /**
     * Obtener datos sanitizados
     */
    public function getSanitized(): array
    {
        $sanitized = [];
        foreach ($this->data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = trim($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }
}

/**
 * Helper function para crear un validador
 */
function validator(array $data = []): FormValidator
{
    return new FormValidator($data);
}

/**
 * Sanitizar datos de entrada
 */
function sanitize_input(array $data): array
{
    $sanitized = [];
    foreach ($data as $key => $value) {
        if (is_string($value)) {
            $sanitized[$key] = trim($value);
        } elseif (is_array($value)) {
            $sanitized[$key] = sanitize_input($value);
        } else {
            $sanitized[$key] = $value;
        }
    }
    return $sanitized;
}

/**
 * Escapar datos para output seguro
 */
function escape_output($value): string
{
    if (is_array($value) || is_object($value)) {
        return htmlspecialchars(json_encode($value), ENT_QUOTES, 'UTF-8');
    }
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
