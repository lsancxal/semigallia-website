<?php
/**
 * Standalone checks that public pages reuse one site footer.
 *
 * These checks do not need WordPress. Run with:
 * php tests/site-footer.php
 */

$semigallia_failures = 0;
$semigallia_root = dirname(__DIR__);
$semigallia_theme = $semigallia_root . '/wp-content/themes/semigallia';

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_footer_assert_same($expected, $actual, string $label): void
{
    global $semigallia_failures;

    if ($expected === $actual) {
        echo "ok  {$label}\n";
        return;
    }

    $semigallia_failures++;
    echo "fail  {$label}\n";
    echo '  expected ' . var_export($expected, true) . "\n";
    echo '  actual   ' . var_export($actual, true) . "\n";
}

function semigallia_footer_read(string $path): string
{
    $contents = file_get_contents($path);

    return is_string($contents) ? $contents : '';
}

$footer = semigallia_footer_read($semigallia_theme . '/footer.php');
$site_footer = semigallia_footer_read($semigallia_theme . '/template-parts/site-footer.php');
$front_page = semigallia_footer_read($semigallia_theme . '/front-page.php');
$album = semigallia_footer_read($semigallia_theme . '/single-semigallia_album.php');
$index = semigallia_footer_read($semigallia_theme . '/index.php');
$not_found = semigallia_footer_read($semigallia_theme . '/404.php');
$base_css = semigallia_footer_read($semigallia_theme . '/assets/css/base.css');

semigallia_footer_assert_same(true, $site_footer !== '', 'the shared site footer template exists');
semigallia_footer_assert_same(true, str_contains($footer, "get_template_part('template-parts/site-footer')"), 'footer.php loads the shared site footer');
semigallia_footer_assert_same(1, substr_count($footer, 'wp_footer()'), 'footer.php calls wp_footer() once');
semigallia_footer_assert_same(false, str_contains($footer, 'site-footer__ornament'), 'footer.php does not keep a second footer markup copy');
semigallia_footer_assert_same(true, str_contains($site_footer, 'site-footer bg-instagram'), 'the shared footer keeps the olive linen background');
semigallia_footer_assert_same(true, str_contains($site_footer, 'site-footer__ornament'), 'the shared footer keeps the Laima ornament');
semigallia_footer_assert_same(true, str_contains($site_footer, "wp_date('Y')"), 'the shared footer keeps the dynamic copyright year');
semigallia_footer_assert_same(true, str_contains($front_page, 'get_footer()'), 'the homepage uses get_footer()');
semigallia_footer_assert_same(true, str_contains($album, 'get_footer()'), 'album pages use get_footer()');
semigallia_footer_assert_same(false, str_contains($album, '<footer'), 'album pages do not keep a separate footer');
semigallia_footer_assert_same(true, str_contains($index, 'front-page.php'), 'the fallback template reuses the homepage');
semigallia_footer_assert_same(false, str_contains($not_found, 'get_footer()'), 'the 404 layout stays footer-free of the site footer');
semigallia_footer_assert_same(true, str_contains($base_css, '.site-footer__ornament'), 'footer ornament styles stay in the shared stylesheet');
semigallia_footer_assert_same(false, str_contains($base_css, 'semigallia_footer_background'), 'obsolete footer background switching is gone');

$php_files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($semigallia_theme, FilesystemIterator::SKIP_DOTS)
);
$ornament_files = array();
foreach ($php_files as $file) {
    if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php') {
        continue;
    }
    $contents = semigallia_footer_read($file->getPathname());
    if (str_contains($contents, 'site-footer__ornament')) {
        $ornament_files[] = substr($file->getPathname(), strlen($semigallia_theme) + 1);
    }
}
sort($ornament_files);
semigallia_footer_assert_same(array('template-parts/site-footer.php'), $ornament_files, 'only the shared template prints the footer ornament');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " site footer check(s) failed.\n");
    exit(1);
}

echo "All site footer checks passed.\n";
