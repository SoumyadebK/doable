<?php $sent = isset($_GET['sent']); $err = isset($_GET['error']); ?>
<div class="walkthrough-form">
<h2>Schedule a Walkthrough</h2><p class="form-intro">Choose an available time on our scheduling calendar.</p>
<a class="btn-premium form-submit" href="https://calendly.com/robert-doable/30min">Schedule a Walkthrough <span aria-hidden="true">→</span></a>
<p class="form-note">Your booking is completed on Calendly. Prefer to contact us first? Use the request form below.</p>
<hr class="my-8 border-line">
<?php if ($sent): ?>
<div role="status" class="success-message"><span aria-hidden="true">✓</span><h2>Thank you!</h2><p>We've received your walkthrough request and will contact you to confirm a time.</p><a href="<?= $base ?>/index.php" class="btn-premium">Back to home</a></div>
<?php else: ?>
<h2>Request a Walkthrough</h2><p class="form-intro">Fields marked * are required.</p>
<?php if ($err): ?><p role="alert" class="form-error">Sorry, we couldn't send your request. Please check your details and try again.</p><?php endif; ?>
<form method="POST" action="<?= $base ?>/contact-submit.php">
<?= csrf_field() ?>
<div class="form-grid">
<label for="name">Full name *<input id="name" name="name" autocomplete="name" maxlength="191" required placeholder="Your name"></label>
<label for="email">Email address *<input id="email" name="email" type="email" autocomplete="email" maxlength="191" required placeholder="you@yourbusiness.com"></label>
<label for="business_name">Business name <span>(optional)</span><input id="business_name" name="business_name" autocomplete="organization" maxlength="191" placeholder="Your business name"></label>
<label for="business_type">Business type <span>(optional)</span><select id="business_type" name="business_type"><option value="">Select your business type</option><?php foreach ($content['contact']['businessTypes'] as $bt): ?><option value="<?= e($bt) ?>"><?= e($bt) ?></option><?php endforeach; ?></select></label>
<label for="phone" class="form-wide">Phone <span>(optional)</span><input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="191" placeholder="Your phone number"></label>
<label for="message" class="form-wide">How can we help? <span>(optional)</span><textarea id="message" name="message" rows="4" placeholder="Tell us about your business and what you'd like to see."></textarea></label>
</div>
<label class="sms-consent" for="sms_consent"><input type="checkbox" id="sms_consent" name="sms_consent" value="1"><span><strong>Optional — SMS updates.</strong> I agree to receive text messages about my inquiry from Doable LLC. Message frequency varies. Message and data rates may apply. Reply STOP to opt out. Not required to request a walkthrough. See our <a href="<?= $base ?>/terms.php">Terms of Use</a> and <a href="<?= $base ?>/privacy.php">Privacy Policy</a>.</span></label>
<button type="submit" class="btn-premium form-submit">Request a Walkthrough <span aria-hidden="true">→</span></button>
<p class="form-note">We'll reply by email to confirm a time. This is a request, not a confirmed booking.</p>
</form><?php endif; ?></div>
