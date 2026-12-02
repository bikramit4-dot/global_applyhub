<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\View;

/**
 * Read-only audit trail of administrator actions.
 */
final class ActivityController
{
    public function index(): void
    {
        $action = trim((string) ($_GET['action'] ?? ''));

        $where = '';
        $params = [];
        if ($action !== '') {
            $where = ' WHERE l.action = :action';
            $params['action'] = $action;
        }

        $total = (int) Database::scalar('SELECT COUNT(*) FROM admin_activity_logs l' . $where, $params);
        $meta = paginate($total, 30);

        View::render('admin.activity.index', [
            'pageTitle' => 'Activity Logs',
            'admin' => Auth::user(),
            'logs' => Database::select(
                'SELECT l.*, u.name AS admin_name FROM admin_activity_logs l
                 LEFT JOIN admin_users u ON u.id = l.admin_id' . $where . '
                 ORDER BY l.created_at DESC, l.id DESC LIMIT ' . $meta['perPage'] . ' OFFSET ' . $meta['offset'],
                $params
            ),
            'actions' => array_map(
                static fn (array $row): string => (string) $row['action'],
                Database::select('SELECT DISTINCT action FROM admin_activity_logs ORDER BY action')
            ),
            'activeAction' => $action,
            'meta' => $meta,
        ], 'admin.layout');
    }
}
