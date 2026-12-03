<?php

namespace App\Services;

use App\Models\BikeModel;

/**
 * The bike a rider already owns, part by part: for the frame size, saddle height, saddle setback,
 * stem (length, angle, spacers), bar width, bar reach and crank length, what to keep, what to adjust
 * for free and what to replace, with the target value and the reason.
 *
 * Targets come from the same method as the rest of the site (FitAnalysisService and RiderModel):
 * saddle height from the knee angle at the bottom of the stroke, and the bar target from reach as a
 * share of stature and drop as a share of saddle height (Holliday & Swart 2021). Where the method has
 * no published evidence (bar width, setback, crank length), the text says it is a rule of thumb.
 * This is an estimate from measurements and geometry, not a professional bike fit.
 */
class BikeSetupAudit
{
    public const KEEP = 'keep';
    public const ADJUST = 'adjust';   // free: tools only
    public const REPLACE = 'replace'; // buy a part
    public const LATER = 'later';     // replace when it wears out or at the next upgrade
    public const CHECK = 'check';     // we need a number from the rider first

    /** Stem angles that are sold (deg, relative to the steerer's perpendicular; negative = down). */
    private const STEM_ANGLES = [-17, -10, -6, 0, 6, 10, 17];

    /** What riders usually ride when they do not know (used only for the position maths, and said so). */
    private const DEFAULT_CRANK = 172.5;
    private const DEFAULT_STEM_ANGLE = -6.0;
    private const DEFAULT_SPACERS = 20;

    private FitAnalysisService $fit;

    public function __construct(?FitAnalysisService $fit = null)
    {
        $this->fit = $fit ?? new FitAnalysisService();
    }

