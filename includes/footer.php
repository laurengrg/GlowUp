<?php
// Read optional store info saved from Admin Settings
$store_info = [
    'store_name' => 'Misarenlo',
    'store_email' => 'hello@Misarenlo.example',
    'store_phone' => '01-0000000',
    'store_address' => 'New Road, Kathmandu'
];
$store_file = __DIR__ . '/store.json';
if (file_exists($store_file)) {
    $saved = json_decode(file_get_contents($store_file), true);
    if (is_array($saved)) {
        $store_info = array_merge($store_info, $saved);
    }
}
?>
</main>
<footer>
  <div class="wrap cols">
    <div><h3><?= e($store_info['store_name']) ?></h3><p>Discover Your Natural Glow</p></div>
    <div>
      <h4>Useful links</h4>
      <a href="shop.php">Shop</a>
      <a href="about.php">About Us</a>
      <a href="profile.php">My Account</a>
      <?php if (is_admin()): ?>
        <a href="admin/dashboard.php">Admin Panel</a>
      <?php elseif (is_logged_in()): ?>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a>
      <?php endif; ?>
    </div>
    <div>
      <h4>Contact</h4>
      <p><?= e($store_info['store_address']) ?><br><?= e($store_info['store_email']) ?><br><?= e($store_info['store_phone']) ?></p>
    </div>
    <div class="social">
      <h4>Follow us</h4>
      <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook"></i></a>
      <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
      <a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
    </div>
  </div>
  <p class="copy">&copy; 2026 <?= e($store_info['store_name']) ?>. A college project.</p>
</footer>
<script src="assets/js/script.js"></script>
</body>
</html>
