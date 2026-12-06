<?php

namespace Kestrel\Language;

/**
 * Kestrel Validation — automatic form validation from rules().
 * 
 * In your component:
 * 
 *   public function rules(): array
 *   {
 *       return [
 *           'email' => 'required|email',
 *           'password' => 'required|min:8',
 *           'age' => 'numeric|min:18',
 *       ];
 *   }
 * 
 * Then in template:
 *   <input @model="email">
 *   <error field="email" />
 * 
 * The runtime validates automatically on submit.
 * Errors are available as $errors in the template.
 */
class Validation
{
    /** Validation errors: [field => [message, ...]] */
    private array $errors = [];

    /** Data being validated */
    private array $data = [];

    /** Custom error messages */
    private array $messages = [];

    /**
     * Set the data to validate.
     */
    public function withData(array $data): self
    {
        $this->data = $data;
        return $this;
    }

    /**
     * Set custom error messages.
     */
    public function withMessages(array $messages): self
    {
        $this->messages = $messages;
        return $this;
    }

    /**
     * Validate data against rules.
     * 
     * @param array $rules ['field' => 'rule1|rule2:param', ...]
     * @return bool True if validation passes
     */
    public function validate(array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $this->data[$field] ?? null;
            $ruleList = explode('|', $ruleString);

            foreach ($ruleList as $ruleDef) {
                $parts = explode(':', $ruleDef, 2);
                $rule = $parts[0];
                $param = $parts[1] ?? null;

                $error = $this->applyRule($field, $value, $rule, $param);
                if ($error !== null) {
                    $this->errors[$field][] = $error;
                }
            }
        }

        return empty($this->errors);
    }

    /**
     * Apply a single validation rule.
     */
    private function applyRule(string $field, mixed $value, string $rule, ?string $param): ?string
    {
        // Custom message or default
        $message = $this->messages["{$field}.{$rule}"] ?? $this->messages[$field] ?? null;

        return match ($rule) {
            'required' => $this->required($field, $value, $message),
            'email' => $this->email($field, $value, $message),
            'min' => $this->min($field, $value, $param, $message),
            'max' => $this->max($field, $value, $param, $message),
            'numeric' => $this->numeric($field, $value, $message),
            'string' => $this->stringType($field, $value, $message),
            'boolean' => $this->booleanType($field, $value, $message),
            'array' => $this->arrayType($field, $value, $message),
            'url' => $this->url($field, $value, $message),
            'alpha' => $this->alpha($field, $value, $message),
            'alpha_num' => $this->alphaNum($field, $value, $message),
            'confirmed' => $this->confirmed($field, $value, $message),
            'in' => $this->inList($field, $value, $param, $message),
            'not_in' => $this->notInList($field, $value, $param, $message),
            'date' => $this->date($field, $value, $message),
            'regex' => $this->regex($field, $value, $param, $message),
            default => null, // Unknown rules pass through
        };
    }

    private function required(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            return $msg ?? "{$field} is required.";
        }
        return null;
    }

    private function email(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return $msg ?? "{$field} must be a valid email.";
        }
        return null;
    }

    private function min(string $field, mixed $value, ?string $param, ?string $msg): ?string
    {
        if ($value === null || $value === '') return null;
        $min = (int)$param;
        // Numeric values (including numeric strings) compare numerically first
        if (is_numeric($value)) {
            if ((float)$value < $min) {
                return $msg ?? "{$field} must be at least {$min}.";
            }
            return null;
        }
        if (is_string($value) && strlen($value) < $min) {
            return $msg ?? "{$field} must be at least {$min} characters.";
        }
        if (is_array($value) && count($value) < $min) {
            return $msg ?? "{$field} must have at least {$min} items.";
        }
        return null;
    }

    private function max(string $field, mixed $value, ?string $param, ?string $msg): ?string
    {
        if ($value === null || $value === '') return null;
        $max = (int)$param;
        // Numeric values (including numeric strings) compare numerically first
        if (is_numeric($value)) {
            if ((float)$value > $max) {
                return $msg ?? "{$field} must not exceed {$max}.";
            }
            return null;
        }
        if (is_string($value) && strlen($value) > $max) {
            return $msg ?? "{$field} must not exceed {$max} characters.";
        }
        if (is_array($value) && count($value) > $max) {
            return $msg ?? "{$field} must not exceed {$max} items.";
        }
        return null;
    }

    private function numeric(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && $value !== '' && !is_numeric($value)) {
            return $msg ?? "{$field} must be a number.";
        }
        return null;
    }

    private function stringType(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && !is_string($value)) {
            return $msg ?? "{$field} must be a string.";
        }
        return null;
    }

    private function booleanType(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && !is_bool($value)) {
            return $msg ?? "{$field} must be true or false.";
        }
        return null;
    }

    private function arrayType(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && !is_array($value)) {
            return $msg ?? "{$field} must be an array.";
        }
        return null;
    }

    private function url(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
            return $msg ?? "{$field} must be a valid URL.";
        }
        return null;
    }

    private function alpha(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && $value !== '' && !ctype_alpha(str_replace(' ', '', $value))) {
            return $msg ?? "{$field} may only contain letters.";
        }
        return null;
    }

    private function alphaNum(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && $value !== '' && !ctype_alnum(str_replace(' ', '', $value))) {
            return $msg ?? "{$field} may only contain letters and numbers.";
        }
        return null;
    }

    private function confirmed(string $field, mixed $value, ?string $msg): ?string
    {
        $confirmation = $this->data["{$field}_confirmation"] ?? null;
        if ($value !== null && $value !== $confirmation) {
            return $msg ?? "{$field} confirmation does not match.";
        }
        return null;
    }

    private function inList(string $field, mixed $value, ?string $param, ?string $msg): ?string
    {
        if ($value === null || $value === '') return null;
        $list = explode(',', $param ?? '');
        if (!in_array((string)$value, $list, true)) {
            return $msg ?? "{$field} must be one of: " . implode(', ', $list) . ".";
        }
        return null;
    }

    private function notInList(string $field, mixed $value, ?string $param, ?string $msg): ?string
    {
        if ($value === null || $value === '') return null;
        $list = explode(',', $param ?? '');
        if (in_array((string)$value, $list, true)) {
            return $msg ?? "{$field} must not be one of: " . implode(', ', $list) . ".";
        }
        return null;
    }

    private function date(string $field, mixed $value, ?string $msg): ?string
    {
        if ($value !== null && $value !== '' && !strtotime($value)) {
            return $msg ?? "{$field} must be a valid date.";
        }
        return null;
    }

    private function regex(string $field, mixed $value, ?string $param, ?string $msg): ?string
    {
        if ($value === null || $value === '') return null;
        if (!preg_match("/{$param}/", (string)$value)) {
            return $msg ?? "{$field} format is invalid.";
        }
        return null;
    }

    /**
     * Get all validation errors.
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Get errors for a specific field.
     */
    public function fieldErrors(string $field): array
    {
        return $this->errors[$field] ?? [];
    }

    /**
     * Get the first error for a field.
     */
    public function firstError(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    /**
     * Check if a field has errors.
     */
    public function hasErrors(string $field = null): bool
    {
        if ($field) return !empty($this->errors[$field]);
        return !empty($this->errors);
    }

    /**
     * Clear all errors.
     */
    public function clear(): void
    {
        $this->errors = [];
    }
}