    /**
     * @param BikeModel $bike geometry of the rider's frame (stack and reach are required)
     * @param array<string, mixed> $setup stem_mm, stem_angle_deg, spacers_mm, bar_width_mm, bar_reach_mm,
     *        crank_mm, saddle_height_mm, saddle_setback_mm, bar_rise_mm, cockpit ('separate'|'integrated'); any may be null
     * @param array<string, mixed> $rider from FitAnalysisService::rider()
     * @param BikeModel[] $sizes every size of the same model, when it is in the catalogue
     * @return array<string, mixed>|null null when the frame has no stack and reach
     */
    public function audit(BikeModel $bike, array $setup, array $rider, array $sizes = []): ?array
    {
        if (!$bike->stack_mm || !$bike->reach_mm) {
            return null;
        }
        $discipline = FitAnalysisService::discipline($bike->category ?? 'road');
        $limits = FitAnalysisService::setupFor($discipline, $rider['height_cm']);
        $sta = FitAnalysisService::seatAngleFor($bike);
        $hta = (float) ($bike->head_tube_angle ?: $limits['hta']);

        $num = static fn (string $k) => isset($setup[$k]) && $setup[$k] !== '' && $setup[$k] !== null ? (float) $setup[$k] : null;
        $crank = $num('crank_mm');
        $stem = $num('stem_mm');
        $angle = $num('stem_angle_deg');
        $spacers = $num('spacers_mm');
        $barWidth = $num('bar_width_mm');
        $barReach = $num('bar_reach_mm');
        $saddle = $num('saddle_height_mm');
        $setback = $num('saddle_setback_mm');
        $integrated = ($setup['cockpit'] ?? 'separate') === 'integrated';
        // A riser bar (or one with a raised top) lifts the hands by its rise; drop bars are usually 0.
        $barRise = $num('bar_rise_mm');
        if ($barRise !== null) {
            $limits['barRise'] = $barRise;
        }

        $assumed = [];
        $crankForMaths = $crank ?? self::DEFAULT_CRANK;
        if ($crank === null) {
            $assumed[] = 'Crank length not given: we assumed 172.5 mm, the most common length.';
        }
        // Bar target for this rider, worked out with the crank on the bike today.
        $t = $this->fit->target($rider, $discipline, $sta, $crankForMaths);

        $items = [];
        $shopping = [];

        // ---- Frame size --------------------------------------------------------------------------
        $frameFit = $this->fit->evaluate($bike, $rider);

        // ---- Saddle height -----------------------------------------------------------------------
        $items[] = $this->saddleHeightItem($rider, $saddle, $t['saddle_height_mm'], $crankForMaths, $sta);

        // ---- Saddle setback ----------------------------------------------------------------------
        if ($discipline !== 'mtb') {
            [$item, $buy] = $this->setbackItem($setback, $t['saddle_setback_mm']);
            $items[] = $item;
            if ($buy) {
                $shopping[] = $buy;
            }
        }

        // ---- Stem, angle and spacers (where the hands are) ---------------------------------------
        if ($stem === null) {
            $items[] = self::item('stem', 'Stem', self::CHECK, 'not given', sprintf('%d mm', $frameFit['stem_mm'] ?? 0),
                'Measure your stem to check where your hands are',
                ['Measure from the centre of the steerer bolt to the centre of the handlebar. With it, we can tell whether to keep it, flip it or swap it.'],
                null, null);
        } else {
            if ($angle === null) {
                $assumed[] = 'Stem angle not given: we assumed −6°, the most common angle.';
            }
            if ($spacers === null) {
                $assumed[] = 'Spacers not given: we assumed 20 mm under the stem.';
            }
            [$item, $buy, $cockpit] = $this->cockpitItem(
                $bike, $hta, $limits, $t, $discipline, (float) $stem, $angle ?? self::DEFAULT_STEM_ANGLE,
                $spacers ?? self::DEFAULT_SPACERS, $spacers !== null, $integrated, $barReach,
                FitAnalysisService::barWidth($rider, $discipline)
            );
            $items[] = $item;
            if ($buy) {
                $shopping[] = $buy;
            }
        }

        // The frame verdict uses the best setup either check found (the stem check also tries other stem angles).
        $frame = $this->frameItem($bike, $frameFit, $sizes, $rider, isset($cockpit) ? $cockpit['plan'] : null);

        // ---- Bar width ---------------------------------------------------------------------------
        [$item, $buy] = $this->barWidthItem($rider, $discipline, $barWidth, $integrated);
        $items[] = $item;
        if ($buy) {
            $shopping[] = $buy;
        }

        // ---- Bar reach (only when the stem cannot do the job alone) -------------------------------
        if (isset($cockpit) && $cockpit['bar_reach_item'] !== null) {
            $items[] = $cockpit['bar_reach_item'];
            if ($cockpit['bar_reach_buy']) {
                $shopping[] = $cockpit['bar_reach_buy'];
            }
        }

        // ---- Crank length ------------------------------------------------------------------------
        [$item, $buy] = $this->crankItem($rider, $discipline, $crank, $sta);
        $items[] = $item;
        if ($buy) {
            $shopping[] = $buy;
        }

        // What each part does for the rider, and the evidence behind the verdict.
        $ctx = [
            'pain' => $rider['pain'],
            'saddle_diff' => $saddle !== null ? $t['saddle_height_mm'] - $saddle : null,
            'bar_diff' => $barWidth !== null ? $barWidth - FitAnalysisService::barWidth($rider, $discipline) : null,
            'crank_diff' => $crank !== null ? $crank - FitAnalysisService::crankLength($rider, $discipline) : null,
            'dx' => null,
            'dy' => null,
            'discipline' => $discipline,
        ];
        foreach ($items as $i => $it) {
            if (isset($it['hands'])) {
                $ctx['dx'] = $it['hands']['dx'];
                $ctx['dy'] = $it['hands']['dy'];
                unset($items[$i]['hands']);
            }
        }
        foreach ($items as $i => $it) {
            $items[$i] += self::explain($it['key'], $it['status'], $ctx);
        }
        $frame += self::explain('frame', $frame['status'], $ctx);

        // The order to make the changes in: saddle first, then reach, then contact parts.
        $count = [self::KEEP => 0, self::ADJUST => 0, self::REPLACE => 0, self::LATER => 0, self::CHECK => 0];
        foreach ($items as $i) {
            $count[$i['status']]++;
        }

        return [
            'discipline' => $discipline,
            'frame' => $frame,
            'items' => $items,
            'shopping' => $shopping,
            'counts' => $count,
            'headline' => self::headline($frame, $count),
            'assumptions' => $assumed,
            'target' => [
                'saddle_height_mm' => (int) $t['saddle_height_mm'],
                'saddle_setback_mm' => $t['saddle_setback_mm'],
                'saddle_to_bar_mm' => (int) $t['saddle_to_bar_mm'],
                'drop_mm' => (int) $t['drop_mm'],
            ],
        ];
    }

    // ---------------------------------------------------------------------------------------------

