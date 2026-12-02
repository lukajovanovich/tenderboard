<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Validates form input against rules written as "rule|rule:param" strings.
 *
 *   $v = Validator::make($_POST, [
 *       'email'    => 'required|email|max:190',
 *       'password' => 'no_trim|required|min:8|confirmed',
 *   ]);
 *   if ($v->fails()) { ... $v->errors() ... }
 *   $data = $v->validated();
 *
 * Rules:
 *   required      value must not be empty
 *   email         valid email address
 *   min:n, max:n  text length in characters (UTF-8 aware)
 *   numeric       a number, e.g. "1500" or "1500.50"
 *   min_value:n   a number greater than or equal to n
 *   max_value:n   a number less than or equal to n
 *   date          a real date in YYYY-MM-DD format
 *   after_today   a date strictly after today
 *   url           http:// or https:// address
 *   in:a,b,c      one of the listed values
 *   confirmed     equals the "<field>_confirmation" field (password repeat)
 *   no_trim       keep leading/trailing spaces (for passwords)
 *
 * A field without "required" that is left empty is valid and skips its other rules.
 */
final class Validator
{
    private const MESSAGES = [
        'required'    => 'Ovo polje je obavezno.',
        'email'       => 'Unesite ispravnu email adresu.',
        'min'         => 'Mora imati najmanje :param karaktera.',
        'max'         => 'Može imati najviše :param karaktera.',
        'numeric'     => 'Unesite broj.',
        'min_value'   => 'Vrednost mora biti najmanje :param.',
        'max_value'   => 'Vrednost može biti najviše :param.',
        'date'        => 'Unesite ispravan datum.',
        'after_today' => 'Datum mora biti posle današnjeg.',
        'url'         => 'Unesite ispravnu adresu sajta, npr. https://firma.rs',
        'in'          => 'Izabrana vrednost nije dozvoljena.',
        'confirmed'   => 'Lozinke se ne poklapaju.',
    ];

    /** @var array<string, string> field => first error message */
    private array $errors = [];

    /** @var array<string, string> field => cleaned value, only for fields that have rules */
    private array $validated = [];

    private readonly DateTimeImmutable $today;

    /**
     * @param array<string, mixed>  $data  usually $_POST
     * @param array<string, string> $rules field => "rule|rule:param"
     * @param DateTimeImmutable|null $today injectable so tests do not depend on the real date
     */
    public function __construct(
        private readonly array $data,
        private readonly array $rules,
        ?DateTimeImmutable $today = null,
    ) {
        $this->today = $today ?? new DateTimeImmutable('today');
        $this->run();
    }

    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Only the fields listed in the rules, trimmed.
     * Extra fields an attacker adds to the form (e.g. "id" or "status") are ignored,
     * which protects against mass assignment.
     *
     * @return array<string, string>
     */
    public function validated(): array
    {
        return $this->validated;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->value($field, trim: !in_array('no_trim', $rules, true));
            $this->validated[$field] = $value;

            if ($value === '') {
                if (in_array('required', $rules, true)) {
                    $this->errors[$field] = self::MESSAGES['required'];
                }
                continue;
            }

            foreach ($rules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

                if ($name === 'required' || $name === 'no_trim') {
                    continue;
                }

                if (!$this->passes($name, $field, $value, $param)) {
                    $this->errors[$field] = str_replace(':param', (string) $param, self::MESSAGES[$name]);
                    break; // one message per field is enough for the user
                }
            }
        }
    }

    private function passes(string $rule, string $field, string $value, ?string $param): bool
    {
        return match ($rule) {
            'email'       => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'min'         => mb_strlen($value) >= (int) $param,
            'max'         => mb_strlen($value) <= (int) $param,
            'numeric'     => is_numeric($value),
            'min_value'   => is_numeric($value) && (float) $value >= (float) $param,
            'max_value'   => is_numeric($value) && (float) $value <= (float) $param,
            'date'        => $this->parseDate($value) !== null,
            'after_today' => ($date = $this->parseDate($value)) !== null && $date > $this->today,
            'url'         => filter_var($value, FILTER_VALIDATE_URL) !== false
                             && preg_match('#^https?://#i', $value) === 1,
            'in'          => in_array($value, explode(',', (string) $param), true),
            'confirmed'   => $value === ($this->data[$field . '_confirmation'] ?? null),
            default       => throw new InvalidArgumentException("Unknown validation rule: {$rule}"),
        };
    }

    /** Reads a field as a string. Arrays (name[]=...) are treated as empty, never as valid input. */
    private function value(string $field, bool $trim): string
    {
        $raw = $this->data[$field] ?? '';

        if (!is_string($raw) && !is_int($raw) && !is_float($raw)) {
            return '';
        }

        return $trim ? trim((string) $raw) : (string) $raw;
    }

    /** Accepts only real dates: "2026-02-30" is rejected, not rolled over to March. */
    private function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
