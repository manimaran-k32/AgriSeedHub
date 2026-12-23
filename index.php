<?php
$page_title = "Welcome to Agri Seed Hub System";
include_once 'includes/header.php';
?>

<!-- Hero Section -->
<section id="home" class="hero-section">
    <div class="container text-center text-md-start">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="badge bg-warning text-dark mb-3 px-3 py-2 fs-6 fw-bold">Empowering Farmers, Boosting Yields</span>
                <h1 class="hero-title">Quality Seeds for a <span>Bountiful Harvest</span></h1>
                <p class="lead mb-4">Agri Seed Hub System is your trusted partner for high-quality certified seeds, efficient stock tracking, and transparent booking and delivery system.</p>
                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-md-start">
                    <?php if (isset($_SESSION['farmer_id'])): ?>
                        <a href="farmer/index.php" class="btn btn-secondary-custom btn-lg"><i class="fa-solid fa-gauge me-2"></i>Go to Dashboard</a>
                        <a href="farmer/seeds.php" class="btn btn-outline-light btn-lg"><i class="fa-solid fa-leaf me-2"></i>Browse Seeds</a>
                    <?php elseif (isset($_SESSION['admin_id'])): ?>
                        <a href="admin/index.php" class="btn btn-secondary-custom btn-lg"><i class="fa-solid fa-gauge me-2"></i>Admin Dashboard</a>
                    <?php else: ?>
                        <a href="farmer/register.php" class="btn btn-secondary-custom btn-lg"><i class="fa-solid fa-user-plus me-2"></i>Get Started as Farmer</a>
                        <a href="farmer/login.php" class="btn btn-outline-light btn-lg"><i class="fa-solid fa-right-to-bracket me-2"></i>Farmer Login</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5 mt-5 mt-lg-0 text-center">
                <!-- Decorative Seedling Emblem with soft glowing effect -->
                <div class="bg-white p-4 rounded-circle d-inline-block shadow-lg" style="width: 250px; height: 250px; background: rgba(255,255,255,0.1) !important; backdrop-filter: blur(10px); border: 2px solid rgba(255,255,255,0.2);">
                    <div class="bg-warning rounded-circle d-flex align-items-center justify-content-center" style="width: 100%; height: 100%;">
                        <i class="fa-solid fa-seedling text-white" style="font-size: 8rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="py-5">
    <div class="container my-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="position-relative">
                    <div class="bg-warning rounded-4 shadow-lg p-5 text-white" style="background: linear-gradient(135deg, #1e4620, #2d6632) !important;">
                        <h3 class="text-warning mb-3">Our Core Mission</h3>
                        <p class="lead">To revolutionize the agriculture sector by ensuring seamless, secure access to high-germination, disease-resistant certified seeds.</p>
                        <hr class="border-light my-4">
                        <div class="row g-3 text-center">
                            <div class="col-4">
                                <h4 class="text-warning fw-bold mb-0">100%</h4>
                                <small>Certified</small>
                            </div>
                            <div class="col-4">
                                <h4 class="text-warning fw-bold mb-0">15k+</h4>
                                <small>Farmers</small>
                            </div>
                            <div class="col-4">
                                <h4 class="text-warning fw-bold mb-0">99%</h4>
                                <small>Delivery Rate</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <h6 class="text-warning text-uppercase fw-bold mb-2">Who We Are</h6>
                <h2 class="mb-4">Driving Agri-Tech Innovation for Smart Farmers</h2>
                <p class="text-muted mb-4">Agri Seed Hub System is an integrated digital platform that connects quality seed producers, storage networks, and local farmers. By tracking seed history, manufacturing dates, expiry dates, and real-time inventory, we eradicate counterfeit distribution and enhance cropping success.</p>
                <div class="row g-3">
                    <div class="col-md-6 d-flex align-items-start">
                        <i class="fa-solid fa-check-circle text-success fs-4 me-3 mt-1"></i>
                        <div>
                            <h5>Real-time Tracking</h5>
                            <p class="small text-muted mb-0">Track your bookings from packing state to field delivery.</p>
                        </div>
                    </div>
                    <div class="col-md-6 d-flex align-items-start">
                        <i class="fa-solid fa-check-circle text-success fs-4 me-3 mt-1"></i>
                        <div>
                            <h5>Low-Stock Alerting</h5>
                            <p class="small text-muted mb-0">Never run out of essential seeds; automated stock updates.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section id="services" class="py-5 bg-white">
    <div class="container my-4 text-center">
        <h6 class="text-warning text-uppercase fw-bold mb-2">Our Offerings</h6>
        <h2 class="mb-5">What Agri Seed Hub System Delivers</h2>
        <div class="row g-4 text-start">
            <div class="col-md-4">
                <div class="card card-custom p-4 h-100">
                    <div class="mb-3 text-warning">
                        <i class="fa-solid fa-warehouse fs-1"></i>
                    </div>
                    <h4>Inventory Control</h4>
                    <p class="text-muted mb-0">Detailed cataloging of hybrid, organic, and open-pollinated seed varieties with live stock levels.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom p-4 h-100">
                    <div class="mb-3 text-warning">
                        <i class="fa-solid fa-truck-ramp-box fs-1"></i>
                    </div>
                    <h4>Order Booking</h4>
                    <p class="text-muted mb-0">Seamless online ordering, instant digital invoice generation, and status approval trackers.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom p-4 h-100">
                    <div class="mb-3 text-warning">
                        <i class="fa-solid fa-credit-card fs-1"></i>
                    </div>
                    <h4>Secure Payments</h4>
                    <p class="text-muted mb-0">Choose payment methods ranging from Cash on Delivery, UPI scans, to simulated card checkouts.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Seed Categories Section -->
