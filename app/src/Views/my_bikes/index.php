<?php
$title = 'My Bikes - Ride Lab';
require __DIR__ . '/../partials/header.php';
?>

<h2>My Bikes</h2>
<a href="/my-bikes/create" class="btn btn-primary mb-3">Add New Bike</a>

<?php if (empty($myBikes)): ?>
    <div class="alert alert-info">
        <p>You haven't added any bikes yet. <a href="/my-bikes/create">Add your first bike</a>!</p>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($myBikes as $myBike): ?>
            <div class="col-md-6 mb-4">
                <div class="card bike-card fade-in">
                    <?php if (isset($myBike->image_url) && $myBike->image_url): ?>
                        <!-- User uploaded image has priority -->
                        <img src="<?php echo htmlspecialchars($myBike->image_url, ENT_QUOTES, 'UTF-8'); ?>" 
                             alt="<?php echo htmlspecialchars($myBike->nickname ?: ($myBike->bike ? $myBike->bike->brand . ' ' . $myBike->bike->model : 'Bike'), ENT_QUOTES, 'UTF-8'); ?>" 
                             class="bike-image">
                    <?php elseif ($myBike->bike && isset($myBike->bike->image_url) && $myBike->bike->image_url): ?>
                        <!-- Fallback to bike's default image -->
                        <img src="<?php echo htmlspecialchars($myBike->bike->image_url, ENT_QUOTES, 'UTF-8'); ?>" 
                             alt="<?php echo htmlspecialchars($myBike->bike->brand . ' ' . $myBike->bike->model, ENT_QUOTES, 'UTF-8'); ?>" 
                             class="bike-image">
                    <?php else: ?>
                        <!-- No image placeholder -->
                        <div class="bike-image" style="background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #666;">
                            <span style="font-size: 1rem;">No Image</span>
                        </div>
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title">
                            <?php echo $myBike->nickname ? htmlspecialchars($myBike->nickname, ENT_QUOTES, 'UTF-8') : 'Unnamed Bike'; ?>
                        </h5>
                        <?php if ($myBike->bike): ?>
                            <p class="card-text">
                                <strong>Brand:</strong> <?php echo htmlspecialchars($myBike->bike->brand, ENT_QUOTES, 'UTF-8'); ?><br>
                                <strong>Model:</strong> <?php echo htmlspecialchars($myBike->bike->model, ENT_QUOTES, 'UTF-8'); ?><br>
                                <?php if ($myBike->bike->year): ?>
                                    <strong>Year:</strong> <?php echo htmlspecialchars($myBike->bike->year, ENT_QUOTES, 'UTF-8'); ?><br>
                                <?php endif; ?>
                                <?php if ($myBike->bike->frame_size): ?>
                                    <strong>Frame Size:</strong> <?php echo htmlspecialchars($myBike->bike->frame_size, ENT_QUOTES, 'UTF-8'); ?><br>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($myBike->notes): ?>
                            <p class="card-text"><small class="text-muted"><?php echo htmlspecialchars($myBike->notes, ENT_QUOTES, 'UTF-8'); ?></small></p>
                        <?php endif; ?>
                        <div class="mt-3">
                            <a href="/my-bikes/<?php echo $myBike->id; ?>/update" class="btn btn-sm btn-primary">Edit</a>
                            <form method="POST" action="/my-bikes/<?php echo $myBike->id; ?>/delete" class="d-inline">
                                <input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(\App\Framework\Session::generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/footer.php'; ?>
