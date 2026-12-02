<?php

declare(strict_types=1);

namespace ApplyHub\Models;

use ApplyHub\Core\Database;

/**
 * Read model for public website content.
 *
 * Every method returns published rows only, so unpublished content can never
 * leak onto the front end.
 */
final class Content
{
    /** @return array<int,array<string,mixed>> */
    public static function navigation(): array
    {
        $items = Database::select(
            'SELECT * FROM navigation_items WHERE is_enabled = 1 AND parent_id IS NULL ORDER BY sort_order, id'
        );

        $children = Database::select(
            'SELECT * FROM navigation_items WHERE is_enabled = 1 AND parent_id IS NOT NULL ORDER BY sort_order, id'
        );

        $grouped = [];
        foreach ($children as $child) {
            $grouped[(int) $child['parent_id']][] = $child;
        }

        foreach ($items as &$item) {
            $item['children'] = $grouped[(int) $item['id']] ?? [];
        }

        return $items;
    }

    /** @return array<int,array<string,mixed>> */
    public static function footerColumns(): array
    {
        $columns = Database::select('SELECT * FROM footer_columns WHERE is_enabled = 1 ORDER BY sort_order, id');
        if ($columns === []) {
            return [];
        }

        $ids = array_map(static fn (array $c): int => (int) $c['id'], $columns);
        $in = implode(',', array_fill(0, count($ids), '?'));

        $links = Database::select(
            "SELECT * FROM footer_links WHERE is_enabled = 1 AND column_id IN ({$in}) ORDER BY sort_order, id",
            $ids
        );

        $grouped = [];
        foreach ($links as $link) {
            $grouped[(int) $link['column_id']][] = $link;
        }

        foreach ($columns as &$column) {
            $column['links'] = $grouped[(int) $column['id']] ?? [];
        }

        return $columns;
    }

    /** @return array<int,array<string,mixed>> */
    public static function homepageSections(): array
    {
        return Database::select('SELECT * FROM homepage_sections WHERE is_enabled = 1 ORDER BY sort_order, id');
    }

