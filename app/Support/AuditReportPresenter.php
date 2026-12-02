<?php

namespace App\Support;

use App\Models\Audit;
use Illuminate\Support\Collection;

class AuditReportPresenter
{
    /**
     * @var array<string, array{label: string, name: string, target: string, thresholds: array{0: float|int, 1: float|int}}>
     */
    private const CWV_DEFINITIONS = [
        'fcp' => ['label' => 'FCP', 'name' => 'First Contentful Paint', 'target' => '≤ 1.8 s', 'thresholds' => [1800, 3000]],
        'lcp' => ['label' => 'LCP', 'name' => 'Largest Contentful Paint', 'target' => '≤ 2.5 s', 'thresholds' => [2500, 4000]],
        'cls' => ['label' => 'CLS', 'name' => 'Cumulative Layout Shift', 'target' => '≤ 0.100', 'thresholds' => [0.1, 0.25]],
        'tbt' => ['label' => 'TBT', 'name' => 'Total Blocking Time', 'target' => '≤ 200 ms', 'thresholds' => [200, 600]],
        'si' => ['label' => 'Speed Index', 'name' => 'Visual Load Speed', 'target' => '≤ 3.4 s', 'thresholds' => [3400, 5800]],
        'tti' => ['label' => 'TTI', 'name' => 'Time to Interactive', 'target' => '≤ 3.8 s', 'thresholds' => [3800, 7300]],
    ];

    /**
     * @param  array<string, mixed>|null  $performance
     * @param  array<string, mixed>|null  $onPage
     * @param  array<string, mixed>|null  $techStack
     * @param  array<int, array{tone: string, category: string, title: string, detail: string}>  $findings
     * @param  array<int, array{step: int, priority: string, category: string, title: string, current: string, steps: array<int, string>, impact: string}>  $suggestions
     */
    public function __construct(
        public readonly ?array $performance,
        public readonly ?array $onPage,
        public readonly ?array $techStack,
        public readonly array $findings,
        public readonly array $suggestions = [],
    ) {}

    /**
     * Build a presenter instance from an audit and keyed category summaries.
     *
     * @param  Collection<string, array<string, mixed>|null>  $results
     */
    public static function make(Audit $audit, Collection $results): self
    {
        /** @var array<string, mixed>|null $performance */
        $performance = $results->get('performance');
        /** @var array<string, mixed>|null $onPage */
        $onPage = $results->get('on_page');
        /** @var array<string, mixed>|null $techStack */
        $techStack = $results->get('tech_stack');

        return new self(
            performance: $performance,
            onPage: $onPage,
            techStack: $techStack,
            findings: self::buildFindings($audit, $performance, $onPage, $techStack),
            suggestions: self::buildSuggestions($performance, $onPage, $techStack),
        );
    }

    /**
     * Resolve semantic status tone and label for a 0-100 score.
     *
     * @return array{tone: string, label: string}
     */
    public function scoreStatus(mixed $score): array
    {
        if (! is_numeric($score)) {
            return ['tone' => 'neutral', 'label' => 'N/A'];
        }

        $value = (int) round((float) $score);

        if ($value >= 90) {
            return ['tone' => 'pass', 'label' => 'Healthy'];
        }

        if ($value >= 50) {
            return ['tone' => 'warn', 'label' => 'Needs Work'];
        }

        return ['tone' => 'fail', 'label' => 'Critical'];
    }

    /**
     * Compute SVG ring geometry and status metadata for a 0-100 score.
     *
     * @return array{value: string, percent: int, dasharray: string, dashoffset: string, tone: string, label: string}
     */
    public function scoreRing(mixed $score, int $radius = 34): array
    {
        $status = $this->scoreStatus($score);
        $circumference = 2 * M_PI * $radius;
        $percent = is_numeric($score) ? max(0, min(100, (int) round((float) $score))) : 0;
        $offset = $circumference - ($percent / 100) * $circumference;

        return [
            'value' => is_numeric($score) ? (string) $percent : '—',
            'percent' => $percent,
            'dasharray' => number_format($circumference, 2, '.', ''),
            'dashoffset' => number_format($offset, 2, '.', ''),
            'tone' => $status['tone'],
            'label' => $status['label'],
        ];
    }

