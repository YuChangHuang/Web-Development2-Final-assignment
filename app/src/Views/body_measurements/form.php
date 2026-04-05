<?php
$title = ($measurement ? 'Update' : 'Add') . ' Body Measurements - Ride Lab';
require __DIR__ . '/../partials/header.php';
?>

<h2><?php echo $measurement ? 'Update' : 'Add'; ?> Body Measurements</h2>

<form method="POST" action="/body-measurements/create">
    <input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(\App\Framework\Session::generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    
    <div class="mb-3">
        <label for="height_cm" class="form-label">Height (cm)</label>
        <input type="number" step="0.1" class="form-control" id="height_cm" name="height_cm" 
               value="<?php echo $measurement ? htmlspecialchars($measurement->height_cm, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
    </div>
    
    <div class="mb-3">
        <label for="inseam_cm" class="form-label">Inseam (cm)</label>
        <input type="number" step="0.1" class="form-control" id="inseam_cm" name="inseam_cm" 
               value="<?php echo $measurement ? htmlspecialchars($measurement->inseam_cm, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
    </div>
    
    <div class="mb-3">
        <label for="arm_span_cm" class="form-label">Arm Span (cm)</label>
        <input type="number" step="0.1" class="form-control" id="arm_span_cm" name="arm_span_cm" 
               value="<?php echo $measurement ? htmlspecialchars($measurement->arm_span_cm, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
    </div>
    
    <div class="mb-3">
        <label for="shoulder_width_cm" class="form-label">Shoulder Width (cm)</label>
        <input type="number" step="0.1" class="form-control" id="shoulder_width_cm" name="shoulder_width_cm" 
               value="<?php echo $measurement ? htmlspecialchars($measurement->shoulder_width_cm, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
    </div>
    
    <div class="mb-3">
        <label for="weight_kg" class="form-label">Weight (kg) - Optional, used for tyre pressure calculation</label>
        <input type="number" step="0.1" class="form-control" id="weight_kg" name="weight_kg" 
               value="<?php echo ($measurement && isset($measurement->weight_kg) && $measurement->weight_kg) ? htmlspecialchars($measurement->weight_kg, ENT_QUOTES, 'UTF-8') : ''; ?>"
               min="30" max="150" placeholder="e.g., 70.0">
        <small class="form-text text-muted">Your weight is used to calculate optimal tyre pressure.</small>
    </div>
    
    <button type="submit" class="btn btn-primary"><?php echo $measurement ? 'Update' : 'Save'; ?> Measurements</button>
    <a href="/body-measurements" class="btn btn-secondary">Cancel</a>
</form>

<?php require __DIR__ . '/../partials/footer.php'; ?>
