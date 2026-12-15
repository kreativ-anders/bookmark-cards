<?php

// indexable: landing page, privacy and terms; app and account pages send noindex (header.php)
Kirby::plugin('kreativ-anders/seo', [
    'routes' => [
        [
            'pattern' => 'sitemap.xml',
            'action'  => function () {
                $site = site();
                // content only: file times of templates change with every deploy
                $urls = [$site->url() . '/' => max($site->homePage()->modified(), $site->modified())];
                foreach (['privacy', 'terms'] as $id) {
                    if ($legal = page($id)) {
                        $urls[$legal->url()] = $legal->modified();
                    }
                }

                $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
                $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
                foreach ($urls as $loc => $lastmod) {
                    $xml .= '  <url>' . "\n";
                    $xml .= '    <loc>' . Xml::encode($loc) . '</loc>' . "\n";
                    $xml .= '    <lastmod>' . date('c', $lastmod) . '</lastmod>' . "\n";
                    $xml .= '  </url>' . "\n";
                }
                $xml .= '</urlset>' . "\n";

                return new Kirby\Cms\Response($xml, 'application/xml');
            }
        ],
        [
            'pattern' => 'robots.txt',
            'action'  => function () {
                // no panel slug here: it would reveal the admin login, and the panel sends noindex, nofollow itself
                $lines = [
                    'User-agent: *',
                    'Allow: /',
                    'Disallow: /user',
                    'Disallow: /logout',
                    'Disallow: /api',
                    '',
                    'Sitemap: ' . site()->url() . '/sitemap.xml',
                ];

                return new Kirby\Cms\Response(implode("\n", $lines) . "\n", 'text/plain');
            }
        ],
        [
            // RFC 9116. A route, not a file: on the server .well-known/ belongs to root
            // (Let's Encrypt), so a tracked file there makes git pull fail on deploy
            'pattern' => '.well-known/security.txt',
            'action'  => function () {
                $lines = [
                    'Contact: mailto:security@kreativ-anders.de',
                    // rolling, so it never goes stale (RFC: less than a year ahead)
                    'Expires: ' . gmdate('Y-m-d\T00:00:00.000\Z', strtotime('+180 days')),
                    'Preferred-Languages: en, de',
                    'Canonical: ' . site()->url() . '/.well-known/security.txt',
                ];

                return new Kirby\Cms\Response(implode("\n", $lines) . "\n", 'text/plain');
            }
        ],
    ],
]);
