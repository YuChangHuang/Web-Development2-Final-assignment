<?php

/**
 * The approved side photos must each point at a real stock version, and every
 * version that has a photo must have exactly one image the site will show.
 *
 *   php app/tests/VersionPhotoTest.php
 */
require __DIR__ . '/bootstrap.php';

use App\Services\VersionPhotoCatalog;

$data = dirname(__DIR__) . '/database/data';
$public = dirname(__DIR__) . '/public';

function vp_fail(string $msg): void
{
    fwrite(STDERR, $msg . "\n");
    exit(1);
}

$builds = [];
$fh = fopen($data . '/builds.csv', 'r');
$head = fgetcsv($fh, escape: '');
while (($line = fgetcsv($fh, escape: '')) !== false) {
    $r = array_combine($head, $line);
    $builds[$r['build_key']] = true;
}
fclose($fh);

$approved = [];
$fh = fopen($data . '/approved_side_images.csv', 'r');
$head = fgetcsv($fh, escape: '');
while (($line = fgetcsv($fh, escape: '')) !== false) {
    $r = array_combine($head, $line);
    $approved[$r['ID']] = $r;
}
fclose($fh);

if (count($approved) !== 116) {
    vp_fail('expected 116 approved photos, got ' . count($approved));
}

foreach ($approved as $id => $r) {
    $file = $public . '/images/versions/' . $id . '.webp';
    if (!is_file($file)) {
        vp_fail('missing image file for ' . $id);
    }
    $page = $r['source page'];
    $direct = $r['direct image URL'];
    $ok = static fn ($u) => str_starts_with($u, 'https://') || str_starts_with($u, 'http://');
    if (!$ok($page) || !$ok($direct)) {
        vp_fail($id . ' is missing a source');
    }
}

$rows = VersionPhotoCatalog::rows();
$seenIds = [];
$displayCount = [];
foreach ($rows as $row) {
    if (!isset($builds[$row['build_key']])) {
        vp_fail('photo ' . $row['photo_id'] . ' points at unknown build ' . $row['build_key']);
    }
    if (!isset($approved[$row['photo_id']])) {
        vp_fail('unknown photo id ' . $row['photo_id']);
    }
    if (!is_file($public . $row['file'])) {
        vp_fail('display path missing: ' . $row['file']);
    }
    $seenIds[$row['photo_id']] = true;
    if ($row['is_display'] === '1') {
        $displayCount[$row['build_key']] = ($displayCount[$row['build_key']] ?? 0) + 1;
        $shown = VersionPhotoCatalog::displayFor($row['build_key']);
        if ($shown === null || $shown['photo_id'] !== $row['photo_id']) {
            vp_fail('displayFor mismatch on ' . $row['build_key']);
        }
    }
}

$missing = array_diff(array_keys($approved), array_keys($seenIds));
if ($missing) {
    vp_fail('approved photos not mapped: ' . implode(', ', $missing));
}
foreach ($displayCount as $key => $n) {
    if ($n !== 1) {
        vp_fail($key . ' has ' . $n . ' display photos');
    }
}

$keysInRows = [];
foreach ($rows as $row) {
    $keysInRows[$row['build_key']] = true;
}
foreach (array_keys($keysInRows) as $key) {
    if (!isset($displayCount[$key])) {
        vp_fail($key . ' has photos but none is marked for display');
    }
}

// BMC-18's file is the Teammachine SLR 01 FOUR (same URL as BMC-11). The Roadmachine
// page it was filed under does not get that photo; the version keeps the model photo.
if (VersionPhotoCatalog::displayFor('bmc-roadmachine-01-one-2027') !== null) {
    vp_fail('Roadmachine 01 ONE must fall back to the model photo');
}
$team = VersionPhotoCatalog::displayFor('bmc-teammachine-slr-01-four-2027');
if ($team === null || $team['photo_id'] !== 'BMC-11') {
    vp_fail('Teammachine SLR 01 FOUR should show BMC-11');
}

echo 'OK ' . count($approved) . ' photos, ' . count($displayCount) . " versions with their own image, 0 unmatched\n";
