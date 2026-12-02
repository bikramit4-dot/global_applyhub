<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\View;

/**
 * Admin dashboard with live statistics from the database.
 */
final class DashboardController
{
    public function index(): void
    {
        $count = static fn (string $sql, array $params = []): int => (int) Database::scalar($sql, $params);

        $stats = [
            'applications' => $count('SELECT COUNT(*) FROM applications'),
            'new_applications' => $count("SELECT COUNT(*) FROM applications WHERE status = 'new'"),
            'pending_applications' => $count("SELECT COUNT(*) FROM applications WHERE status IN ('under_review','documents_required','submitted')"),
            'offer_applications' => $count("SELECT COUNT(*) FROM applications WHERE status = 'offer_received'"),
            'inquiries' => $count('SELECT COUNT(*) FROM inquiries'),
            'new_inquiries' => $count("SELECT COUNT(*) FROM inquiries WHERE status = 'new'"),
            'universities' => $count('SELECT COUNT(*) FROM universities WHERE is_published = 1'),
            'services' => $count('SELECT COUNT(*) FROM services WHERE is_published = 1'),
            'posts' => $count("SELECT COUNT(*) FROM blog_posts WHERE status = 'published'"),
            'events' => $count("SELECT COUNT(*) FROM events WHERE status IN ('upcoming','ongoing') AND is_published = 1"),
            'testimonials' => $count('SELECT COUNT(*) FROM testimonials WHERE is_published = 1'),
            'countries' => $count('SELECT COUNT(*) FROM countries WHERE is_published = 1'),
        ];

        $recentApplications = Database::select(
            'SELECT id, reference, first_name, last_name, email, status, created_at
             FROM applications ORDER BY created_at DESC LIMIT 8'
        );

        $recentInquiries = Database::select(
            'SELECT id, full_name, email, subject, status, created_at
             FROM inquiries ORDER BY created_at DESC LIMIT 5'
        );

        $upcomingEvents = Database::select(
            "SELECT id, title, start_date, location, status FROM events
             WHERE is_published = 1 AND status IN ('upcoming','ongoing')
             ORDER BY start_date ASC LIMIT 5"
        );

        // Load is phrased per month for the last six months.
        $monthlyApplications = Database::select(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
             FROM applications
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY ym ORDER BY ym"
        );

        $statusBreakdown = Database::select(
            'SELECT status, COUNT(*) AS total FROM applications GROUP BY status ORDER BY total DESC'
        );

        $popularCountries = Database::select(
            'SELECT c.name, COUNT(a.id) AS total
             FROM applications a
             JOIN countries c ON c.id = a.preferred_country_id
             GROUP BY c.id, c.name
             ORDER BY total DESC LIMIT 5'
        );

        View::render('admin.dashboard', [
            'pageTitle' => 'Dashboard',
            'admin' => Auth::user(),
            'stats' => $stats,
            'recentApplications' => $recentApplications,
            'recentInquiries' => $recentInquiries,
            'upcomingEvents' => $upcomingEvents,
            'monthlyApplications' => $monthlyApplications,
            'statusBreakdown' => $statusBreakdown,
            'popularCountries' => $popularCountries,
        ], 'admin.layout');
    }
}