    /**
     * Build structured Core Web Vitals rows comparing mobile and desktop strategies.
     *
     * @return array<int, array{key: string, label: string, name: string, target: string, mobile: string, desktop: string, mobileStatus: array{tone: string, label: string}, desktopStatus: array{tone: string, label: string}}>
     */
    public function cwvRows(): array
    {
        $mobileVitals = is_array($this->performance['mobile']['core_web_vitals'] ?? null)
            ? $this->performance['mobile']['core_web_vitals']
            : [];
        $desktopVitals = is_array($this->performance['desktop']['core_web_vitals'] ?? null)
            ? $this->performance['desktop']['core_web_vitals']
            : [];

        $rows = [];
        foreach (self::CWV_DEFINITIONS as $key => $meta) {
            $mobileVal = $mobileVitals[$key] ?? null;
            $desktopVal = $desktopVitals[$key] ?? null;

            $rows[] = [
                'key' => $key,
                'label' => $meta['label'],
                'name' => $meta['name'],
                'target' => $meta['target'],
                'mobile' => $this->formatCwv($key, $mobileVal),
                'desktop' => $this->formatCwv($key, $desktopVal),
                'mobileStatus' => $this->cwvStatus($key, $mobileVal),
                'desktopStatus' => $this->cwvStatus($key, $desktopVal),
            ];
        }

        return $rows;
    }

    public function formatCwv(string $metric, mixed $value): string
    {
        if (! is_numeric($value)) {
            return '—';
        }

        $numeric = (float) $value;

        if ($metric === 'cls') {
            return number_format($numeric, 3);
        }

        if ($numeric < 1000) {
            return (string) round($numeric).' ms';
        }

        return number_format($numeric / 1000, 1).' s';
    }

    /**
     * @return array{tone: string, label: string}
     */
    public function cwvStatus(string $metric, mixed $value): array
    {
        if (! is_numeric($value) || ! isset(self::CWV_DEFINITIONS[$metric])) {
            return ['tone' => 'neutral', 'label' => 'N/A'];
        }

        [$good, $poor] = self::CWV_DEFINITIONS[$metric]['thresholds'];
        $numeric = (float) $value;

        if ($numeric <= $good) {
            return ['tone' => 'pass', 'label' => 'Good'];
        }

        if ($numeric <= $poor) {
            return ['tone' => 'warn', 'label' => 'Needs Work'];
        }

        return ['tone' => 'fail', 'label' => 'Poor'];
    }

    public function sourceLabel(?string $source): string
    {
        return match ($source) {
            'google_pagespeed_api' => 'Google PageSpeed API',
            'synthetic_engine' => 'Synthetic Engine',
            default => 'Audit Engine',
        };
    }

