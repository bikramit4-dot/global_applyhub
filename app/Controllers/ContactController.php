<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Database;
use ApplyHub\Core\Mailer;
use ApplyHub\Core\Setting;
use ApplyHub\Core\Validator;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * Contact page and inquiry form.
 */
final class ContactController
{
    public function show(): void
    {
        $page = Content::page('contact');
        if ($page === null) {
            (new PageController())->notFound();
            return;
        }

        $seo = Content::seo('contact');

        View::render('public.contact', [
            'pageTitle' => $seo['seo_title'] ?? ($page['meta_title'] ?: ('Contact | ' . Setting::get('company_name'))),
            'metaDescription' => $seo['meta_description'] ?? (string) ($page['meta_description'] ?? ''),
            'canonical' => url('/contact'),
            'robots' => $seo['robots'] ?? 'index,follow',
            'page' => $page,
            'errors' => form_errors(),
            'submitted' => isset($_GET['sent']),
        ], 'public.layout');
    }

    public function submit(): void
    {
        // Honeypot: real visitors never fill this in.
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            redirect('/contact?sent=1');
        }

        $validator = Validator::make($_POST, [
            'full_name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|max:40',
            'subject' => 'nullable|max:190',
            'message' => 'required|min:10|max:4000',
        ], [
            'full_name' => 'Full name',
            'email' => 'Email address',
            'phone' => 'Phone number',
            'subject' => 'Subject',
            'message' => 'Message',
        ]);

        if ($validator->fails()) {
            set_errors($validator->errors());
            set_old($_POST);
            flash('error', $validator->firstError() ?? 'Please check the form and try again.');
            redirect('/contact');
        }

        $data = $validator->validated();

        $recent = (int) Database::scalar(
            'SELECT COUNT(*) FROM inquiries WHERE ip_address = :ip AND created_at > (NOW() - INTERVAL 10 MINUTE)',
            ['ip' => client_ip()]
        );
        if ($recent >= 3) {
            flash('error', 'We have already received several messages from this connection. Please try again later or call us directly.');
            redirect('/contact');
        }

        Database::insert(
            'INSERT INTO inquiries (full_name, email, phone, subject, message, source, ip_address)
             VALUES (:name, :email, :phone, :subject, :message, :source, :ip)',
            [
                'name' => (string) $data['full_name'],
                'email' => (string) $data['email'],
                'phone' => $data['phone'] ?? null,
                'subject' => $data['subject'] ?? null,
                'message' => (string) $data['message'],
                'source' => 'contact',
                'ip' => client_ip(),
            ]
        );

        Mailer::notifyAdmin('inquiry_received', [
            'name' => (string) $data['full_name'],
            'email' => (string) $data['email'],
            'phone' => (string) ($data['phone'] ?? ''),
            'subject' => (string) ($data['subject'] ?? 'General inquiry'),
            'message' => nl2br(e((string) $data['message'])),
        ]);

        clear_old();
        flash('success', 'Thank you. Your message has been received and a counsellor will reply shortly.');
        redirect('/contact?sent=1#inquiry');
    }
}
