<?php
/**
 * Public events on the front page.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (function_exists('semigallia_section_enabled') && !semigallia_section_enabled('events')) {
    return;
}

if (!function_exists('semigallia_events_for_front')) {
    return;
}

$events = semigallia_events_for_front();
$language = semigallia_current_language();
$copy = array(
    'lv' => array(
        'intro' => 'Satiec mūs vēsturiskās rekonstrukcijas festivālos un amatniecības pasākumos.',
        'empty' => 'Šobrīd nav ieplānotu publisku pasākumu. Informācija par gaidāmajiem pasākumiem tiks papildināta.',
        'now' => 'Notiek šobrīd',
    ),
    'en' => array(
        'intro' => 'Meet us at historical reenactment festivals and traditional craft events.',
        'empty' => 'There are currently no scheduled public events. Information about upcoming events will be updated.',
        'now' => 'Happening now',
    ),
);
$strings = $copy[$language] ?? $copy['lv'];
$strings['title'] = semigallia_content('events_title');
$strings['more'] = semigallia_content('events_more');
$strings['less'] = semigallia_content('events_less');
$wheat_src = get_template_directory_uri() . '/assets/images/ornaments/wheat.svg?ver=' . semigallia_asset_version('/assets/images/ornaments/wheat.svg');
$count = count($events);
$today = semigallia_event_today();
?>
<section class="events <?php echo esc_attr(semigallia_section_background('events')); ?>" id="events" data-count="<?php echo esc_attr((string) $count); ?>">
    <img class="events__wheat events__wheat--start" src="<?php echo esc_url($wheat_src); ?>" alt="" width="471" height="462" aria-hidden="true">
    <img class="events__wheat events__wheat--end" src="<?php echo esc_url($wheat_src); ?>" alt="" width="471" height="462" aria-hidden="true">
    <div class="events__inner">
        <header class="events__header">
            <div class="events__title">
                <h2 class="section-heading section-heading--compact"><?php echo esc_html($strings['title']); ?></h2>
            </div>
            <span class="section-rule" aria-hidden="true"></span>
        </header>
        <p class="events__intro"><?php echo esc_html($strings['intro']); ?></p>
        <?php if ($count === 0) : ?>
            <p class="events__empty"><?php echo esc_html($strings['empty']); ?></p>
        <?php else : ?>
            <div class="events__list" id="events-list">
                <?php foreach ($events as $event) : ?>
                    <?php
                    $start = semigallia_event_meta_date($event->ID, '_semigallia_event_start');
                    $end = semigallia_event_meta_date($event->ID, '_semigallia_event_end');
                    $lines = semigallia_event_date_lines($start, $end, $language);
                    $current = semigallia_event_timing($start, $end, $today) === 'current';
                    ?>
                    <article class="event-card">
                        <div class="event-card__date">
                            <p class="event-card__days"><?php echo esc_html($lines['days']); ?></p>
                            <p class="event-card__months"><?php echo esc_html($lines['months']); ?></p>
                        </div>
                        <div class="event-card__body">
                            <h3><?php echo esc_html(semigallia_event_name($event->ID)); ?></h3>
                            <p class="event-card__place">
                                <svg class="event-card__pin" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                                    <path fill="currentColor" d="M8 1.25a4.25 4.25 0 0 0-4.25 4.25c0 3.2 4.25 8.25 4.25 8.25s4.25-5.05 4.25-8.25A4.25 4.25 0 0 0 8 1.25Zm0 5.75a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Z"/>
                                </svg>
                                <span><?php echo esc_html(semigallia_event_place($event->ID)); ?></span>
                            </p>
                            <?php if ($current) : ?>
                                <p class="event-card__status"><?php echo esc_html($strings['now']); ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($count > 3) : ?>
                <div class="events__more">
                    <button
                        type="button"
                        class="button semigallia-toggle"
                        aria-expanded="false"
                        aria-controls="events-list"
                        data-label-collapsed="<?php echo esc_attr($strings['more']); ?>"
                        data-label-expanded="<?php echo esc_attr($strings['less']); ?>"
                    >
                        <span class="semigallia-toggle__label"><?php echo esc_html($strings['more']); ?></span>
                        <svg class="semigallia-toggle__chevron" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                            <path d="M3 6.5 8 11.5 13 6.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
