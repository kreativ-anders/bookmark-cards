<?php

/**
 * Panel Stats Plugin
 * Provides dynamic statistics for the Kirby panel
 */

/**
 * All bookmarks of all users as [user id => bookmarks]
 */
function panelStatsBookmarks(): array
{
    // every stat needs the bookmarks: parse each user's YAML once (an update creates a new user object)
    static $parsed = null;
    $parsed ??= new WeakMap();
    $all = [];

    foreach (kirby()->users() as $user) {
        $parsed[$user] ??= is_array($bookmarks = $user->bookmarks()->yaml()) ? $bookmarks : [];
        $all[$user->id()] = $parsed[$user];
    }

    return $all;
}

/**
 * Bookmark titles, tags and domains shown in stats: never evaluate queries from user input.
 * Kirby 6 string templates also evaluate single braces ({ query }), so every brace is
 * replaced by its fullwidth look-alike (｛ ｝), which the template engine ignores.
 */
function panelStatsLabel(string $value): string
{
    return str_replace(['{', '}'], ['｛', '｝'], $value);
}

function panelStatsPercentage(int|float $part, int|float $total, string $empty = '0%'): string
{
    return $total > 0 ? round(($part / $total) * 100, 1) . '%' : $empty;
}

/**
 * Chart item for the `chart` section (index.js)
 * color: series-1…3 (categorical) or good/warning/critical (status)
 */
function panelStatsBar(string $label, int $value, string|null $info = null, string $color = 'series-1', string|null $image = null): array
{
    return compact('label', 'value', 'info', 'color', 'image');
}

/**
 * Chart bars of the most widespread values: [name => [user id => bookmark count]]
 * ranked by number of users, then by number of bookmarks, then alphabetical.
 * The bar shows the users, the info how often they used it ("2 users · 51×").
 *
 * @param callable|null $image name => image URL
 */
function panelStatsUsage(array $usage, callable|null $image = null, int $limit = 8): array
{
    $rows = [];
    foreach ($usage as $name => $users) {
        $rows[] = ['name' => (string)$name, 'users' => count($users), 'count' => array_sum($users)];
    }

    usort($rows, fn ($a, $b) => [$b['users'], $b['count'], $a['name']] <=> [$a['users'], $a['count'], $b['name']]);

    return array_map(fn ($row) => panelStatsBar(
        $row['name'],
        $row['users'],
        ($row['users'] === 1 ? 'user' : 'users') . ' · ' . $row['count'] . '×',
        'series-1',
        $image ? $image($row['name']) : null
    ), array_slice($rows, 0, $limit));
}

/**
 * Blueprint of a dashboard view (site/blueprints/dashboard/<name>.yml),
 * its fields query the site. Null for unknown dashboards.
 */
function panelStatsDashboard(string $name): Kirby\Cms\Blueprint|null
{
    if (in_array($name, ['bookmarks', 'users'], true) === false) {
        return null;
    }

    return Kirby\Cms\Blueprint::factory(site(), 'dashboard/' . $name);
}

/**
 * Chart items (site.userMixChart etc.) as reports of Kirby's native stats field:
 * the bar value becomes the stat value, its info (or the share of the total
 * for stacked charts without info) the stat info, its color the stat theme.
 * Labels come from user input (tags, logo names), so queries are never evaluated.
 */
function panelStatsChartReports(array $items, string|null $icon = null, string|null $empty = null): array
{
    if ($items === [] || array_sum(array_column($items, 'value')) === 0 && $empty !== null) {
        return $empty === null ? [] : [['label' => $empty, 'value' => '0', 'icon' => $icon]];
    }

    $total  = array_sum(array_column($items, 'value'));
    $themes = ['good' => 'positive', 'warning' => 'notice', 'critical' => 'negative'];

    return array_map(fn (array $item) => [
        'label' => panelStatsLabel((string)$item['label']),
        'value' => (string)$item['value'],
        'info'  => panelStatsLabel((string)($item['info'] ?? panelStatsPercentage($item['value'], $total))),
        'icon'  => $icon,
        'theme' => $themes[$item['color'] ?? ''] ?? null,
    ], $items);
}

