<?php

declare(strict_types=1);

/**
 * Admin sidebar structure.
 *
 * Each item: label, url, icon, permission (null = any signed-in admin),
 * enabled (false hides the link until that module is built).
 */

return [
    [
        'heading' => null,
        'items' => [
            ['label' => 'Dashboard', 'url' => '/admin', 'icon' => 'dashboard', 'permission' => 'dashboard.view', 'enabled' => true],
        ],
    ],
    [
        'heading' => 'Website Content',
        'items' => [
            ['label' => 'Homepage', 'url' => '/admin/homepage', 'icon' => 'image', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Pages', 'url' => '/admin/pages', 'icon' => 'document', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Page Sections', 'url' => '/admin/page-sections', 'icon' => 'document', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Services', 'url' => '/admin/services', 'icon' => 'compass', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Study Destinations', 'url' => '/admin/destinations', 'icon' => 'globe', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Universities', 'url' => '/admin/universities', 'icon' => 'building', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'University Programs', 'url' => '/admin/university-programs', 'icon' => 'book', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Testimonials', 'url' => '/admin/testimonials', 'icon' => 'quote', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Team', 'url' => '/admin/team', 'icon' => 'users', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Director Message', 'url' => '/admin/director', 'icon' => 'shield', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'FAQ', 'url' => '/admin/faqs', 'icon' => 'book', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'FAQ Categories', 'url' => '/admin/faq-categories', 'icon' => 'book', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Homepage Features', 'url' => '/admin/features', 'icon' => 'sparkle', 'permission' => 'content.edit', 'enabled' => true],
        ],
    ],
    [
        'heading' => 'Blog & Media',
        'items' => [
            ['label' => 'Blog Posts', 'url' => '/admin/blog', 'icon' => 'document', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Blog Categories', 'url' => '/admin/blog-categories', 'icon' => 'book', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Events', 'url' => '/admin/events', 'icon' => 'calendar', 'permission' => 'content.edit', 'enabled' => true],
            ['label' => 'Gallery', 'url' => '/admin/gallery', 'icon' => 'image', 'permission' => 'media.create', 'enabled' => true],
            ['label' => 'Gallery Albums', 'url' => '/admin/gallery-albums', 'icon' => 'image', 'permission' => 'media.create', 'enabled' => true],
            ['label' => 'Media Library', 'url' => '/admin/media', 'icon' => 'image', 'permission' => 'media.view', 'enabled' => true],
        ],
    ],
    [
        'heading' => 'Students',
        'items' => [
            ['label' => 'Applications', 'url' => '/admin/applications', 'icon' => 'document', 'permission' => 'applications.view', 'enabled' => true],
            ['label' => 'Inquiries', 'url' => '/admin/inquiries', 'icon' => 'mail', 'permission' => 'inquiries.view', 'enabled' => true],
        ],
    ],
    [
        'heading' => 'System',
        'items' => [
            ['label' => 'Navigation & Footer', 'url' => '/admin/navigation', 'icon' => 'menu', 'permission' => 'settings.manage', 'enabled' => true],
            ['label' => 'Website Settings', 'url' => '/admin/settings', 'icon' => 'target', 'permission' => 'settings.manage', 'enabled' => true],
            ['label' => 'Email Templates', 'url' => '/admin/email-templates', 'icon' => 'mail', 'permission' => 'settings.manage', 'enabled' => true],
            ['label' => 'SEO', 'url' => '/admin/seo', 'icon' => 'search', 'permission' => 'seo.manage', 'enabled' => true],
            ['label' => 'Admin Users', 'url' => '/admin/users', 'icon' => 'users', 'permission' => 'users.manage', 'enabled' => true],
            ['label' => 'Activity Logs', 'url' => '/admin/activity', 'icon' => 'clock', 'permission' => 'logs.view', 'enabled' => true],
        ],
    ],
];
