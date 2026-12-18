<?php
declare(strict_types=1);

namespace MoyoCare\Controllers\Admin;

use MoyoCare\Core\Audit;
use MoyoCare\Core\Database;
use MoyoCare\Core\Request;
use MoyoCare\Core\Response;
use MoyoCare\Core\Session;

final class RoleController
{
    /** The Super Administrator can never be edited out of managing access. */
    private const SUPER_REQUIRED = ['roles.manage', 'roles.view', 'users.view', 'users.assign_roles', 'audit.view'];
    /** Platform administrators are deliberately kept away from clinical records (SRS privacy rule). */
    private const SUPER_BLOCKED = ['records.view_clinical', 'records.write_clinical'];

    public function index(): void
    {
        $roles = Database::all(
            'SELECT r.*, (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id = r.id) AS user_count,
                       (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count
               FROM roles r ORDER BY r.id'
        );
        Response::view('admin/roles/index', ['title' => 'Roles and permissions', 'roles' => $roles, 'total' => (int) Database::value('SELECT COUNT(*) FROM permissions')]);
    }

    public function edit(string $id): void
    {
        $role = $this->find($id);
        $perms = Database::all('SELECT id, slug, module, description FROM permissions ORDER BY module, slug');
        $grouped = [];
        foreach ($perms as $p) {
            $grouped[$p['module']][] = $p;
        }
        $granted = array_column(Database::all('SELECT permission_id FROM role_permissions WHERE role_id = ?', [$role['id']]), 'permission_id');
        Response::view('admin/roles/edit', [
            'title' => $role['name'], 'role' => $role, 'grouped' => $grouped,
            'granted' => array_map('intval', $granted),
            'locked' => $role['slug'] === 'super_admin' ? self::SUPER_REQUIRED : [],
            'blocked' => $role['slug'] === 'super_admin' ? self::SUPER_BLOCKED : [],
        ]);
    }

    public function update(string $id): void
    {
        $role = $this->find($id);
        $all = Database::all('SELECT id, slug FROM permissions');
        $slugById = array_column($all, 'slug', 'id');
        $submitted = array_values(array_filter(Request::ids('permission_ids'), static fn ($x) => isset($slugById[(int) $x])));
        $newSlugs = array_map(static fn ($x) => $slugById[(int) $x], $submitted);

        if ($role['slug'] === 'super_admin') {
            $newSlugs = array_values(array_unique(array_merge(array_diff($newSlugs, self::SUPER_BLOCKED), self::SUPER_REQUIRED)));
        }
        $newIds = array_map('intval', array_keys(array_intersect($slugById, $newSlugs)));

        $oldIds = array_map('intval', array_column(Database::all('SELECT permission_id FROM role_permissions WHERE role_id = ?', [$role['id']]), 'permission_id'));
        $added = array_values(array_diff($newIds, $oldIds));
        $removed = array_values(array_diff($oldIds, $newIds));

        if ($added || $removed) {
            Database::transaction(function () use ($role, $added, $removed) {
                foreach ($removed as $pid) {
                    Database::run('DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?', [$role['id'], $pid]);
                }
                foreach ($added as $pid) {
                    Database::run('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)', [$role['id'], $pid]);
                }
                $map = array_column(Database::all('SELECT id, slug FROM permissions'), 'slug', 'id');
                Audit::log('role.permissions_changed', 'role', $role['id'], null, [
                    'role'    => $role['slug'],
                    'added'   => array_map(static fn ($p) => $map[$p], $added),
                    'removed' => array_map(static fn ($p) => $map[$p], $removed),
                ]);
            });
            Session::flash('success', 'Permissions updated for ' . $role['name'] . '. The change applies to signed-in users on their next click.');
        } else {
            Session::flash('info', 'No changes to save.');
        }
        redirect('/admin/roles/' . $role['id']);
    }

    /** @return array<string,mixed> */
    private function find(string $id): array
    {
        $role = ctype_digit($id) ? Database::one('SELECT * FROM roles WHERE id = ?', [(int) $id]) : null;
        if (!$role) {
            Response::abort(404);
        }
        return $role;
    }
}