/**
 * Panel view of a dashboard: its fields, laid out like a site tab (admins only).
 * All field props are resolved here, so the view needs no API requests.
 */
function panelStatsView(string $name, array $buttons = []): array
{
    if (kirby()->user()?->isAdmin() !== true) {
        throw new Kirby\Exception\PermissionException(message: 'Only admins can see the statistics');
    }

    $blueprint = panelStatsDashboard($name);
    $fields    = new Kirby\Form\Fields($blueprint->fields(), site());

    return [
        'component' => 'k-dashboard-view',
        'title'     => $blueprint->title(),
        'props'     => [
            'title'   => $blueprint->title(),
            'tab'     => $blueprint->tab()?->toViewProps($fields),
            'buttons' => $buttons,
        ],
    ];
}

$panelStatsAdmin = fn () => kirby()->user()?->isAdmin() === true;

Kirby::plugin('kreativ-anders/panel-stats', [
    'areas' => [
        // own menu entry for bookmark and brand statistics
        'bookmarks' => fn () => [
            'label' => 'Bookmarks',
            'icon'  => 'bookmark',
            'menu'  => $panelStatsAdmin,
            'link'  => 'bookmarks',
            'views' => [
                [
                    'pattern' => 'bookmarks',
                    'action'  => fn () => panelStatsView('bookmarks'),
                ],
            ],
            'dialogs' => [
                // "Copy list" of the missing logos: the list as selectable text
                'missing-brands' => [
                    'load' => function () {
                        if (kirby()->user()?->isAdmin() !== true) {
                            throw new Kirby\Exception\PermissionException(message: 'Only admins can see the statistics');
                        }

                        $list = site()->missingBrandsClipboard();

                        return [
                            'component' => 'k-text-dialog',
                            'props'     => [
                                'text'         => $list === ''
                                    ? '✅ Every bookmark has a logo.'
                                    : new Kirby\Toolkit\HtmlString('<pre style="white-space: pre-wrap; user-select: all">' . Kirby\Toolkit\Escape::html($list) . '</pre>'),
                                'size'         => 'large',
                                'cancelButton' => false,
                                'submitButton' => false,
                            ],
                        ];
                    },
                ],
            ],
        ],
        // user statistics, shown as "Users › Statistics" with the Users menu entry highlighted
        'user-statistics' => fn () => [
            'label' => 'Users',
            'icon'  => 'users',
            'menu'  => false,
            'link'  => 'users',
            'views' => [
                [
                    'pattern' => 'user-statistics',
                    'action'  => fn () => [
                        ...panelStatsView('users', [
                            ['icon' => 'users', 'text' => 'All users', 'link' => 'users'],
                        ]),
                        'breadcrumb' => [
                            ['label' => 'Statistics', 'link' => 'user-statistics'],
                        ],
                    ],
                ],
            ],
        ],
        // "Statistics" button in the users list (panel.viewButtons.users in config.php),
        // the Users menu entry stays highlighted via panel.menu in config.php
        'users' => fn () => [
            'buttons' => [
                'users.statistics' => fn () => [
                    'icon' => 'chart',
                    'text' => 'Statistics',
                    'link' => 'user-statistics',
                ],
            ],
        ],
    ],
    'siteMethods' => [
        // chart data (site.topTagsChart etc.) as reports of a native stats field, see site/blueprints/dashboard/*.yml
        'chartReports' => function (string $chart, string|null $icon = null, string|null $empty = null) {
            $charts = ['userMixChart', 'activationChart', 'activityChart', 'topTagsChart', 'topBrandsChart', 'brandCoverageChart'];

            return in_array($chart, $charts, true) ? panelStatsChartReports(site()->$chart(), $icon, $empty) : [];
        },
        'totalUsers' => function () {
            return kirby()->users()->count();
        },
        'freeUsers' => function () {
            $freeCount = 0;
            $freeTier = option('kreativ-anders.memberkit.tiers')[0]['name'];

            foreach (kirby()->users() as $user) {
                $userTier = $user->tier()->toString();
                if (empty($userTier) || $userTier === $freeTier) {
                    $freeCount++;
                }
            }

            return $freeCount;
        },
        'paidUsers' => function () {
            $paidCount = 0;
            $freeTier = option('kreativ-anders.memberkit.tiers')[0]['name'];

            foreach (kirby()->users() as $user) {
                $userTier = $user->tier()->toString();
                if (!empty($userTier) && $userTier !== $freeTier) {
                    $paidCount++;
                }
            }

            return $paidCount;
        },
        'freeUsersPercentage' => function () {
            return panelStatsPercentage(site()->freeUsers(), site()->totalUsers());
        },
        'inactiveUsers' => function () {
            // see site/plugins/account-cleanup
            return class_exists('AccountActivity') ? count(AccountActivity::inactive()) : 0;
        },
        'inactiveUsersInfo' => function () {
            $months = class_exists('AccountActivity') ? AccountActivity::months() : 12;

            return 'Free, no activity for ' . $months . '+ months';
        },
        'inactiveUsersTheme' => function () {
            return site()->inactiveUsers() > 0 ? 'notice' : 'positive';
        },
        // email verification (site/plugins/email-verification), information only
        'verifiedUsers' => function () {
            return kirby()->users()->filter(fn ($user) => EmailVerification::isVerified($user))->count();
        },
        'verifiedUsersInfo' => function () {
            return panelStatsPercentage(site()->verifiedUsers(), site()->totalUsers()) . ' of all users';
        },
        // mail budget (site/plugins/mail-guard): paused means no mail leaves the site until the window ends
        'mailsThisMonth' => function () {
            return MailGuard::sentThisMonth() . ' / ' . MailGuard::limit('month');
        },
        'mailsInfo' => function () {
            $since = MailGuard::pausedSince();

            return $since !== null ? 'Paused since ' . date('d.m. H:i', $since) : 'sent this month';
        },
        'mailsTheme' => function () {
            if (MailGuard::pausedSince() !== null || MailGuard::budgetLeft() === false) {
                return 'negative';
            }

            return MailGuard::sentThisMonth() > MailGuard::limit('month') * 0.8 ? 'notice' : 'positive';
        },
        'totalBookmarks' => function () {
            return array_sum(array_map('count', panelStatsBookmarks()));
        },
        // average over users who saved bookmarks (the share of those users is in the activation chart)
        'bookmarksPerUser' => function () {
            $users = site()->usersWithBookmarks();
            $average = $users > 0 ? round(site()->totalBookmarks() / $users, 1) : 0;

            return 'Ø ' . $average . ' per user with bookmarks';
        },
        'usersWithBookmarks' => function () {
            return count(array_filter(panelStatsBookmarks()));
        },
        'totalTags' => function () {
            $allTags = [];

            foreach (panelStatsBookmarks() as $bookmarks) {
                foreach ($bookmarks as $bookmark) {
                    if (!empty($bookmark['tags'])) {
                        foreach (explode(',', $bookmark['tags']) as $tag) {
                            $allTags[strtolower(trim($tag))] = true;
                        }
                    }
                }
            }

            return count($allTags);
        },
        'taggedBookmarks' => function () {
            $tagged = 0;

            foreach (panelStatsBookmarks() as $bookmarks) {
                foreach ($bookmarks as $bookmark) {
                    if (trim((string)($bookmark['tags'] ?? ''), ' ,') !== '') {
                        $tagged++;
                    }
                }
            }

            return $tagged;
        },
        'taggedBookmarksInfo' => function () {
            return panelStatsPercentage(site()->taggedBookmarks(), site()->totalBookmarks()) . ' of all bookmarks';
        },
        'paidUsersPercentage' => function () {
            $total = site()->totalUsers();
            if ($total === 0) {
                return '0%';
            }

            $paid = site()->paidUsers();
            $percentage = round(($paid / $total) * 100, 1);

            return $percentage . '%';
        },
        'availableBrands' => function () {
            // Tokens of all logos in assets/brand-names (see site/plugins/brands)
            return array_keys(BrandLogos::all());
        },
        'brandsInUse' => function () {
            $used = [];

            foreach (panelStatsBookmarks() as $bookmarks) {
                foreach ($bookmarks as $bookmark) {
                    if (($token = BrandLogos::find((string)($bookmark['title'] ?? ''), (string)($bookmark['link'] ?? ''))) !== null) {
                        $used[$token] = true;
                    }
                }
            }

            return count($used);
        },
        'brandsInUseInfo' => function () {
            return site()->brandsInUse() . ' in use';
        },
        'bookmarksWithoutBrands' => function () {
            $withoutBrands = 0;

            foreach (kirby()->users() as $user) {
                $bookmarks = $user->bookmarks()->yaml();
                if (is_array($bookmarks)) {
                    foreach ($bookmarks as $bookmark) {
                        if (!empty($bookmark['title']) && BrandLogos::find($bookmark['title'], (string)($bookmark['link'] ?? '')) === null) {
                            $withoutBrands++;
                        }
                    }
                }
            }

            return $withoutBrands;
        },
        'bookmarksWithoutBrandsTheme' => function () {
            return site()->bookmarksWithoutBrands() > 0 ? 'notice' : 'positive';
        },
        'brandCoveragePercentage' => function () {
            $total = site()->totalBookmarks();
            if ($total === 0) {
                return '100%';
            }

            $without = site()->bookmarksWithoutBrands();
            $withBrands = $total - $without;
            $percentage = round(($withBrands / $total) * 100, 1);

            return $percentage . '%';
        },
        'brandCoverageInfo' => function () {
            $total = site()->totalBookmarks();

            return ($total - site()->bookmarksWithoutBrands()) . ' of ' . $total . ' bookmarks';
        },
        'brandCoverageTheme' => function () {
            $percentage = (float)site()->brandCoveragePercentage();

            return match (true) {
                $percentage >= 90 => 'positive',
                $percentage >= 75 => 'notice',
                default           => 'negative',
            };
        },
        'totalAvailableBrands' => function () {
            return count(site()->availableBrands());
        },
        // logos worth adding: title and domain name the same brand, e.g. "NomadList" on nomadlist.com
        'missingBrandsList' => function () {
            $missingBrands = [];

            foreach (panelStatsBookmarks() as $userId => $bookmarks) {
                foreach ($bookmarks as $bookmark) {
                    $title = (string)($bookmark['title'] ?? '');
                    $link  = (string)($bookmark['link'] ?? '');

                    // file name that would match: assets/brand-names/<suggested>.svg
                    if (BrandLogos::find($title, $link) !== null || ($suggested = BrandLogos::suggest($title, $link)) === null) {
                        continue;
                    }

                    // "Spotify" and "spotify" need the same logo => group by token
                    $missingBrands[$suggested] ??= [
                        'title'     => $title,
                        'domain'    => preg_replace('/^www\./', '', BrandLogos::host($link)),
                        'count'     => 0,
                        'suggested' => $suggested,
                        'users'     => [],
                    ];
                    $missingBrands[$suggested]['count']++;
                    $missingBrands[$suggested]['users'][$userId] = true;
                }
            }

            $missingBrands = array_map(
                fn ($item) => [...$item, 'users' => count($item['users'])],
                array_values($missingBrands)
            );

            // a logo used by many people helps more than one used often by a single person
            usort($missingBrands, fn ($a, $b) => [$b['users'], $b['count']] <=> [$a['users'], $a['count']]);

            return $missingBrands;
        },
        // plain text for the clipboard (section "actionstats"): one line per missing logo
        'missingBrandsClipboard' => function () {
            return implode("\n", array_map(fn ($item) => $item['title'] . ' (' . $item['domain'] . ')'
                . ' -> ' . $item['suggested'] . '.svg'
                . ' (' . $item['count'] . '×, ' . $item['users'] . ($item['users'] === 1 ? ' user' : ' users') . ')',
                site()->missingBrandsList()));
        },
        'missingBrandsReports' => function () {
            return array_map(fn ($item) => [
                'label' => 'add ' . $item['suggested'] . '.svg',
                'value' => panelStatsLabel($item['title']),
                'info'  => panelStatsLabel($item['domain']) . ' · ' . $item['count'] . '× · ' . $item['users'] . ($item['users'] === 1 ? ' user' : ' users'),
                'icon'  => 'image',
            ], site()->missingBrandsList());
        },
        'userMixChart' => function () {
            $paid     = site()->paidUsers();
            $inactive = site()->inactiveUsers();

            return [
                panelStatsBar('Paid', $paid, null, 'series-1'),
                panelStatsBar('Free, active', max(0, site()->freeUsers() - $inactive), null, 'series-3'),
                panelStatsBar('Free, inactive', $inactive, null, 'series-2'),
            ];
        },
        'activityChart' => function () {
            $buckets = ['Last 7 days' => 7, '8–30 days' => 30, '1–3 months' => 91, '3–12 months' => 365, 'Over 12 months' => PHP_INT_MAX];
            $counts  = array_fill_keys(array_keys($buckets), 0);

            foreach (kirby()->users() as $user) {
                $last = class_exists('AccountActivity') ? AccountActivity::last($user) : (int)$user->modified();
                $days = (time() - $last) / 86400;

                foreach ($buckets as $label => $limit) {
                    if ($days <= $limit) {
                        $counts[$label]++;
                        break;
                    }
                }
            }

            $total = site()->totalUsers();

            return array_map(
                fn ($label) => panelStatsBar($label, $counts[$label], panelStatsPercentage($counts[$label], $total)),
                array_keys($counts)
            );
        },
        'activationChart' => function () {
            $total = site()->totalUsers();
            $tagging = 0;

            foreach (panelStatsBookmarks() as $bookmarks) {
                foreach ($bookmarks as $bookmark) {
                    if (trim((string)($bookmark['tags'] ?? ''), ' ,') !== '') {
                        $tagging++;
                        break;
                    }
                }
            }

            $steps = [
                'Registered'      => $total,
                'Saved bookmarks' => site()->usersWithBookmarks(),
                'Uses tags'       => $tagging,
            ];

            return array_map(
                fn ($label) => panelStatsBar($label, $steps[$label], panelStatsPercentage($steps[$label], $total)),
                array_keys($steps)
            );
        },
        'topTagsChart' => function () {
            $usage = [];

            foreach (panelStatsBookmarks() as $userId => $bookmarks) {
                foreach ($bookmarks as $bookmark) {
                    $tags = array_map(fn ($tag) => Kirby\Toolkit\Str::lower(trim($tag)), explode(',', (string)($bookmark['tags'] ?? '')));

                    foreach (array_unique(array_filter($tags, 'strlen')) as $tag) {
                        $usage[$tag][$userId] = ($usage[$tag][$userId] ?? 0) + 1;
                    }
                }
            }

            return panelStatsUsage($usage);
        },
        'topBrandsChart' => function () {
            $usage = [];

            foreach (panelStatsBookmarks() as $userId => $bookmarks) {
                foreach ($bookmarks as $bookmark) {
                    if (($token = BrandLogos::find((string)($bookmark['title'] ?? ''), (string)($bookmark['link'] ?? ''))) !== null) {
                        $usage[$token][$userId] = ($usage[$token][$userId] ?? 0) + 1;
                    }
                }
            }

            return panelStatsUsage($usage, fn ($token) => BrandLogos::fileUrl(BrandLogos::all()[$token]));
        },
        'brandCoverageChart' => function () {
            $missing = site()->bookmarksWithoutBrands();

            return [
                panelStatsBar('Logo', max(0, site()->totalBookmarks() - $missing), null, 'good'),
                panelStatsBar('No logo', $missing, null, 'critical'),
            ];
        },
        'missingBrandsText' => function () {
            $missing = site()->missingBrandsList();

            if (empty($missing)) {
                return '✅ All bookmarks have matching brand logos!';
            }

            $text = "The following bookmark titles don't have matching brand logos:\n\n";

            // Show all missing brands (no limit)
            foreach ($missing as $item) {
                $text .= "• **{$item['title']}** ({$item['domain']}, used {$item['count']}x)\n";
                $text .= "  Suggested brand name: `{$item['suggested']}`\n\n";
            }

            return $text;
        }
    ]
]);
