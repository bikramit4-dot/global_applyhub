<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\View;

/**
 * Website inquiries with status, assignment and internal notes.
 */
final class InquiryController
{
    public const STATUSES = ['new', 'contacted', 'follow_up', 'converted', 'closed'];

    public function index(): void
    {
        $status = (string) ($_GET['status'] ?? '');
        $search = trim((string) ($_GET['q'] ?? ''));

        $where = ' WHERE 1 = 1';
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $where .= ' AND i.status = :status';
            $params['status'] = $status;
        }
        if ($search !== '') {
            $where .= ' AND (i.full_name LIKE :s1 OR i.email LIKE :s2 OR i.subject LIKE :s3 OR i.message LIKE :s4)';
            for ($i = 1; $i <= 4; $i++) {
                $params['s' . $i] = '%' . $search . '%';
            }
        }

        $total = (int) Database::scalar('SELECT COUNT(*) FROM inquiries i' . $where, $params);
        $meta = paginate($total, (int) config('app.pagination.admin', 20));

        View::render('admin.inquiries.index', [
            'pageTitle' => 'Inquiries',
            'admin' => Auth::user(),
            'inquiries' => Database::select(
                'SELECT i.*, u.name AS assigned_name FROM inquiries i
                 LEFT JOIN admin_users u ON u.id = i.assigned_to' . $where . '
                 ORDER BY i.is_read ASC, i.created_at DESC LIMIT ' . $meta['perPage'] . ' OFFSET ' . $meta['offset'],
                $params
            ),
            'counts' => $this->statusCounts(),
            'meta' => $meta,
            'filters' => ['status' => $status, 'q' => $search],
            'statuses' => self::STATUSES,
        ], 'admin.layout');
    }

    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $inquiry = Database::first('SELECT * FROM inquiries WHERE id = :id', ['id' => (int) ($params['id'] ?? 0)]);
        if ($inquiry === null) {
            http_response_code(404);
            View::render('admin.not-found', ['pageTitle' => 'Not found', 'admin' => Auth::user()], 'admin.layout');
            return;
        }

        Database::execute('UPDATE inquiries SET is_read = 1 WHERE id = :id', ['id' => $inquiry['id']]);

        View::render('admin.inquiries.show', [
            'pageTitle' => 'Inquiry from ' . $inquiry['full_name'],
            'admin' => Auth::user(),
            'inquiry' => $inquiry,
            'notes' => Database::select(
                'SELECT n.*, u.name AS admin_name FROM inquiry_notes n
                 LEFT JOIN admin_users u ON u.id = n.admin_id
                 WHERE n.inquiry_id = :id ORDER BY n.created_at DESC, n.id DESC',
                ['id' => $inquiry['id']]
            ),
            'staff' => Database::select('SELECT id, name FROM admin_users WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name'),
            'statuses' => self::STATUSES,
        ], 'admin.layout');
    }

    /** @param array<string,string> $params */
    public function update(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'new');
        if (!in_array($status, self::STATUSES, true)) {
            $status = 'new';
        }

        $assignedTo = (int) ($_POST['assigned_to'] ?? 0);
        $followUp = trim((string) ($_POST['follow_up_on'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));

        Database::execute(
            'UPDATE inquiries SET status = :status, assigned_to = :assigned, follow_up_on = :follow, is_read = 1 WHERE id = :id',
            [
                'status' => $status,
                'assigned' => $assignedTo > 0 ? $assignedTo : null,
                'follow' => $this->validDate($followUp),
                'id' => $id,
            ]
        );

        if ($note !== '') {
            Database::insert(
                'INSERT INTO inquiry_notes (inquiry_id, admin_id, note) VALUES (:inquiry, :admin, :note)',
                ['inquiry' => $id, 'admin' => Auth::id(), 'note' => $note]
            );
        }

        Auth::log('updated', 'Updated inquiry #' . $id, 'inquiries', $id);
        flash('success', 'Inquiry updated.');
        redirect('/admin/inquiries/' . $id);
    }

    public function export(): void
    {
        $rows = Database::select(
            'SELECT full_name, email, phone, subject, message, status, source, created_at FROM inquiries ORDER BY created_at DESC'
        );

        Auth::log('exported', 'Exported ' . count($rows) . ' inquiries', 'inquiries');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inquiries-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Name', 'Email', 'Phone', 'Subject', 'Message', 'Status', 'Source', 'Received'], ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_values($row), ',', '"', '');
        }
        fclose($out);
        exit;
    }

    /** @return array<string,int> */
    private function statusCounts(): array
    {
        $counts = ['_all' => 0, '_unread' => 0];
        foreach (Database::select('SELECT status, COUNT(*) AS total FROM inquiries GROUP BY status') as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
            $counts['_all'] += (int) $row['total'];
        }
        $counts['_unread'] = (int) Database::scalar('SELECT COUNT(*) FROM inquiries WHERE is_read = 0');
        return $counts;
    }

    private function validDate(string $value): ?string
    {
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $parsed !== false && $parsed->format('Y-m-d') === $value ? $value : null;
    }
}
