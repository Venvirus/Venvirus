<?php
declare(strict_types=1);

namespace MoyoCare\Controllers\Admin;

use MoyoCare\Core\Audit;
use MoyoCare\Core\Auth;
use MoyoCare\Core\Database;
use MoyoCare\Core\Phone;
use MoyoCare\Core\Request;
use MoyoCare\Core\Response;
use MoyoCare\Core\Sequence;
use MoyoCare\Core\Session;
use MoyoCare\Core\Validator;

final class UserController
{
    public const PROFESSIONAL_TYPES = [
        'doctor' => 'Doctor', 'nurse' => 'Nurse', 'lab_technician' => 'Laboratory technician', 'pharmacist' => 'Pharmacist',
        'receptionist' => 'Receptionist', 'accountant' => 'Accountant', 'driver' => 'Ambulance driver or operator',
        'coordinator' => 'Coordinator or manager', 'administrator' => 'Administrator',
    ];

    public function index(): void
    {
        $q = Request::str('q');
        $role = Request::str('role');
        $status = Request::str('status');
        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(u.display_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            array_push($params, $like, $like, $like);
        }
        if (ctype_digit($role)) {
            $where[] = 'EXISTS (SELECT 1 FROM user_roles x WHERE x.user_id = u.id AND x.role_id = ?)';
            $params[] = (int) $role;
        }
        if (in_array($status, ['active', 'suspended'], true)) {
            $where[] = 'u.account_status = ?';
            $params[] = $status;
        }
        $sql = 'SELECT u.id, u.display_name, u.email, u.phone, u.account_status, u.last_login_at, u.created_at,
                       GROUP_CONCAT(r.name ORDER BY r.id SEPARATOR ", ") AS role_names
                  FROM users u
                  LEFT JOIN user_roles ur ON ur.user_id = u.id
                  LEFT JOIN roles r ON r.id = ur.role_id
                 WHERE ' . implode(' AND ', $where) . ' GROUP BY u.id ORDER BY u.created_at DESC, u.id DESC';

        Response::view('admin/users/index', [
            'title'  => 'Users',
            'page'   => Database::paginate($sql, $params, (int) Request::input('page', 1), 20),
            'roles'  => Database::all('SELECT id, name FROM roles ORDER BY id'),
            'filter' => ['q' => $q, 'role' => $role, 'status' => $status],
        ]);
    }

    public function create(): void
    {
        Response::view('admin/users/form', $this->formData(null, 'New staff account'));
    }

