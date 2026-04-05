<?php
$title = 'Body Measurements - Ride Lab';
require __DIR__ . '/../partials/header.php';
?>

<h2>Body Measurements</h2>

<?php if ($measurement): ?>
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Your Current Measurements</h5>
            <table class="table">
                <tr>
                    <th>Height</th>
                    <td><?php echo htmlspecialchars(number_format($measurement->height_cm, 1), ENT_QUOTES, 'UTF-8'); ?> cm</td>
                </tr>
                <tr>
                    <th>Inseam</th>
                    <td><?php echo htmlspecialchars(number_format($measurement->inseam_cm, 1), ENT_QUOTES, 'UTF-8'); ?> cm</td>
                </tr>
                <tr>
                    <th>Arm Span</th>
                    <td><?php echo htmlspecialchars(number_format($measurement->arm_span_cm, 1), ENT_QUOTES, 'UTF-8'); ?> cm</td>
                </tr>
                <tr>
                    <th>Shoulder Width</th>
                    <td><?php echo htmlspecialchars(number_format($measurement->shoulder_width_cm, 1), ENT_QUOTES, 'UTF-8'); ?> cm</td>
                </tr>
                <?php if (isset($measurement->weight_kg) && $measurement->weight_kg): ?>
                <tr>
                    <th>Weight</th>
                    <td><?php echo htmlspecialchars(number_format($measurement->weight_kg, 1), ENT_QUOTES, 'UTF-8'); ?> kg</td>
                </tr>
                <?php endif; ?>
            </table>
            <a href="/body-measurements/create" class="btn btn-primary">Update Measurements</a>
            <form method="POST" action="/body-measurements/delete" class="d-inline">
                <input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(\App\Framework\Session::generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete your measurements?');">Delete</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <p>You haven't added your body measurements yet. <a href="/body-measurements/create">Add them now</a> to get personalized bike fit recommendations.</p>
    </div>
    <a href="/body-measurements/create" class="btn btn-primary">Add Body Measurements</a>
<?php endif; ?>

<?php require __DIR__ . '/../partials/footer.php'; ?>