    private function frameItem(BikeModel $bike, array $f, array $sizes, array $rider, ?array $plan): array
    {
        $better = null;
        if ($sizes !== []) {
            $best = $this->fit->bestSize($sizes, $rider);
            if ($best !== null && (string) $best['bike']->frame_size !== (string) $bike->frame_size
                && FitAnalysisService::compareFits($best['fit'], $f) < 0) {
                $better = $best;
            }
        }
        $size = trim((string) ($bike->frame_size ?? ''));
        $sizeText = $size !== '' ? 'Size ' . $size : 'Your frame';
        // How close the hands can get on this frame: the frame check (-6° stem) or the stem check, whichever is closer.
        $miss = $f['miss_mm'];
        $normal = $f['verdict'] === FitAnalysisService::VERDICT_RECOMMENDED;
        if ($plan !== null && $plan['miss'] < $miss) {
            $miss = (int) round($plan['miss']);
            $normal = $plan['normal'];
        }
        $why = [];
        if ($miss <= 12 && $normal) {
            $status = self::KEEP;
            $headline = $sizeText . ' is the right size for you';
            $why[] = sprintf('With an ordinary stem and spacers your hands land within %d mm of your target position. The stem advice below shows the setup.', max(1, $miss));
        } elseif ($miss <= 25) {
            $status = self::KEEP;
            $headline = $sizeText . ' works, with the setup below';
            if ($better !== null && $better['bike']->stack_mm && abs($better['bike']->stack_mm - $bike->stack_mm) >= 25) {
                // More than about one size away: say which way, so nobody reads "works" as "right".
                $headline = sprintf('%s is on the %s side for you, but works with the setup below', $sizeText,
                    $better['bike']->stack_mm < $bike->stack_mm ? 'big' : 'small');
            }
            $why[] = $miss <= 12
                ? sprintf('Your hands can reach your target (within %d mm), but only with a less usual stem setup.', max(1, $miss))
                : sprintf('The best setup leaves your hands about %d mm from the target. A fitter can usually live with that.', $miss);
        } else {
            $status = self::REPLACE;
            $headline = $sizeText . ' is the wrong size for you';
            $why[] = sprintf('Even the best stem and spacers leave your hands about %d mm from your target position. Parts cannot fix that; the frame can.', $miss);
        }
        if ($miss > 25) {
            foreach ($f['reasons'] as $r) {
                if (!str_starts_with($r, 'Fits with') && !str_starts_with($r, 'Closest setup')) {
                    $why[] = $r;
                }
            }
        } elseif ($plan !== null) {
            if ($plan['angle'] <= -10) {
                $why[] = 'The front end is tall for you, so the stem has to point down more than the usual −6°.';
            } elseif ($plan['angle'] > 0) {
                $why[] = 'The front end is low for you, so the stem has to point up.';
            }
            if ($plan['spacers'] < 5) {
                $why[] = 'It also needs the stem all the way down, with no room to go lower later.';
            }
        }
        if ($better !== null && $headline === $sizeText . ' is the right size for you') {
            $better = null; // a size that already fits is not worth a "but" line
        }
        if ($better !== null) {
            $why[] = sprintf('If you buy this model again, size %s fits you better (%d mm stem, %d mm spacers).',
                $better['bike']->frame_size, $better['fit']['stem_mm'], $better['fit']['spacers_mm'])
                . ($status === self::KEEP ? ' Not a reason to replace a frame that works.' : '');
        }
        $sizeLabel = $size !== '' ? $size : '—';
        $item = self::item('frame', 'Frame size', $status, $sizeLabel,
            $status === self::REPLACE && $better !== null ? (string) $better['bike']->frame_size : $sizeLabel, $headline, $why, 'holliday-2021', null);
        $item['better_size_bike_id'] = $better !== null ? (int) $better['bike']->id : null;
        $item['better_size'] = $better !== null ? (string) $better['bike']->frame_size : null;
        $item['fit'] = $status === self::REPLACE ? 'wrong' : (str_ends_with($headline, 'right size for you') ? 'right' : 'works');
        return $item;
    }

    private function saddleHeightItem(array $rider, ?float $current, float $target, float $crank, float $sta): array
    {
        $target = round($target);
        $kneeTarget = RiderModel::kneeTarget($rider);
        if ($current === null) {
            return self::item('saddle_height', 'Saddle height', self::CHECK, 'not given', sprintf('%d mm', $target),
                sprintf('Set it to %d mm', $target),
                [sprintf('Measured from the centre of the bottom bracket to the top of the saddle, along the seat tube. At %d mm the leg model puts your knee at about %d° at the bottom of the stroke, the mean of 50 trained riders.', $target, round($kneeTarget))],
                'holliday-2021', null);
        }
        $diff = $target - $current;
        $knee = RiderModel::kneeFlexionAt($rider, $crank, $sta, $current);
        $why = [];
        if ($knee !== null) {
            $why[] = sprintf('At %d mm the leg model puts your knee at %d° at the bottom of the stroke; your target is %d° (trained riders measured 36 ± 7°).',
                $current, round($knee), round($kneeTarget));
        } elseif ($diff < 0) {
            $why[] = sprintf('At %d mm the leg model cannot reach the pedal at the bottom of the stroke with a natural ankle: you are probably pointing your toes to reach it. Your target knee angle is %d° (trained riders measured 36 ± 7°).',
                $current, round($kneeTarget));
        }
        if (abs($diff) <= 5) {
            $why[] = 'That is within 5 mm of the target: no change needed.';
            return self::item('saddle_height', 'Saddle height', self::KEEP, sprintf('%d mm', $current), sprintf('%d mm', $target),
                'Keep it', $why, 'holliday-2021', null);
        }
        if ($diff > 0) {
            $why[] = 'A saddle that is too low bends the knee more under load, which often shows up as pain at the front of the knee.';
        } else {
            $why[] = 'A saddle that is too high makes you reach for the pedal, rock the hips, and can strain the back of the knee.';
        }
        if (abs($diff) > 10) {
            $why[] = 'Move it in steps of about 5 mm and ride a few times between steps, so your body can get used to it.';
        }
        return self::item('saddle_height', 'Saddle height', self::ADJUST, sprintf('%d mm', $current), sprintf('%d mm', $target),
            sprintf('%s it by %d mm', $diff > 0 ? 'Raise' : 'Lower', abs($diff)), $why, 'holliday-2021', null);
    }

