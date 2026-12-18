<?php
declare(strict_types=1);

namespace MoyoCare\Core;

final class Phone
{
    /** Normalise Malawian input (0991..., 265991..., +265991...) to +265 format. */
    public static function normalize(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        $p = preg_replace('/[\s\-\(\)\.]/', '', $raw) ?? '';
        if (str_starts_with($p, '00')) {
            return '+' . substr($p, 2);
        }
        if (str_starts_with($p, '+')) {
            return $p;
        }
        if (str_starts_with($p, '0')) {
            return '+265' . substr($p, 1);
        }
        if (str_starts_with($p, '265')) {
            return '+' . $p;
        }
        return '+265' . $p;
    }
}