    /** @return array<string,mixed>|null */
    public static function homepageSection(string $key): ?array
    {
        return Database::first(
            'SELECT * FROM homepage_sections WHERE section_key = :k AND is_enabled = 1 LIMIT 1',
            ['k' => $key]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function features(int $limit = 6): array
    {
        return Database::select(
            'SELECT * FROM features WHERE is_enabled = 1 ORDER BY sort_order, id LIMIT ' . max(1, $limit)
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function services(int $limit = 0, bool $featuredOnly = false): array
    {
        $sql = 'SELECT * FROM services WHERE is_published = 1';
        if ($featuredOnly) {
            $sql .= ' AND is_featured = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        return Database::select($sql);
    }

    /** @return array<string,mixed>|null */
    public static function service(string $slug): ?array
    {
        return Database::first(
            'SELECT * FROM services WHERE slug = :slug AND is_published = 1 LIMIT 1',
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function countries(int $limit = 0, bool $featuredOnly = false): array
    {
        $sql = 'SELECT * FROM countries WHERE is_published = 1';
        if ($featuredOnly) {
            $sql .= ' AND is_featured = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        return Database::select($sql);
    }

    /** @return array<string,mixed>|null */
    public static function country(string $slug): ?array
    {
        return Database::first(
            'SELECT * FROM countries WHERE slug = :slug AND is_published = 1 LIMIT 1',
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function universities(int $limit = 0, bool $featuredOnly = false, ?int $countryId = null, string $level = '', string $category = ''): array
    {
        $sql = 'SELECT u.*, c.name AS country_name, c.slug AS country_slug
                FROM universities u
                JOIN countries c ON c.id = u.country_id
                WHERE u.is_published = 1';
        $params = [];

        if ($featuredOnly) {
            $sql .= ' AND u.is_featured = 1';
        }
        if ($countryId !== null && $countryId > 0) {
            $sql .= ' AND u.country_id = :country';
            $params['country'] = $countryId;
        }
        if ($level !== '') {
            $sql .= ' AND u.study_levels LIKE :level';
            $params['level'] = '%' . $level . '%';
        }
        if ($category !== '') {
            $sql .= ' AND u.course_categories LIKE :category';
            $params['category'] = '%' . $category . '%';
        }

        $sql .= ' ORDER BY u.is_featured DESC, u.sort_order, u.name';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }

        return Database::select($sql, $params);
    }

    /** @return array<string,mixed>|null */
    public static function university(string $slug): ?array
    {
        return Database::first(
            'SELECT u.*, c.name AS country_name, c.slug AS country_slug
             FROM universities u
             JOIN countries c ON c.id = u.country_id
             WHERE u.slug = :slug AND u.is_published = 1
             LIMIT 1',
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function universityPrograms(int $universityId): array
    {
        return Database::select(
            'SELECT * FROM university_programs WHERE university_id = :id AND is_published = 1 ORDER BY level, name',
            ['id' => $universityId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function testimonials(int $limit = 6): array
    {
        return Database::select(
            'SELECT t.*, c.name AS country_name
             FROM testimonials t
             LEFT JOIN countries c ON c.id = t.country_id
             WHERE t.is_published = 1 AND t.is_approved = 1
             ORDER BY t.is_featured DESC, t.sort_order, t.id DESC
             LIMIT ' . max(1, $limit)
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function team(int $limit = 0, bool $featuredOnly = false): array
    {
        $sql = 'SELECT * FROM team_members WHERE is_published = 1';
        if ($featuredOnly) {
            $sql .= ' AND is_featured = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        return Database::select($sql);
    }

    /** @return array<string,mixed>|null */
    public static function director(): ?array
    {
        return Database::first(
            'SELECT * FROM director_messages WHERE is_published = 1 ORDER BY display_position, id LIMIT 1'
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function posts(int $limit = 6, ?int $categoryId = null, string $search = ''): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug, a.name AS author_name
                FROM blog_posts p
                LEFT JOIN blog_categories c ON c.id = p.category_id
                LEFT JOIN admin_users a ON a.id = p.author_id
                WHERE p.status = \'published\' AND (p.published_at IS NULL OR p.published_at <= NOW())';
        $params = [];

        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND p.category_id = :category';
            $params['category'] = $categoryId;
        }
        if ($search !== '') {
            $sql .= ' AND (p.title LIKE :searchTitle OR p.excerpt LIKE :searchExcerpt)';
            $params['searchTitle'] = '%' . $search . '%';
            $params['searchExcerpt'] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY p.published_at DESC, p.id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }

        return Database::select($sql, $params);
    }

    /** @return array<string,mixed>|null */
    public static function post(string $slug): ?array
    {
        return Database::first(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, a.name AS author_name
             FROM blog_posts p
             LEFT JOIN blog_categories c ON c.id = p.category_id
             LEFT JOIN admin_users a ON a.id = p.author_id
             WHERE p.slug = :slug AND p.status = \'published\'
               AND (p.published_at IS NULL OR p.published_at <= NOW())
             LIMIT 1',
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function events(int $limit = 6, bool $upcomingOnly = false): array
    {
        $sql = 'SELECT * FROM events WHERE is_published = 1';
        if ($upcomingOnly) {
            $sql .= " AND status IN ('upcoming','ongoing') AND start_date >= CURDATE()";
        }
        $sql .= ' ORDER BY start_date ASC, start_time ASC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        return Database::select($sql);
    }

    /** @return array<string,mixed>|null */
    public static function event(string $slug): ?array
    {
        return Database::first(
            'SELECT * FROM events WHERE slug = :slug AND is_published = 1 LIMIT 1',
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function faqCategories(): array
    {
        return Database::select('SELECT * FROM faq_categories WHERE is_published = 1 ORDER BY sort_order, id');
    }

    /** @return array<int,array<string,mixed>> */
    public static function faqs(?int $categoryId = null): array
    {
        $sql = 'SELECT f.*, c.name AS category_name FROM faqs f
                LEFT JOIN faq_categories c ON c.id = f.category_id
                WHERE f.is_published = 1';
        $params = [];
        if ($categoryId !== null) {
            $sql .= ' AND f.category_id = :cat';
            $params['cat'] = $categoryId;
        }
        $sql .= ' ORDER BY f.sort_order, f.id';
        return Database::select($sql, $params);
    }

    /** @return array<int,array<string,mixed>> */
    public static function galleryImages(string $category = '', int $limit = 0): array
    {
        $sql = 'SELECT * FROM gallery_images WHERE is_published = 1';
        $params = [];
        if ($category !== '') {
            $sql .= ' AND category = :category';
            $params['category'] = $category;
        }
        $sql .= ' ORDER BY sort_order, id';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        return Database::select($sql, $params);
    }

    /** @return array<string,mixed>|null */
    public static function page(string $slug): ?array
    {
        return Database::first(
            'SELECT * FROM pages WHERE slug = :slug AND is_published = 1 LIMIT 1',
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function pageSections(int $pageId): array
    {
        return Database::select(
            'SELECT * FROM page_sections WHERE page_id = :id AND is_enabled = 1 ORDER BY sort_order, id',
            ['id' => $pageId]
        );
    }

    /** @return array<string,mixed>|null */
    public static function seo(string $pageKey): ?array
    {
        return Database::first('SELECT * FROM seo_metadata WHERE page_key = :k LIMIT 1', ['k' => $pageKey]);
    }

    /* ------------------------------------------------------------------
       Paginated listings (used by the public archive pages)
       ------------------------------------------------------------------ */

    /** @return array<int,array<string,mixed>> */
    public static function servicesPaginated(int $limit, int $offset, string $search = ''): array
    {
        $sql = 'SELECT * FROM services WHERE is_published = 1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (title LIKE :searchTitle OR short_description LIKE :searchDescription)';
            $params['searchTitle'] = '%' . $search . '%';
            $params['searchDescription'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY sort_order, id LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        return Database::select($sql, $params);
    }

    public static function countServices(string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM services WHERE is_published = 1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (title LIKE :searchTitle OR short_description LIKE :searchDescription)';
            $params['searchTitle'] = '%' . $search . '%';
            $params['searchDescription'] = '%' . $search . '%';
        }
        return (int) Database::scalar($sql, $params);
    }

    /** @return array<int,array<string,mixed>> */
    public static function universitiesPaginated(
        int $limit,
        int $offset,
        int $countryId = 0,
        string $level = '',
        string $category = '',
        string $search = ''
    ): array {
        [$where, $params] = self::universityFilters($countryId, $level, $category, $search);
        $sql = 'SELECT u.*, c.name AS country_name, c.slug AS country_slug
                FROM universities u JOIN countries c ON c.id = u.country_id
                WHERE u.is_published = 1' . $where
            . ' ORDER BY u.is_featured DESC, u.sort_order, u.name'
            . ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        return Database::select($sql, $params);
    }

    public static function countUniversities(int $countryId = 0, string $level = '', string $category = '', string $search = ''): int
    {
        [$where, $params] = self::universityFilters($countryId, $level, $category, $search);
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM universities u JOIN countries c ON c.id = u.country_id WHERE u.is_published = 1' . $where,
            $params
        );
    }

    /**
     * @return array{0:string,1:array<string,mixed>}
     */
    private static function universityFilters(int $countryId, string $level, string $category, string $search): array
    {
        $sql = '';
        $params = [];
        if ($countryId > 0) {
            $sql .= ' AND u.country_id = :country';
            $params['country'] = $countryId;
        }
        if ($level !== '') {
            $sql .= ' AND u.study_levels LIKE :level';
            $params['level'] = '%' . $level . '%';
        }
        if ($category !== '') {
            $sql .= ' AND u.course_categories LIKE :category';
            $params['category'] = '%' . $category . '%';
        }
        if ($search !== '') {
            $sql .= ' AND (u.name LIKE :searchName OR u.city LIKE :searchCity OR u.description LIKE :searchDescription)';
            $params['searchName'] = '%' . $search . '%';
            $params['searchCity'] = '%' . $search . '%';
            $params['searchDescription'] = '%' . $search . '%';
        }
        return [$sql, $params];
    }

    /** @return array<int,array<string,mixed>> */
    public static function postsPaginated(int $limit, int $offset, int $categoryId = 0, string $search = ''): array
    {
        [$where, $params] = self::postFilters($categoryId, $search);
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug, a.name AS author_name
                FROM blog_posts p
                LEFT JOIN blog_categories c ON c.id = p.category_id
                LEFT JOIN admin_users a ON a.id = p.author_id
                WHERE p.status = \'published\' AND (p.published_at IS NULL OR p.published_at <= NOW())' . $where
            . ' ORDER BY p.is_featured DESC, p.published_at DESC, p.id DESC'
            . ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        return Database::select($sql, $params);
    }

    public static function countPosts(int $categoryId = 0, string $search = ''): int
    {
        [$where, $params] = self::postFilters($categoryId, $search);
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM blog_posts p WHERE p.status = \'published\' AND (p.published_at IS NULL OR p.published_at <= NOW())' . $where,
            $params
        );
    }

    /**
     * @return array{0:string,1:array<string,mixed>}
     */
    private static function postFilters(int $categoryId, string $search): array
    {
        $sql = '';
        $params = [];
        if ($categoryId > 0) {
            $sql .= ' AND p.category_id = :category';
            $params['category'] = $categoryId;
        }
        if ($search !== '') {
            $sql .= ' AND (p.title LIKE :searchTitle OR p.excerpt LIKE :searchExcerpt OR p.content LIKE :searchContent)';
            $params['searchTitle'] = '%' . $search . '%';
            $params['searchExcerpt'] = '%' . $search . '%';
            $params['searchContent'] = '%' . $search . '%';
        }
        return [$sql, $params];
    }

    /** @return array<int,array<string,mixed>> */
    public static function eventsPaginated(int $limit, int $offset, string $filter = 'upcoming'): array
    {
        [$where] = self::eventFilters($filter);
        return Database::select(
            'SELECT * FROM events WHERE is_published = 1' . $where
            . " ORDER BY start_date " . ($filter === 'past' ? 'DESC' : 'ASC')
            . ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset)
        );
    }

    public static function countEvents(string $filter = 'upcoming'): int
    {
        [$where] = self::eventFilters($filter);
        return (int) Database::scalar('SELECT COUNT(*) FROM events WHERE is_published = 1' . $where);
    }

    /** @return array{0:string} */
    private static function eventFilters(string $filter): array
    {
        if ($filter === 'upcoming') {
            return [" AND status IN ('upcoming','ongoing') AND start_date >= CURDATE()"];
        }
        if ($filter === 'past') {
            return [" AND (status = 'completed' OR start_date < CURDATE())"];
        }
        return [''];
    }

    /** @return array<int,array<string,mixed>> */
    public static function postTags(int $postId): array
    {
        return Database::select(
            'SELECT t.* FROM blog_tags t JOIN blog_post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = :id ORDER BY t.name',
            ['id' => $postId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function relatedPosts(int $postId, int $categoryId, int $limit = 3): array
    {
        $sql = 'SELECT p.*, c.name AS category_name FROM blog_posts p
                LEFT JOIN blog_categories c ON c.id = p.category_id
                WHERE p.status = \'published\' AND (p.published_at IS NULL OR p.published_at <= NOW()) AND p.id <> :id';
        $params = ['id' => $postId];
        if ($categoryId > 0) {
            $sql .= ' AND p.category_id = :cat';
            $params['cat'] = $categoryId;
        }
        $sql .= ' ORDER BY p.published_at DESC LIMIT ' . max(1, $limit);
        return Database::select($sql, $params);
    }

    /** @return array<int,array<string,mixed>> */
    public static function albums(): array
    {
        return Database::select('SELECT * FROM gallery_albums WHERE is_published = 1 ORDER BY sort_order, id');
    }

    /** @return array<string,mixed>|null */
    public static function album(string $slug): ?array
    {
        return Database::first(
            'SELECT * FROM gallery_albums WHERE slug = :slug AND is_published = 1 LIMIT 1',
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function albumImages(int $albumId): array
    {
        return Database::select(
            'SELECT * FROM gallery_images WHERE album_id = :id AND is_published = 1 ORDER BY sort_order, id',
            ['id' => $albumId]
        );
    }

    /** @return array<int,string> */
    public static function galleryCategories(): array
    {
        $rows = Database::select(
            'SELECT DISTINCT category FROM gallery_images WHERE is_published = 1 ORDER BY category'
        );
        return array_values(array_filter(array_map(static fn (array $r): string => (string) $r['category'], $rows)));
    }

    /** @return array<int,string> */
    public static function universityLevels(): array
    {
        $rows = Database::select('SELECT study_levels FROM universities WHERE is_published = 1');
        $values = [];
        foreach ($rows as $row) {
            foreach (csv_to_array((string) ($row['study_levels'] ?? '')) as $value) {
                $values[$value] = true;
            }
        }
        $values = array_keys($values);
        sort($values);
        return $values;
    }

    /** @return array<int,string> */
    public static function universityCategories(): array
    {
        $rows = Database::select('SELECT course_categories FROM universities WHERE is_published = 1');
        $values = [];
        foreach ($rows as $row) {
            foreach (csv_to_array((string) ($row['course_categories'] ?? '')) as $value) {
                $values[$value] = true;
            }
        }
        $values = array_keys($values);
        sort($values);
        return $values;
    }

    public static function incrementPostViews(int $postId): void
    {
        Database::execute('UPDATE blog_posts SET views = views + 1 WHERE id = :id', ['id' => $postId]);
    }

    /** @return array<int,array<string,mixed>> */
    public static function faqsGroupedByCategory(): array
    {
        $faqs = self::faqs();
        $groups = [];
        foreach ($faqs as $faq) {
            $name = trim((string) ($faq['category_name'] ?? ''));
            $groups[$name !== '' ? $name : 'General'][] = $faq;
        }
        return $groups;
    }

    private function __construct()
    {
    }
}