    /** @return array{0: array, 1: ?array} */
    private function setbackItem(?float $current, ?int $target): array
    {
        if ($target === null) {
            return [self::item('saddle_setback', 'Saddle setback', self::KEEP, '—', '—', 'Keep it', [], null, null), null];
        }
        $note = 'Setback is a rule of thumb from saddle height and the usual seat angle, not a measured optimum. Use it as a starting point.';
        if ($current === null) {
            return [self::item('saddle_setback', 'Saddle setback', self::CHECK, 'not given', sprintf('%d mm', $target),
                sprintf('Aim for about %d mm', $target),
                ['Hang a plumb line from the saddle nose and measure, level, how far it sits behind the centre of the bottom bracket.', $note],
                null, null), null];
        }
        $diff = $target - $current; // positive: move back
        if (abs($diff) <= 10) {
            return [self::item('saddle_setback', 'Saddle setback', self::KEEP, sprintf('%d mm', $current), sprintf('%d mm', $target),
                'Keep it', ['Within 10 mm of the target.', $note], null, null), null];
        }
        $why = [$diff > 0
            ? 'The saddle sits further forward than your leg length suggests, which puts more weight on your hands and loads the front of the knee.'
            : 'The saddle sits further back than your leg length suggests, which stretches you out and can load the back of the knee.'];
        $why[] = 'Moving the saddle along its rails also changes the effective saddle height a little: check the height again afterwards.';
        $buy = null;
        if (abs($diff) > 20) {
            $why[] = 'Most saddle rails only allow 20 to 30 mm of travel. If you run out, a seatpost with '
                . ($diff > 0 ? 'more setback (20 or 25 mm)' : 'less setback (an inline, 0 mm post)') . ' does the rest.';
            $buy = self::buy('seatpost', 'Seatpost', $diff > 0 ? 'Seatpost with 20–25 mm setback, in your frame\'s diameter' : 'Inline (0 mm setback) seatpost, in your frame\'s diameter',
                $diff > 0 ? 'setback seatpost 25mm' : 'inline seatpost 0mm', 'Only if the rails run out. Many frames use a proprietary post: check first.');
        }
        $why[] = $note;
        return [self::item('saddle_setback', 'Saddle setback', self::ADJUST, sprintf('%d mm', $current), sprintf('%d mm', $target),
            sprintf('Slide the saddle %d mm %s', abs($diff), $diff > 0 ? 'back' : 'forward'), $why, null, $buy ? 'seatpost' : null), $buy];
    }

