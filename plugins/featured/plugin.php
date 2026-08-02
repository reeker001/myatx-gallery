<?php
/**
 * Plugin Name: Gallery Notes
 * Description: Adds a gentle note beneath the home collection.
 */
add_hook('home_after_gallery', function (array $images): void {
    if (count($images) < 3) return;
    $note = site_setting('curator_note', 'A collection becomes a story in the space between its images.');
    if ($note === '') return;
    echo '<aside class="plugin-note"><span>Curator’s note</span><p>' . e($note) . '</p></aside>';
});
