<?php
declare(strict_types=1);

namespace MoyoCare\Controllers;

use MoyoCare\Core\Auth;
use MoyoCare\Core\Database;
use MoyoCare\Core\Response;

final class DashboardController
{
    public function index(): void
    {
        $user = Auth::user();
        $id = (int) $user['id'];

        $patient = Database::one('SELECT * FROM patients WHERE user_id = ?', [$id]);
        $staff = Database::one(
            'SELECT s.*, d.name AS department_name FROM staff s LEFT JOIN departments d ON d.id = s.department_id WHERE s.user_id = ?',
            [$id]
        );

        $isAdmin = Auth::hasRole('super_admin') || Auth::hasRole('clinic_manager');
        $kind = $isAdmin ? 'admin' : ($staff ? 'staff' : 'patient');

        $data = ['title' => 'Dashboard', 'user' => $user, 'patient' => $patient, 'staff' => $staff];

        if ($kind === 'admin') {
            $data['counts'] = [
                'users_active'    => (int) Database::value("SELECT COUNT(*) FROM users WHERE account_status = 'active'"),
                'users_suspended' => (int) Database::value("SELECT COUNT(*) FROM users WHERE account_status = 'suspended'"),
                'patients'        => (int) Database::value('SELECT COUNT(*) FROM patients'),
                'staff'           => (int) Database::value("SELECT COUNT(*) FROM staff WHERE employment_status = 'active'"),
                'staff_unverified'=> (int) Database::value("SELECT COUNT(*) FROM staff WHERE verification_status <> 'verified' AND employment_status = 'active'"),
                'registered_week' => (int) Database::value('SELECT COUNT(*) FROM users WHERE created_at >= ?', [gmdate('Y-m-d H:i:s', time() - 7 * 86400)]),
            ];
            if (Auth::can('audit.view')) {
                $data['recent'] = Database::all(
                    'SELECT a.action, a.entity_type, a.entity_id, a.created_at, u.display_name
                       FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8'
                );
            }
        }
        if ($kind === 'patient') {
            $data['emergency'] = setting('emergency_guidance');
        }

        Response::view('dashboard/' . $kind, $data);
    }
}
