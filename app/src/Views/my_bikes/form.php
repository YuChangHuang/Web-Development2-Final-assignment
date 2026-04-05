<?php
// Ensure $myBike is set, default to null for create form
$myBike = $myBike ?? null;
$title = ($myBike && isset($myBike->id) && $myBike->id ? 'Update' : 'Add') . ' My Bike - Ride Lab';
require __DIR__ . '/../partials/header.php';
?>

<h2><?php echo ($myBike && isset($myBike->id) && $myBike->id) ? 'Update' : 'Add'; ?> My Bike</h2>

<form method="POST" action="<?php echo ($myBike && isset($myBike->id) && $myBike->id) ? '/my-bikes/' . $myBike->id . '/update' : '/my-bikes/create'; ?>" enctype="multipart/form-data">
    <input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(\App\Framework\Session::generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    
    <div class="mb-3">
        <label for="bike_id" class="form-label">Bike</label>
        <select class="form-select" id="bike_id" name="bike_id">
            <option value="">Select a bike...</option>
            <?php foreach ($bikes as $bike): ?>
                <option value="<?php echo $bike->id; ?>" 
                        <?php echo ($myBike && isset($myBike->bike_id) && $myBike->bike_id == $bike->id) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($bike->brand . ' ' . $bike->model . ($bike->year ? ' (' . $bike->year . ')' : ''), ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="mb-3">
        <label for="nickname" class="form-label">Nickname</label>
        <input type="text" class="form-control" id="nickname" name="nickname" 
               value="<?php echo ($myBike && isset($myBike->nickname) && $myBike->nickname) ? htmlspecialchars($myBike->nickname, ENT_QUOTES, 'UTF-8') : ''; ?>">
    </div>
    
    <div class="mb-3">
        <label for="notes" class="form-label">Notes</label>
        <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo ($myBike && isset($myBike->notes) && $myBike->notes) ? htmlspecialchars($myBike->notes, ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
    </div>
    
    <div class="mb-3">
        <label for="image" class="form-label">Bike Image (optional)</label>
        <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
        <?php if ($myBike && isset($myBike->image_url) && $myBike->image_url): ?>
            <small class="form-text text-muted">Current image:</small>
            <div class="mt-2">
                <img src="<?php echo htmlspecialchars($myBike->image_url, ENT_QUOTES, 'UTF-8'); ?>" 
                     alt="Current bike image" 
                     style="max-width: 200px; max-height: 150px; object-fit: cover; border: 1px solid var(--border-color);">
            </div>
        <?php endif; ?>
        <small class="form-text text-muted">Accepted formats: JPEG, PNG, GIF, WebP. Max size: 5MB.</small>
    </div>
    
    <button type="submit" class="btn btn-primary"><?php echo ($myBike && isset($myBike->id) && $myBike->id) ? 'Update' : 'Add'; ?> Bike</button>
    <a href="/my-bikes" class="btn btn-secondary">Cancel</a>
</form>

<?php require __DIR__ . '/../partials/footer.php'; ?>
