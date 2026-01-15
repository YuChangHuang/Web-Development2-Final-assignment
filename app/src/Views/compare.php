<?php
$title = 'Compare Bikes - Ride Lab';
require __DIR__ . '/partials/header.php';
?>

<h2>Compare Bikes</h2>

<div class="row mb-4">
    <div class="col-md-6">
        <label for="bike1" class="form-label">Bike 1</label>
        <select class="form-select" id="bike1">
            <option value="">Select bike 1...</option>
        </select>
    </div>
    <div class="col-md-6">
        <label for="bike2" class="form-label">Bike 2</label>
        <select class="form-select" id="bike2">
            <option value="">Select bike 2...</option>
        </select>
    </div>
</div>

<button id="compareBtn" class="btn btn-primary mb-4" disabled>Compare</button>

<div id="compareResults" class="mt-4"></div>

<script src="/assets/js/compare.js"></script>

<?php require __DIR__ . '/partials/footer.php'; ?>