    public function store(): void
    {
        $input = $this->input();
        $errors = $this->validate($input, null);
        if ($errors) {
            Session::flashForm($errors, $input);
            redirect('/admin/users/create');
        }

        $temp = Auth::randomPassword();
        $now = utc_now();
        $roleRows = $this->rolesById($input['role_ids']);

        $userId = (int) Database::transaction(function () use ($input, $temp, $now, $roleRows) {
            $userId = Database::insert('users', [
                'display_name' => $input['display_name'], 'email' => $input['email'] ?: null, 'phone' => $input['phone'] ?: null,
                'password_hash' => Auth::hashPassword($temp), 'account_status' => 'active', 'must_change_password' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($input['role_ids'] as $rid) {
                Database::insert('user_roles', ['user_id' => $userId, 'role_id' => (int) $rid, 'assigned_by' => Auth::id(), 'assigned_at' => $now]);
            }
            $staffNumber = null;
            if ($this->needsStaffProfile($roleRows)) {
                $staffNumber = Sequence::staffNumber();
                Database::insert('staff', [
                    'user_id' => $userId, 'staff_number' => $staffNumber,
                    'department_id' => $input['department_id'] ?: null, 'professional_type' => $input['professional_type'],
                    'employment_type' => $input['employment_type'], 'employment_status' => 'active',
                    'registration_body' => $input['registration_body'] ?: null, 'registration_number' => $input['registration_number'] ?: null,
                    'verification_status' => 'pending', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            Audit::log('user.created', 'user', $userId, null, [
                'display_name' => $input['display_name'], 'email' => $input['email'], 'phone' => $input['phone'],
                'roles' => array_column($roleRows, 'slug'), 'staff_number' => $staffNumber,
            ]);
            return $userId;
        });

        Session::set('_credentials', ['user_id' => $userId, 'name' => $input['display_name'], 'identifier' => $input['email'] ?: $input['phone'], 'password' => $temp]);
        Session::flash('success', 'Account created. Share the temporary password below; it is shown only once.');
        redirect('/admin/users/' . $userId);
    }

    public function show(string $id): void
    {
        $user = $this->find($id);
        $credentials = Session::get('_credentials');
        Session::forget('_credentials');
        if (!is_array($credentials) || (int) ($credentials['user_id'] ?? 0) !== (int) $user['id']) {
            $credentials = null;
        }
        $activity = Auth::can('audit.view')
            ? Database::all('SELECT a.action, a.created_at, a.ip_address, u.display_name AS actor FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE (a.entity_type = ? AND a.entity_id = ?) OR a.user_id = ? ORDER BY a.id DESC LIMIT 10', ['user', (string) $user['id'], $user['id']])
            : [];

        Response::view('admin/users/show', [
            'title' => $user['display_name'],
            'u' => $user,
            'roles' => Database::all('SELECT r.id, r.slug, r.name FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? ORDER BY r.id', [$user['id']]),
            'staff' => Database::one('SELECT s.*, d.name AS department_name FROM staff s LEFT JOIN departments d ON d.id = s.department_id WHERE s.user_id = ?', [$user['id']]),
            'patient' => Database::one('SELECT patient_number FROM patients WHERE user_id = ?', [$user['id']]),
            'credentials' => $credentials,
            'activity' => $activity,
        ]);
    }

    public function edit(string $id): void
    {
        $user = $this->find($id);
        Response::view('admin/users/form', $this->formData($user, 'Edit ' . $user['display_name']));
    }

    public function update(string $id): void
    {
        $user = $this->find($id);
        $input = $this->input();
        $canAssign = Auth::can('users.assign_roles');
        if (!$canAssign) {
            $input['role_ids'] = array_column(Database::all('SELECT role_id FROM user_roles WHERE user_id = ?', [$user['id']]), 'role_id');
        } else {
            // The patient role is held by self-registered patients and is not changed from this form.
            $patientRole = (int) Database::value("SELECT id FROM roles WHERE slug = 'patient'");
            $hasPatient = (bool) Database::value('SELECT COUNT(*) FROM user_roles WHERE user_id = ? AND role_id = ?', [$user['id'], $patientRole]);
            if ($hasPatient) {
                $input['role_ids'][] = (string) $patientRole;
            }
        }
        $errors = $this->validate($input, (int) $user['id']);

        $oldRoles = Database::all('SELECT r.id, r.slug FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?', [$user['id']]);
        $oldIds = array_map('strval', array_column($oldRoles, 'id'));
        $newIds = array_map('strval', $input['role_ids']);
        $newRoleRows = $this->rolesById($newIds);

        if (!$errors && (int) $user['id'] === Auth::id() && in_array('super_admin', array_column($oldRoles, 'slug'), true) && !in_array('super_admin', array_column($newRoleRows, 'slug'), true)) {
            $errors['role_ids'] = 'You cannot remove your own Super Administrator role. Ask another Super Administrator.';
        }
        if (!$errors && in_array('super_admin', array_column($oldRoles, 'slug'), true) && !in_array('super_admin', array_column($newRoleRows, 'slug'), true) && $this->otherActiveSuperAdmins((int) $user['id']) < 1) {
            $errors['role_ids'] = 'At least one active Super Administrator must remain.';
        }
        if ($errors) {
            Session::flashForm($errors, $input);
            redirect('/admin/users/' . $user['id'] . '/edit');
        }

        $now = utc_now();
        Database::transaction(function () use ($user, $input, $oldIds, $newIds, $newRoleRows, $now) {
            Database::run('UPDATE users SET display_name = ?, email = ?, phone = ?, updated_at = ? WHERE id = ?', [$input['display_name'], $input['email'] ?: null, $input['phone'] ?: null, $now, $user['id']]);

            foreach (array_diff($oldIds, $newIds) as $rid) {
                Database::run('DELETE FROM user_roles WHERE user_id = ? AND role_id = ?', [$user['id'], (int) $rid]);
            }
            foreach (array_diff($newIds, $oldIds) as $rid) {
                Database::insert('user_roles', ['user_id' => $user['id'], 'role_id' => (int) $rid, 'assigned_by' => Auth::id(), 'assigned_at' => $now]);
            }

            $staff = Database::one('SELECT id FROM staff WHERE user_id = ?', [$user['id']]);
            if ($this->needsStaffProfile($newRoleRows)) {
                $fields = [
                    'department_id' => $input['department_id'] ?: null, 'professional_type' => $input['professional_type'],
                    'employment_type' => $input['employment_type'], 'registration_body' => $input['registration_body'] ?: null,
                    'registration_number' => $input['registration_number'] ?: null,
                ];
                if ($staff) {
                    Database::run('UPDATE staff SET department_id = ?, professional_type = ?, employment_type = ?, registration_body = ?, registration_number = ?, updated_at = ? WHERE id = ?',
                        [...array_values($fields), $now, $staff['id']]);
                } else {
                    Database::insert('staff', $fields + ['user_id' => $user['id'], 'staff_number' => Sequence::staffNumber(), 'employment_status' => 'active', 'verification_status' => 'pending', 'created_at' => $now, 'updated_at' => $now]);
                }
            }

            $oldSlugs = array_column(Database::all('SELECT slug FROM roles WHERE id IN (' . implode(',', array_map('intval', $oldIds ?: [0])) . ')'), 'slug');
            Audit::log('user.updated', 'user', $user['id'],
                ['display_name' => $user['display_name'], 'email' => $user['email'], 'phone' => $user['phone'], 'roles' => $oldSlugs],
                ['display_name' => $input['display_name'], 'email' => $input['email'] ?: null, 'phone' => $input['phone'] ?: null, 'roles' => array_column($newRoleRows, 'slug')]);
        });

        Session::flash('success', 'Changes saved.');
        redirect('/admin/users/' . $user['id']);
    }

    public function status(string $id): void
    {
        $user = $this->find($id);
        $action = Request::str('action');
        if (!in_array($action, ['suspend', 'activate'], true)) {
            Response::abort(404);
        }
        if ($action === 'suspend') {
            if ((int) $user['id'] === Auth::id()) {
                Session::flash('error', 'You cannot suspend your own account.');
                redirect('/admin/users/' . $user['id']);
            }
            $isSuper = (bool) Database::value("SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? AND r.slug = 'super_admin'", [$user['id']]);
            if ($isSuper && $this->otherActiveSuperAdmins((int) $user['id']) < 1) {
                Session::flash('error', 'At least one active Super Administrator must remain.');
                redirect('/admin/users/' . $user['id']);
            }
        }
        $new = $action === 'suspend' ? 'suspended' : 'active';
        Database::run('UPDATE users SET account_status = ?, updated_at = ? WHERE id = ?', [$new, utc_now(), $user['id']]);
        Audit::log($action === 'suspend' ? 'user.suspended' : 'user.activated', 'user', $user['id'], ['account_status' => $user['account_status']], ['account_status' => $new]);
        Session::flash('success', $action === 'suspend' ? 'Account suspended. The person is signed out on their next click.' : 'Account reactivated.');
        redirect('/admin/users/' . $user['id']);
    }

    public function resetPassword(string $id): void
    {
        $user = $this->find($id);
        if ((int) $user['id'] === Auth::id()) {
            Session::flash('error', 'Use "My account" to change your own password.');
            redirect('/admin/users/' . $user['id']);
        }
        $temp = Auth::randomPassword();
        Database::run('UPDATE users SET password_hash = ?, must_change_password = 1, updated_at = ? WHERE id = ?', [Auth::hashPassword($temp), utc_now(), $user['id']]);
        Audit::log('user.password_reset_by_admin', 'user', $user['id']);
        Session::set('_credentials', ['user_id' => (int) $user['id'], 'name' => $user['display_name'], 'identifier' => $user['email'] ?: $user['phone'], 'password' => $temp]);
        Session::flash('success', 'Temporary password issued. They must choose a new one at next sign-in.');
        redirect('/admin/users/' . $user['id']);
    }

    // ---------------------------------------------------------------------------------------

    /** @return array<string,mixed> */
    private function input(): array
    {
        return [
            'display_name'        => Request::str('display_name'),
            'email'               => mb_strtolower(Request::str('email')),
            'phone'               => Phone::normalize(Request::str('phone')) ?? '',
            'role_ids'            => Request::ids('role_ids'),
            'department_id'       => Request::str('department_id'),
            'professional_type'   => Request::str('professional_type'),
            'employment_type'     => Request::str('employment_type'),
            'registration_body'   => Request::str('registration_body'),
            'registration_number' => Request::str('registration_number'),
        ];
    }

    /** @param array<string,mixed> $input @return array<string,string> */
    private function validate(array $input, ?int $ignoreId): array
    {
        $ign = $ignoreId ? ",{$ignoreId}" : '';
        $errors = Validator::check($input, [
            'display_name'        => 'required|max:150',
            'email'               => "email|max:190|unique:users,email{$ign}",
            'phone'               => "phone|unique:users,phone{$ign}",
            'role_ids'            => 'required',
            'registration_body'   => 'max:120',
            'registration_number' => 'max:80',
        ], ['display_name' => 'Full name', 'role_ids' => 'At least one role', 'phone' => 'phone number', 'email' => 'email address']);

        if ($input['email'] === '' && $input['phone'] === '') {
            $errors['email'] = $errors['email'] ?? 'Enter an email address or a phone number so the person can sign in.';
        }

        $roles = $this->rolesById($input['role_ids']);
        if (!$errors && count($roles) !== count($input['role_ids'])) {
            $errors['role_ids'] = 'One of the selected roles does not exist.';
        }
        if (!isset($errors['role_ids'])) {
            foreach ($roles as $r) {
                if ($r['slug'] === 'super_admin' && !Auth::hasRole('super_admin')) {
                    $errors['role_ids'] = 'Only a Super Administrator can grant the Super Administrator role.';
                }
            }
        }
        if (!isset($errors['role_ids']) && $this->needsStaffProfile($roles)) {
            if (!array_key_exists($input['professional_type'], self::PROFESSIONAL_TYPES)) {
                $errors['professional_type'] = 'Choose the professional type.';
            }
            if (!in_array($input['employment_type'], ['employed', 'contracted'], true)) {
                $errors['employment_type'] = 'Choose employed or contracted.';
            }
            if ($input['department_id'] !== '' && !Database::value('SELECT id FROM departments WHERE id = ? AND is_active = 1', [(int) $input['department_id']])) {
                $errors['department_id'] = 'Choose a valid department.';
            }
        }
        return $errors;
    }

    /** @param array<int,string|int> $ids @return array<int,array<string,mixed>> */
    private function rolesById(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        return Database::all('SELECT id, slug, name, is_staff_role FROM roles WHERE id IN (' . implode(',', $ids) . ')');
    }

    /** @param array<int,array<string,mixed>> $roles */
    private function needsStaffProfile(array $roles): bool
    {
        foreach ($roles as $r) {
            if ((int) $r['is_staff_role'] === 1) {
                return true;
            }
        }
        return false;
    }

    private function otherActiveSuperAdmins(int $excludeUserId): int
    {
        return (int) Database::value(
            "SELECT COUNT(DISTINCT u.id) FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id
              WHERE r.slug = 'super_admin' AND u.account_status = 'active' AND u.id <> ?",
            [$excludeUserId]
        );
    }

    /** @return array<string,mixed> */
    private function find(string $id): array
    {
        $user = ctype_digit($id) ? Database::one('SELECT id, display_name, email, phone, account_status, must_change_password, last_login_at, created_at FROM users WHERE id = ?', [(int) $id]) : null;
        if (!$user) {
            Response::abort(404);
        }
        return $user;
    }

    /** @param array<string,mixed>|null $user @return array<string,mixed> */
    private function formData(?array $user, string $title): array
    {
        $roles = Database::all("SELECT id, slug, name, description, is_staff_role FROM roles WHERE slug <> 'patient' ORDER BY id");
        if (!Auth::hasRole('super_admin')) {
            $roles = array_values(array_filter($roles, static fn ($r) => $r['slug'] !== 'super_admin'));
        }
        $selected = $user ? array_map('strval', array_column(Database::all('SELECT role_id FROM user_roles WHERE user_id = ?', [$user['id']]), 'role_id')) : [];
        $staff = $user ? Database::one('SELECT * FROM staff WHERE user_id = ?', [$user['id']]) : null;
        return [
            'title' => $title, 'u' => $user, 'roles' => $roles, 'selected' => $selected, 'staff' => $staff,
            'departments' => Database::all('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name'),
            'types' => self::PROFESSIONAL_TYPES, 'canAssign' => $user === null || Auth::can('users.assign_roles'),
        ];
    }
}
