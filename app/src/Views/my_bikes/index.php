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
                    <?php if ($myBike->bike && $myBike->bike->image_url): ?>
                        <img src="<?php echo htmlspecialchars($myBike->bike->image_url, ENT_QUOTES, 'UTF-8'); ?>" 
                             alt="<?php echo htmlspecialchars($myBike->bike->brand . ' ' . $myBike->bike->model, ENT_QUOTES, 'UTF-8'); ?>" 
                             class="bike-image">
                    <?php else: ?>
                        <div class="bike-image" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white;">
                            <span style="font-size: 2rem; opacity: 0.5;">No Image</span>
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
