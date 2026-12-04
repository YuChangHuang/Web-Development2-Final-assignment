<?php

namespace App\Services;

/**
 * The parts of a bike that a rider can change, and every field we keep for each one.
 *
 * A saved bike stores only what the rider changed (its "overrides"). What is on the bike is the
 * stock build of the model and size they picked, with those overrides on top. That way the page can
 * show which parts are stock and which were changed, and "reset to stock" is just removing the override.
 *
 * This list is the single definition: the API sends it to the app, which draws the form from it.
 * To add a field, add it here and (if brands publish it) as a column in data/builds.csv.
 */
final class BikeParts
{
    /**
     * part => [label, fields => [field => [label, type, unit, min, max, step, hint]]]
     * type is 'number', 'text' or 'select' (select has 'options'). 'position' marks how the rider set the part
     * up (saddle height, setback): never stock, so it does not count as a changed part and survives a reset.
     */
    public const PARTS = [
        'stem' => ['label' => 'Stem', 'fields' => [
            'model' => ['label' => 'Model', 'type' => 'text'],
            'cockpit' => ['label' => 'Cockpit', 'type' => 'select', 'options' => ['separate' => 'Separate stem and bar', 'integrated' => 'One-piece (integrated)']],
            'length_mm' => ['label' => 'Length', 'type' => 'number', 'unit' => 'mm', 'min' => 30, 'max' => 160, 'step' => 5, 'hint' => 'Steerer centre to bar centre.'],
            'angle_deg' => ['label' => 'Angle', 'type' => 'number', 'unit' => '°', 'min' => -25, 'max' => 25, 'step' => 1, 'hint' => 'Negative points down; most road stems are −6°.'],
        ]],
        'spacers' => ['label' => 'Spacers', 'fields' => [
            'height_mm' => ['label' => 'Under the stem', 'type' => 'number', 'unit' => 'mm', 'min' => 0, 'max' => 80, 'step' => 5, 'hint' => 'Total height of the rings under the stem.'],
        ]],
        'handlebar' => ['label' => 'Handlebar', 'fields' => [
            'model' => ['label' => 'Model', 'type' => 'text'],
            'width_mm' => ['label' => 'Width', 'type' => 'number', 'unit' => 'mm', 'min' => 300, 'max' => 820, 'step' => 10, 'hint' => 'Drop bars: centre to centre at the hoods.'],
            'reach_mm' => ['label' => 'Reach', 'type' => 'number', 'unit' => 'mm', 'min' => 50, 'max' => 120, 'step' => 1, 'hint' => 'Clamp to the furthest point of the bend.'],
            'drop_mm' => ['label' => 'Drop', 'type' => 'number', 'unit' => 'mm', 'min' => 70, 'max' => 160, 'step' => 1, 'hint' => 'Tops to the centre of the drops.'],
            'rise_mm' => ['label' => 'Rise', 'type' => 'number', 'unit' => 'mm', 'min' => -20, 'max' => 80, 'step' => 1, 'hint' => 'How far the hand position sits above the clamp. Flat drop bars: 0.'],
            'flare_deg' => ['label' => 'Flare', 'type' => 'number', 'unit' => '°', 'min' => 0, 'max' => 30, 'step' => 1, 'hint' => 'How far the drops angle outwards.'],
        ]],
        'crankset' => ['label' => 'Crankset', 'fields' => [
            'model' => ['label' => 'Model', 'type' => 'text'],
            'length_mm' => ['label' => 'Crank length', 'type' => 'number', 'unit' => 'mm', 'min' => 145, 'max' => 180, 'step' => 2.5, 'hint' => 'Stamped on the inside of the crank arm.'],
            'chainrings' => ['label' => 'Chainrings', 'type' => 'text'],
        ]],
        'groupset' => ['label' => 'Groupset', 'fields' => [
            'model' => ['label' => 'Model', 'type' => 'text'],
            'cassette' => ['label' => 'Cassette', 'type' => 'text'],
        ]],
        'saddle' => ['label' => 'Saddle', 'fields' => [
            'model' => ['label' => 'Model', 'type' => 'text'],
            'width_mm' => ['label' => 'Width', 'type' => 'number', 'unit' => 'mm', 'min' => 110, 'max' => 190, 'step' => 1],
            'height_mm' => ['label' => 'Saddle height', 'type' => 'number', 'unit' => 'mm', 'min' => 450, 'max' => 1000, 'step' => 1, 'hint' => 'Bottom bracket centre to saddle top, along the seat tube.', 'position' => true],
            'setback_mm' => ['label' => 'Setback', 'type' => 'number', 'unit' => 'mm', 'min' => -40, 'max' => 150, 'step' => 1, 'hint' => 'Saddle nose behind the bottom bracket, measured level.', 'position' => true],
        ]],
        'seatpost' => ['label' => 'Seatpost', 'fields' => [
            'model' => ['label' => 'Model', 'type' => 'text'],
            'offset_mm' => ['label' => 'Offset', 'type' => 'number', 'unit' => 'mm', 'min' => -10, 'max' => 40, 'step' => 1, 'hint' => 'Setback of the clamp behind the post.'],
        ]],
        'wheels' => ['label' => 'Wheels', 'fields' => [
            'model' => ['label' => 'Model', 'type' => 'text'],
            'internal_width_mm' => ['label' => 'Rim inner width', 'type' => 'number', 'unit' => 'mm', 'min' => 13, 'max' => 40, 'step' => 1],
        ]],
        'tyres' => ['label' => 'Tyres', 'fields' => [
            'model' => ['label' => 'Model', 'type' => 'text'],
            'width_mm' => ['label' => 'Width', 'type' => 'number', 'unit' => 'mm', 'min' => 18, 'max' => 65, 'step' => 1],
        ]],
    ];

