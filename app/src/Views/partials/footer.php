    </div>
    <footer class="bg-dark text-light mt-5">
        <div class="container">
            <div class="row py-4">
                <div class="col-md-4 mb-4">
                    <h5><strong>Ride Lab</strong></h5>
                    <p>Your comprehensive bike fitting and comparison tool. Find your perfect ride today.</p>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="/" class="text-light text-decoration-none">Home</a></li>
                        <?php if (\App\Framework\Session::isAuthenticated()): ?>
                            <li><a href="/body-measurements" class="text-light text-decoration-none">Body Measurements</a></li>
                            <li><a href="/my-bikes" class="text-light text-decoration-none">My Bikes</a></li>
                            <li><a href="/compare" class="text-light text-decoration-none">Compare Bikes</a></li>
                            <li><a href="/ranking" class="text-light text-decoration-none">Bike Rankings</a></li>
                        <?php else: ?>
                            <li><a href="/login" class="text-light text-decoration-none">Login</a></li>
                            <li><a href="/register" class="text-light text-decoration-none">Register</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>About</h5>
                    <p>Ride Lab helps cyclists find the perfect bike fit based on body measurements and geometry comparisons.</p>
                </div>
            </div>
            <hr>
            <div class="row pb-3">
                <div class="col-12 text-center">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Ride Lab. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
