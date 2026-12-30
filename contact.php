<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid form request. Please try again.');
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
            set_flash('error', 'Please fill in all fields with a valid email.');
        } else {
            set_flash('success', 'Thank you, ' . $name . '! Your message has been received.');
        }
    }
    header('Location: contact.php');
    exit;
}

$title = "Contact";
$crumb = true;
include "includes/header.php";
?>
<section class="wrap two">
  <form class="card" method="post" action="contact.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Name<input name="name" required></label>
    <label>Email<input type="email" name="email" required></label>
    <label>Subject<input name="subject" required></label>
    <label>Message<textarea name="message" rows="5" required></textarea></label>
    <button type="submit" class="btn" name="send_message">Send message</button>
  </form>
  <div>
    <h2>Get in touch</h2>
    <p>New Road, Kathmandu<br>hello@Misarenlo.example<br>01-5559837</p>
    <p>Sunday to Friday, 10 AM to 6 PM</p>
    <p><a href="#">Facebook</a> | <a href="#">Instagram</a> | <a href="#">TikTok</a></p>
  </div>
</section>
<?php include "includes/footer.php"; ?>
