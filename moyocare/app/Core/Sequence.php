<?php
declare(strict_types=1);

namespace MoyoCare\Core;

final class Sequence
{
    /** Atomically increment and return the next number for a named sequence. */
    public static function next(string $name): int
    {
        Database::run('INSERT IGNORE INTO sequences (name, current_value) VALUES (?, 0)', [$name]);
        Database::run('UPDATE sequences SET current_value = LAST_INSERT_ID(current_value + 1) WHERE name = ?', [$name]);
        return (int) Database::value('SELECT LAST_INSERT_ID()');
    }

    public static function patientNumber(): string
    {
        return sprintf('MC-%s-%06d', gmdate('Y'), self::next('patient'));
    }

    public static function staffNumber(): string
    {
        return sprintf('ST-%06d', self::next('staff'));
    }
}
