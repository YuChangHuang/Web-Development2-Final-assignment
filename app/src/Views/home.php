<?php
$title = 'Ride Lab - Home';
require __DIR__ . '/partials/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="hero-section fade-in">
            <h1>Welcome to Ride Lab</h1>
            <p class="lead">Your comprehensive bike fitting and comparison tool.</p>
        </div>
        
        <?php if (!\App\Framework\Session::isAuthenticated()): ?>
            <div class="alert alert-info fade-in">
                <h4>Get Started</h4>
                <p>Please <a href="/login">login</a> or <a href="/register">register</a> to access all features.</p>
            </div>
        <?php else: ?>
            <div class="row mt-4">
                <div class="col-md-4 mb-4 fade-in">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Body Measurements</h5>
                            <p class="card-text">Enter your body measurements to get personalized bike fit recommendations.</p>
                            <a href="/body-measurements" class="btn btn-primary">Manage Measurements</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4 fade-in">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">My Bikes</h5>
                            <p class="card-text">Manage your bike collection and compare geometries.</p>
                            <a href="/my-bikes" class="btn btn-primary">View My Bikes</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4 fade-in">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Compare Bikes</h5>
                            <p class="card-text">Compare two bikes side by side to see geometry differences.</p>
                            <a href="/compare" class="btn btn-primary">Compare Now</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-md-4 mb-4 fade-in">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Bike Rankings</h5>
                            <p class="card-text">See which bikes fit you best based on your measurements.</p>
                            <a href="/ranking" class="btn btn-primary">View Rankings</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4 fade-in">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Tyre Pressure Calculator</h5>
                            <p class="card-text">Calculate optimal tyre pressure based on your weight and bike setup.</p>
                            <a href="/tyre-pressure" class="btn btn-primary">Calculate</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
