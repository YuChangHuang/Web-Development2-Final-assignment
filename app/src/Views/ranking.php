<?php
$title = 'Bike Rankings - Ride Lab';
require __DIR__ . '/partials/header.php';
?>

<h2>Bike Rankings</h2>
<p class="text-muted">Bikes ranked by how well they fit your body measurements.</p>

<div id="rankingResults" class="mt-4">
    <div class="text-center">
        <div class="spinner-border" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
</div>

<script src="/assets/js/ranking.js"></script>

<?php require __DIR__ . '/partials/footer.php'; ?>
