<?php

declare(strict_types=1);

/**
 * Global helper functions, loaded by Composer ("files" in composer.json),
 * so they are available everywhere, including templates.
 */

if (!function_exists('e')) {
    /**
     * Escapes a value for safe output in HTML (XSS protection).
     *
     * <script> becomes &lt;script&gt;, quotes are escaped too, so the value
     * is also safe inside attributes: <input value="<?= e($x) ?>">
     */
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('format_date')) {
    /** "2026-12-31" -> "31.12.2026." (Serbian date format) */
    function format_date(?string $date): string
    {
        return $date === null || $date === '' ? '' : date('d.m.Y.', strtotime($date));
    }
}

if (!function_exists('format_money')) {
    /** "1500000.00" -> "1.500.000,00 RSD", or a dash when the budget is not set. */
    function format_money(string|int|float|null $amount): string
    {
        return $amount === null || $amount === '' ? '—' : number_format((float) $amount, 2, ',', '.') . ' RSD';
    }
}

if (!function_exists('tender_badge')) {
    /** Bootstrap badge with the tender status: Otvoren, Istekao (deadline passed) or Zatvoren. */
    function tender_badge(array $tender): string
    {
        [$label, $color] = match (true) {
            $tender['status'] === 'closed'                => ['Zatvoren', 'secondary'],
            \App\Policies\TenderPolicy::isActive($tender) => ['Otvoren', 'success'],
            default                                       => ['Istekao', 'warning'],
        };

        return '<span class="badge text-bg-' . $color . '">' . $label . '</span>';
    }
}

if (!function_exists('field_class')) {
    /** Bootstrap CSS class for an input: adds a red border when the field has an error. */
    function field_class(array $errors, string $field, string $base = 'form-control'): string
    {
        return isset($errors[$field]) ? $base . ' is-invalid' : $base;
    }
}

if (!function_exists('field_error')) {
    /** The error message shown under an input, or nothing if the field is valid. */
    function field_error(array $errors, string $field): string
    {
        return isset($errors[$field])
            ? '<div class="invalid-feedback">' . e($errors[$field]) . '</div>'
            : '';
    }
}