    /**
     * Where the hands are today, and the cheapest way to move them to the target: spacers and flipping the
     * stem are free; a new stem is not.
     *
     * @return array{0: array, 1: ?array, 2: array}
     */
    private function cockpitItem(BikeModel $bike, float $htaDeg, array $s, array $t, string $discipline, float $stem,
        float $angle, float $spacers, bool $spacersKnown, bool $integrated, ?float $barReach, int $barTarget): array
    {
        $hta = deg2rad($htaDeg);
        $pos = static function (float $len, float $ang, float $sp) use ($bike, $hta, $s): array {
            $up = $sp + $s['capStack'];
            $dir = (M_PI / 2 - $hta) + deg2rad($ang);
            return [
                $bike->reach_mm - $up * cos($hta) + $len * cos($dir),
                $bike->stack_mm + $up * sin($hta) + $len * sin($dir) + $s['barRise'],
            ];
        };
        $missOf = static function (array $p) use ($t): array {
            $dx = $p[0] - $t['bar_x_mm']; // + : bars too far away
            $dy = $p[1] - $t['bar_y_mm']; // + : bars too high
            return [sqrt($dx * $dx + ($dy > 0 ? 0.7 * $dy : $dy) ** 2), $dx, $dy];
        };

        [$miss0, $dx0, $dy0] = $missOf($pos($stem, $angle, $spacers));
        // The steerer is cut above the stem: spacers can move from under the stem to above it, not the other way.
        // When the rider did not give spacers, the assumed stack is also the most a free move can use.
        $maxSpacers = $spacers;

        $best = null;
        $bestFree = null;
        $lengths = range($s['stemLimit'][0], $s['stemLimit'][1], 10);
        if (!in_array((int) $stem, $lengths, true)) {
            $lengths[] = (int) $stem;
        }
        $angles = $integrated ? [$angle] : array_values(array_unique(array_merge(self::STEM_ANGLES, [$angle, -$angle])));
        foreach ($lengths as $len) {
            foreach ($angles as $ang) {
                for ($sp = 0; $sp <= $maxSpacers + 0.1; $sp += 5) {
                    [$m, $dx, $dy] = $missOf($pos($len, $ang, $sp));
                    $free = $len == $stem && ($ang == $angle || ($ang == -$angle && !$integrated));
                    $penalty = self::outside($len, $s['stem']) * 0.6 + (abs($ang) >= 10 ? 2 : 0) + ($ang > 0 ? 1 : 0);
                    $cost = $m + $penalty + ($free ? 0 : 6); // a new part has to earn its price
                    $row = compact('len', 'ang', 'sp', 'm', 'dx', 'dy', 'cost', 'free');
                    if ($free && ($bestFree === null || $cost < $bestFree['cost'])) {
                        $bestFree = $row;
                    }
                    if ($best === null || $cost < $best['cost']) {
                        $best = $row;
                    }
                }
            }
        }
        // Use the free fix when it gets (almost) as close as buying a stem.
        if ($bestFree !== null && ($bestFree['m'] <= 10 || $bestFree['m'] <= $best['m'] + 4)) {
            $plan = $bestFree;
        } else {
            $plan = $best;
        }

        $fmtStem = static fn (float $len, float $ang) => sprintf('%d mm, %s%d°', $len, $ang > 0 ? '+' : ($ang < 0 ? '−' : ''), abs($ang));
        $current = $fmtStem($stem, $angle) . sprintf(', %d mm spacers', $spacers);
        $targetText = $fmtStem($plan['len'], $plan['ang']) . sprintf(', %d mm spacers', $plan['sp']);
        $where = self::whereText($dx0, $dy0);
        $why = [sprintf('With your current stem your hands are %s. Your target, from your height, flexibility and riding style, is %d mm from saddle to bar and %d mm of drop.',
            $where, $t['saddle_to_bar_mm'], $t['drop_mm'])];

        $buy = null;
        $barReachItem = null;
        $barReachBuy = null;
        $part = $integrated ? 'Cockpit (stem + bar)' : 'Stem';
        if ($miss0 <= 10) {
            $why[] = 'Within 10 mm of the target in every direction: keep it.';
            $item = self::item('stem', $part, self::KEEP, $current, $current, 'Keep it', $why, 'holliday-2021', null);
        } elseif ($plan['free']) {
            $steps = [];
            if ($plan['ang'] != $angle) {
                $steps[] = $plan['ang'] > $angle ? 'flip the stem so it points up' : 'flip the stem so it points down';
            }
            if ($plan['sp'] != $spacers) {
                $steps[] = sprintf('move %d mm of spacers from under the stem to above it', $spacers - $plan['sp']);
            }
            $why[] = sprintf('That brings your hands to within %d mm of the target, without buying anything.', max(1, round($plan['m'])));
            if ($plan['m'] > 10 && $plan['sp'] >= $maxSpacers && $plan['dy'] < -10 && $spacersKnown) {
                $why[] = 'Your bars would still be low: the steerer is cut, so a stem with more rise is the only way up.';
            }
            $item = self::item('stem', $part, self::ADJUST, $current, $targetText,
                ucfirst(implode(' and ', $steps ?: ['keep the stem'])), $why, 'holliday-2021', null);
        } else {
            $why[] = sprintf('A %s stem with %d mm of spacers brings your hands to within %d mm of the target.',
                $fmtStem($plan['len'], $plan['ang']), $plan['sp'], max(1, round($plan['m'])));
            if ($plan['len'] < $s['stem'][0]) {
                $why[] = 'That is shorter than usual for your height, which makes steering a little quicker.';
            } elseif ($plan['len'] > $s['stem'][1]) {
                $why[] = 'That is longer than usual for your height, which makes steering a little slower.';
            }
            if ($integrated) {
                $why[] = 'Your bike has a one-piece cockpit, so stem length and bar width change together: buy the one-piece bar of your brand in the new length.';
            }
            $headline = $plan['len'] != $stem
                ? sprintf('Swap %d mm for %d mm', $stem, $plan['len'])
                : 'Swap for a stem with a different angle';
            $buy = self::buy('stem', $part, $integrated
                ? sprintf('One-piece bar from your bike\'s brand, %d mm stem length', $plan['len'])
                : sprintf('Stem %s, 31.8 mm bar clamp, 1 1/8" steerer', $fmtStem($plan['len'], $plan['ang'])),
                $integrated ? 'integrated handlebar' : sprintf('road stem %dmm %d degree', $plan['len'], abs($plan['ang'])),
                $integrated ? null : 'Check your bar clamp (almost always 31.8 mm) and that your bike uses a standard stem.');
            $item = self::item('stem', $part, self::REPLACE, $current, $targetText, $headline, $why, 'holliday-2021', 'stem');
        }

        // A short-reach bar moves the hoods closer without a very short stem.
        if ($discipline !== 'mtb' && $plan['dx'] > 10 && $plan['len'] <= $s['stem'][0] && !$integrated) {
            $now = $barReach !== null ? sprintf('%d mm', $barReach) : 'not given';
            $barReachItem = self::item('bar_reach', 'Bar reach', $barReach !== null && $barReach <= 75 ? self::KEEP : self::LATER,
                $now, '70–75 mm',
                'Consider a short-reach bar',
                [sprintf('Even with the shortest normal stem your hands stay about %d mm too far away. A compact bar with 70–75 mm reach moves the hoods closer by the difference (most bars are 80–90 mm), without making steering quicker.', round($plan['dx']))],
                null, 'bar');
            if ($barReach === null || $barReach > 75) {
                $barReachBuy = self::buy('bar', 'Handlebar', sprintf('Compact drop bar, 70–75 mm reach, %d cm wide', $barTarget / 10),
                    'compact handlebar short reach', 'Combine with the bar width below so you only buy one bar.');
            }
        }
        $item['hands'] = ['dx' => (int) round($dx0), 'dy' => (int) round($dy0)];
        return [$item, $buy, ['bar_reach_item' => $barReachItem, 'bar_reach_buy' => $barReachBuy,
            'plan' => ['miss' => $plan['m'], 'stem' => $plan['len'], 'angle' => $plan['ang'], 'spacers' => $plan['sp'], // "Ordinary": a stem of normal length, no steeper than ±10°, and some spacers left under it.
            'normal' => self::outside($plan['len'], $s['stem']) == 0 && abs($plan['ang']) <= 10 && $plan['sp'] >= $s['spacers'][0]]]];
    }