    /** Fields the sizing report uses, mapped to the keys BikeSetupAudit reads. */
    public const AUDIT_KEYS = [
        'stem.length_mm' => 'stem_mm',
        'stem.angle_deg' => 'stem_angle_deg',
        'stem.cockpit' => 'cockpit',
        'spacers.height_mm' => 'spacers_mm',
        'handlebar.width_mm' => 'bar_width_mm',
        'handlebar.reach_mm' => 'bar_reach_mm',
        'handlebar.rise_mm' => 'bar_rise_mm',
        'crankset.length_mm' => 'crank_mm',
        'saddle.height_mm' => 'saddle_height_mm',
        'saddle.setback_mm' => 'saddle_setback_mm',
    ];

    /** The older one-column-per-number fields of my_bikes, kept in step so nothing that reads them breaks. */
    public const LEGACY_COLUMNS = [
        'stem.length_mm' => 'stem_length_mm',
        'stem.angle_deg' => 'stem_angle_deg',
        'stem.cockpit' => 'cockpit',
        'spacers.height_mm' => 'spacers_mm',
        'handlebar.width_mm' => 'handlebar_width_mm',
        'handlebar.reach_mm' => 'bar_reach_mm',
        'crankset.length_mm' => 'crank_length_mm',
        'saddle.height_mm' => 'saddle_height_mm',
        'saddle.setback_mm' => 'saddle_setback_mm',
        'groupset.model' => 'groupset',
        'wheels.model' => 'wheelset',
    ];

    /** For the app: the part list without PHP-only details. */
    public static function schema(): array
    {
        $out = [];
        foreach (self::PARTS as $key => $p) {
            $fields = [];
            foreach ($p['fields'] as $f => $def) {
                $fields[] = ['key' => $f] + $def + ['used_by_report' => isset(self::AUDIT_KEYS[$key . '.' . $f])];
            }
            $out[] = ['key' => $key, 'label' => $p['label'], 'fields' => $fields];
        }
        return $out;
    }

