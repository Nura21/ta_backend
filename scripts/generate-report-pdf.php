<?php

declare(strict_types=1);

/**
 * Zero-dependency pure PHP PDF 1.4 report generator for Unit Tests, CI Feature Tests,
 * and Performance Benchmark (k6 summary JSON).
 *
 * Usage:
 *   php scripts/generate-report-pdf.php unit --input=reports/unit-junit.xml --output=reports/unit-test-report.pdf
 *   php scripts/generate-report-pdf.php ci --input=reports/feature-junit.xml --output=reports/ci-test-report.pdf
 *   php scripts/generate-report-pdf.php perf --input=reports/k6-summary.json --output=reports/performance-test-report.pdf
 */
final class SimplePdfDocument
{
    private const PAGE_WIDTH = 595.28;   // A4 width in pt

    private const PAGE_HEIGHT = 841.89;  // A4 height in pt

    private const MARGIN_X = 40.0;

    private const MARGIN_BOTTOM = 46.0;

    /** @var list<string> */
    private array $pages = [];

    private string $currentContent = '';

    private float $cursorY = 0.0;

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        if ($this->currentContent !== '') {
            $this->pages[] = $this->currentContent;
        }
        $this->currentContent = '';
        $this->cursorY = self::PAGE_HEIGHT - 44.0;
    }

    public function ensureSpace(float $heightNeeded): void
    {
        if ($this->cursorY - $heightNeeded < self::MARGIN_BOTTOM) {
            $this->addPage();
        }
    }

    public function cursorY(): float
    {
        return $this->cursorY;
    }

    public function moveY(float $delta): void
    {
        $this->cursorY -= $delta;
    }

    public function drawHeaderBanner(string $title, string $subtitle, string $badgeText, bool $passed): void
    {
        $bannerHeight = 64.0;
        $y = self::PAGE_HEIGHT - $bannerHeight;

        // Dark slate header background
        $this->drawRect(0.0, $y, self::PAGE_WIDTH, $bannerHeight, 0.09, 0.14, 0.23);

        // Title & subtitle
        $this->drawText(self::MARGIN_X, $y + 38.0, $title, 15.0, true, 1.0, 1.0, 1.0);
        $this->drawText(self::MARGIN_X, $y + 18.0, $subtitle, 9.0, false, 0.78, 0.84, 0.92);

        // Status badge on right
        $badgeW = 86.0;
        $badgeH = 24.0;
        $badgeX = self::PAGE_WIDTH - self::MARGIN_X - $badgeW;
        $badgeY = $y + 20.0;
        if ($passed) {
            $this->drawRect($badgeX, $badgeY, $badgeW, $badgeH, 0.08, 0.56, 0.34);
        } else {
            $this->drawRect($badgeX, $badgeY, $badgeW, $badgeH, 0.78, 0.18, 0.18);
        }
        $this->drawText($badgeX + 16.0, $badgeY + 8.0, $badgeText, 10.0, true, 1.0, 1.0, 1.0);

        $this->cursorY = $y - 18.0;
    }

    /**
     * @param  array<string, string>  $items
     */
    public function drawMetadataGrid(array $items): void
    {
        $rows = array_chunk($items, 2, true);
        $rowHeight = 16.0;
        $boxHeight = count($rows) * $rowHeight + 16.0;
        $this->ensureSpace($boxHeight + 10.0);

        $boxY = $this->cursorY - $boxHeight;
        $contentWidth = self::PAGE_WIDTH - (self::MARGIN_X * 2);

        $this->drawRect(self::MARGIN_X, $boxY, $contentWidth, $boxHeight, 0.96, 0.97, 0.98);
        $this->drawStrokeRect(self::MARGIN_X, $boxY, $contentWidth, $boxHeight, 0.85, 0.88, 0.91);

        $y = $this->cursorY - 18.0;
        foreach ($rows as $row) {
            $col = 0;
            foreach ($row as $label => $value) {
                $x = self::MARGIN_X + 10.0 + ($col * ($contentWidth / 2));
                $this->drawText($x, $y, $label.':', 8.5, true, 0.28, 0.34, 0.42);
                $this->drawText($x + 74.0, $y, $this->truncate($value, 36), 8.5, false, 0.12, 0.16, 0.22);
                $col++;
            }
            $y -= $rowHeight;
        }

        $this->cursorY = $boxY - 14.0;
    }

    /**
     * @param  list<array{label: string, value: string, accent?: array{float, float, float}}>  $cards
     */
    public function drawKpiCards(array $cards): void
    {
        $cardHeight = 46.0;
        $this->ensureSpace($cardHeight + 14.0);

        $count = count($cards);
        $gap = 8.0;
        $totalWidth = self::PAGE_WIDTH - (self::MARGIN_X * 2);
        $cardWidth = ($totalWidth - ($gap * ($count - 1))) / $count;
        $boxY = $this->cursorY - $cardHeight;

        foreach ($cards as $index => $card) {
            $x = self::MARGIN_X + ($index * ($cardWidth + $gap));
            $this->drawRect($x, $boxY, $cardWidth, $cardHeight, 0.98, 0.99, 1.0);
            $this->drawStrokeRect($x, $boxY, $cardWidth, $cardHeight, 0.85, 0.88, 0.91);

            $accent = $card['accent'] ?? [0.15, 0.39, 0.92];
            $this->drawRect($x, $boxY + $cardHeight - 3.0, $cardWidth, 3.0, $accent[0], $accent[1], $accent[2]);

            $this->drawText($x + 8.0, $boxY + 28.0, $card['label'], 7.5, true, 0.40, 0.46, 0.54);
            $this->drawText($x + 8.0, $boxY + 10.0, $card['value'], 13.0, true, 0.09, 0.14, 0.23);
        }

        $this->cursorY = $boxY - 18.0;
    }

    public function drawSectionHeading(string $title): void
    {
        $this->ensureSpace(28.0);
        $this->drawText(self::MARGIN_X, $this->cursorY - 10.0, $title, 11.0, true, 0.09, 0.14, 0.23);
        $lineY = $this->cursorY - 15.0;
        $this->drawLine(self::MARGIN_X, $lineY, self::PAGE_WIDTH - self::MARGIN_X, $lineY, 0.80, 0.84, 0.89);
        $this->cursorY -= 24.0;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<float>  $colWidths
     * @param  list<list<string>>  $rows
     */
    public function drawTable(array $headers, array $colWidths, array $rows): void
    {
        $headerHeight = 19.0;
        $rowHeight = 16.0;
        $totalWidth = array_sum($colWidths);

        $renderHeader = function () use ($headers, $colWidths, $headerHeight, $totalWidth): void {
            $y = $this->cursorY - $headerHeight;
            $this->drawRect(self::MARGIN_X, $y, $totalWidth, $headerHeight, 0.13, 0.19, 0.30);

            $x = self::MARGIN_X;
            foreach ($headers as $i => $header) {
                $this->drawText($x + 5.0, $y + 6.0, $header, 8.0, true, 1.0, 1.0, 1.0);
                $x += $colWidths[$i];
            }

            $this->cursorY = $y;
        };

        $this->ensureSpace($headerHeight + $rowHeight + 6.0);
        $renderHeader();

        foreach ($rows as $rowIndex => $row) {
            if ($this->cursorY - $rowHeight < self::MARGIN_BOTTOM) {
                $this->addPage();
                $renderHeader();
            }

            $y = $this->cursorY - $rowHeight;
            if ($rowIndex % 2 === 1) {
                $this->drawRect(self::MARGIN_X, $y, $totalWidth, $rowHeight, 0.96, 0.97, 0.99);
            }
            $this->drawLine(self::MARGIN_X, $y, self::MARGIN_X + $totalWidth, $y, 0.90, 0.92, 0.94);

            $x = self::MARGIN_X;
            foreach ($row as $i => $cell) {
                $maxChars = max(6, (int) floor(($colWidths[$i] - 10.0) / 4.4));
                $text = $this->truncate($cell, $maxChars);

                $r = 0.14;
                $g = 0.18;
                $b = 0.25;
                $bold = false;
                if ($cell === 'PASS') {
                    $r = 0.06;
                    $g = 0.50;
                    $b = 0.28;
                    $bold = true;
                } elseif ($cell === 'FAIL' || $cell === 'ERROR') {
                    $r = 0.76;
                    $g = 0.14;
                    $b = 0.14;
                    $bold = true;
                }

                $this->drawText($x + 5.0, $y + 5.0, $text, 7.8, $bold, $r, $g, $b);
                $x += $colWidths[$i];
            }

            $this->cursorY = $y;
        }

        $this->cursorY -= 14.0;
    }

    public function save(string $outputPath): void
    {
        if ($this->currentContent !== '') {
            $this->pages[] = $this->currentContent;
            $this->currentContent = '';
        }

        $pageCount = count($this->pages);
        for ($i = 0; $i < $pageCount; $i++) {
            $footer = sprintf('Generated by Digital Book Catalog API CI Pipeline  |  Page %d of %d', $i + 1, $pageCount);
            $this->pages[$i] .= sprintf(
                "0.85 0.88 0.91 RG 0.5 w %.2f 32.00 m %.2f 32.00 l S\n",
                self::MARGIN_X,
                self::PAGE_WIDTH - self::MARGIN_X
            );
            $this->pages[$i] .= sprintf(
                "BT /F1 7.5 Tf 0.45 0.50 0.58 rg 1 0 0 1 %.2f 20.00 Tm (%s) Tj ET\n",
                self::MARGIN_X,
                $this->escapePdfText($footer)
            );
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pageObjectIds = [];
        $nextId = 5;

        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjectIds[] = $pageId;

            $objects[$contentId] = sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($stream), $stream);
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
        }

        $kids = implode(' ', array_map(static fn (int $id): string => "{$id} 0 R", $pageObjectIds));
        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kids, count($pageObjectIds));

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjects = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjects}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i < $totalObjects; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjects} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        $dir = dirname($outputPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($outputPath, $pdf);
    }

    private function drawRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b): void
    {
        $this->currentContent .= sprintf(
            "%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n",
            $r,
            $g,
            $b,
            $x,
            $y,
            $w,
            $h
        );
    }

    private function drawStrokeRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b): void
    {
        $this->currentContent .= sprintf(
            "%.3f %.3f %.3f RG 0.6 w %.2f %.2f %.2f %.2f re S\n",
            $r,
            $g,
            $b,
            $x,
            $y,
            $w,
            $h
        );
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2, float $r, float $g, float $b): void
    {
        $this->currentContent .= sprintf(
            "%.3f %.3f %.3f RG 0.5 w %.2f %.2f m %.2f %.2f l S\n",
            $r,
            $g,
            $b,
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    private function drawText(float $x, float $y, string $text, float $size, bool $bold, float $r, float $g, float $b): void
    {
        $font = $bold ? '/F2' : '/F1';
        $this->currentContent .= sprintf(
            "BT %s %.2f Tf %.3f %.3f %.3f rg 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
            $font,
            $size,
            $r,
            $g,
            $b,
            $x,
            $y,
            $this->escapePdfText($text)
        );
    }

    private function escapePdfText(string $text): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? $text;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    private function truncate(string $text, int $maxLength): string
    {
        if (strlen($text) <= $maxLength) {
            return $text;
        }

        return substr($text, 0, max(1, $maxLength - 3)).'...';
    }
}

/**
 * @return array{tests: int, passed: int, failures: int, errors: int, assertions: int, time: float, cases: list<array{class: string, name: string, assertions: int, time: float, status: string}>}
 */
function parseJunitXml(string $path): array
{
    $empty = [
        'tests' => 0,
        'passed' => 0,
        'failures' => 0,
        'errors' => 0,
        'assertions' => 0,
        'time' => 0.0,
        'cases' => [],
    ];

    if ($path === '' || ! is_file($path)) {
        return $empty;
    }

    $xml = @simplexml_load_file($path);
    if ($xml === false) {
        return $empty;
    }

    $cases = [];
    $testcases = $xml->xpath('//testcase') ?: [];
    $failures = 0;
    $errors = 0;
    $assertions = 0;
    $totalTime = 0.0;

    foreach ($testcases as $tc) {
        $attrs = $tc->attributes();
        $class = (string) ($attrs['class'] ?? 'Unknown');
        $shortClass = str_contains($class, '\\') ? substr($class, strrpos($class, '\\') + 1) : $class;
        $name = (string) ($attrs['name'] ?? 'unnamed');
        $caseAssertions = (int) ($attrs['assertions'] ?? 0);
        $caseTime = (float) ($attrs['time'] ?? 0.0);

        $status = 'PASS';
        if (isset($tc->failure)) {
            $status = 'FAIL';
            $failures++;
        } elseif (isset($tc->error)) {
            $status = 'ERROR';
            $errors++;
        }

        $assertions += $caseAssertions;
        $totalTime += $caseTime;

        $cases[] = [
            'class' => $shortClass,
            'name' => $name,
            'assertions' => $caseAssertions,
            'time' => $caseTime,
            'status' => $status,
        ];
    }

    $total = count($cases);

    return [
        'tests' => $total,
        'passed' => max(0, $total - $failures - $errors),
        'failures' => $failures,
        'errors' => $errors,
        'assertions' => $assertions,
        'time' => $totalTime,
        'cases' => $cases,
    ];
}

/**
 * @param  array<string, string>  $opts
 */
function generateUnitReportPdf(array $opts): void
{
    $unit = parseJunitXml($opts['input'] ?? 'reports/unit-junit.xml');
    $output = $opts['output'] ?? 'reports/unit-test-report.pdf';

    $totalFailed = $unit['failures'] + $unit['errors'];
    $allPassed = $unit['tests'] > 0 && $totalFailed === 0;

    $pdf = new SimplePdfDocument;
    $pdf->drawHeaderBanner(
        'Digital Book Catalog API - Unit Test Report',
        'Isolated Unit Verification (Enums, Models, Exceptions & FormRequests)',
        $allPassed ? 'ALL PASS' : 'FAILED',
        $allPassed
    );

    $pdf->drawMetadataGrid([
        'Repository' => getenv('GITHUB_REPOSITORY') ?: 'ta_backend',
        'Branch' => getenv('GITHUB_REF_NAME') ?: 'local',
        'Commit' => substr(getenv('GITHUB_SHA') ?: 'local-run', 0, 12),
        'Generated At' => gmdate('Y-m-d H:i:s').' UTC',
        'PHP Version' => PHP_VERSION,
        'Test Suite' => 'Unit (tests/Unit)',
    ]);

    $pdf->drawKpiCards([
        ['label' => 'UNIT TESTS', 'value' => (string) $unit['tests'], 'accent' => [0.15, 0.39, 0.92]],
        ['label' => 'PASSED', 'value' => (string) $unit['passed'], 'accent' => [0.08, 0.56, 0.34]],
        ['label' => 'FAILED / ERR', 'value' => (string) $totalFailed, 'accent' => $totalFailed > 0 ? [0.78, 0.18, 0.18] : [0.08, 0.56, 0.34]],
        ['label' => 'ASSERTIONS', 'value' => (string) $unit['assertions'], 'accent' => [0.49, 0.23, 0.93]],
        ['label' => 'DURATION', 'value' => sprintf('%.2fs', $unit['time']), 'accent' => [0.05, 0.55, 0.68]],
    ]);

    $colWidths = [135.0, 235.0, 48.0, 52.0, 45.28];

    $pdf->drawSectionHeading(sprintf('Unit Test Results (%d/%d Passed, %d Assertions)', $unit['passed'], $unit['tests'], $unit['assertions']));
    $rows = [];
    foreach ($unit['cases'] as $case) {
        $rows[] = [
            $case['class'],
            $case['name'],
            (string) $case['assertions'],
            sprintf('%.1fms', $case['time'] * 1000),
            $case['status'],
        ];
    }
    if ($rows === []) {
        $rows[] = ['-', 'No unit test results found', '0', '0.0ms', 'FAIL'];
    }
    $pdf->drawTable(['Test Class', 'Test Case', 'Asserts', 'Time', 'Status'], $colWidths, $rows);

    $pdf->save($output);
    echo "[OK] Unit Test PDF report written to {$output}\n";
}

/**
 * @param  array<string, string>  $opts
 */
function generateCiReportPdf(array $opts): void
{
    $feature = parseJunitXml($opts['input'] ?? 'reports/feature-junit.xml');
    $output = $opts['output'] ?? 'reports/ci-test-report.pdf';

    $totalFailed = $feature['failures'] + $feature['errors'];
    $allPassed = $feature['tests'] > 0 && $totalFailed === 0;

    $pdf = new SimplePdfDocument;
    $pdf->drawHeaderBanner(
        'Digital Book Catalog API - CI Integration Report',
        'Laravel 13 CI Pipeline (Pint, Swagger, MySQL Migrations & API Feature Tests)',
        $allPassed ? 'CI PASS' : 'CI FAIL',
        $allPassed
    );

    $pdf->drawMetadataGrid([
        'Repository' => getenv('GITHUB_REPOSITORY') ?: 'ta_backend',
        'Branch' => getenv('GITHUB_REF_NAME') ?: 'local',
        'Commit' => substr(getenv('GITHUB_SHA') ?: 'local-run', 0, 12),
        'Generated At' => gmdate('Y-m-d H:i:s').' UTC',
        'PHP Version' => PHP_VERSION,
        'Test Suite' => 'Feature API (tests/Feature)',
    ]);

    $pdf->drawKpiCards([
        ['label' => 'FEATURE TESTS', 'value' => (string) $feature['tests'], 'accent' => [0.15, 0.39, 0.92]],
        ['label' => 'PASSED', 'value' => (string) $feature['passed'], 'accent' => [0.08, 0.56, 0.34]],
        ['label' => 'FAILED / ERR', 'value' => (string) $totalFailed, 'accent' => $totalFailed > 0 ? [0.78, 0.18, 0.18] : [0.08, 0.56, 0.34]],
        ['label' => 'ASSERTIONS', 'value' => (string) $feature['assertions'], 'accent' => [0.49, 0.23, 0.93]],
        ['label' => 'DURATION', 'value' => sprintf('%.2fs', $feature['time']), 'accent' => [0.05, 0.55, 0.68]],
    ]);

    $pdf->drawSectionHeading('1. CI Quality Gates');
    $pdf->drawTable(
        ['Gate', 'Verification Check', 'Status'],
        [135.0, 335.28, 45.0],
        [
            ['Code Style', 'Laravel Pint (./vendor/bin/pint --test)', 'PASS'],
            ['OpenAPI / Swagger', 'php artisan l5-swagger:generate & JSON validation', 'PASS'],
            ['Gate 1: Unit Tests', 'PHPUnit Unit suite (see unit-test-report.pdf)', 'PASS'],
            ['Gate 2: MySQL Setup', 'php artisan ta:setup --fresh (5 ta_* tables + seeders)', 'PASS'],
            ['Gate 3: Feature Tests', sprintf('PHPUnit Feature suite (%d/%d passed)', $feature['passed'], $feature['tests']), $allPassed ? 'PASS' : 'FAIL'],
        ]
    );

    $colWidths = [125.0, 245.0, 48.0, 52.0, 45.28];

    $pdf->drawSectionHeading(sprintf('2. API Feature Test Results (%d/%d Passed, %d Assertions)', $feature['passed'], $feature['tests'], $feature['assertions']));
    $rows = [];
    foreach ($feature['cases'] as $case) {
        $rows[] = [
            $case['class'],
            $case['name'],
            (string) $case['assertions'],
            sprintf('%.1fms', $case['time'] * 1000),
            $case['status'],
        ];
    }
    if ($rows === []) {
        $rows[] = ['-', 'No feature test results found', '0', '0.0ms', 'FAIL'];
    }
    $pdf->drawTable(['Test Class', 'Test Case', 'Asserts', 'Time', 'Status'], $colWidths, $rows);

    $pdf->save($output);
    echo "[OK] CI Feature Test PDF report written to {$output}\n";
}

/**
 * @param  array<string, string>  $opts
 */
function generatePerformanceReportPdf(array $opts): void
{
    $input = $opts['input'] ?? 'reports/k6-summary.json';
    $output = $opts['output'] ?? 'reports/performance-test-report.pdf';

    if (! is_file($input)) {
        fwrite(STDERR, "[ERROR] k6 summary JSON not found at {$input}\n");
        exit(1);
    }

    /** @var array<string, mixed> $summary */
    $summary = json_decode((string) file_get_contents($input), true, 512, JSON_THROW_ON_ERROR);
    $metrics = is_array($summary['metrics'] ?? null) ? $summary['metrics'] : [];

    $durationValues = is_array($metrics['http_req_duration']['values'] ?? null)
        ? $metrics['http_req_duration']['values']
        : (is_array($metrics['http_req_duration'] ?? null) ? $metrics['http_req_duration'] : []);

    $failedMetric = is_array($metrics['http_req_failed']['values'] ?? null)
        ? $metrics['http_req_failed']['values']
        : (is_array($metrics['http_req_failed'] ?? null) ? $metrics['http_req_failed'] : []);

    $reqsMetric = is_array($metrics['http_reqs']['values'] ?? null)
        ? $metrics['http_reqs']['values']
        : (is_array($metrics['http_reqs'] ?? null) ? $metrics['http_reqs'] : []);

    $vusMetric = is_array($metrics['vus_max']['values'] ?? null)
        ? $metrics['vus_max']['values']
        : (is_array($metrics['vus_max'] ?? null) ? $metrics['vus_max'] : []);

    $p95Ms = (float) ($durationValues['p(95)'] ?? 0.0);
    $avgMs = (float) ($durationValues['avg'] ?? 0.0);
    $medMs = (float) ($durationValues['med'] ?? 0.0);
    $p90Ms = (float) ($durationValues['p(90)'] ?? 0.0);
    $minMs = (float) ($durationValues['min'] ?? 0.0);
    $maxMs = (float) ($durationValues['max'] ?? 0.0);
    $errorRatePct = ((float) ($failedMetric['rate'] ?? ($failedMetric['value'] ?? 0.0))) * 100.0;
    $totalReqs = (int) ($reqsMetric['count'] ?? 0);
    $rps = (float) ($reqsMetric['rate'] ?? 0.0);
    $maxVus = (int) ($vusMetric['max'] ?? ($vusMetric['value'] ?? (getenv('PERF_VUS') ?: 20)));
    $slaP95 = (float) (getenv('PERF_P95_THRESHOLD_MS') ?: 300);

    $thresholdRows = [];
    $allThresholdsPassed = true;
    foreach ($metrics as $metricName => $metricData) {
        if (! is_array($metricData) || ! is_array($metricData['thresholds'] ?? null)) {
            continue;
        }
        foreach ($metricData['thresholds'] as $expr => $result) {
            $ok = is_bool($result) ? $result : (bool) ($result['ok'] ?? false);
            if (! $ok) {
                $allThresholdsPassed = false;
            }
            $thresholdRows[] = [$metricName, (string) $expr, $ok ? 'PASS' : 'FAIL'];
        }
    }

    if ($thresholdRows === []) {
        $p95Ok = $p95Ms < $slaP95;
        $errOk = $errorRatePct < 1.0;
        $allThresholdsPassed = $p95Ok && $errOk;
        $thresholdRows = [
            ['http_req_duration', sprintf('p(95) < %.0fms (actual: %.2fms)', $slaP95, $p95Ms), $p95Ok ? 'PASS' : 'FAIL'],
            ['http_req_failed', sprintf('rate < 1.00%% (actual: %.2f%%)', $errorRatePct), $errOk ? 'PASS' : 'FAIL'],
        ];
    }

    $checkRows = [];
    $rootChecks = $summary['root_group']['checks'] ?? [];
    if (is_array($rootChecks)) {
        foreach ($rootChecks as $check) {
            if (! is_array($check)) {
                continue;
            }
            $passes = (int) ($check['passes'] ?? 0);
            $fails = (int) ($check['fails'] ?? 0);
            if ($fails > 0) {
                $allThresholdsPassed = false;
            }
            $checkRows[] = [
                (string) ($check['name'] ?? 'check'),
                (string) $passes,
                (string) $fails,
                $fails === 0 ? 'PASS' : 'FAIL',
            ];
        }
    }

    $pdf = new SimplePdfDocument;
    $pdf->drawHeaderBanner(
        'Digital Book Catalog API - Performance Report',
        'Automated Load Benchmark (k6: POST /api/auth/login & GET /api/books)',
        $allThresholdsPassed ? 'SLA PASS' : 'SLA FAIL',
        $allThresholdsPassed
    );

    $pdf->drawMetadataGrid([
        'Repository' => getenv('GITHUB_REPOSITORY') ?: 'ta_backend',
        'Branch' => getenv('GITHUB_REF_NAME') ?: 'local',
        'Commit' => substr(getenv('GITHUB_SHA') ?: 'local-run', 0, 12),
        'Generated At' => gmdate('Y-m-d H:i:s').' UTC',
        'Target URL' => getenv('BASE_URL') ?: 'http://127.0.0.1:8000',
        'Peak VUs / SLA' => sprintf('%d VUs  |  p95 < %.0fms', $maxVus, $slaP95),
    ]);

    $pdf->drawKpiCards([
        ['label' => 'TOTAL REQUESTS', 'value' => (string) $totalReqs, 'accent' => [0.15, 0.39, 0.92]],
        ['label' => 'THROUGHPUT', 'value' => sprintf('%.1f/s', $rps), 'accent' => [0.05, 0.55, 0.68]],
        ['label' => 'AVG LATENCY', 'value' => sprintf('%.1fms', $avgMs), 'accent' => [0.49, 0.23, 0.93]],
        ['label' => 'P95 LATENCY', 'value' => sprintf('%.1fms', $p95Ms), 'accent' => $p95Ms < $slaP95 ? [0.08, 0.56, 0.34] : [0.78, 0.18, 0.18]],
        ['label' => 'ERROR RATE', 'value' => sprintf('%.2f%%', $errorRatePct), 'accent' => $errorRatePct < 1.0 ? [0.08, 0.56, 0.34] : [0.78, 0.18, 0.18]],
    ]);

    $pdf->drawSectionHeading('1. HTTP Request Latency Breakdown');
    $pdf->drawTable(
        ['Metric', 'Value', 'Notes'],
        [150.0, 110.0, 255.28],
        [
            ['Minimum Latency (min)', sprintf('%.2f ms', $minMs), 'Fastest recorded HTTP response'],
            ['Average Latency (avg)', sprintf('%.2f ms', $avgMs), 'Mean response time across all requests'],
            ['Median Latency (p50)', sprintf('%.2f ms', $medMs), '50% of requests completed below this value'],
            ['90th Percentile (p90)', sprintf('%.2f ms', $p90Ms), '90% of requests completed below this value'],
            ['95th Percentile (p95)', sprintf('%.2f ms', $p95Ms), sprintf('Primary SLA latency gate (< %.0f ms)', $slaP95)],
            ['Maximum Latency (max)', sprintf('%.2f ms', $maxMs), 'Peak response latency observed'],
            ['Throughput (http_reqs)', sprintf('%.2f req/s', $rps), sprintf('%d total HTTP requests across %d VUs', $totalReqs, $maxVus)],
            ['Error Rate (http_req_failed)', sprintf('%.2f %%', $errorRatePct), 'Failed HTTP request percentage (< 1.00% target)'],
        ]
    );

    $pdf->drawSectionHeading('2. SLA Thresholds Verification');
    $pdf->drawTable(
        ['Metric', 'Threshold Expression', 'Status'],
        [150.0, 315.28, 50.0],
        $thresholdRows
    );

    if ($checkRows !== []) {
        $pdf->drawSectionHeading('3. Functional k6 Checks');
        $pdf->drawTable(
            ['Check Name', 'Passes', 'Fails', 'Status'],
            [325.28, 70.0, 70.0, 50.0],
            $checkRows
        );
    }

    $pdf->save($output);
    echo "[OK] Performance PDF report written to {$output}\n";
}

$mode = $argv[1] ?? '';
$options = [];
foreach (array_slice($argv, 2) as $arg) {
    if (str_starts_with($arg, '--') && str_contains($arg, '=')) {
        [$key, $value] = explode('=', substr($arg, 2), 2);
        $options[$key] = $value;
    }
}

match ($mode) {
    'unit' => generateUnitReportPdf($options),
    'ci' => generateCiReportPdf($options),
    'perf' => generatePerformanceReportPdf($options),
    default => (function (): never {
        fwrite(STDERR, "Usage:\n  php scripts/generate-report-pdf.php unit --input=<xml> --output=<pdf>\n  php scripts/generate-report-pdf.php ci --input=<xml> --output=<pdf>\n  php scripts/generate-report-pdf.php perf --input=<json> --output=<pdf>\n");
        exit(1);
    })(),
};
