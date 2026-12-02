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
 * Blog and events: archives, article pages, event pages and registration.
 */
final class BlogController
{
    public function index(): void
    {
        $tab = (string) ($_GET['tab'] ?? 'posts') === 'events' ? 'events' : 'posts';
        $categorySlug = trim((string) ($_GET['category'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));
        $eventFilter = (string) ($_GET['when'] ?? 'upcoming') === 'past' ? 'past' : 'upcoming';

        $categories = Database::select('SELECT * FROM blog_categories WHERE is_published = 1 ORDER BY sort_order, id');
        $categoryId = 0;
        $activeCategory = null;
        foreach ($categories as $category) {
            if ($categorySlug !== '' && $category['slug'] === $categorySlug) {
                $categoryId = (int) $category['id'];
                $activeCategory = $category;
            }
        }

        $perPage = (int) config('app.pagination.blog', 6);
        if ($tab === 'events') {
            $total = Content::countEvents($eventFilter);
            $meta = paginate($total, $perPage);
            $items = Content::eventsPaginated($perPage, $meta['offset'], $eventFilter);
        } else {
            $total = Content::countPosts($categoryId, $search);
            $meta = paginate($total, $perPage);
            $items = Content::postsPaginated($perPage, $meta['offset'], $categoryId, $search);
        }

        $seo = Content::seo('blog');

        View::render('public.blog.index', [
            'pageTitle' => $seo['seo_title'] ?? ('Blog & Events | ' . Setting::get('company_name')),
            'metaDescription' => $seo['meta_description'] ?? 'Study-abroad guides, scholarship advice, visa explainers and upcoming events.',
            'canonical' => url('/blog'),
            'robots' => $seo['robots'] ?? 'index,follow',
            'tab' => $tab,
            'page' => Content::page('blog'),
            'posts' => $tab === 'posts' ? $items : [],
            'events' => $tab === 'events' ? $items : [],
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'eventFilter' => $eventFilter,
            'search' => $search,
            'meta' => $meta,
            'upcomingEvents' => Content::events(3, true),
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Blog & Events', 'url' => null],
            ],
        ], 'public.layout');
    }

    /** @param array<string,string> $params */
    public function post(array $params): void
    {
        $post = Content::post((string) ($params['slug'] ?? ''));
        if ($post === null) {
            (new PageController())->notFound();
            return;
        }

        Content::incrementPostViews((int) $post['id']);

        View::render('public.blog.show', [
            'pageTitle' => $post['meta_title'] ?: ($post['title'] . ' | ' . Setting::get('company_name')),
            'metaDescription' => (string) ($post['meta_description'] ?: $post['excerpt']),
            'canonical' => (string) ($post['canonical_url'] ?: url('/blog/' . $post['slug'])),
            'robots' => (string) ($post['robots'] ?? 'index,follow'),
            'ogImage' => !empty($post['og_image']) ? url((string) $post['og_image']) : (!empty($post['featured_image']) ? url((string) $post['featured_image']) : null),
            'ogType' => 'article',
            'post' => $post,
            'tags' => Content::postTags((int) $post['id']),
            'related' => Content::relatedPosts((int) $post['id'], (int) ($post['category_id'] ?? 0), 3),
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Blog & Events', 'url' => '/blog'],
                ['label' => (string) $post['title'], 'url' => null],
            ],
        ], 'public.layout');
    }

    public function events(): void
    {
        $_GET['tab'] = 'events';
        $this->index();
    }

    /** @param array<string,string> $params */
    public function event(array $params): void
    {
        $event = Content::event((string) ($params['slug'] ?? ''));
        if ($event === null) {
            (new PageController())->notFound();
            return;
        }

        View::render('public.blog.event', [
            'pageTitle' => $event['meta_title'] ?: ($event['title'] . ' | ' . Setting::get('company_name')),
            'metaDescription' => (string) ($event['meta_description'] ?: $event['excerpt']),
            'canonical' => url('/events/' . $event['slug']),
            'ogImage' => !empty($event['banner']) ? url((string) $event['banner']) : null,
            'event' => $event,
            'registered' => isset($_GET['registered']),
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Events', 'url' => '/events'],
                ['label' => (string) $event['title'], 'url' => null],
            ],
        ], 'public.layout');
    }

    /** @param array<string,string> $params */
    public function register(array $params): void
    {
        $event = Content::event((string) ($params['slug'] ?? ''));
        if ($event === null) {
            (new PageController())->notFound();
            return;
        }

        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            redirect('/events/' . $event['slug']);
        }

        $validator = Validator::make($_POST, [
            'full_name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|max:40',
            'message' => 'nullable|max:1000',
        ], [
            'full_name' => 'Full name',
            'email' => 'Email address',
            'phone' => 'Phone number',
            'message' => 'Message',
        ]);

        if ($validator->fails()) {
            set_errors($validator->errors());
            set_old($_POST);
            flash('error', $validator->firstError() ?? 'Please check the form.');
            redirect('/events/' . $event['slug']);
        }

        $data = $validator->validated();

        $recent = (int) Database::scalar(
            'SELECT COUNT(*) FROM event_registrations WHERE ip_address = :ip AND created_at > (NOW() - INTERVAL 10 MINUTE)',
            ['ip' => client_ip()]
        );
        if ($recent >= 3) {
            flash('error', 'Too many registrations from this connection. Please try again later.');
            redirect('/events/' . $event['slug']);
        }

        Database::insert(
            'INSERT INTO event_registrations (event_id, full_name, email, phone, message, ip_address)
             VALUES (:event, :name, :email, :phone, :message, :ip)',
            [
                'event' => $event['id'],
                'name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'message' => $data['message'] ?? null,
                'ip' => client_ip(),
            ]
        );

        $vars = [
            'name' => (string) $data['full_name'],
            'event' => (string) $event['title'],
            'date' => format_date((string) $event['start_date'], 'j F Y'),
            'location' => (string) ($event['location'] ?? ''),
        ];
        $template = Mailer::fromTemplate('event_registration', $vars);
        if ($template !== null) {
            Mailer::send([['email' => (string) $data['email'], 'name' => (string) $data['full_name']]], $template['subject'], $template['body']);
        }

        flash('success', 'Your place has been requested. We will confirm by email.');
        redirect('/events/' . $event['slug'] . '?registered=1');
    }
}
