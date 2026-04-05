<?php
$title = 'Tyre Pressure Calculator - Ride Lab';
require __DIR__ . '/partials/header.php';
?>

<h2>Tyre Pressure Calculator</h2>

<div class="row mb-4">
    <div class="col-md-4">
        <label for="bike_id" class="form-label">Bike (optional)</label>
        <select class="form-select" id="bike_id">
            <option value="">Select a bike...</option>
        </select>
    </div>
    <div class="col-md-2">
        <label for="tyre_width" class="form-label">Tyre Width (mm)</label>
        <input type="number" class="form-control" id="tyre_width" value="25" min="20" max="50" step="1">
    </div>
    <div class="col-md-3">
        <label for="tyre_brand" class="form-label">Tyre Brand (optional)</label>
        <select class="form-select" id="tyre_brand">
            <option value="">Standard / No brand</option>
            <option value="Continental">Continental</option>
            <option value="Schwalbe">Schwalbe</option>
            <option value="Vittoria">Vittoria</option>
            <option value="Michelin">Michelin</option>
            <option value="Pirelli">Pirelli</option>
            <option value="Maxxis">Maxxis</option>
            <option value="Hutchinson">Hutchinson</option>
            <option value="Bontrager">Bontrager</option>
            <option value="Specialized">Specialized</option>
            <option value="Goodyear">Goodyear</option>
        </select>
    </div>
    <div class="col-md-3">
        <label for="terrain" class="form-label">Terrain</label>
        <select class="form-select" id="terrain">
            <option value="road">Road</option>
            <option value="gravel">Gravel</option>
            <option value="mountain">Mountain</option>
        </select>
    </div>
</div>

<button id="calculateBtn" class="btn btn-primary mb-4">Calculate Pressure</button>

<div id="pressureResults" class="mt-4"></div>

<script src="/assets/js/tyre_pressure.js"></script>

<?php require __DIR__ . '/partials/footer.php'; ?>
