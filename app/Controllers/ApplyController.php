<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Database;
use ApplyHub\Core\Mailer;
use ApplyHub\Core\Setting;
use ApplyHub\Core\Upload;
use ApplyHub\Core\Validator;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * Apply Now: a guided application form with private document upload.
 *
 * Documents are stored in storage/private/applications (outside the web root)
 * and are only reachable by a signed-in administrator.
 */
final class ApplyController
{
    public function show(): void
    {
        $page = Content::page('apply');
        if ($page === null) {
            (new PageController())->notFound();
            return;
        }

        $reference = null;
        if (isset($_GET['submitted'])) {
            $reference = (string) ($_SESSION['_last_application'] ?? '');
        }

        $seo = Content::seo('apply');

        View::render('public.apply.form', [
            'pageTitle' => $seo['seo_title'] ?? ($page['meta_title'] ?: ('Apply Now | ' . Setting::get('company_name'))),
            'metaDescription' => $seo['meta_description'] ?? (string) ($page['meta_description'] ?? ''),
            'canonical' => url('/apply'),
            'robots' => $seo['robots'] ?? 'index,follow',
            'page' => $page,
            'countries' => Content::countries(),
            'errors' => form_errors(),
            'reference' => $reference,
        ], 'public.layout');
    }

    public function submit(): void
    {
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            redirect('/apply?submitted=1');
        }

        $validator = Validator::make($_POST, [
            'first_name' => 'required|max:100',
            'last_name' => 'required|max:100',
            'email' => 'required|email|max:190',
            'phone' => 'required|max:40',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'nationality' => 'nullable|max:80',
            'current_address' => 'nullable|max:255',
            'highest_qualification' => 'nullable|max:120',
            'institution_name' => 'nullable|max:190',
            'graduation_year' => 'nullable|integer',
            'academic_score' => 'nullable|max:40',
            'english_test' => 'nullable|max:60',
            'english_score' => 'nullable|max:40',
            'preferred_country_id' => 'nullable|integer',
            'preferred_university' => 'nullable|max:190',
            'preferred_course' => 'nullable|max:190',
            'preferred_level' => 'nullable|max:60',
            'preferred_intake' => 'nullable|max:60',
            'estimated_budget' => 'nullable|max:60',
            'message' => 'nullable|max:4000',
        ], [
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'email' => 'Email address',
            'phone' => 'Phone number',
            'date_of_birth' => 'Date of birth',
            'graduation_year' => 'Graduation year',
            'preferred_country_id' => 'Preferred country',
            'message' => 'Additional information',
        ]);

        $errors = $validator->errors();
        if (!isset($_POST['consent']) || (string) $_POST['consent'] !== '1') {
            $errors['consent'] = 'Please confirm that we may contact you about your application.';
        }

        if ($errors !== []) {
            set_errors($errors);
            set_old($_POST);
            flash('error', 'Please check the highlighted fields and try again.');
            redirect('/apply#application-form');
        }

        $data = $validator->validated();

        $recent = (int) Database::scalar(
            'SELECT COUNT(*) FROM applications WHERE ip_address = :ip AND created_at > (NOW() - INTERVAL 10 MINUTE)',
            ['ip' => client_ip()]
        );
        if ($recent >= 3) {
            flash('error', 'We have already received several applications from this connection. Please contact the office directly.');
            redirect('/apply');
        }

        $countryId = (int) ($data['preferred_country_id'] ?? 0);
        if ($countryId > 0 && Content::country((string) Database::scalar('SELECT slug FROM countries WHERE id = :id', ['id' => $countryId])) === null) {
            $countryId = 0;
        }

        $reference = $this->nextReference();