    /**
     * Keeps only known parts and fields, with numbers inside their range. A value of null means
     * "I don't know / not fitted" and is kept, so a rider can blank out a stock value.
     *
     * @param mixed $raw
     * @return array<string, array<string, mixed>>
     */
    public static function clean($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $part => $fields) {
            if (!isset(self::PARTS[$part]) || !is_array($fields)) {
                continue;
            }
            foreach ($fields as $f => $v) {
                $def = self::PARTS[$part]['fields'][$f] ?? null;
                if ($def === null) {
                    continue;
                }
                $clean = self::cleanValue($def, $v);
                if ($clean === false) {
                    continue; // out of range or wrong type: ignore rather than store nonsense
                }
                $out[$part][$f] = $clean;
            }
        }
        return $out;
    }

    /** @return mixed|false false when the value is not acceptable */
    private static function cleanValue(array $def, $v)
    {
        if ($v === null || $v === '') {
            return null;
        }
        switch ($def['type']) {
            case 'number':
                if (!is_numeric($v)) {
                    return false;
                }
                $n = (float) $v;
                if ($n < $def['min'] || $n > $def['max']) {
                    return false;
                }
                return round($n, 1) == (int) $n ? (int) $n : round($n, 1);
            case 'select':
                return isset($def['options'][$v]) ? (string) $v : false;
            default:
                $s = trim(preg_replace('/\s+/', ' ', (string) $v));
                return $s === '' ? null : mb_substr($s, 0, 120);
        }
    }

    /**
     * Every field of every part: the stock value, the rider's value and which one is on the bike.
     *
     * status: 'stock' (as delivered), 'modified' (rider changed a stock value),
     *         'own' (rider entered a value the brand does not publish), 'empty' (nobody knows).
     *
     * @param array<string, array<string, mixed>> $stock from the build (may be empty)
     * @param array<string, array<string, mixed>> $overrides the rider's changes
     * @param string[] $unverified "part.field" names the source did not state clearly
     * @param string[] $estimated "part.field" names the brand does not publish; the stock value is a typical one for the size
     * @return array{parts: list<array>, effective: array<string, array<string, mixed>>, modified_count: int}
     */
    public static function resolve(array $stock, array $overrides, array $unverified = [], array $estimated = []): array
    {
        $parts = [];
        $effective = [];
        $modified = 0;
        foreach (self::PARTS as $key => $p) {
            $fields = [];
            $partModified = false;
            foreach ($p['fields'] as $f => $def) {
                $s = $stock[$key][$f] ?? null;
                $has = array_key_exists($key, $overrides) && array_key_exists($f, $overrides[$key]);
                $o = $has ? $overrides[$key][$f] : null;
                $value = $has ? $o : $s;
                if ($has && $s !== null && !self::same($o, $s)) {
                    $status = 'modified';
                } elseif ($has && $s === null && $o !== null) {
                    $status = 'own';
                } elseif ($value !== null) {
                    $status = 'stock';
                } else {
                    $status = 'empty';
                }
                if (($status === 'modified' || $status === 'own') && empty($def['position'])) {
                    $partModified = true;
                }
                $effective[$key][$f] = $value;
                $fields[$f] = [
                    'value' => $value,
                    'stock' => $s,
                    'status' => $status,
                    'unverified' => in_array($key . '.' . $f, $unverified, true),
                    'estimated' => $status === 'stock' && in_array($key . '.' . $f, $estimated, true),
                ];
            }
            if ($partModified) {
                $modified++;
            }
            $parts[] = ['key' => $key, 'modified' => $partModified, 'fields' => $fields];
        }
        return ['parts' => $parts, 'effective' => $effective, 'modified_count' => $modified];
    }

    private static function same($a, $b): bool
    {
        return is_numeric($a) && is_numeric($b) ? abs((float) $a - (float) $b) < 0.01 : (string) $a === (string) $b;
    }

    /**
     * The setup keys (as in auditSetup) whose value is a typical one for the size, because the brand does not
     * publish it and the rider has not entered their own.
     *
     * @param list<array> $parts the 'parts' list from resolve()
     * @return list<string>
     */
    public static function estimatedSetupKeys(array $parts): array
    {
        $out = [];
        foreach ($parts as $p) {
            foreach ($p['fields'] as $f => $state) {
                $k = self::AUDIT_KEYS[$p['key'] . '.' . $f] ?? null;
                if ($k !== null && !empty($state['estimated'])) {
                    $out[] = $k;
                }
            }
        }
        return $out;
    }

    /** The setup array BikeSetupAudit takes, from the parts on the bike. */
    public static function auditSetup(array $effective): array
    {
        $out = [];
        foreach (self::AUDIT_KEYS as $path => $k) {
            [$p, $f] = explode('.', $path);
            $out[$k] = $effective[$p][$f] ?? null;
        }
        $out['cockpit'] = $out['cockpit'] ?? 'separate';
        return $out;
    }

    /** Overrides for a bike saved before parts existed: its old columns become the rider's values. */
    public static function fromLegacy(object $m): array
    {
        $out = [];
        foreach (self::LEGACY_COLUMNS as $path => $col) {
            $v = $m->$col ?? null;
            if ($v === null || $v === '') {
                continue;
            }
            [$p, $f] = explode('.', $path);
            $out[$p][$f] = is_numeric($v) && $f !== 'model' ? $v + 0 : $v;
        }
        if (!empty($m->tires)) {
            $out['tyres']['model'] = $m->tires;
        }
        return $out;
    }
}
