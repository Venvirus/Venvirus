<?php
declare(strict_types=1);

namespace MoyoCare\Core;

use PDO;

final class Seeder
{
    /**
     * Idempotent: safe to run again after upgrades. Role-permission defaults are only applied to roles
     * created in this run, so permission changes made by administrators are never overwritten.
     * @return array<int,string>
     */
    public static function run(PDO $pdo): array
    {
        $d = require ROOT . '/database/seeders/defaults.php';
        $now = gmdate('Y-m-d H:i:s');
        $log = [];

        $pdo->beginTransaction();
        try {
            $permIds = [];
            $newPerms = 0;
            foreach ($d['permissions'] as $module => $items) {
                foreach ($items as $slug => $description) {
                    $existing = $pdo->prepare('SELECT id FROM permissions WHERE slug = ?');
                    $existing->execute([$slug]);
                    $id = $existing->fetchColumn();
                    if ($id === false) {
                        $pdo->prepare('INSERT INTO permissions (slug, module, description) VALUES (?, ?, ?)')->execute([$slug, $module, $description]);
                        $id = (int) $pdo->lastInsertId();
                        $newPerms++;
                    } else {
                        $pdo->prepare('UPDATE permissions SET module = ?, description = ? WHERE id = ?')->execute([$module, $description, $id]);
                    }
                    $permIds[$slug] = (int) $id;
                }
            }
            $log[] = "Permissions: {$newPerms} added, " . (count($permIds) - $newPerms) . ' already present';

            $newRoles = 0;
            foreach ($d['roles'] as $slug => [$name, $description, $isStaff]) {
                $existing = $pdo->prepare('SELECT id FROM roles WHERE slug = ?');
                $existing->execute([$slug]);
                $roleId = $existing->fetchColumn();
                if ($roleId === false) {
                    $pdo->prepare('INSERT INTO roles (slug, name, description, is_staff_role, is_system, created_at) VALUES (?, ?, ?, ?, 1, ?)')
                        ->execute([$slug, $name, $description, $isStaff, $now]);
                    $roleId = (int) $pdo->lastInsertId();
                    $newRoles++;
                    foreach ($d['matrix'][$slug] ?? [] as $permSlug) {
                        $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)')->execute([$roleId, $permIds[$permSlug]]);
                    }
                }
            }
            $log[] = "Roles: {$newRoles} added";

            foreach ($d['departments'] as $name => $description) {
                $pdo->prepare('INSERT IGNORE INTO departments (name, description, is_active, created_at) VALUES (?, ?, 1, ?)')->execute([$name, $description, $now]);
            }
            foreach ($d['settings'] as $key => $value) {
                $pdo->prepare('INSERT IGNORE INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)')->execute([$key, $value, $now]);
            }
            $log[] = 'Departments and settings checked';
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return $log;
    }

    /** Create a Super Administrator account. Returns the new user id. */
    public static function createSuperAdmin(PDO $pdo, string $name, string $email, string $password): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO users (display_name, email, password_hash, account_status, must_change_password, created_at, updated_at) VALUES (?, ?, ?, ?, 0, ?, ?)')
                ->execute([$name, mb_strtolower($email), password_hash($password, PASSWORD_DEFAULT), 'active', $now, $now]);
            $userId = (int) $pdo->lastInsertId();
            $roleId = (int) $pdo->query("SELECT id FROM roles WHERE slug = 'super_admin'")->fetchColumn();
            $pdo->prepare('INSERT INTO user_roles (user_id, role_id, assigned_at) VALUES (?, ?, ?)')->execute([$userId, $roleId, $now]);
            $pdo->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_values, created_at) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$userId, 'user.created', 'user', (string) $userId, json_encode(['email' => mb_strtolower($email), 'roles' => ['super_admin'], 'via' => 'setup']), $now]);
            $pdo->commit();
            return $userId;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