    /** @return array{0: array, 1: ?array} */
    private function barWidthItem(array $rider, string $discipline, ?float $current, bool $integrated): array
    {
        $target = FitAnalysisService::barWidth($rider, $discipline);
        $unit = $discipline === 'mtb'
            ? static fn (float $mm) => sprintf('%d mm', $mm)
            : static fn (float $mm) => rtrim(rtrim(number_format($mm / 10, 1), '0'), '.') . ' cm';
        $basis = $discipline === 'mtb'
            ? 'Mountain bars: 760–780 mm suits most riders; trim in 10 mm steps if it feels too wide.'
            : sprintf('Road bars are measured centre to centre at the hoods; the usual rule is to match your shoulder width (%s cm%s).',
                rtrim(rtrim(number_format($rider['shoulder_width_cm'], 1), '0'), '.'),
                ($rider['shoulder_measured'] ?? true) ? ', bone to bone' : ', estimated from your height because you did not measure it');
        $why = [$basis];
        if ($discipline === 'gravel') {
            $why[] = 'Gravel bars run about 2 cm wider than road for control off-road.';
        }
        if ($current === null) {
            return [self::item('bar_width', 'Bar width', self::CHECK, 'not given', $unit($target),
                sprintf('Aim for %s', $unit($target)), $why, null, null), null];
        }
        $diff = $current - $target;
        if (abs($diff) < 20) {
            $why[] = abs($diff) >= 10 ? 'One size off is within normal preference: keep it unless your shoulders or hands complain.' : 'It matches.';
            return [self::item('bar_width', 'Bar width', self::KEEP, $unit($current), $unit($target), 'Keep it', $why, null, null), null];
        }
        $why[] = $diff > 0
            ? 'A bar that is wider than your shoulders spreads your arms, which can tire the neck and shoulders and adds frontal area.'
            : 'A bar that is narrower than your shoulders closes the chest and makes the bike twitchier to steer.';
        $why[] = 'This is a rule of thumb, not a research result: there is no good study on bar width and comfort yet.';
        $buy = self::buy('bar', $integrated ? 'Cockpit (stem + bar)' : 'Handlebar',
            ($integrated ? 'One-piece bar from your bike\'s brand, ' : ($discipline === 'mtb' ? 'Riser bar, ' : 'Drop bar, ')) . $unit($target) . ' wide',
            $discipline === 'mtb' ? sprintf('mtb handlebar %dmm', $target) : sprintf('road handlebar %dcm', $target / 10),
            $discipline === 'mtb' && $diff > 0 ? 'Or trim your current bar with a pipe cutter: free.' : 'Bar tape is usually worth replacing at the same time.');
        $status = $discipline === 'mtb' && $diff > 0 ? self::ADJUST : self::REPLACE;
        return [self::item('bar_width', 'Bar width', $status, $unit($current), $unit($target),
            $status === self::ADJUST ? sprintf('Trim it to %s', $unit($target)) : sprintf('Change %s for %s', $unit($current), $unit($target)),
            $why, null, $status === self::REPLACE ? 'bar' : null), $status === self::REPLACE ? $buy : null];
    }