    /**
     * Derive prioritized executive findings from audit category summaries.
     *
     * @param  array<string, mixed>|null  $performance
     * @param  array<string, mixed>|null  $onPage
     * @param  array<string, mixed>|null  $techStack
     * @return array<int, array{tone: string, category: string, title: string, detail: string}>
     */
    private static function buildFindings(Audit $audit, ?array $performance, ?array $onPage, ?array $techStack): array
    {
        $items = [];

        if (is_array($performance)) {
            $mobilePerf = $performance['mobile']['scores']['performance'] ?? null;
            if (is_numeric($mobilePerf)) {
                $score = (int) round((float) $mobilePerf);
                if ($score < 50) {
                    $items[] = [
                        'tone' => 'fail',
                        'category' => 'Performance',
                        'title' => "Mobile performance is critical ({$score}/100)",
                        'detail' => 'Slow mobile loading directly impacts bounce rate and Core Web Vitals rankings.',
                    ];
                } elseif ($score < 90) {
                    $items[] = [
                        'tone' => 'warn',
                        'category' => 'Performance',
                        'title' => "Mobile performance has room to improve ({$score}/100)",
                        'detail' => 'Optimize render-blocking assets, images, and JavaScript execution time.',
                    ];
                } else {
                    $items[] = [
                        'tone' => 'pass',
                        'category' => 'Performance',
                        'title' => "Strong mobile performance ({$score}/100)",
                        'detail' => 'Page meets high-speed Lighthouse benchmarks on mobile devices.',
                    ];
                }
            }

            $lcp = $performance['mobile']['core_web_vitals']['lcp'] ?? null;
            if (is_numeric($lcp) && (float) $lcp > 2500) {
                $seconds = number_format(((float) $lcp) / 1000, 1);
                $items[] = [
                    'tone' => ((float) $lcp > 4000) ? 'fail' : 'warn',
                    'category' => 'Core Web Vitals',
                    'title' => "Mobile LCP is {$seconds}s (target ≤ 2.5s)",
                    'detail' => 'Preload the hero image/font and reduce server response latency.',
                ];
            }
        }

        if (is_array($onPage)) {
            $titleLen = (int) ($onPage['meta']['title_length'] ?? 0);
            if ($titleLen === 0) {
                $items[] = [
                    'tone' => 'fail',
                    'category' => 'On-Page',
                    'title' => 'Missing page title tag',
                    'detail' => 'Add a unique, descriptive 30–60 character <title> tag for search snippets.',
                ];
            } elseif ($titleLen < 30 || $titleLen > 60) {
                $items[] = [
                    'tone' => 'warn',
                    'category' => 'On-Page',
                    'title' => "Title length is {$titleLen} chars (target 30–60)",
                    'detail' => 'Adjust title length so search engines display it cleanly without truncation.',
                ];
            }

            $descLen = (int) ($onPage['meta']['description_length'] ?? 0);
            if ($descLen === 0) {
                $items[] = [
                    'tone' => 'fail',
                    'category' => 'On-Page',
                    'title' => 'Missing meta description',
                    'detail' => 'Write a compelling 120–160 character meta description to improve click-through rate.',
                ];
            } elseif ($descLen < 120 || $descLen > 160) {
                $items[] = [
                    'tone' => 'warn',
                    'category' => 'On-Page',
                    'title' => "Meta description is {$descLen} chars (target 120–160)",
                    'detail' => 'Refine meta description length to maximize SERP snippet visibility.',
                ];
            }

            if (! ($onPage['ssl'] ?? false)) {
                $items[] = [
                    'tone' => 'fail',
                    'category' => 'Security',
                    'title' => 'HTTPS / SSL is not active',
                    'detail' => 'Serve all pages over HTTPS to protect visitors and maintain search trust.',
                ];
            }

            $h1Count = (int) ($onPage['headings']['h1']['count'] ?? 0);
            if ($h1Count === 0) {
                $items[] = [
                    'tone' => 'fail',
                    'category' => 'Structure',
                    'title' => 'No H1 heading found',
                    'detail' => 'Include a single clear H1 heading summarizing the primary page topic.',
                ];
            } elseif ($h1Count > 1) {
                $items[] = [
                    'tone' => 'warn',
                    'category' => 'Structure',
                    'title' => "Multiple H1 headings detected ({$h1Count})",
                    'detail' => 'Consolidate to one primary H1 per page and demote secondary titles to H2.',
                ];
            }

            $altCoverage = (int) ($onPage['images']['alt_coverage'] ?? 100);
            $imgTotal = (int) ($onPage['images']['total'] ?? 0);
            if ($imgTotal > 0 && $altCoverage < 80) {
                $withoutAlt = (int) ($onPage['images']['without_alt'] ?? 0);
                $items[] = [
                    'tone' => 'warn',
                    'category' => 'Accessibility',
                    'title' => "{$withoutAlt} of {$imgTotal} images missing alt text ({$altCoverage}% coverage)",
                    'detail' => 'Add descriptive alt attributes to improve image SEO and screen-reader support.',
                ];
            }

            $schemaFound = (bool) ($onPage['schema_markup']['found'] ?? false);
            $schemaValid = (bool) ($onPage['schema_markup']['valid'] ?? true);
            if (! $schemaFound) {
                $items[] = [
                    'tone' => 'warn',
                    'category' => 'Structured Data',
                    'title' => 'No Schema.org markup detected',
                    'detail' => 'Implement JSON-LD (Organization, WebSite, or LocalBusiness) for rich results.',
                ];
            } elseif (! $schemaValid) {
                $items[] = [
                    'tone' => 'fail',
                    'category' => 'Structured Data',
                    'title' => 'Invalid JSON-LD structured data detected',
                    'detail' => 'Fix syntax errors so search crawlers can parse your structured data.',
                ];
            } else {
                $items[] = [
                    'tone' => 'pass',
                    'category' => 'Structured Data',
                    'title' => 'Valid structured data implemented',
                    'detail' => 'Search engines can parse entity metadata cleanly from this page.',
                ];
            }
        }

        if (is_array($techStack) && ($techStack['count'] ?? 0) > 0) {
            $items[] = [
                'tone' => 'pass',
                'category' => 'Tech Stack',
                'title' => ($techStack['count']).' web technologies fingerprinted',
                'detail' => 'Architecture components and client frameworks were successfully cataloged.',
            ];
        }

        if ($items === []) {
            $score = $audit->overall_score ?? 0;
            $items[] = [
                'tone' => $score >= 90 ? 'pass' : ($score >= 50 ? 'warn' : 'fail'),
                'category' => 'Summary',
                'title' => "Overall audit score: {$score}/100",
                'detail' => 'Review individual sections below for detailed metrics and technical signals.',
            ];
        }

        $priority = ['fail' => 0, 'warn' => 1, 'pass' => 2];
        usort($items, fn (array $a, array $b): int => ($priority[$a['tone']] ?? 9) <=> ($priority[$b['tone']] ?? 9));

        return array_slice($items, 0, 6);
    }

