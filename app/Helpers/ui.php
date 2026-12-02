<?php

declare(strict_types=1);

/**
 * Inline SVG icon set. One consistent stroke style across the site.
 */

if (!function_exists('icon')) {
    function icon(string $name, string $class = 'icon', int $size = 24): string
    {
        $paths = \ApplyHub\Core\Icon::paths();
        $body = $paths[$name] ?? $paths['sparkle'] ?? '';

        return '<svg class="' . e($class) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" '
            . 'fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" '
            . 'stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
    }
}

if (!function_exists('social_links')) {
    /**
     * @return array<int,array{network:string,url:string}>
     */
    function social_links(): array
    {
        $networks = ['facebook', 'instagram', 'linkedin', 'youtube', 'tiktok'];
        $links = [];
        foreach ($networks as $network) {
            $url = trim((string) \ApplyHub\Core\Setting::get($network, ''));
            if ($url !== '') {
                $links[] = ['network' => $network, 'url' => $url];
            }
        }
        return $links;
    }
}

if (!function_exists('photo_for')) {
    function photo_for(string $context, string $key = ''): string
    {
        $photos = [
            'home-intro' => '/images/students-campus.jpg',
            'director' => '/images/counselling-team.jpg',
            'destination' => [
                'united-kingdom' => '/images/university-campus.jpg',
                'australia' => '/images/students-campus.jpg',
                'canada' => '/images/library-study.jpg',
                'united-states' => '/images/student-laptop.jpg',
                'new-zealand' => '/images/university-campus.jpg',
                'europe' => '/images/study-travel.jpg',
                'default' => ['/images/university-campus.jpg', '/images/students-campus.jpg', '/images/study-travel.jpg'],
            ],
            'university' => [
                'default' => ['/images/university-campus.jpg', '/images/library-study.jpg', '/images/students-campus.jpg'],
            ],
            'service' => [
                'career-and-academic-counselling' => '/images/counselling-team.jpg',
                'study-destination-guidance' => '/images/study-travel.jpg',
                'university-and-course-selection' => '/images/university-campus.jpg',
                'university-application-assistance' => '/images/student-laptop.jpg',
                'scholarship-guidance' => '/images/library-study.jpg',
                'ielts-and-english-language-guidance' => '/images/students-campus.jpg',
                'student-visa-application-guidance' => '/images/study-travel.jpg',
                'pre-departure-guidance' => '/images/study-travel.jpg',
                'default' => ['/images/counselling-team.jpg', '/images/students-campus.jpg', '/images/student-laptop.jpg'],
            ],
            'blog' => [
                'scholarships' => '/images/library-study.jpg',
                'visa-and-immigration' => '/images/study-travel.jpg',
                'student-life' => '/images/students-campus.jpg',
                'news' => '/images/student-event.jpg',
                'default' => ['/images/student-laptop.jpg', '/images/library-study.jpg', '/images/students-campus.jpg'],
            ],
            'event' => '/images/student-event.jpg',
            'gallery' => [
                'default' => ['/images/student-event.jpg', '/images/students-campus.jpg', '/images/counselling-team.jpg'],
            ],
        ];

        $selection = $photos[$context] ?? $photos['home-intro'];
        if (is_string($selection)) {
            return $selection;
        }
        if ($key !== '' && isset($selection[$key]) && is_string($selection[$key])) {
            return $selection[$key];
        }

        $choices = $selection['default'] ?? array_values($selection);
        if (is_string($choices)) {
            return $choices;
        }

        $choices = array_values($choices);
        $index = hexdec(hash('crc32b', $key !== '' ? $key : $context)) % count($choices);

        return $choices[$index];
    }
}