    /** @return array{0: array, 1: ?array} */
    private function crankItem(array $rider, string $discipline, ?float $current, float $sta): array
    {
        $target = FitAnalysisService::crankLength($rider, $discipline);
        $fmt = static fn (float $v) => rtrim(rtrim(number_format($v, 1), '0'), '.') . ' mm';
        $why = [sprintf('We choose crank length from inseam (%d cm). In a study of 150–190 mm cranks, crank length did not change power, so this is about fit and comfort, not speed.', round($rider['inseam_cm']))];
        if (in_array('knees', $rider['pain'], true)) {
            $why[] = 'You told us about knee pain: we went one size shorter, which closes the knee less at the top of the stroke.';
        }
        if ($current === null) {
            return [self::item('crank', 'Crank length', self::CHECK, 'not given', $fmt($target),
                sprintf('%s suits you', $fmt($target)), array_merge(['The length is stamped on the inside of the crank arm.'], $why), 'barratt-2011', null), null];
        }
        $diff = $current - $target;
        if (abs($diff) < 5) {
            $why[] = abs($diff) > 0 ? 'Within one size of the target: not worth changing.' : 'It matches.';
            return [self::item('crank', 'Crank length', self::KEEP, $fmt($current), $fmt($target), 'Keep it', $why, 'barratt-2011', null), null];
        }
        $raise = round(FitAnalysisService::saddleHeightFor($rider, $target, $sta) - FitAnalysisService::saddleHeightFor($rider, $current, $sta));
        $why[] = sprintf('If you change it, %s the saddle by about %d mm: the leg model keeps your knee angle the same.', $raise >= 0 ? 'raise' : 'lower', abs($raise));
        $now = in_array('knees', $rider['pain'], true) && $diff > 0;
        $why[] = $now
            ? 'With knee pain, this one is worth doing now.'
            : 'A crankset is expensive: change it when your chainrings or crankset wear out, or at your next upgrade, rather than now.';
        $buy = self::buy('crank', 'Crankset', sprintf('Crankset with %s arms, matching your groupset', $fmt($target)),
            sprintf('crankset %s', str_replace(' mm', 'mm', $fmt($target))), 'Must match your groupset and bottom bracket.');
        return [self::item('crank', 'Crank length', $now ? self::REPLACE : self::LATER, $fmt($current), $fmt($target),
            sprintf('%s → %s %s', $fmt($current), $fmt($target), $now ? 'now' : 'at the next upgrade'), $why, 'barratt-2011', 'crank'), $buy];
    }

    // ---------------------------------------------------------------------------------------------

    private static function whereText(float $dx, float $dy): string
    {
        $parts = [];
        if (abs($dx) >= 5) {
            $parts[] = sprintf('%d mm too %s', abs(round($dx)), $dx > 0 ? 'far away' : 'close');
        }
        if (abs($dy) >= 5) {
            $parts[] = sprintf('%d mm too %s', abs(round($dy)), $dy > 0 ? 'high' : 'low');
        }
        return $parts === [] ? 'right where they should be' : implode(' and ', $parts);
    }

    private static function headline(array $frame, array $count): string
    {
        if ($frame['status'] === self::REPLACE) {
            return 'Your frame is the wrong size. The changes below make it as good as it can be until you replace it.';
        }
        $todo = $count[self::ADJUST] + $count[self::REPLACE];
        if ($todo === 0 && $frame['fit'] === 'right') {
            return 'Your bike fits you well. Keep it as it is.';
        }
        $parts = [];
        if ($count[self::ADJUST]) {
            $parts[] = sprintf('%d free adjustment%s', $count[self::ADJUST], $count[self::ADJUST] === 1 ? '' : 's');
        }
        if ($count[self::REPLACE]) {
            $parts[] = sprintf('%d part%s to replace', $count[self::REPLACE], $count[self::REPLACE] === 1 ? '' : 's');
        }
        $lead = $frame['fit'] === 'right' ? 'Right frame.' : 'The frame works.';
        if ($parts === []) {
            return $lead . ' Nothing to change beyond what is listed.';
        }
        return $lead . ' ' . ucfirst(implode(' and ', $parts)) . ' to get it dialled in.';
    }

