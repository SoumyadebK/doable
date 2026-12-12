<?php
require_once __DIR__ . '/includes/functions.php';
$content = get_content(); $page = 'demo'; $base = base_path();
$page_title = 'Schedule a Walkthrough | DOable';
include __DIR__ . '/includes/header.php';
?>

<section class="relative overflow-hidden" data-design-id="walkthrough-hero-h1j2k3">
<div class="pointer-events-none absolute inset-x-0 top-0 h-[700px] bg-[radial-gradient(50%_55%_at_25%_0%,rgba(57,181,74,0.13),rgba(255,255,255,0)_70%)]"></div>
<div class="relative mx-auto grid max-w-[1232px] grid-cols-12 gap-14 px-6 pb-28 pt-20">
<!-- Left: what you get -->
<div class="col-span-6">
<div class="flex items-center gap-2 text-[13px] text-muted"><a class="hover:text-ink" href="<?= $base ?>/index.php">Home</a><i class="fa-solid fa-chevron-right text-[9px]"></i><span class="font-medium text-ink">Walkthrough</span></div>
<div class="reveal mt-8 inline-flex items-center gap-2 rounded-full border border-[#D5ECD9] bg-mint px-3.5 py-1 text-[13px] font-semibold text-act"><span class="h-1.5 w-1.5 rounded-full bg-brand"></span>A walkthrough · with a real person</div>
<h1 class="reveal d1 mt-6 font-display text-[64px] font-semibold leading-[1.0] tight">See DOable,<br/><span class="text-act">built around your business.</span></h1>
<p class="reveal d2 mt-6 max-w-[520px] text-[18px] leading-[1.65] text-muted">Tell us how you run your studio, school or practice. We'll show you how DOable handles the scheduling, enrollments, billing and follow-up that currently fall on you.</p>
<div class="mt-10 rounded-[24px] border border-line bg-white p-7">
<h2 class="text-[13px] font-semibold uppercase tracking-[0.14em] text-muted">What we'll cover</h2>
<ul class="mt-5 grid grid-cols-2 gap-x-6 gap-y-4 text-[15px]">
<li class="flex items-start gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-mint text-[13px] text-act"><i class="fa-solid fa-calendar-days"></i></span><span><b class="font-semibold">Calendar</b><br/><span class="text-[13px] text-muted">Classes, private and standing appointments</span></span></li>
<li class="flex items-start gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-mint text-[13px] text-act"><i class="fa-solid fa-user-group"></i></span><span><b class="font-semibold">Customers</b><br/><span class="text-[13px] text-muted">Profiles, families and documents</span></span></li>
<li class="flex items-start gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-mint text-[13px] text-act"><i class="fa-solid fa-file-signature"></i></span><span><b class="font-semibold">Enrollments &amp; billing</b><br/><span class="text-[13px] text-muted">Agreements and payment plans</span></span></li>
<li class="flex items-start gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-mint text-[13px] text-act"><i class="fa-solid fa-bullseye"></i></span><span><b class="font-semibold">Leads</b><br/><span class="text-[13px] text-muted">From first inquiry to enrolled</span></span></li>
</ul>
</div>
<div class="mt-5 flex items-center gap-5 rounded-[24px] border border-line bg-white p-3 pr-6">
<div class="relative w-[200px] shrink-0 overflow-hidden rounded-[16px]">
<img alt="DOable Quick Overview video" class="aspect-video w-full object-cover" height="720" src="<?= $base ?>/assets/images/overview-poster-v3.jpg" width="1280"/>
<a aria-label="Play the DOable Quick Overview" class="absolute bottom-2 left-2 flex h-9 w-9 items-center justify-center rounded-full bg-white text-act shadow" data-design-id="overview-play-l4m5n6" href="https://youtu.be/ZF4vGOAxUjw" rel="noopener noreferrer" target="_blank"><i class="fa-solid fa-play ml-0.5 text-[11px]"></i></a>
</div>
<div class="flex-1"><div class="text-[15px] font-semibold">Not ready to talk yet?</div><p class="mt-1 text-[14px] leading-[1.5] text-muted">Start with the DOable Quick Overview video.</p></div>
<a class="inline-flex items-center gap-2 text-[14px] font-semibold text-act" href="https://youtu.be/ZF4vGOAxUjw" rel="noopener noreferrer" target="_blank">Watch Overview <i class="fa-solid fa-arrow-right text-[11px]"></i></a>
</div>
</div>
<!-- Right: form -->
<div class="col-span-6">
<div class="rounded-[28px] border border-line bg-white shadow-xl"><?php include __DIR__ . '/includes/walkthrough-form.php'; ?></div>


</div>
</div>
</section>
<section class="border-t border-line bg-surf py-24" data-design-id="walkthrough-faq-u4v5w6">
<div class="mx-auto grid max-w-[1232px] grid-cols-12 gap-14 px-6">
<div class="col-span-4">
<div class="inline-flex items-center gap-2 rounded-full border border-[#D5ECD9] bg-white px-3.5 py-1 text-[13px] font-semibold text-act"><span class="h-1.5 w-1.5 rounded-full bg-brand"></span>Before your walkthrough</div>
<h2 class="mt-5 font-display text-[40px] font-semibold leading-[1.06] tight">Good to know.</h2>
<p class="mt-4 text-[16px] leading-[1.65] text-muted">Other questions? Email <b class="text-ink">demo@doable.net</b>.</p>
</div>
<div class="col-span-8 divide-y divide-line rounded-[24px] border border-line bg-white">
<article class="flex gap-5 p-7" data-design-id="faq-booking-x7y8z9"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-mint text-act"><i class="fa-regular fa-clock"></i></span><div><h3 class="text-[17px] font-semibold">Is my walkthrough booked when I submit?</h3><p class="mt-1.5 text-[15px] leading-[1.6] text-muted">Use Schedule a Walkthrough to select a time and complete your booking on Calendly. The alternative request form only sends an inquiry; it does not reserve a time.</p></div></article>
<article class="flex gap-5 p-7" data-design-id="faq-payment-a1b2c4"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-mint text-act"><i class="fa-regular fa-credit-card"></i></span><div><h3 class="text-[17px] font-semibold">Do I need to enter payment details?</h3><p class="mt-1.5 text-[15px] leading-[1.6] text-muted">No. The request form only asks about you and your business.</p></div></article>
<article class="flex gap-5 p-7" data-design-id="faq-price-d4e5f7"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-mint text-act"><i class="fa-solid fa-tag"></i></span><div><h3 class="text-[17px] font-semibold">What does DOable cost?</h3><p class="mt-1.5 text-[15px] leading-[1.6] text-muted">The Standard plan is $249.00 per month. We'll go over setup and onboarding during your walkthrough.</p></div></article>
<article class="flex gap-5 p-7" data-design-id="faq-sms-g7h8i1"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-mint text-act"><i class="fa-regular fa-comment"></i></span><div><h3 class="text-[17px] font-semibold">Do I have to give my phone number or agree to texts?</h3><p class="mt-1.5 text-[15px] leading-[1.6] text-muted">No. Phone and SMS consent are both optional, and the SMS box is unchecked by default.</p></div></article>
</div>
</div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
