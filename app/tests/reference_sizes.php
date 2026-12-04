<?php
/**
 * Brand size advice used to check the fit method: for each model, the size(s) the brand's own
 * size chart suggests for a rider of that height (average proportions, 'sport' style).
 *
 * GUESS: these are approximate values from the brands' published size charts as remembered
 * when this test was written, not copied from the charts. Check each row against the brand's
 * website and correct it; the test only means as much as this table.
 *
 * Format: 'Brand|Model' => [height_cm => [acceptable sizes]]
 */
return [
    'Specialized|Tarmac SL8' => [165 => ['49', '52'], 170 => ['52', '54'], 175 => ['54'], 180 => ['56'], 185 => ['56', '58'], 190 => ['58', '61']],
    'Cannondale|SuperSix EVO' => [165 => ['48', '51'], 170 => ['51', '54'], 175 => ['54'], 180 => ['56'], 185 => ['56', '58'], 190 => ['58', '61']],
    'Giant|TCR Advanced Pro' => [165 => ['S'], 170 => ['S', 'M'], 175 => ['M'], 180 => ['M', 'ML'], 185 => ['ML', 'L'], 190 => ['L', 'XL']],
    'Canyon|Aeroad CF SLX (2021–2026)' => [165 => ['XS'], 170 => ['XS', 'S'], 175 => ['S', 'M'], 180 => ['M'], 185 => ['M', 'L'], 190 => ['L', 'XL']],
    'Trek|Domane SL Gen 3-4' => [165 => ['50', '52'], 170 => ['52', '54'], 175 => ['54', '56'], 180 => ['56'], 185 => ['58'], 190 => ['58', '60']],
    'Cervelo|R5 (2022–2024)' => [165 => ['48', '51'], 170 => ['51', '54'], 175 => ['54'], 180 => ['56'], 185 => ['56', '58'], 190 => ['58', '61']],
    'BMC|Teammachine SLR01' => [165 => ['47', '51'], 170 => ['51', '54'], 175 => ['54'], 180 => ['56'], 185 => ['56', '58'], 190 => ['58', '61']],
    'Scott|Addict RC (2025–2026)' => [165 => ['XS', 'S'], 170 => ['S'], 175 => ['M'], 180 => ['M', 'L'], 185 => ['L'], 190 => ['XL']],
    'Orbea|Orca OMX' => [165 => ['49', '51'], 170 => ['51', '53'], 175 => ['53'], 180 => ['55'], 185 => ['55', '57'], 190 => ['57', '60']],
    'Colnago|V4Rs' => [165 => ['45', '48'], 170 => ['48', '51'], 175 => ['51', '53'], 180 => ['53', '55'], 185 => ['55', '57'], 190 => ['57']],
    'Pinarello|Dogma F (2024–2026)' => [165 => ['50', '51.5'], 170 => ['51.5', '53'], 175 => ['53', '54'], 180 => ['55', '56'], 185 => ['56', '57.5'], 190 => ['57.5', '59.5']],
    'Specialized|Diverge Comp Carbon' => [165 => ['49', '52'], 170 => ['52', '54'], 175 => ['54'], 180 => ['56'], 185 => ['58'], 190 => ['58', '61']],
    'Trek|Checkpoint Gen 3' => [165 => ['S'], 170 => ['S', 'M'], 175 => ['M', 'ML'], 180 => ['ML', 'L'], 185 => ['L'], 190 => ['XL']],
    'Canyon|Grizl CF SL' => [170 => ['S', 'M'], 175 => ['M'], 180 => ['M', 'L'], 185 => ['L'], 190 => ['XL']],
    'Cannondale|Topstone Carbon' => [165 => ['S'], 170 => ['S', 'M'], 175 => ['M'], 180 => ['M', 'L'], 185 => ['L'], 190 => ['XL']],
    'Trek|Fuel EX' => [165 => ['S'], 170 => ['S', 'M'], 175 => ['M'], 180 => ['M', 'L'], 185 => ['L'], 190 => ['XL']],
    'Santa Cruz|Hightower' => [165 => ['S'], 170 => ['S', 'M'], 175 => ['M'], 180 => ['L'], 185 => ['L'], 190 => ['XL']],
    'Specialized|Stumpjumper 15' => [165 => ['S2'], 170 => ['S2', 'S3'], 175 => ['S3'], 180 => ['S3', 'S4'], 185 => ['S4'], 190 => ['S4', 'S5']],
];
