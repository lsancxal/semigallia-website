<?php
/**
 * Standalone checks for Semigallia administration notice copy and native-notice suppression.
 *
 * These checks do not need WordPress. Run with:
 * php tests/admin-notices.php
 */

define('ABSPATH', __DIR__);

function add_action(...$args): void
{
}

function add_filter(...$args): void
{
}

function sanitize_key($key): string
{
    return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', (string) $key) ?? '');
}

function wp_unslash($value)
{
    return $value;
}

function absint($value): int
{
    return abs((int) $value);
}

const SEMIGALLIA_MEMBER_TYPE = 'semigallia_member';
const SEMIGALLIA_EVENT_TYPE = 'semigallia_event';
const SEMIGALLIA_SPONSOR_TYPE = 'semigallia_sponsor';

require dirname(__DIR__) . '/wp-content/plugins/semigallia-core/includes/admin-cpt-notices.php';

$semigallia_failures = 0;

/**
 * @param mixed $expected
 * @param mixed $actual
 */
function semigallia_assert_same($expected, $actual, string $label): void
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

semigallia_assert_same('Biedrs veiksmīgi pievienots', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'created'), 'creating a member uses the Latvian created notice');
semigallia_assert_same('Biedra informācija veiksmīgi saglabāta', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'updated'), 'updating a member uses the Latvian saved notice');
semigallia_assert_same('Biedrs veiksmīgi publicēts', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'published'), 'publishing a member uses the Latvian published notice');
semigallia_assert_same('Biedrs pārvietots uz miskasti', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'trashed'), 'trashing a member is distinct from deletion');
semigallia_assert_same('Biedrs veiksmīgi dzēsts', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'deleted'), 'permanently deleting a member uses the Latvian deleted notice');
semigallia_assert_same('Biedrs veiksmīgi atjaunots', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'restored'), 'restoring a member uses the Latvian restored notice');
semigallia_assert_same('Pasākums veiksmīgi pievienots', semigallia_cpt_operation_title(SEMIGALLIA_EVENT_TYPE, 'created'), 'creating an event uses the Latvian created notice');
semigallia_assert_same('Pasākuma informācija veiksmīgi saglabāta', semigallia_cpt_operation_title(SEMIGALLIA_EVENT_TYPE, 'updated'), 'updating an event uses the Latvian saved notice');
semigallia_assert_same('Pasākums veiksmīgi publicēts', semigallia_cpt_operation_title(SEMIGALLIA_EVENT_TYPE, 'published'), 'publishing an event uses the Latvian published notice');
semigallia_assert_same('Pasākums veiksmīgi dzēsts', semigallia_cpt_operation_title(SEMIGALLIA_EVENT_TYPE, 'deleted'), 'permanently deleting an event uses the Latvian deleted notice');
semigallia_assert_same('Sponsors veiksmīgi pievienots', semigallia_cpt_operation_title(SEMIGALLIA_SPONSOR_TYPE, 'created'), 'creating a sponsor uses the Latvian created notice');
semigallia_assert_same('Sponsora informācija veiksmīgi saglabāta', semigallia_cpt_operation_title(SEMIGALLIA_SPONSOR_TYPE, 'updated'), 'updating a sponsor uses the Latvian saved notice');
semigallia_assert_same('Sponsors veiksmīgi publicēts', semigallia_cpt_operation_title(SEMIGALLIA_SPONSOR_TYPE, 'published'), 'publishing a sponsor uses the Latvian published notice');
semigallia_assert_same('Sponsors veiksmīgi dzēsts', semigallia_cpt_operation_title(SEMIGALLIA_SPONSOR_TYPE, 'deleted'), 'permanently deleting a sponsor uses the Latvian deleted notice');
semigallia_assert_same('3 biedri pārvietoti uz miskasti', semigallia_cpt_operation_title(SEMIGALLIA_MEMBER_TYPE, 'trashed', 3), 'a bulk member trash notice keeps the Latvian plural');
semigallia_assert_same('2 pasākumi veiksmīgi dzēsti', semigallia_cpt_operation_title(SEMIGALLIA_EVENT_TYPE, 'deleted', 2), 'a bulk event delete notice keeps the Latvian plural');
semigallia_assert_same('Ierakstu var atjaunot no miskastes.', semigallia_cpt_operation_description('trashed'), 'a trash notice explains that the record can be restored');
semigallia_assert_same('Kāds cits lietotājs pašlaik rediģē šo ierakstu.', semigallia_cpt_operation_description('locked'), 'a locked record notice shows the actual reason');
semigallia_assert_same('', semigallia_cpt_operation_description('updated'), 'an update notice does not add a redundant description');

$semigallia_suppressed_messages = semigallia_suppress_native_post_updated_messages(
    array(
        'post' => array(1 => 'Post updated.'),
        SEMIGALLIA_MEMBER_TYPE => array(1 => 'Post updated.'),
    )
);
semigallia_assert_same('Post updated.', $semigallia_suppressed_messages['post'][1], 'native post notices stay unchanged outside Semigallia post types');
semigallia_assert_same('', $semigallia_suppressed_messages[SEMIGALLIA_MEMBER_TYPE][1], 'native member update notices are suppressed');
semigallia_assert_same('', $semigallia_suppressed_messages[SEMIGALLIA_EVENT_TYPE][6], 'native event publish notices are suppressed');
semigallia_assert_same('', $semigallia_suppressed_messages[SEMIGALLIA_SPONSOR_TYPE][10], 'native sponsor draft notices are suppressed');

$_GET = array('message' => '1', 'semigallia_op' => 'updated');
semigallia_assert_same('updated', semigallia_cpt_editor_operation(), 'an updated member save keeps the updated operation');
$_GET = array('message' => '6', 'semigallia_op' => 'created');
semigallia_assert_same('created', semigallia_cpt_editor_operation(), 'a newly published member keeps the created operation');
$_GET = array('message' => '6');
semigallia_assert_same('published', semigallia_cpt_editor_operation(), 'a native publish code maps to the published operation');
$_GET = array('message' => '10');
semigallia_assert_same('updated', semigallia_cpt_editor_operation(), 'a native draft-updated code maps to the updated operation');

if ($semigallia_failures > 0) {
    fwrite(STDERR, $semigallia_failures . " check(s) failed.\n");
    exit(1);
}

echo "All checks passed.\n";