<section id="categories" class="py-5">
    <div class="container my-4 text-center">
        <h6 class="text-warning text-uppercase fw-bold mb-2">Seed Varieties</h6>
        <h2 class="mb-5">Explore Crop Categories</h2>
        <div class="row g-4">
            <div class="col-lg-3 col-sm-6">
                <div class="card card-custom h-100 border-top border-5 border-success">
                    <div class="card-body py-4">
                        <i class="fa-solid fa-wheat-awn text-success fs-1 mb-3"></i>
                        <h4>Cereals</h4>
                        <p class="text-muted small">Paddy, Wheat, Maize, Barley and millets with premium starch qualities.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="card card-custom h-100 border-top border-5 border-warning">
                    <div class="card-body py-4">
                        <i class="fa-solid fa-carrot text-warning fs-1 mb-3"></i>
                        <h4>Vegetables</h4>
                        <p class="text-muted small">Tomato, Chili, Carrot, Onion, Brinjal, and high-yield gourds.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="card card-custom h-100 border-top border-5 border-danger">
                    <div class="card-body py-4">
                        <i class="fa-solid fa-apple-whole text-danger fs-1 mb-3"></i>
                        <h4>Fruits</h4>
                        <p class="text-muted small">Papaya, Watermelon, Melon, and hybrid citrus seeds.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="card card-custom h-100 border-top border-5 border-info">
                    <div class="card-body py-4">
                        <i class="fa-solid fa-droplet text-info fs-1 mb-3"></i>
                        <h4>Oil Seeds</h4>
                        <p class="text-muted small">Mustard, Sunflower, Groundnut, and Soybean high-oil variants.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section id="contact" class="py-5 bg-white">
    <div class="container my-4">
        <div class="text-center mb-5">
            <h6 class="text-warning text-uppercase fw-bold mb-2">Connect With Us</h6>
            <h2>Have Any Questions? Get in Touch</h2>
        </div>
        <div class="row g-5">
            <div class="col-lg-5">
                <div class="card card-custom p-4 bg-light">
                    <h4>Contact Information</h4>
                    <p class="text-muted">Reach out to our agricultural consultants for bulk bookings or system support.</p>
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary text-white p-3 rounded-circle me-3">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Call Us</small>
                            <strong>+91 9342778523</strong>
                        </div>
                    </div>
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary text-white p-3 rounded-circle me-3">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Email Support</small>
                            <strong>support@agriseedhub.com</strong>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white p-3 rounded-circle me-3">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Office Location</small>
                            <strong>123 Agriculture Way, Villupuram, Tamil Nadu, India</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <form action="#" method="POST" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" required>
                            <div class="invalid-feedback">Please enter your name.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        <div class="col-12">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" required>
                            <div class="invalid-feedback">Please enter a subject.</div>
                        </div>
                        <div class="col-12">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" rows="4" required></textarea>
                            <div class="invalid-feedback">Please type your message.</div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary-custom w-100" onclick="alert('Thank you! Your message has been sent.')">
                                <i class="fa-solid fa-paper-plane me-2"></i>Send Message
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include_once 'includes/footer.php'; ?>