    /**
     * What a part changes for the rider (effects) and the evidence for the verdict. Every study line says what
     * that study found, in plain words; rules of thumb and plain geometry are labelled as such, never as research.
     *
     * @param array<string, mixed> $c context from audit()
     * @return array{effects: list<string>, evidence: list<array{kind: string, text: string, ref: ?string}>}
     */
    private static function explain(string $key, string $status, array $c): array
    {
        $study = static fn (string $ref, string $text) => ['kind' => 'study', 'text' => $text, 'ref' => $ref];
        $rule = static fn (string $text) => ['kind' => 'rule', 'text' => $text, 'ref' => null];
        $geo = static fn (string $text) => ['kind' => 'geometry', 'text' => $text, 'ref' => null];
        $pain = $c['pain'];
        $e = [];
        $effects = [];

        switch ($key) {
            case 'frame':
                $effects = ['Comfort', 'Handling'];
                $e[] = $geo('The frame sets where the stem starts (its stack and reach). Stems and spacers can only move your hands a few centimetres from there, which is why a frame that is far off cannot be fixed with parts.');
                $e[] = $study('holliday-2021', 'Your hand target uses the reach (35.9% of stature) and drop (13% of saddle height) that 50 trained road cyclists rode in.');
                $e[] = $rule('Very long or very short stems change how the bike steers, so fitters prefer a frame that needs an ordinary stem.');
                break;

            case 'saddle_height':
                $effects = ['Knees', 'Power', 'Hips and back'];
                $e[] = $study('holliday-2021', '50 trained road cyclists sat with the knee bent 36 ± 7° at the bottom of the stroke. Your target is set inside that range by our leg model.');
                $e[] = $study('bini-2011', 'Review of saddle-height research: saddle height changes the forces in the knee and is linked to both knee injury risk and performance; setting it by knee angle is better than by an inseam percentage.');
                if ($c['saddle_diff'] === null || $c['saddle_diff'] >= 0) {
                    $e[] = $study('wang-2019', 'In 20 recreational cyclists, the lowest saddle gave the largest knee flexion (58.5°) and the highest knee adduction moment (11.9 Nm) of four heights; higher saddles reduced both. A lower saddle is not automatically gentler on the knee.');
                }
                if ($c['saddle_diff'] !== null && $c['saddle_diff'] < -5) {
                    $e[] = $rule('A saddle that is too high makes riders rock their hips and point their toes to reach the pedal: a common sign fitters look for, rather than a measured study result.');
                }
                if (in_array('knees', $pain, true)) {
                    $e[] = $rule('With knee pain, get the saddle height right before anything else; pain at the front of the knee often goes with a low saddle, at the back with a high one.');
                }
                break;

            case 'saddle_setback':
                $effects = ['Weight on hands', 'Knees', 'Balance'];
                $e[] = $geo('Moving the saddle back shifts your weight from your hands to the saddle and moves the knee behind the pedal axle; forward does the opposite.');
                $e[] = $rule('There is no study that found an optimal setback. Our target comes from saddle height and a 73.5° seat angle, the way fitters start; treat it as a starting point.');
                break;

            case 'stem':
                $effects = ['Back and neck', 'Hands', 'Speed and power', 'Handling'];
                $e[] = $study('holliday-2021', 'Trained road cyclists rode with reach at 35.9 ± 1.2% of stature and drop at 13.0 ± 3.6% of saddle height; less flexible riders rode lower saddles and less drop. Your target uses these measures, adjusted for your answers.');
                $e[] = $study('fintelman-2014', 'A lower torso cuts air drag but costs power. Models built from 19 time-trial cyclists found a more upright position better below about 30 km/h, and aerodynamics winning only above about 46 km/h. A very low front end only pays off at high speed.');
                if (in_array('back', $pain, true) || ($c['dy'] !== null && $c['dy'] < -10) || ($c['dx'] !== null && $c['dx'] > 10)) {
                    $e[] = $study('van-hoof-2012', 'Cyclists with low back pain rode with more flexion in the lower back than pain-free cyclists. A reach that stretches you, or bars that are too low, increases that flexion.');
                }
                if (in_array('hands', $pain, true) || ($c['dx'] !== null && $c['dx'] > 10) || ($c['dy'] !== null && $c['dy'] < -10)) {
                    $e[] = $study('slane-2011', 'Pressure over the ulnar nerve in the palm reached 134–165 kPa without gloves in 36 cyclists, highest in the drops; the authors warn this can damage the nerve if held. More weight on your hands means more of this pressure.');
                }
                $e[] = $rule('A shorter stem makes steering quicker, a longer one slower. Fitters keep road stems around 90–120 mm for that reason; this is experience, not a study.');
                break;

            case 'bar_reach':
                $effects = ['Back and neck', 'Hands'];
                $e[] = $geo('Bar reach is how far the hoods sit in front of the bar clamp. 10 mm less reach moves your hands 10 mm closer without changing how the bike steers.');
                break;

            case 'bar_width':
                $effects = ['Shoulders and neck', 'Air drag', 'Steering'];
                $e[] = $rule('Matching bar width to shoulder width keeps the arms straight in front of the shoulders. It is the fitters\' standard starting point, but we know of no controlled study on bar width and comfort, so read it as experience, not research.');
                $e[] = $geo('A wider bar gives more steering leverage (calmer off-road); a narrower one makes your frontal area smaller.');
                if (in_array('neck', $pain, true) && ($c['bar_diff'] ?? 0) > 0) {
                    $e[] = $rule('With neck or shoulder pain, a bar wider than your shoulders spreads the arms and loads the upper back; a narrower bar is the usual first try.');
                }
                break;

            case 'crank':
                $effects = ['Knees and hips', 'Power'];
                $e[] = $study('barratt-2011', 'Crank lengths from 150 to 190 mm did not change how power was shared between hip, knee and ankle in maximal cycling.');
                $e[] = $study('martin-2007', 'Over the cranks you can buy (165–180 mm), crank length was not a significant factor in maximal power; only 50 mm differences gave small changes. Choosing crank length for comfort therefore costs little or no power.');
                $e[] = $geo('A crank 5 mm shorter lifts your foot 5 mm less at the top of the stroke, so the hip and knee close a little less; that is the comfort reason to change.');
                break;
        }
        return ['effects' => $effects, 'evidence' => $e];
    }

    private static function item(string $key, string $part, string $status, string $current, string $target, string $headline,
        array $why, ?string $source, ?string $shopKey): array
    {
        return compact('key', 'part', 'status', 'current', 'target', 'headline', 'why', 'source') + ['shop' => $shopKey];
    }

    private static function buy(string $key, string $part, string $spec, string $query, ?string $note): array
    {
        return [
            'key' => $key,
            'part' => $part,
            'spec' => $spec,
            'note' => $note,
            'url' => '/go/part?' . http_build_query(['part' => $key, 'q' => $query]),
        ];
    }

    private static function outside(float $v, array $range): float
    {
        return $v < $range[0] ? $range[0] - $v : ($v > $range[1] ? $v - $range[1] : 0.0);
    }
}
