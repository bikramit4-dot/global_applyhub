<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Database;
use ApplyHub\Models\Content;

/**
 * XML sitemap and robots.txt generated from live content.
 */
final class SitemapController
{
    public function xml(): void
    {
        header('Content-Type: application/xml; charset=utf-8');

        $urls = [
            ['loc' => absolute_url('/'), 'priority' => '1.0'],
            ['loc' => absolute_url('/about'), 'priority' => '0.8'],
            ['loc' => absolute_url('/services'), 'priority' => '0.9'],
            ['loc' => absolute_url('/destinations'), 'priority' => '0.8'],
            ['loc' => absolute_url('/universities'), 'priority' => '0.9'],
            ['loc' => absolute_url('/blog'), 'priority' => '0.8'],
            ['loc' => absolute_url('/events'), 'priority' => '0.6'],
            ['loc' => absolute_url('/faq'), 'priority' => '0.7'],
            ['loc' => absolute_url('/gallery'), 'priority' => '0.6'],
            ['loc' => absolute_url('/contact'), 'priority' => '0.8'],
            ['loc' => absolute_url('/apply'), 'priority' => '0.9'],
        ];

        foreach (Content::services() as $row) {
            $urls[] = ['loc' => absolute_url('/services/' . $row['slug']), 'priority' => '0.7'];
        }
        foreach (Content::countries() as $row) {
            $urls[] = ['loc' => absolute_url('/destinations/' . $row['slug']), 'priority' => '0.7'];
        }
        foreach (Content::universities() as $row) {
            if ((int) $row['is_verified'] === 1) {
                $urls[] = ['loc' => absolute_url('/universities/' . $row['slug']), 'priority' => '0.7'];
            }
        }
        foreach (Content::posts(0) as $row) {
            $urls[] = [
                'loc' => absolute_url('/blog/' . $row['slug']),
                'lastmod' => format_date((string) ($row['updated_at'] ?? ''), 'Y-m-d'),
                'priority' => '0.6',
            ];
        }
        foreach (Content::events(0) as $row) {
            $urls[] = ['loc' => absolute_url('/events/' . $row['slug']), 'priority' => '0.5'];
        }
        foreach (Database::select('SELECT slug FROM pages WHERE is_published = 1') as $row) {
            $urls[] = ['loc' => absolute_url('/p/' . $row['slug']), 'priority' => '0.5'];
        }
        foreach (Content::albums() as $row) {
            $urls[] = ['loc' => absolute_url('/gallery/' . $row['slug']), 'priority' => '0.4'];
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $entry) {
            echo '  <url><loc>' . e($entry['loc']) . '</loc>';
            if (!empty($entry['lastmod'])) {
                echo '<lastmod>' . e($entry['lastmod']) . '</lastmod>';
            }
            echo '<priority>' . e($entry['priority']) . '</priority></url>' . "\n";
        }
        echo '</urlset>';
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /storage/\n";
        echo "\nSitemap: " . absolute_url('/sitemap.xml') . "\n";
    }
}
