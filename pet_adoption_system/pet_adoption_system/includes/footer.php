    </main>

    <footer class="footer mt-auto">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-paw me-2"></i>Pet Adoption System</h5>
                    <p>Connecting loving families with pets in need of homes. Every pet deserves a loving family, and every family deserves the joy of a pet.</p>
                    <div class="social-links">
                        <a href="#" class="me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo isset($base_path) ? $base_path : ''; ?>index.php">
                            <i class="fas fa-home me-2"></i>Home
                        </a></li>
                        <li><a href="<?php echo isset($base_path) ? $base_path : ''; ?>user/pets.php">
                            <i class="fas fa-dog me-2"></i>Browse Pets
                        </a></li>
                        <?php if (!isLoggedIn() && !isAdminLoggedIn()): ?>
                        <li><a href="<?php echo isset($base_path) ? $base_path : ''; ?>auth/register.php">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </a></li>
                        <li><a href="<?php echo isset($base_path) ? $base_path : ''; ?>auth/login.php">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="col-md-4 mb-4">
                    <h5>Contact Info</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i>123 Pet Street, Animal City, AC 12345</li>
                        <li><i class="fas fa-phone me-2"></i>+1-555-0123</li>
                        <li><i class="fas fa-envelope me-2"></i>info@petadoption.com</li>
                        <li><i class="fas fa-clock me-2"></i>Mon-Fri: 9AM-6PM, Sat: 10AM-4PM</li>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Pet Adoption System. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Made with <i class="fas fa-heart text-danger"></i> for pets and their families</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JavaScript (exclude if flag is set) -->
    <?php if (!isset($exclude_js) || !$exclude_js): ?>
    <script src="<?php echo isset($base_path) ? $base_path : ''; ?>assets/js/script.js"></script>
    <?php endif; ?>
    
    <!-- Page-specific JavaScript -->
    <?php if (isset($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="<?php echo isset($base_path) ? $base_path : ''; ?>assets/js/<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline JavaScript -->
    <?php if (isset($inline_js)): ?>
        <script>
            <?php echo $inline_js; ?>
        </script>
    <?php endif; ?>
</body>
</html>
