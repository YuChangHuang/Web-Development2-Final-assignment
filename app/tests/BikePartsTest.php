<?php
/**
 * Checks for stock builds and the rider's part changes. Run from the repo root:
 *     php app/tests/BikePartsTest.php
 */
require __DIR__ . '/bootstrap.php';

use App\Services\BikeBuildService;
use App\Services\BikeParts;
use App\Services\BikeSetupAudit;
use App\Services\FitAnalysisService;

$failures = [];
$check = static function (bool $ok, string $msg) use (&$failures): void {
    if (!$ok) {
        $failures[] = $msg;
    }
};

// Stock builds straight from data/builds.csv, the way the SQL generator reads them.
$fh = fopen(__DIR__ . '/../database/data/builds.csv', 'r');
$head = fgetcsv($fh, escape: '');
$rows = [];
while (($row = fgetcsv($fh, escape: '')) !== false) {
    $r = array_combine($head, $row);
    $parts = [];
    foreach ($r as $col => $v) {
        if (str_contains($col, '.') && $v !== '') {
            [$p, $f] = explode('.', $col, 2);
            $parts[$p][$f] = is_numeric($v) && !in_array($f, ['model', 'chainrings', 'cassette'], true) ? $v + 0 : $v;
        }
    }
    $rows[] = ['build_key' => $r['build_key'], 'brand' => $r['brand'], 'build_name' => $r['build_name'], 'frame_size' => $r['frame_size'],
        'parts' => $parts, 'source_url' => $r['source_url'], 'unverified' => array_values(array_filter(explode(';', $r['unverified']))),
        'estimated' => array_values(array_filter(explode(';', $r['estimated'] ?? '')))];
    // Only stem length, bar width and crank length may be estimated, and the note must say so.
    foreach (array_filter(explode(';', $r['estimated'] ?? '')) as $e) {
        $check(in_array($e, ['stem.length_mm', 'handlebar.width_mm', 'crankset.length_mm'], true), $r['build_key'] . ': ' . $e . ' cannot be estimated');
    }
    $check(($r['estimated'] ?? '') === '' || str_contains($r['data_note'], 'Estimated (not published'), $r['build_key'] . ': estimated values need a note');
    // Every column must be a known part field, every value inside the field's range.
    $check(BikeParts::clean($parts) == $parts, $r['build_key'] . ' ' . $r['frame_size'] . ': a stock value is out of range or unknown');
    $check(str_starts_with($r['source_url'], 'https://'), $r['build_key'] . ': needs a source');
}
$check(count($rows) >= 30, 'builds.csv should hold the first batch of builds');

// 1. Stock, modified, own and empty.
$giantM = array_values(array_filter($rows, static fn ($r) => $r['build_key'] === 'giant-tcr-advanced-pro-1-di2-2025' && $r['frame_size'] === 'M'))[0];
$stock = $giantM['parts'];
$check($stock['stem']['length_mm'] === 100 && $stock['handlebar']['width_mm'] === 420 && $stock['crankset']['length_mm'] == 172.5,
    'Giant TCR size M ships with a 100 mm stem, 420 mm bar and 172.5 mm cranks');
$s = BikeParts::resolve($stock, BikeParts::clean(['stem' => ['length_mm' => 90, 'angle_deg' => -10], 'handlebar' => ['width_mm' => 420]]));
$f = array_column($s['parts'], 'fields', 'key');
$check($f['stem']['length_mm']['status'] === 'modified' && $f['stem']['length_mm']['value'] === 90 && $f['stem']['length_mm']['stock'] === 100, 'a shorter stem is a modification');
$check($f['stem']['angle_deg']['status'] === 'own', 'Giant does not publish the stem angle, so the rider\'s value is their own');
$check($f['handlebar']['width_mm']['status'] === 'stock', 'typing the stock value back in is still stock');
$check($f['crankset']['length_mm']['status'] === 'stock', 'untouched parts stay stock');
$check($f['handlebar']['drop_mm']['status'] === 'empty', 'unpublished, untouched fields are empty');
$check($s['modified_count'] === 1, 'only the stem counts as changed');

$sp = BikeParts::resolve($stock, ['saddle' => ['height_mm' => 740]]);
$check($sp['modified_count'] === 0, 'setting the saddle height is not a changed part');

