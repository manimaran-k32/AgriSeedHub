<?php
// Compute correct relative path to root directory
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$prefix = './';
if ($current_dir === 'admin' || $current_dir === 'farmer') {
    $prefix = '../';
}
?>
<!-- Footer -->
<footer>
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <h5><i class="fa-solid fa-seedling me-2 text-warning"></i>Agri Seed Hub System</h5>
                <p class="small text-white-50 mt-3">
                    Agri Seed Hub System is a complete full-stack web system dedicated to optimizing seed distribution, managing stock, and providing farmers with quality seeds to boost agricultural productivity.
                </p>
                <div class="mt-4">
                    <a href="#" class="btn btn-outline-light btn-sm me-2"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm me-2"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm me-2"><i class="fa-brands fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 col-6 ms-lg-auto">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="<?php echo $prefix; ?>index.php#home">Home</a></li>
                    <li><a href="<?php echo $prefix; ?>index.php#about">About Us</a></li>
                    <li><a href="<?php echo $prefix; ?>index.php#services">Services</a></li>
                    <li><a href="<?php echo $prefix; ?>index.php#contact">Contact</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-6 col-6">
                <h5>Resources</h5>
                <ul class="list-unstyled">
                    <li><a href="#">Seed Variety Guide</a></li>
                    <li><a href="#">Farming Calendar</a></li>
                    <li><a href="#">Subsidies Information</a></li>
                    <li><a href="#">Support Forum</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h5>Contact Info</h5>
                <ul class="list-unstyled small text-white-50">
                    <li class="mb-2"><i class="fa-solid fa-location-dot me-2 text-warning"></i>123 Agriculture Way, Villupuram, Tamil Nadu, India</li>
                    <li class="mb-2"><i class="fa-solid fa-phone me-2 text-warning"></i>+91 9342778523</li>
                    <li class="mb-2"><i class="fa-solid fa-envelope me-2 text-warning"></i>support@agriseedhub.com</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary mt-5 mb-4">
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start small text-white-50">
                &copy; <?php echo date('Y'); ?> Agri Seed Hub System. All rights reserved.
            </div>
            <div class="col-md-6 text-center text-md-end small text-white-50 mt-2 mt-md-0">
                Designed & Developed for Farmers | <a href="#">Privacy Policy</a>
            </div>
        </div>
    </div>
</footer>

<!-- JS Script dependencies (Bootstrap, JQuery, DataTables, Custom JS) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="<?php echo $prefix; ?>js/script.js"></script>
</body>
</html>