        $applicationId = Database::insert(
            'INSERT INTO applications
                (reference, first_name, last_name, date_of_birth, gender, email, phone, current_address, nationality,
                 highest_qualification, institution_name, graduation_year, academic_score, english_test, english_score,
                 preferred_country_id, preferred_university, preferred_course, preferred_level, preferred_intake,
                 estimated_budget, message, consent, status, ip_address, user_agent)
             VALUES
                (:reference, :first_name, :last_name, :dob, :gender, :email, :phone, :address, :nationality,
                 :qualification, :institution, :graduation_year, :academic_score, :english_test, :english_score,
                 :country_id, :university, :course, :level, :intake, :budget, :message, 1, :status, :ip, :agent)',
            [
                'reference' => $reference,
                'first_name' => (string) $data['first_name'],
                'last_name' => (string) $data['last_name'],
                'dob' => $this->nullable($data['date_of_birth'] ?? null),
                'gender' => $this->nullable($data['gender'] ?? null),
                'email' => (string) $data['email'],
                'phone' => (string) $data['phone'],
                'address' => $this->nullable($data['current_address'] ?? null),
                'nationality' => $this->nullable($data['nationality'] ?? null),
                'qualification' => $this->nullable($data['highest_qualification'] ?? null),
                'institution' => $this->nullable($data['institution_name'] ?? null),
                'graduation_year' => isset($data['graduation_year']) && $data['graduation_year'] !== '' ? (int) $data['graduation_year'] : null,
                'academic_score' => $this->nullable($data['academic_score'] ?? null),
                'english_test' => $this->nullable($data['english_test'] ?? null),
                'english_score' => $this->nullable($data['english_score'] ?? null),
                'country_id' => $countryId > 0 ? $countryId : null,
                'university' => $this->nullable($data['preferred_university'] ?? null),
                'course' => $this->nullable($data['preferred_course'] ?? null),
                'level' => $this->nullable($data['preferred_level'] ?? null),
                'intake' => $this->nullable($data['preferred_intake'] ?? null),
                'budget' => $this->nullable($data['estimated_budget'] ?? null),
                'message' => $this->nullable($data['message'] ?? null),
                'status' => 'new',
                'ip' => client_ip(),
                'agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]
        );

        $this->storeDocuments($applicationId);

        Database::insert(
            'INSERT INTO application_status_history (application_id, from_status, to_status, note, changed_by)
             VALUES (:id, NULL, :status, :note, NULL)',
            ['id' => $applicationId, 'status' => 'new', 'note' => 'Application submitted through the website.']
        );

        $vars = [
            'reference' => $reference,
            'name' => trim((string) $data['first_name'] . ' ' . (string) $data['last_name']),
            'email' => (string) $data['email'],
            'phone' => (string) $data['phone'],
        ];

        Mailer::notifyAdmin('application_received', $vars);

        $confirmation = Mailer::fromTemplate('application_confirmation', $vars);
        if ($confirmation !== null) {
            Mailer::send([['email' => (string) $data['email'], 'name' => $vars['name']]], $confirmation['subject'], $confirmation['body']);
        }

        $_SESSION['_last_application'] = $reference;
        clear_old();

        flash('success', 'Your application has been received. Reference: ' . $reference);
        redirect('/apply?submitted=1');
    }

    private function storeDocuments(int $applicationId): void
    {
        $files = $_FILES['documents'] ?? null;
        if (!is_array($files) || !isset($files['name'])) {
            return;
        }

        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $max = 4;
        $stored = 0;

        foreach ($names as $index => $originalName) {
            if ($stored >= $max) {
                break;
            }
            $single = [
                'name' => (string) $originalName,
                'type' => (string) (is_array($files['type']) ? ($files['type'][$index] ?? '') : $files['type']),
                'tmp_name' => (string) (is_array($files['tmp_name']) ? ($files['tmp_name'][$index] ?? '') : $files['tmp_name']),
                'error' => (int) (is_array($files['error']) ? ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) : $files['error']),
                'size' => (int) (is_array($files['size']) ? ($files['size'][$index] ?? 0) : $files['size']),
            ];

            if ($single['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $result = Upload::document($single);
            if (!$result['ok']) {
                continue;
            }

            Database::insert(
                'INSERT INTO application_documents
                    (application_id, document_type, original_name, stored_name, mime_type, size_bytes)
                 VALUES (:app, :type, :original, :stored, :mime, :size)',
                [
                    'app' => $applicationId,
                    'type' => 'supporting',
                    'original' => mb_substr((string) $single['name'], 0, 255),
                    'stored' => (string) $result['filename'],
                    'mime' => (string) $result['mime'],
                    'size' => (int) $result['size'],
                ]
            );
            $stored++;
        }
    }

    private function nextReference(): string
    {
        do {
            $reference = 'AH-' . date('y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while ((int) Database::scalar('SELECT COUNT(*) FROM applications WHERE reference = :r', ['r' => $reference]) > 0);

        return $reference;
    }

    private function nullable(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        return $value === '' ? null : $value;
    }
}