    /**
     * Build ordered, actionable improvement steps to raise audit scores.
     *
     * @param  array<string, mixed>|null  $performance
     * @param  array<string, mixed>|null  $onPage
     * @param  array<string, mixed>|null  $techStack
     * @return array<int, array{step: int, priority: string, category: string, title: string, current: string, steps: array<int, string>, impact: string}>
     */
    private static function buildSuggestions(?array $performance, ?array $onPage, ?array $techStack): array
    {
        $items = [];

        if (is_array($performance)) {
            $mobileScores = $performance['mobile']['scores'] ?? [];
            $desktopScores = $performance['desktop']['scores'] ?? [];
            $mobilePerf = is_numeric($mobileScores['performance'] ?? null) ? (int) round((float) $mobileScores['performance']) : null;
            $desktopPerf = is_numeric($desktopScores['performance'] ?? null) ? (int) round((float) $desktopScores['performance']) : null;

            if (($mobilePerf !== null && $mobilePerf < 90) || ($desktopPerf !== null && $desktopPerf < 90)) {
                $diagSteps = collect($performance['mobile']['diagnostics'] ?? $performance['desktop']['diagnostics'] ?? [])
                    ->filter(fn (array $diag): bool => ($diag['score'] ?? 0) < 0.9 && ! empty($diag['title']))
                    ->take(4)
                    ->map(function (array $diag): string {
                        $suffix = ! empty($diag['displayValue']) ? " ({$diag['displayValue']})" : '';

                        return $diag['title'].$suffix;
                    })
                    ->values()
                    ->all();

                if ($diagSteps === []) {
                    $diagSteps = [
                        'Defer or async non-critical JavaScript and inline critical CSS for the first viewport.',
                        'Compress images into modern WebP/AVIF formats and enable server-side Brotli/Gzip compression.',
                        'Serve static assets with long-lived Cache-Control headers via a CDN.',
                    ];
                }

                $items[] = [
                    'priority' => ($mobilePerf !== null && $mobilePerf < 50) ? 'high' : 'medium',
                    'category' => 'Performance',
                    'title' => 'Improve Mobile & Desktop Page Speed',
                    'current' => sprintf(
                        'Mobile: %s/100 · Desktop: %s/100 (target ≥ 90)',
                        $mobilePerf ?? '—',
                        $desktopPerf ?? '—'
                    ),
                    'steps' => $diagSteps,
                    'impact' => 'Performance accounts for 40% of the overall audit score.',
                ];
            }

            $cwv = $performance['mobile']['core_web_vitals'] ?? $performance['desktop']['core_web_vitals'] ?? [];
            $lcp = is_numeric($cwv['lcp'] ?? null) ? (float) $cwv['lcp'] : null;
            $fcp = is_numeric($cwv['fcp'] ?? null) ? (float) $cwv['fcp'] : null;
            $tbt = is_numeric($cwv['tbt'] ?? null) ? (float) $cwv['tbt'] : null;
            $cls = is_numeric($cwv['cls'] ?? null) ? (float) $cwv['cls'] : null;

            if (($lcp !== null && $lcp > 2500) || ($fcp !== null && $fcp > 1800)) {
                $lcpStr = $lcp !== null ? number_format($lcp / 1000, 1).' s' : '—';
                $fcpStr = $fcp !== null ? number_format($fcp / 1000, 1).' s' : '—';
                $items[] = [
                    'priority' => ($lcp !== null && $lcp > 4000) ? 'high' : 'medium',
                    'category' => 'Core Web Vitals',
                    'title' => 'Accelerate LCP & Initial Render (FCP)',
                    'current' => "Mobile LCP: {$lcpStr} (target ≤ 2.5 s) · FCP: {$fcpStr} (target ≤ 1.8 s)",
                    'steps' => [
                        'Preload the hero LCP image and primary webfonts (<link rel="preload">) and set font-display: swap.',
                        'Reduce Time to First Byte (TTFB) with page caching, database query optimization, and edge CDN caching.',
                        'Avoid lazy-loading the above-the-fold hero image and remove render-blocking CSS/JS from <head>.',
                    ],
                    'impact' => 'LCP and FCP make up 35% of the Lighthouse Performance calculation.',
                ];
            }

            if ($tbt !== null && $tbt > 200) {
                $items[] = [
                    'priority' => $tbt > 600 ? 'high' : 'medium',
                    'category' => 'Core Web Vitals',
                    'title' => 'Reduce Total Blocking Time (TBT) & Script Execution',
                    'current' => 'Mobile TBT: '.round($tbt).' ms (target ≤ 200 ms)',
                    'steps' => [
                        'Add defer or async (or type="module") to non-critical <script> tags.',
                        'Code-split large JavaScript bundles and remove unused third-party widgets or legacy polyfills.',
                        'Defer non-essential analytics, chat widgets, and embeds until after initial hydration.',
                    ],
                    'impact' => 'TBT carries the single largest weight (30%) in the Lighthouse Performance score.',
                ];
            }

            if ($cls !== null && $cls > 0.1) {
                $items[] = [
                    'priority' => $cls > 0.25 ? 'high' : 'medium',
                    'category' => 'Core Web Vitals',
                    'title' => 'Stabilize Visual Layout (Reduce CLS)',
                    'current' => 'Mobile CLS: '.number_format($cls, 3).' (target ≤ 0.100)',
                    'steps' => [
                        'Add explicit width and height attributes (or CSS aspect-ratio) to all <img>, <video>, and iframe elements.',
                        'Reserve fixed container height for dynamic banners, cookie notices, and ad slots.',
                        'Configure font-display: swap with matched fallback metrics to prevent text shifting.',
                    ],
                    'impact' => 'CLS accounts for 25% of the Lighthouse Performance score and directly improves UX.',
                ];
            }

            $lhSeo = is_numeric($mobileScores['seo'] ?? null) ? (int) round((float) $mobileScores['seo']) : null;
            $lhBp = is_numeric($mobileScores['best_practices'] ?? null) ? (int) round((float) $mobileScores['best_practices']) : null;
            if (($lhSeo !== null && $lhSeo < 90) || ($lhBp !== null && $lhBp < 90)) {
                $items[] = [
                    'priority' => 'medium',
                    'category' => 'Lighthouse Quality',
                    'title' => 'Fix Lighthouse SEO & Best Practices Checks',
                    'current' => sprintf('Lighthouse SEO: %s/100 · Best Practices: %s/100 (target ≥ 90)', $lhSeo ?? '—', $lhBp ?? '—'),
                    'steps' => [
                        'Verify <meta name="viewport"> is configured, links are crawlable, and anchor text is descriptive.',
                        'Eliminate mixed HTTPS/HTTP assets, browser console errors, and deprecated APIs.',
                    ],
                    'impact' => 'Raises technical trust signals and mobile Lighthouse category scores.',
                ];
            }
        }

        if (is_array($onPage)) {
            $titleLen = (int) ($onPage['meta']['title_length'] ?? 0);
            $descLen = (int) ($onPage['meta']['description_length'] ?? 0);
            $titleSuboptimal = $titleLen < 30 || $titleLen > 60;
            $descSuboptimal = $descLen < 120 || $descLen > 160;

            if ($titleSuboptimal || $descSuboptimal) {
                $metaSteps = [];
                if ($titleLen === 0) {
                    $metaSteps[] = 'Add a unique, keyword-focused <title> tag between 30 and 60 characters.';
                } elseif ($titleSuboptimal) {
                    $metaSteps[] = "Adjust <title> length from {$titleLen} characters to the 30–60 character sweet spot.";
                }
                if ($descLen === 0) {
                    $metaSteps[] = 'Add a compelling <meta name="description"> between 120 and 160 characters.';
                } elseif ($descSuboptimal) {
                    $metaSteps[] = "Refine meta description from {$descLen} characters to 120–160 characters to avoid SERP truncation.";
                }

                $items[] = [
                    'priority' => ($titleLen === 0 || $descLen === 0) ? 'high' : 'medium',
                    'category' => 'On-Page SEO',
                    'title' => 'Optimize Title Tag & Meta Description',
                    'current' => "Title: {$titleLen} chars (target 30–60) · Description: {$descLen} chars (target 120–160)",
                    'steps' => $metaSteps,
                    'impact' => 'Meta title and description contribute 30% of the On-Page SEO score and boost CTR.',
                ];
            }

            if (! ($onPage['ssl'] ?? false)) {
                $items[] = [
                    'priority' => 'high',
                    'category' => 'Security & Trust',
                    'title' => 'Enable HTTPS / SSL Encryption',
                    'current' => 'Site is not served over HTTPS',
                    'steps' => [
                        'Install a valid TLS/SSL certificate (e.g., Let’s Encrypt or Cloudflare Universal SSL).',
                        'Configure permanent 301 redirects from HTTP to HTTPS and enable HSTS headers.',
                    ],
                    'impact' => 'Restores 15 points in On-Page SEO and prevents browser security warnings.',
                ];
            }

            $h1Count = (int) ($onPage['headings']['h1']['count'] ?? 0);
            if ($h1Count !== 1) {
                $items[] = [
                    'priority' => $h1Count === 0 ? 'high' : 'medium',
                    'category' => 'Content Structure',
                    'title' => 'Establish a Clean Heading Hierarchy (Single H1)',
                    'current' => $h1Count === 0 ? 'No H1 heading detected' : "{$h1Count} H1 headings detected (target: 1)",
                    'steps' => [
                        $h1Count === 0
                            ? 'Add exactly one descriptive <h1> heading containing the primary page topic.'
                            : 'Keep one primary <h1> heading and demote secondary headings to <h2> or <h3>.',
                        'Organize sub-sections sequentially with <h2> and <h3> tags for clear topical hierarchy.',
                    ],
                    'impact' => 'Fixes up to 15 points in the On-Page SEO score and clarifies semantic relevance.',
                ];
            }

            $sitemapOk = (bool) ($onPage['sitemap']['exists'] ?? false);
            $robotsOk = (bool) ($onPage['robots_txt']['exists'] ?? false);
            if (! $sitemapOk || ! $robotsOk) {
                $crawlSteps = [];
                if (! $sitemapOk) {
                    $crawlSteps[] = 'Generate and publish an accessible XML sitemap at /sitemap.xml and submit it in Google Search Console.';
                }
                if (! $robotsOk) {
                    $crawlSteps[] = 'Publish a /robots.txt file permitting search crawlers and referencing your Sitemap URL.';
                }

                $items[] = [
                    'priority' => (! $sitemapOk && ! $robotsOk) ? 'high' : 'medium',
                    'category' => 'Crawlability',
                    'title' => 'Configure XML Sitemap & Robots.txt',
                    'current' => 'Sitemap: '.($sitemapOk ? 'Found' : 'Missing').' · Robots.txt: '.($robotsOk ? 'Found' : 'Missing'),
                    'steps' => $crawlSteps,
                    'impact' => 'Sitemap and robots.txt together account for 20% of the On-Page SEO score.',
                ];
            }

            $imgTotal = (int) ($onPage['images']['total'] ?? 0);
            $imgWithoutAlt = (int) ($onPage['images']['without_alt'] ?? 0);
            $altCoverage = (int) ($onPage['images']['alt_coverage'] ?? 100);
            if ($imgTotal > 0 && $altCoverage < 100) {
                $items[] = [
                    'priority' => $altCoverage < 50 ? 'high' : ($altCoverage < 80 ? 'medium' : 'low'),
                    'category' => 'Media & Accessibility',
                    'title' => 'Add Descriptive Alt Text to Images',
                    'current' => "{$imgWithoutAlt} of {$imgTotal} images lack alt attributes ({$altCoverage}% coverage)",
                    'steps' => [
                        'Add concise, descriptive alt attributes to all informative <img> elements.',
                        'Use empty alt="" only for purely decorative images so screen readers skip them cleanly.',
                    ],
                    'impact' => 'Completes up to 10 points in On-Page SEO and improves Google Images visibility.',
                ];
            }

            $hasCanonical = ! empty($onPage['meta']['canonical']);
            $hasOg = (bool) ($onPage['meta']['has_og_tags'] ?? false);
            if (! $hasCanonical || ! $hasOg) {
                $socialSteps = [];
                if (! $hasCanonical) {
                    $socialSteps[] = 'Add a self-referencing <link rel="canonical" href="..."> tag to consolidate duplicate URLs.';
                }
                if (! $hasOg) {
                    $socialSteps[] = 'Add Open Graph tags (og:title, og:description, og:image, og:url) for rich social sharing previews.';
                }

                $items[] = [
                    'priority' => ! $hasCanonical ? 'medium' : 'low',
                    'category' => 'Metadata & Sharing',
                    'title' => 'Complete Canonical & Open Graph Metadata',
                    'current' => 'Canonical: '.($hasCanonical ? 'Configured' : 'Missing').' · Open Graph: '.($hasOg ? 'Detected' : 'Missing'),
                    'steps' => $socialSteps,
                    'impact' => 'Protects crawl equity against duplicate URLs and adds up to 10 On-Page points.',
                ];
            }

            $schemaFound = (bool) ($onPage['schema_markup']['found'] ?? false);
            $schemaValid = (bool) ($onPage['schema_markup']['valid'] ?? true);
            $gbpExists = (bool) ($onPage['google_business_profile']['exists'] ?? false);
            if (! $schemaFound || ! $schemaValid || ! $gbpExists) {
                $entitySteps = [];
                if (! $schemaFound) {
                    $entitySteps[] = 'Add JSON-LD Schema.org markup (Organization, WebSite, or LocalBusiness) inside <head>.';
                } elseif (! $schemaValid) {
                    $entitySteps[] = 'Fix JSON-LD syntax/validation errors and verify with Google Rich Results Test.';
                }
                if (! $gbpExists) {
                    $entitySteps[] = 'Add consistent NAP (Name, Address, Phone), LocalBusiness schema, and Google Maps/Business Profile links if applicable.';
                }

                $items[] = [
                    'priority' => ! $schemaValid ? 'high' : (! $schemaFound ? 'medium' : 'low'),
                    'category' => 'Structured Data',
                    'title' => 'Strengthen Schema.org Markup & Local Signals',
                    'current' => sprintf(
                        'Schema: %s · Local/GBP: %s',
                        ! $schemaFound ? 'Missing' : ($schemaValid ? 'Valid' : 'Invalid'),
                        $gbpExists ? 'Detected' : 'Not detected'
                    ),
                    'steps' => $entitySteps,
                    'impact' => 'Enables rich search snippets and recovers up to 10 points in On-Page SEO.',
                ];
            }
        }

        if (is_array($techStack)) {
            $techScore = (int) ($techStack['score'] ?? 0);
            $categories = collect($techStack['grouped'] ?? [])
                ->keys()
                ->merge(collect($techStack['technologies'] ?? [])->flatMap(fn (array $t) => $t['categories'] ?? []))
                ->map(fn (string $c): string => strtolower($c))
                ->unique()
                ->all();

            $missingStackSteps = [];
            if (! in_array('cdn', $categories, true)) {
                $missingStackSteps[] = 'Place the site behind an edge CDN (e.g., Cloudflare or Fastly) to reduce global latency and cache static assets.';
            }
            if (! in_array('security', $categories, true)) {
                $missingStackSteps[] = 'Enforce security headers (HSTS, CSP, X-Content-Type-Options) and WAF protection.';
            }
            if (! in_array('analytics', $categories, true) && ! in_array('tag managers', $categories, true)) {
                $missingStackSteps[] = 'Deploy web analytics or a tag manager (e.g., GA4, Plausible, or GTM) to measure conversion and SEO traffic.';
            }

            if ($techScore < 90 && $missingStackSteps !== []) {
                $items[] = [
                    'priority' => (! in_array('cdn', $categories, true) || ! in_array('security', $categories, true)) ? 'medium' : 'low',
                    'category' => 'Tech Stack',
                    'title' => 'Upgrade CDN, Security & Analytics Infrastructure',
                    'current' => "Tech Stack score: {$techScore}/100 (".($techStack['count'] ?? 0).' technologies detected)',
                    'steps' => $missingStackSteps,
                    'impact' => 'Tech Stack represents 25% of the overall score and directly supports faster TTFB.',
                ];
            }
        }

        if ($items === []) {
            $items[] = [
                'priority' => 'low',
                'category' => 'Maintenance',
                'title' => 'Maintain High Benchmarks & Monitor Field Metrics',
                'current' => 'All primary Performance, On-Page SEO, and Tech Stack checks are healthy.',
                'steps' => [
                    'Monitor real-user Core Web Vitals (CrUX) and Search Console coverage monthly after deployments.',
                    'Re-audit key landing pages whenever new third-party scripts, media, or templates are introduced.',
                ],
                'impact' => 'Preserves 90+ scores and protects organic rankings against regressions.',
            ];
        }

        $order = ['high' => 0, 'medium' => 1, 'low' => 2];
        usort($items, fn (array $a, array $b): int => ($order[$a['priority']] ?? 9) <=> ($order[$b['priority']] ?? 9));

        return array_values(array_map(
            fn (array $item, int $index): array => ['step' => $index + 1, ...$item],
            $items,
            array_keys($items),
        ));
    }
}
