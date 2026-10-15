<?php
/**
 * ---------------------------------------------------------------
 * TechStore - Contact page
 * ---------------------------------------------------------------
 * The form saves messages into the contact_messages table.
 * Messages are read later in the admin dashboard.
 * ---------------------------------------------------------------
 */
require __DIR__ . '/includes/functions.php';

$errors = [];
$old    = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

// ---------------------------------------------------------------
// 1. Handle the form submission (before any output)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($old as $field => $value) {
        $old[$field] = clean($_POST[$field] ?? '');
    }

    if (mb_strlen($old['name']) < 3) {
        $errors['name'] = 'Please enter your name (at least 3 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }
    if (mb_strlen($old['subject']) < 3) {
        $errors['subject'] = 'Please enter a subject.';
    }
    if (mb_strlen($old['message']) < 10) {
        $errors['message'] = 'Your message must be at least 10 characters long.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO contact_messages (name, email, phone, subject, message, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([
                $old['name'],
                $old['email'],
                $old['phone'],
                $old['subject'],
                $old['message'],
            ]);

            set_flash('success', 'Thank you! Your message has been sent. We will reply shortly.');
            header('Location: ' . url('contact.php'));
            exit;
        } catch (PDOException $e) {
            error_log('Contact form error: ' . $e->getMessage());
            $errors['message'] = 'We could not save your message. Please try again later.';
        }
    }
}

// ---------------------------------------------------------------
// 2. Display the page
// ---------------------------------------------------------------
$page_title = 'Contact Us';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= url('index.php') ?>">Home</a> <span>/</span> <span>Contact</span>
        </div>
        <h1>Contact Us</h1>
        <p>Questions about a product or your order? We are happy to help.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="two-col">

            <!-- ============ CONTACT DETAILS ============ -->
            <div>
                <div class="contact-info-grid">
                    <div class="contact-item">
                        <div class="feature-icon">📍</div>
                        <div>
                            <strong>Our Address</strong>
                            <span>TechStore Plaza, Kenyatta Avenue<br>Nairobi, Kenya</span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <div class="feature-icon">📞</div>
                        <div>
                            <strong>Phone Number</strong>
                            <span>+254 700 123 456<br>+254 200 987 654</span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <div class="feature-icon">✉️</div>
                        <div>
                            <strong>Email Address</strong>
                            <span>support@techstore.co.ke<br>sales@techstore.co.ke</span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <div class="feature-icon">🕘</div>
                        <div>
                            <strong>Business Hours</strong>
                            <span>Monday – Friday: 8:00 AM – 6:00 PM<br>
                                  Saturday: 9:00 AM – 4:00 PM<br>
                                  Sunday: Closed</span>
                        </div>
                    </div>
                </div>

                <div class="card" style="margin-top:20px;">
                    <h3>Quick Answers</h3>
                    <p class="small" style="color:var(--ink-soft);">
                        <strong>Delivery:</strong> 1–3 working days countrywide.<br>
                        <strong>Payment:</strong> M-Pesa, bank transfer or pay on delivery.<br>
                        <strong>Warranty:</strong> Manufacturer warranty on all electronic products.
                    </p>
                </div>
            </div>

            <!-- ============ CONTACT FORM ============ -->
            <div class="panel">
                <h2>Send Us a Message</h2>

                <?php if (empty($errors) && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['sent'])): ?>
                    <div class="alert alert-success">Your message has been sent. Thank you!</div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        Please correct the highlighted fields below.
                    </div>
                <?php endif; ?>

                <form action="<?= url('contact.php') ?>" method="post" data-validate novalidate>
                    <?= csrf_field() ?>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="cname">Your Name <span class="req">*</span></label>
                            <input class="form-control" type="text" id="cname" name="name"
                                   value="<?= e($old['name']) ?>" placeholder="Jane Wanjiku" required>
                            <?php if (!empty($errors['name'])): ?>
                                <small class="field-error"><?= e($errors['name']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="cemail">Email Address <span class="req">*</span></label>
                            <input class="form-control" type="email" id="cemail" name="email"
                                   value="<?= e($old['email']) ?>" placeholder="jane@example.com" required>
                            <?php if (!empty($errors['email'])): ?>
                                <small class="field-error"><?= e($errors['email']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="cphone">Phone Number</label>
                            <input class="form-control" type="tel" id="cphone" name="phone"
                                   value="<?= e($old['phone']) ?>" placeholder="+254 712 345 678">
                            <?php if (!empty($errors['phone'])): ?>
                                <small class="field-error"><?= e($errors['phone']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="csubject">Subject <span class="req">*</span></label>
                            <input class="form-control" type="text" id="csubject" name="subject"
                                   value="<?= e($old['subject']) ?>" placeholder="Question about an order" required>
                            <?php if (!empty($errors['subject'])): ?>
                                <small class="field-error"><?= e($errors['subject']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group full">
                            <label for="cmessage">Message <span class="req">*</span></label>
                            <textarea class="form-control" id="cmessage" name="message" rows="6"
                                      placeholder="How can we help you?" required><?= e($old['message']) ?></textarea>
                            <?php if (!empty($errors['message'])): ?>
                                <small class="field-error"><?= e($errors['message']) ?></small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg" style="margin-top:20px;">Send Message</button>
                </form>
            </div>

        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
