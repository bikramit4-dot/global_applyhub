<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\Mailer;
use ApplyHub\Core\View;

/**
 * Student applications: review, assign, change status, notes, documents, CSV.
 */
final class ApplicationController
{
    public const STATUSES = ['new', 'under_review', 'documents_required', 'submitted', 'offer_received', 'rejected', 'completed'];

    public function index(): void
    {
        $status = (string) ($_GET['status'] ?? '');
        $search = trim((string) ($_GET['q'] ?? ''));

        $where = ' WHERE 1 = 1';
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $where .= ' AND a.status = :status';
            $params['status'] = $status;
        }
        if ($search !== '') {
            $where .= ' AND (a.reference LIKE :s1 OR a.first_name LIKE :s2 OR a.last_name LIKE :s3 OR a.email LIKE :s4 OR a.phone LIKE :s5)';
            for ($i = 1; $i <= 5; $i++) {
                $params['s' . $i] = '%' . $search . '%';
            }
        }

        $total = (int) Database::scalar('SELECT COUNT(*) FROM applications a' . $where, $params);
        $meta = paginate($total, (int) config('app.pagination.admin', 20));

        View::render('admin.applications.index', [
            'pageTitle' => 'Applications',
            'admin' => Auth::user(),
            'applications' => Database::select(
                'SELECT a.*, c.name AS country_name FROM applications a
                 LEFT JOIN countries c ON c.id = a.preferred_country_id' . $where . '
                 ORDER BY a.created_at DESC LIMIT ' . $meta['perPage'] . ' OFFSET ' . $meta['offset'],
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
        $application = $this->find((int) ($params['id'] ?? 0));
        if ($application === null) {
            $this->notFound();
            return;
        }

        View::render('admin.applications.show', [
            'pageTitle' => 'Application ' . $application['reference'],
            'admin' => Auth::user(),
            'application' => $application,
            'documents' => Database::select('SELECT * FROM application_documents WHERE application_id = :id ORDER BY uploaded_at DESC', ['id' => $application['id']]),
            'history' => Database::select('SELECT h.*, u.name AS admin_name FROM application_status_history h LEFT JOIN admin_users u ON u.id = h.changed_by WHERE h.application_id = :id ORDER BY h.created_at DESC, h.id DESC', ['id' => $application['id']]),
            'staff' => Database::select('SELECT id, name FROM admin_users WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name'),
            'statuses' => self::STATUSES,
        ], 'admin.layout');
    }

    /** @param array<string,string> $params */
    public function update(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $application = $this->find($id);
        if ($application === null) {
            $this->notFound();
            return;
        }

        $status = (string) ($_POST['status'] ?? $application['status']);
        if (!in_array($status, self::STATUSES, true)) {
            $status = (string) $application['status'];
        }

        $assignedTo = (int) ($_POST['assigned_to'] ?? 0);
        $notes = (string) ($_POST['internal_notes'] ?? '');
        $followUp = trim((string) ($_POST['follow_up_on'] ?? ''));
        $note = trim((string) ($_POST['status_note'] ?? ''));

        Database::execute(
            'UPDATE applications SET status = :status, assigned_to = :assigned, internal_notes = :notes, follow_up_on = :follow
             WHERE id = :id',
            [
                'status' => $status,
                'assigned' => $assignedTo > 0 ? $assignedTo : null,
                'notes' => $notes !== '' ? $notes : null,
                'follow' => $this->validDate($followUp),
                'id' => $id,
            ]
        );

        if ($status !== $application['status']) {
            Database::insert(
                'INSERT INTO application_status_history (application_id, from_status, to_status, note, changed_by)
                 VALUES (:id, :from, :to, :note, :admin)',
                [
                    'id' => $id,
                    'from' => (string) $application['status'],
                    'to' => $status,
                    'note' => $note !== '' ? mb_substr($note, 0, 255) : null,
                    'admin' => Auth::id(),
                ]
            );

            $template = Mailer::fromTemplate('status_update', [
                'reference' => (string) $application['reference'],
                'name' => trim($application['first_name'] . ' ' . $application['last_name']),
                'status' => status_label($status),
            ]);
            if ($template !== null) {
                Mailer::send(
                    [['email' => (string) $application['email'], 'name' => trim($application['first_name'] . ' ' . $application['last_name'])]],
                    $template['subject'],
                    $template['body']
                );
            }

            Auth::log('updated', 'Application ' . $application['reference'] . ' status: ' . $application['status'] . ' → ' . $status, 'applications', $id);
        } else {
            Auth::log('updated', 'Updated application ' . $application['reference'], 'applications', $id);
        }

        flash('success', 'Application updated.');
        redirect('/admin/applications/' . $id);
    }

    /** @param array<string,string> $params */
    public function download(array $params): void
    {
        $document = Database::first(
            'SELECT d.*, a.reference FROM application_documents d
             JOIN applications a ON a.id = d.application_id
             WHERE d.id = :id',
            ['id' => (int) ($params['id'] ?? 0)]
        );

        if ($document === null) {
            $this->notFound();
            return;
        }

        $filename = basename((string) $document['stored_name']);
        $path = STORAGE_PATH . 'private/applications/' . $filename;

        if (!is_file($path)) {
            flash('error', 'That document is no longer available on the server.');
            redirect('/admin/applications/' . (int) $document['application_id']);
        }

        Auth::log('downloaded', 'Downloaded a document for ' . $document['reference'], 'applications', (int) $document['application_id']);

        header('Content-Type: ' . (string) $document['mime_type']);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $document['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function export(): void
    {
        $rows = Database::select(
            'SELECT a.reference, a.first_name, a.last_name, a.email, a.phone, a.nationality,
                    a.highest_qualification, a.preferred_course, a.preferred_level, a.preferred_intake,
                    c.name AS country, a.status, a.created_at
             FROM applications a LEFT JOIN countries c ON c.id = a.preferred_country_id
             ORDER BY a.created_at DESC'
        );

        Auth::log('exported', 'Exported ' . count($rows) . ' applications', 'applications');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="applications-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Reference', 'First name', 'Last name', 'Email', 'Phone', 'Nationality', 'Qualification', 'Course', 'Level', 'Intake', 'Country', 'Status', 'Received'], ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, [
                $row['reference'], $row['first_name'], $row['last_name'], $row['email'], $row['phone'],
                $row['nationality'], $row['highest_qualification'], $row['preferred_course'], $row['preferred_level'],
                $row['preferred_intake'], $row['country'], $row['status'], $row['created_at'],
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }

    /** @return array<string,int> */
    private function statusCounts(): array
    {
        $counts = ['_all' => 0];
        foreach (Database::select('SELECT status, COUNT(*) AS total FROM applications GROUP BY status') as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
            $counts['_all'] += (int) $row['total'];
        }
        return $counts;
    }

    /** @return array<string,mixed>|null */
    private function find(int $id): ?array
    {
        return Database::first(
            'SELECT a.*, c.name AS country_name FROM applications a
             LEFT JOIN countries c ON c.id = a.preferred_country_id
             WHERE a.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    private function validDate(string $value): ?string
    {
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $parsed !== false && $parsed->format('Y-m-d') === $value ? $value : null;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('admin.not-found', ['pageTitle' => 'Not found', 'admin' => Auth::user()], 'admin.layout');
    }
}
