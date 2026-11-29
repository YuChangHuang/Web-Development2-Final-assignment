<?php
// Minimal test bootstrap: autoload App\ classes from src/ without Composer, and load the
// real catalogue from database/data/bikes.csv so tests need no database.
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

/** @return \App\Models\BikeModel[] */
function load_catalogue(): array
{
    $fh = fopen(__DIR__ . '/../database/data/bikes.csv', 'r');
    $head = fgetcsv($fh, escape: '');
    $bikes = [];
    $id = 0;
    while (($row = fgetcsv($fh, escape: '')) !== false) {
        $r = array_combine($head, $row);
        $b = new \App\Models\BikeModel();
        $b->id = ++$id;
        $b->brand = $r['brand'];
        $b->model = $r['model'];
        $b->category = $r['category'];
        $b->year = (int) $r['year'];
        $b->frame_size = $r['frame_size'];
        foreach (['stack_mm', 'reach_mm', 'chainstay_length_mm', 'wheelbase_mm', 'front_center_mm', 'bb_drop_mm', 'fork_offset_mm'] as $k) {
            $b->$k = $r[$k] === '' ? null : (int) round((float) $r[$k]);
        }
        foreach (['head_tube_angle', 'seat_tube_angle', 'trail_mm'] as $k) {
            $b->$k = $r[$k] === '' ? null : (float) $r[$k];
        }
        $b->image_url = null;
        $b->created_at = null;
        $bikes[] = $b;
    }
    return $bikes;
}

/** Typical body proportions for a given height (used where a test only varies height). */
function rider_for_height(float $h, string $style = 'sport', string $flex = 'medium'): array
{
    return \App\Services\FitAnalysisService::rider([
        'height_cm' => $h,
        'inseam_cm' => round($h * 0.47, 1),
        'arm_span_cm' => $h,
        'shoulder_width_cm' => round($h * 0.235, 1),
        'riding_style' => $style,
        'flexibility' => $flex,
    ]);
}
