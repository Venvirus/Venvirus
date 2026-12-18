<?php
declare(strict_types=1);

namespace MoyoCare\Core;

final class Audit
{
    private const REDACT = ['password', 'token', 'secret', 'hash'];

    /**
     * Append an entry to the audit trail. Rows can never be edited or deleted (database triggers).
     * @param array<string,mixed>|null $old
     * @param array<string,mixed>|null $new
     */
    public static function log(string $action, ?string $entityType = null, string|int|null $entityId = null, ?array $old = null, ?array $new = null, ?int $userId = null): void
    {
        try {
            Database::insert('audit_logs', [
                'user_id'     => $userId ?? Auth::id(),
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId !== null ? (string) $entityId : null,
                'old_values'  => $old !== null ? json_encode(self::scrub($old), JSON_UNESCAPED_UNICODE) : null,
                'new_values'  => $new !== null ? json_encode(self::scrub($new), JSON_UNESCAPED_UNICODE) : null,
                'ip_address'  => Request::ip(),
                'user_agent'  => Request::userAgent(),
                'created_at'  => utc_now(),
            ]);
        } catch (\Throwable $e) {
            // An audit failure must be visible to operators, but must not expose details to users.
            @file_put_contents(ROOT . '/storage/logs/app.log', '[' . utc_now() . '] AUDIT FAILURE: ' . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
        }
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private static function scrub(array $data): array
    {
        foreach ($data as $key => $value) {
            foreach (self::REDACT as $needle) {
                if (stripos((string) $key, $needle) !== false) {
                    $data[$key] = '[redacted]';
                    continue 2;
                }
            }
            if (is_array($value)) {
                $data[$key] = self::scrub($value);
            }
        }
        return $data;
    }
}