// 2. Reset to stock = leave the field out.
$s2 = BikeParts::resolve($stock, []);
$check($s2['modified_count'] === 0 && $s2['effective']['stem']['length_mm'] === 100, 'no overrides gives the stock bike');

// 3. Bad input is dropped, not stored.
$c = BikeParts::clean(['stem' => ['length_mm' => 900, 'colour' => 'red', 'cockpit' => 'banana'], 'engine' => ['hp' => 1], 'handlebar' => ['rise_mm' => '15']]);
$check($c === ['handlebar' => ['rise_mm' => 15]], 'out-of-range, unknown and wrong-type values are ignored');

// 4. The report sees the edited parts.
$setup = BikeParts::auditSetup($s['effective']);
$check($setup['stem_mm'] === 90 && $setup['stem_angle_deg'] === -10 && $setup['bar_width_mm'] === 420 && $setup['crank_mm'] == 172.5,
    'the audit setup is built from the parts on the bike');

$catalogue = load_catalogue();
$tcrM = array_values(array_filter($catalogue, static fn ($b) => $b->model === 'TCR Advanced Pro' && $b->frame_size === 'M'))[0];
$rider = FitAnalysisService::rider(['height_cm' => 178, 'inseam_cm' => 83, 'shoulder_width_cm' => 39, 'riding_style' => 'sport', 'flexibility' => 'medium']);
$audit = new BikeSetupAudit();
$flat = $audit->audit($tcrM, BikeParts::auditSetup(BikeParts::resolve($stock, [])['effective']), $rider);
$riser = $audit->audit($tcrM, BikeParts::auditSetup(BikeParts::resolve($stock, ['handlebar' => ['rise_mm' => 30]])['effective']), $rider);
$stemOf = static fn ($a) => array_column($a['items'], null, 'key')['stem'] ?? null;
$check($flat !== null && $riser !== null && $stemOf($flat) != $stemOf($riser), 'a 30 mm bar rise changes the stem advice');

// 5. Estimated stock values: flagged while untouched, the rider's own value once they type one.
$est = BikeParts::resolve($stock, ['handlebar' => ['width_mm' => 400]], [], ['stem.length_mm', 'handlebar.width_mm']);
$ef = array_column($est['parts'], 'fields', 'key');
$check($ef['stem']['length_mm']['estimated'] === true, 'an untouched estimated stock value is flagged');
$check($ef['handlebar']['width_mm']['estimated'] === false, 'a value the rider typed is not an estimate');
$check(BikeParts::estimatedSetupKeys($est['parts']) === ['stem_mm'], 'the report learns which numbers are estimates');
$cdale = array_values(array_filter($rows, static fn ($r) => $r['brand'] === 'Cannondale' && $r['estimated'] !== []));
$check(count($cdale) > 100, 'Cannondale builds without published stem/bar/crank sizes get typical values');

// 6. Parts library.
$lib = BikeBuildService::library($rows);
$bmcBar = array_values(array_filter($lib, static fn ($e) => $e['part'] === 'handlebar' && str_starts_with($e['model'], 'ICS Carbon Evo')))[0] ?? null;
$check($bmcBar !== null && $bmcBar['fixed']['reach_mm'] === 70 && $bmcBar['fixed']['drop_mm'] === 127, 'BMC ICS bar is in the library with its reach and drop');
$specBar = array_values(array_filter($lib, static fn ($e) => $e['part'] === 'handlebar' && str_starts_with($e['model'], 'Specialized Expert Shallow Drop')))[0] ?? null;
$check($specBar !== null && $specBar['options']['width_mm'] === [360, 380, 400, 420, 440], 'Specialized bar lists every stock width');
$specStem = array_values(array_filter($lib, static fn ($e) => $e['part'] === 'stem' && $e['model'] === 'Tarmac integrated stem'))[0] ?? null;
$check($specStem !== null && !isset($specStem['fixed']['angle_deg']), 'unverified values stay out of the library');
$wilierEst = array_filter($lib, static fn ($e) => isset($e['stock_on']) && $e['part'] === 'handlebar' && array_filter(array_keys($e['stock_on']), static fn ($k) => str_starts_with($k, 'Wilier')) && !empty($e['options']['width_mm']));
$check($wilierEst === [], 'estimated bar widths stay out of the library');

if ($failures) {
    fwrite(STDERR, "FAILED:\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}
echo "All bike parts checks passed.\n";
