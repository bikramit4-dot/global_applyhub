<?php

declare(strict_types=1);

namespace ApplyHub\Core;

/**
 * Small rule-based validator.
 *
 *   $v = Validator::make($_POST, [
 *       'full_name' => 'required|max:120',
 *       'email'     => 'required|email|max:190',
 *       'phone'     => 'nullable|max:40',
 *   ], ['full_name' => 'Full name']);
 *
 *   if ($v->fails()) { ... $v->errors(); }
 *   $data = $v->validated();
 */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];

    /** @var array<string,mixed> */
    private array $data;

    /** @var array<string,string> */
    private array $labels;

    /**
     * @param array<string,mixed> $data
     * @param array<string,string|array<int,string>> $rules
     * @param array<string,string> $labels
     */
    private function __construct(array $data, array $rules, array $labels = [])
    {
        $this->data = $data;
        $this->labels = $labels;

        foreach ($rules as $field => $fieldRules) {
            $ruleList = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $this->apply($field, $ruleList);
        }
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,string|array<int,string>> $rules
     * @param array<string,string> $labels
     */
    public static function make(array $data, array $rules, array $labels = []): self
    {
        return new self($data, $rules, $labels);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string,string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors === [] ? null : (string) reset($this->errors);
    }

    /**
     * Values for fields that have at least one rule, trimmed.
     *
     * @return array<string,mixed>
     */
    public function validated(): array
    {
        return $this->data;
    }

    /**
     * @param array<int,string> $rules
     */
    private function apply(string $field, array $rules): void
    {
        $value = $this->data[$field] ?? null;
        $isString = is_string($value);
        $trimmed = $isString ? trim($value) : $value;
        $this->data[$field] = $trimmed;

        $nullable = in_array('nullable', $rules, true) || in_array('sometimes', $rules, true);
        $isEmpty = $trimmed === null || $trimmed === '' || $trimmed === [];

        if ($isEmpty) {
            if (in_array('required', $rules, true)) {
                $this->addError($field, 'is required.');
            }
            return;
        }

        foreach ($rules as $rule) {
            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
            $string = is_string($trimmed) ? $trimmed : (string) $trimmed;

            switch ($name) {
                case 'required':
                case 'nullable':
                case 'sometimes':
                    break;

                case 'email':
                    if (!filter_var($string, FILTER_VALIDATE_EMAIL)) {
                        $this->addError($field, 'must be a valid email address.');
                    }
                    break;

                case 'url':
                    if (!filter_var($string, FILTER_VALIDATE_URL)) {
                        $this->addError($field, 'must be a valid URL starting with http:// or https://.');
                    }
                    break;

                case 'numeric':
                    if (!is_numeric($string)) {
                        $this->addError($field, 'must be a number.');
                    }
                    break;

                case 'integer':
                    if (filter_var($string, FILTER_VALIDATE_INT) === false) {
                        $this->addError($field, 'must be a whole number.');
                    }
                    break;

                case 'min':
                    $min = (int) $param;
                    // Numeric comparison only when the field is declared numeric;
                    // otherwise treat the limit as a character count.
                    if (in_array('numeric', $rules, true) || in_array('integer', $rules, true)) {
                        if ((float) $string < $min) {
                            $this->addError($field, "must be at least {$min}.");
                        }
                    } elseif (mb_strlen($string) < $min) {
                        $this->addError($field, "must be at least {$min} characters.");
                    }
                    break;

                case 'max':
                    $max = (int) $param;
                    if (in_array('numeric', $rules, true) || in_array('integer', $rules, true)) {
                        if ((float) $string > $max) {
                            $this->addError($field, "must not be greater than {$max}.");
                        }
                    } elseif (mb_strlen($string) > $max) {
                        $this->addError($field, "must not be longer than {$max} characters.");
                    }
                    break;

                case 'in':
                    $allowed = array_map('trim', explode(',', (string) $param));
                    if (!in_array($string, $allowed, true)) {
                        $this->addError($field, 'has an invalid selection.');
                    }
                    break;

                case 'date':
                    $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $string);
                    if (!$parsed || $parsed->format('Y-m-d') !== $string) {
                        $this->addError($field, 'must be a valid date (YYYY-MM-DD).');
                    }
                    break;

                case 'confirmed':
                    $other = $this->data[$field . '_confirmation'] ?? null;
                    if ((string) $other !== $string) {
                        $this->addError($field, 'confirmation does not match.');
                    }
                    break;

                case 'same':
                    if ((string) ($this->data[(string) $param] ?? '') !== $string) {
                        $this->addError($field, 'does not match ' . $this->label((string) $param) . '.');
                    }
                    break;

                case 'regex':
                    if (!preg_match('/' . str_replace('/', '\/', (string) $param) . '/', $string)) {
                        $this->addError($field, 'has an invalid format.');
                    }
                    break;

                case 'alpha_dash':
                    if (!preg_match('/^[A-Za-z0-9_-]+$/', $string)) {
                        $this->addError($field, 'may only contain letters, numbers, dashes and underscores.');
                    }
                    break;

                case 'min_length':
                    if (mb_strlen($string) < (int) $param) {
                        $this->addError($field, 'is too short.');
                    }
                    break;

                default:
                    // Unknown rule: fail loudly in development, ignore in production.
                    if (filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN)) {
                        $this->addError($field, "uses an unknown validation rule '{$name}'.");
                    }
                    break;
            }
        }
    }

    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $this->label($field) . ' ' . $message;
        }
    }

    private function label(string $field): string
    {
        return $this->labels[$field] ?? ucfirst(str_replace(['_', '-'], ' ', $field));
    }
}
