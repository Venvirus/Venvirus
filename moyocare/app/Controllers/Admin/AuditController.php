<?php
declare(strict_types=1);

namespace MoyoCare\Controllers\Admin;

use MoyoCare\Core\Database;
use MoyoCare\Core\Request;
use MoyoCare\Core\Response;

final class AuditController
{
    public function index(): void
    {
        $action = Request::str('action');
        $who = Request::str('user');
        $from = Request::str('from');
        $to = Request::str('to');

        $where = ['1=1'];
        $params = [];
        if ($action !== '') {
            $where[] = 'a.action LIKE ?';
            $params[] = str_replace(['%', '_'], ['\\%', '\\_'], $action) . '%';
        }
        if ($who !== '') {
            $where[] = '(u.display_name LIKE ? OR u.email LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $who) . '%';
            array_push($params, $like, $like);
        }
        if ($from !== '' && ($utc = local_date_to_utc($from))) {
            $where[] = 'a.created_at >= ?';
            $params[] = $utc;
        }
        if ($to !== '' && ($utc = local_date_to_utc($to, true))) {
            $where[] = 'a.created_at <= ?';
            $params[] = $utc;
        }

        $sql = 'SELECT a.id, a.action, a.entity_type, a.entity_id, a.old_values, a.new_values, a.ip_address, a.created_at, u.display_name, u.email
                  FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                 WHERE ' . implode(' AND ', $where) . ' ORDER BY a.id DESC';

        Response::view('admin/audit/index', [
            'title'  => 'Audit log',
            'page'   => Database::paginate($sql, $params, (int) Request::input('page', 1), 25),
            'filter' => ['action' => $action, 'user' => $who, 'from' => $from, 'to' => $to],
            'actions' => Database::all('SELECT DISTINCT SUBSTRING_INDEX(action, ".", 1) AS area FROM audit_logs ORDER BY area'),
        ]);
    }
}
