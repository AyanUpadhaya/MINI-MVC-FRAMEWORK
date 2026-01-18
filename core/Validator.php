<?php

namespace Core;

/**
 * Validator Class
 * Input validation with common rules
 */
class Validator
{
    protected array $data;
    protected array $rules;
    protected array $errors = [];
    protected array $validated = [];
    
    protected array $messages = [
        'required' => 'The :field field is required.',
        'email' => 'The :field must be a valid email address.',
        'min' => 'The :field must be at least :param characters.',
        'max' => 'The :field must not exceed :param characters.',
        'numeric' => 'The :field must be a number.',
        'integer' => 'The :field must be an integer.',
        'alpha' => 'The :field must only contain letters.',
        'alphanumeric' => 'The :field must only contain letters and numbers.',
        'url' => 'The :field must be a valid URL.',
        'confirmed' => 'The :field confirmation does not match.',
        'unique' => 'The :field has already been taken.',
        'exists' => 'The selected :field is invalid.',
        'in' => 'The selected :field is invalid.',
        'regex' => 'The :field format is invalid.',
        'date' => 'The :field must be a valid date.',
        'before' => 'The :field must be a date before :param.',
        'after' => 'The :field must be a date after :param.',
    ];
    
    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
    }
    
    /**
     * Run validation
     */
    public function validate(): bool
    {
        foreach ($this->rules as $field => $rules) {
            $rulesArray = is_string($rules) ? explode('|', $rules) : $rules;
            $value = $this->data[$field] ?? null;
            
            foreach ($rulesArray as $rule) {
                $this->applyRule($field, $value, $rule);
            }
            
            if (!isset($this->errors[$field])) {
                $this->validated[$field] = $value;
            }
        }
        
        return empty($this->errors);
    }
    
    /**
     * Apply a validation rule
     */
    protected function applyRule(string $field, mixed $value, string $rule): void
    {
        $params = [];
        
        if (str_contains($rule, ':')) {
            [$rule, $paramString] = explode(':', $rule, 2);
            $params = explode(',', $paramString);
        }
        
        $method = 'validate' . ucfirst($rule);
        
        if (method_exists($this, $method)) {
            if (!$this->$method($value, $params, $field)) {
                $this->addError($field, $rule, $params);
            }
        }
    }
    
    /**
     * Add validation error
     */
    protected function addError(string $field, string $rule, array $params = []): void
    {
        $message = $this->messages[$rule] ?? "The :field field is invalid.";
        $message = str_replace(':field', $this->formatFieldName($field), $message);
        $message = str_replace(':param', $params[0] ?? '', $message);
        
        $this->errors[$field][] = $message;
    }
    
    /**
     * Format field name for error messages
     */
    protected function formatFieldName(string $field): string
    {
        return str_replace(['_', '-'], ' ', $field);
    }
    
    /**
     * Get validation errors
     */
    public function errors(): array
    {
        return $this->errors;
    }
    
    /**
     * Get first error for a field
     */
    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }
    
    /**
     * Get validated data
     */
    public function validated(): array
    {
        return $this->validated;
    }
    
    // Validation Rules
    
    protected function validateRequired(mixed $value): bool
    {
        if (is_null($value)) return false;
        if (is_string($value) && trim($value) === '') return false;
        if (is_array($value) && empty($value)) return false;
        return true;
    }
    
    protected function validateEmail(mixed $value): bool
    {
        if (empty($value)) return true;
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    protected function validateMin(mixed $value, array $params): bool
    {
        if (empty($value)) return true;
        $min = (int) ($params[0] ?? 0);
        
        if (is_numeric($value)) {
            return $value >= $min;
        }
        
        return strlen($value) >= $min;
    }
    
    protected function validateMax(mixed $value, array $params): bool
    {
        if (empty($value)) return true;
        $max = (int) ($params[0] ?? 0);
        
        if (is_numeric($value)) {
            return $value <= $max;
        }
        
        return strlen($value) <= $max;
    }
    
    protected function validateNumeric(mixed $value): bool
    {
        if (empty($value)) return true;
        return is_numeric($value);
    }
    
    protected function validateInteger(mixed $value): bool
    {
        if (empty($value)) return true;
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }
    
    protected function validateAlpha(mixed $value): bool
    {
        if (empty($value)) return true;
        return preg_match('/^[a-zA-Z]+$/', $value);
    }
    
    protected function validateAlphanumeric(mixed $value): bool
    {
        if (empty($value)) return true;
        return preg_match('/^[a-zA-Z0-9]+$/', $value);
    }
    
    protected function validateUrl(mixed $value): bool
    {
        if (empty($value)) return true;
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
    
    protected function validateConfirmed(mixed $value, array $params, string $field): bool
    {
        $confirmField = $field . '_confirmation';
        return $value === ($this->data[$confirmField] ?? null);
    }
    
    protected function validateIn(mixed $value, array $params): bool
    {
        if (empty($value)) return true;
        return in_array($value, $params);
    }
    
    protected function validateRegex(mixed $value, array $params): bool
    {
        if (empty($value)) return true;
        return preg_match($params[0] ?? '', $value);
    }
    
    protected function validateDate(mixed $value): bool
    {
        if (empty($value)) return true;
        return strtotime($value) !== false;
    }
    
    protected function validateBefore(mixed $value, array $params): bool
    {
        if (empty($value)) return true;
        return strtotime($value) < strtotime($params[0] ?? 'now');
    }
    
    protected function validateAfter(mixed $value, array $params): bool
    {
        if (empty($value)) return true;
        return strtotime($value) > strtotime($params[0] ?? 'now');
    }
    
    protected function validateUnique(mixed $value, array $params, string $field): bool
    {
        if (empty($value)) return true;
        
        $table = $params[0] ?? '';
        $column = $params[1] ?? $field;
        $exceptId = $params[2] ?? null;
        
        $sql = "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = :value";
        $bindings = ['value' => $value];
        
        if ($exceptId) {
            $sql .= " AND id != :id";
            $bindings['id'] = $exceptId;
        }
        
        $result = Application::$app->db->fetch($sql, $bindings);
        return ($result['count'] ?? 0) == 0;
    }
    
    protected function validateExists(mixed $value, array $params, string $field): bool
    {
        if (empty($value)) return true;
        
        $table = $params[0] ?? '';
        $column = $params[1] ?? $field;
        
        $sql = "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = :value";
        $result = Application::$app->db->fetch($sql, ['value' => $value]);
        
        return ($result['count'] ?? 0) > 0;
    }
}
