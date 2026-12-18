<?php
declare(strict_types=1);

namespace MoyoCare\Core;

final class Validator
{
    /**
     * @param array<string,mixed> $data
     * @param array<string,string> $rules  field => "required|email|max:190|unique:users,email,5"
     * @param array<string,string> $labels field => human label
     * @return array<string,string> first error per field (empty when valid)
     */
    public static function check(array $data, array $rules, array $labels = []): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $value = $data[$field] ?? null;
            $isEmpty = $value === null || $value === '' || $value === [];
            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                if ($name === 'nullable' && $isEmpty) { break; }
                if ($name !== 'required' && $name !== 'accepted' && $isEmpty) { continue; }
                $msg = self::apply($name, $arg, $value, $data, $field, $label);
                if ($msg !== null) {
                    $errors[$field] = $msg;
                    break;
                }
            }
        }
        return $errors;
    }

    private static function apply(string $rule, ?string $arg, mixed $value, array $data, string $field, string $label): ?string
    {
        $str = is_scalar($value) ? (string) $value : '';
        switch ($rule) {
            case 'required':
                return ($value === null || $value === '' || $value === []) ? "{$label} is required." : null;
            case 'accepted':
                return in_array($value, ['1', 1, 'on', 'yes', true], true) ? null : "You must accept {$label}.";
            case 'email':
                return filter_var($str, FILTER_VALIDATE_EMAIL) ? null : "Enter a valid email address.";
            case 'phone':
                return preg_match('/^\+[1-9]\d{7,14}$/', $str) ? null : "Enter a valid phone number, for example 0991 234 567 or +265 991 234 567.";
            case 'min':
                return mb_strlen($str) >= (int) $arg ? null : "{$label} must be at least {$arg} characters.";
            case 'max':
                return mb_strlen($str) <= (int) $arg ? null : "{$label} must be at most {$arg} characters.";
            case 'in':
                return in_array($str, explode(',', (string) $arg), true) ? null : "Choose a valid option for {$label}.";
            case 'date':
                $d = \DateTime::createFromFormat('Y-m-d', $str);
                return ($d && $d->format('Y-m-d') === $str) ? null : "{$label} must be a valid date.";
            case 'past_date':
                return ($str < gmdate('Y-m-d')) ? null : "{$label} must be in the past.";
            case 'confirmed':
                return ($str === (string) ($data[$field . '_confirmation'] ?? '')) ? null : "{$label} confirmation does not match.";
            case 'unique':
                [$table, $column, $ignore] = array_pad(explode(',', (string) $arg), 3, null);
                $sql = "SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?";
                $params = [$str];
                if ($ignore !== null && $ignore !== '') {
                    $sql .= ' AND id <> ?';
                    $params[] = (int) $ignore;
                }
                return Database::value($sql, $params) ? "That {$label} is already registered." : null;
        }
        return null;
    }
}
