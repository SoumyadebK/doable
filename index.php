<?php
require_once __DIR__ . '/v4/includes/functions.php';
$content = get_content();
$page = 'home';
$on_home = true;
$base = base_path();
$available = array_values(array_filter($content['features']['items'], function ($i) {
    return empty($i['badge']);
}));
$planned = array_values(array_filter($content['features']['items'], function ($i) {
    return !empty($i['badge']);
}));
$plan = $content['pricing']['plans'][0];
include __DIR__ . '/v4/includes/header.php';
?>

<!-- HERO -->
<section class="relative overflow-hidden" data-design-id="hero-section-a1q2w3">
    <div class="pointer-events-none absolute inset-x-0 top-0 h-[760px] bg-[radial-gradient(60%_55%_at_50%_0%,rgba(57,181,74,0.14),rgba(255,255,255,0)_70%)]"></div>
    <div class="relative mx-auto max-w-[1232px] px-6 pt-24 text-center">
        <div class="reveal inline-flex items-center gap-2 rounded-full border border-[#D5ECD9] bg-mint px-4 py-1.5 text-[13px] font-semibold text-act">
            <span class="h-1.5 w-1.5 rounded-full bg-brand"></span><?= e($content['hero']['badge']) ?>
        </div>
        <h1 class="reveal d1 mx-auto mt-7 max-w-[980px] font-display text-[84px] font-semibold leading-[0.98] tight text-ink"><?= e($content['hero']['titleLine1']) ?><?php if (!empty($content['hero']['titleLine2'])): ?><br><?= e($content['hero']['titleLine2']) ?><?php endif; ?><br><span class="text-act"><?= e($content['hero']['titleHighlight']) ?></span></h1>
        <p class="reveal d2 mx-auto mt-7 max-w-[680px] text-[19px] leading-[1.6] text-muted"><?= e($content['hero']['subheadline']) ?> <?= e($content['hero']['subheadline2']) ?></p>
        <div class="reveal d3 mt-10 flex items-center justify-center gap-3">
            <a class="group flex h-[54px] items-center gap-2.5 rounded-full bg-act px-7 text-[16px] font-semibold text-white shadow-[0_8px_24px_-8px_rgba(31,122,53,.55)] transition hover:bg-acth" data-design-id="hero-cta-primary-b4n5m6" href="https://calendly.com/robert-doable/30min">Schedule a Walkthrough <i class="fa-solid fa-arrow-right text-sm transition group-hover:translate-x-0.5"></i></a>
            <a class="flex h-[54px] items-center gap-3 rounded-full border border-line bg-white pl-2 pr-6 text-[16px] font-semibold text-ink transition hover:border-brand" data-design-id="hero-cta-overview-c7v8b9" href="https://youtu.be/ZF4vGOAxUjw" rel="noopener noreferrer" target="_blank"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-mint text-act"><i class="fa-solid fa-play ml-0.5 text-[13px]"></i></span>Watch Overview</a>
        </div>
        <p class="mt-5 text-[13px] text-muted"><i class="fa-regular fa-envelope mr-1.5 text-brand"></i>Choose an available time on our scheduling calendar.</p>
        <!-- VIDEO -->
        <div class="relative mx-auto mt-16 max-w-[1080px]">
            <div class="rounded-[28px] border border-line bg-white p-2.5 shadow-[0_40px_80px_-30px_rgba(11,21,16,.28)]">
                <div class="relative overflow-hidden rounded-[20px]">
                    <img alt="DOable Quick Overview video" class="aspect-video w-full object-cover" height="720" src="v4/assets/images/overview-poster-v3.jpg" width="1280" />
                    <div class="absolute inset-0 bg-gradient-to-t from-ink/70 via-ink/0 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 flex items-end justify-between p-7 text-left">
                        <div class="flex items-center gap-5">
                            <a aria-label="Play the DOable Quick Overview" class="pulse flex h-[72px] w-[72px] shrink-0 items-center justify-center rounded-full bg-white text-act shadow-xl transition hover:scale-105" data-design-id="video-play-d1f2g3" href="https://youtu.be/ZF4vGOAxUjw" rel="noopener noreferrer" target="_blank"><i class="fa-solid fa-play ml-1 text-xl"></i></a>
                            <div>
                                <div class="text-[12px] font-semibold uppercase tracking-[0.14em] text-white/75">Watch Overview</div>
                                <div class="mt-1 font-display text-[26px] font-semibold tight2 text-white">DOable Quick Overview</div>
                            </div>
                        </div>
                        <span class="rounded-full bg-white/15 px-3.5 py-1.5 text-[13px] font-medium text-white backdrop-blur"><i class="fa-brands fa-youtube mr-1.5"></i>Plays from YouTube</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="mx-auto mt-12 flex max-w-[900px] items-center justify-center gap-10 pb-28 text-[14px] font-medium text-muted">
            <span class="text-[13px] uppercase tracking-[0.14em] text-[#7C8C82]">Built for</span>
            <span class="flex items-center gap-2"><i class="fa-solid fa-music text-brand"></i>Dance studios</span>
            <span class="flex items-center gap-2"><i class="fa-solid fa-spa text-brand"></i>Yoga studios</span>
            <span class="flex items-center gap-2"><i class="fa-solid fa-dumbbell text-brand"></i>Personal trainers</span>
            <span class="flex items-center gap-2"><i class="fa-solid fa-hand-fist text-brand"></i>Martial arts schools</span>
        </div>
    </div>
</section>
<!-- FEATURES -->
<section class="border-t border-line bg-surf py-32" data-design-id="features-section-e4r5t6" id="features">
    <div class="mx-auto max-w-[1232px] px-6">
        <div class="grid grid-cols-12 items-end gap-8">
            <div class="col-span-7">
                <div class="inline-flex items-center gap-2 rounded-full border border-[#D5ECD9] bg-white px-3.5 py-1 text-[13px] font-semibold text-act"><span class="h-1.5 w-1.5 rounded-full bg-brand"></span>Features</div>
                <h2 class="mt-5 font-display text-[52px] font-semibold leading-[1.04] tight text-ink"><?= e($content['features']['title']) ?><br><span class="text-act"><?= e($content['features']['titleHighlight']) ?></span></h2>
            </div>
            <p class="col-span-5 text-[17px] leading-[1.65] text-muted"><?= e($content['features']['subtitle']) ?></p>
        </div>
        <div class="mt-14 flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-mint px-3 py-1 text-[12px] font-semibold text-act"><i class="fa-solid fa-circle-check"></i>Available today</span>
            <span class="h-px flex-1 bg-line"></span>
        </div>
        <div class="mt-6 grid grid-cols-4 gap-5">
            <?php foreach ($available as $item): ?><article class="rounded-[20px] border border-line bg-white p-7 transition hover:-translate-y-0.5 hover:shadow-[0_18px_40px_-24px_rgba(11,21,16,.35)]">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-mint text-act"><i class="fa-solid <?= e($item['icon']) ?>"></i></div>
                    <h3 class="mt-6 text-[18px] font-semibold text-ink"><?= e($item['title']) ?></h3>
                    <p class="mt-2 text-[15px] leading-[1.6] text-muted"><?= e($item['description']) ?></p>
                </article><?php endforeach; ?>







        </div>
        <div class="mt-14 flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFF6E5] px-3 py-1 text-[12px] font-semibold text-[#8A5A00]"><i class="fa-regular fa-clock"></i>Planned — not yet available</span>
            <span class="h-px flex-1 bg-line"></span>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-5">
            <?php foreach ($planned as $item): ?><article class="flex items-start gap-5 rounded-[20px] border border-dashed border-[#E9D9B8] bg-white/60 p-7">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#FFF6E5] text-[#8A5A00]"><i class="fa-solid <?= e($item['icon']) ?>"></i></div>
                    <div>
                        <h3 class="text-[18px] font-semibold text-ink"><?= e($item['title']) ?></h3>
                        <p class="mt-1.5 text-[15px] leading-[1.6] text-muted"><?= e($item['description']) ?></p>
                    </div>
                </article><?php endforeach; ?>

        </div>
    </div>
</section>
<!-- INDUSTRIES -->
<section class="py-32" data-design-id="industries-section-g7y8u9" id="industries">
    <div class="mx-auto max-w-[1232px] px-6">
        <div class="mx-auto max-w-[720px] text-center">
            <div class="inline-flex items-center gap-2 rounded-full border border-[#D5ECD9] bg-mint px-3.5 py-1 text-[13px] font-semibold text-act"><span class="h-1.5 w-1.5 rounded-full bg-brand"></span>Industries</div>
            <h2 class="mt-5 font-display text-[52px] font-semibold leading-[1.04] tight text-ink">Designed for <span class="text-act">your industry.</span></h2>
            <p class="mt-5 text-[17px] leading-[1.65] text-muted"><?= e($content['industries']['subtitle']) ?></p>
        </div>
        <div class="mt-16 grid grid-cols-4 gap-5">
            <?php foreach ($content['industries']['items'] as $item): ?><article class="group flex flex-col rounded-[24px] border border-line bg-white p-7 transition hover:border-brand/60">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ink text-brand"><i class="fa-solid <?= e($item['emoji']) ?>"></i></div>
                    <h3 class="mt-8 font-display text-[24px] font-semibold tight2"><?= e($item['title']) ?></h3>
                    <p class="mt-2 text-[15px] leading-[1.6] text-muted"><?= e($item['description']) ?></p>
                    <ul class="mt-6 space-y-2.5 border-t border-line pt-5 text-[14px] text-[#3A4A40]"><?php foreach ($item['features'] as $feature): ?><li class="flex gap-2.5"><span class="text-act" aria-hidden="true">✓</span><?= e($feature) ?></li><?php endforeach; ?></ul>
                </article><?php endforeach; ?>



        </div>
    </div>
</section>
<!-- FOUNDER -->
<section class="pb-32" data-design-id="founder-section-h1j2k3">
    <div class="mx-auto max-w-[1232px] px-6">
        <div class="grid grid-cols-12 overflow-hidden rounded-[32px] bg-ink">
            <div class="col-span-7 p-16">
                <div class="text-[13px] font-semibold uppercase tracking-[0.16em] text-brand">Why DOable exists</div>
                <h2 class="mt-5 font-display text-[44px] font-semibold leading-[1.08] tight text-white">Built from the studio floor up.</h2>
                <p class="mt-6 max-w-[560px] text-[17px] leading-[1.7] text-[#B9C8BE]">Our founder spent 27 years as a professional ballroom dance instructor, studio owner and consultant. He has also spent 17 years building software for the service industry, leading a team of programmers to create the tools small business owners actually need.</p>
                <p class="mt-5 max-w-[560px] text-[17px] leading-[1.7] text-[#B9C8BE]">With DOable, anything is doable.</p>
            </div>
            <div class="col-span-5 flex flex-col justify-center gap-4 border-l border-[#21342A] bg-[#111E17] p-12">
                <div class="flex items-center gap-4 rounded-2xl border border-[#21342A] p-5"><span class="font-display text-[34px] font-semibold tight text-brand">27</span><span class="text-[14px] leading-snug text-[#B9C8BE]">years as a professional ballroom dance instructor, owner and consultant</span></div>
                <div class="flex items-center gap-4 rounded-2xl border border-[#21342A] p-5"><span class="font-display text-[34px] font-semibold tight text-brand">17</span><span class="text-[14px] leading-snug text-[#B9C8BE]">years building software for the service industry</span></div>
                <div class="flex items-center gap-4 rounded-2xl border border-[#21342A] p-5"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#16261D] text-brand"><i class="fa-solid fa-heart"></i></span><span class="text-[14px] leading-snug text-[#B9C8BE]">Made for small business owners</span></div>
            </div>
        </div>
    </div>
</section>
<!-- PRICING -->
<section class="border-y border-line bg-surf py-32" data-design-id="pricing-section-l4z5x6" id="pricing">
    <div class="mx-auto grid max-w-[1232px] grid-cols-12 items-center gap-16 px-6">
        <div class="col-span-5">
            <div class="inline-flex items-center gap-2 rounded-full border border-[#D5ECD9] bg-white px-3.5 py-1 text-[13px] font-semibold text-act"><span class="h-1.5 w-1.5 rounded-full bg-brand"></span>Pricing</div>
            <h2 class="mt-5 font-display text-[52px] font-semibold leading-[1.04] tight text-ink">Invest in <span class="text-act">your growth.</span></h2>
            <p class="mt-5 text-[17px] leading-[1.65] text-muted">One simple plan with everything available today. We'll walk through your setup and onboarding on your walkthrough.</p>
            <div class="mt-8 flex items-start gap-3 rounded-2xl border border-line bg-white p-5">
                <i class="fa-regular fa-clock mt-0.5 text-[#8A5A00]"></i>
                <p class="text-[14px] leading-[1.6] text-muted">Planned features — accounting integration and native mobile apps — aren't part of today's plan until they're released.</p>
            </div>
        </div>
        <div class="col-span-7">
            <article class="rounded-[28px] border border-line bg-white p-10 shadow-[0_30px_60px_-30px_rgba(11,21,16,.25)]" data-design-id="pricing-card-standard-q7w8e9">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="font-display text-[26px] font-semibold tight2"><?= e($plan['name']) ?></h3>
                        <p class="mt-1 text-[15px] text-muted"><?= e($plan['description']) ?></p>
                    </div>
                    <div class="text-right">
                        <div class="font-display text-[60px] font-semibold leading-none tight">$<?= e($plan['priceMonthly']) ?></div>
                        <div class="mt-1 text-[14px] text-muted">per month</div>
                    </div>
                </div>
                <div class="my-8 h-px bg-line"></div>
                <ul class="grid grid-cols-2 gap-x-8 gap-y-3.5 text-[15px] text-[#2A3A30]"><?php foreach ($plan['features'] as $feature): ?><li class="flex gap-3"><span class="text-act" aria-hidden="true">✓</span><?= e($feature) ?></li><?php endforeach; ?></ul>
                <a class="mt-10 flex h-[54px] w-full items-center justify-center gap-2.5 rounded-full border-2 border-ink bg-white text-[16px] font-semibold text-ink transition hover:bg-ink hover:text-white" data-design-id="pricing-cta-r1t2y3" href="https://calendly.com/robert-doable/30min">Schedule a Walkthrough <i class="fa-solid fa-arrow-right text-sm"></i></a>
            </article>
        </div>
    </div>
</section>
<!-- HOW IT WORKS -->
<section class="py-32" data-design-id="walkthrough-steps-u4i5o6">
    <div class="mx-auto max-w-[1232px] px-6">
        <div class="mx-auto max-w-[720px] text-center">
            <div class="inline-flex items-center gap-2 rounded-full border border-[#D5ECD9] bg-mint px-3.5 py-1 text-[13px] font-semibold text-act"><span class="h-1.5 w-1.5 rounded-full bg-brand"></span>How the walkthrough works</div>
            <h2 class="mt-5 font-display text-[52px] font-semibold leading-[1.04] tight text-ink">A walkthrough, <span class="text-act">built around you.</span></h2>
            <p class="mt-5 text-[17px] leading-[1.65] text-muted">A real person from DOable shows you the parts of the platform that matter for your business — no generic slideshow.</p>
        </div>
        <div class="relative mt-16 grid grid-cols-3 gap-6">
            <div class="absolute left-[16%] right-[16%] top-[27px] h-px bg-gradient-to-r from-brand/0 via-brand/50 to-brand/0"></div>
            <article class="relative text-center" data-design-id="step-request-s1a001">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full border border-[#D5ECD9] bg-white font-display text-[20px] font-semibold text-act shadow-sm">1</div>
                <h3 class="mt-6 text-[20px] font-semibold">Choose a time</h3>
                <p class="mx-auto mt-2 max-w-[300px] text-[15px] leading-[1.6] text-muted">Open our scheduling calendar and choose an available time that works for you.</p>
            </article>
            <article class="relative text-center" data-design-id="step-confirm-s1a002">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full border border-[#D5ECD9] bg-white font-display text-[20px] font-semibold text-act shadow-sm">2</div>
                <h3 class="mt-6 text-[20px] font-semibold">Complete your booking</h3>
                <p class="mx-auto mt-2 max-w-[300px] text-[15px] leading-[1.6] text-muted">Enter your details and finish the booking on Calendly. A time is reserved only after you complete that process.</p>
            </article>
            <article class="relative text-center" data-design-id="step-walkthrough-s1a003">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full border border-[#D5ECD9] bg-white font-display text-[20px] font-semibold text-act shadow-sm">3</div>
                <h3 class="mt-6 text-[20px] font-semibold">Your walkthrough</h3>
                <p class="mx-auto mt-2 max-w-[300px] text-[15px] leading-[1.6] text-muted">See scheduling, enrollments, billing and leads set up the way your business works, and ask anything.</p>
            </article>
        </div>
    </div>
</section>
<!-- CONTACT / REQUEST -->
<section class="pb-32" data-design-id="contact-section-p7a8s9" id="contact">
    <div class="mx-auto max-w-[1232px] px-6">
        <div class="grid grid-cols-12 gap-0 overflow-hidden rounded-[32px] border border-line bg-white shadow-[0_40px_80px_-40px_rgba(11,21,16,.3)]">
            <aside class="col-span-5 bg-ink p-14 text-white" data-design-id="contact-aside-d1f2g4">
                <div class="text-[13px] font-semibold uppercase tracking-[0.16em] text-brand">Contact</div>
                <h2 class="mt-5 font-display text-[44px] font-semibold leading-[1.06] tight"><?= e($content['contact']['title']) ?></h2>
                <p class="mt-5 text-[16px] leading-[1.7] text-[#B9C8BE]"><?= e($content['contact']['subtitle']) ?></p>
                <div class="mt-10 space-y-4">
                    <div class="flex items-center gap-4"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#16261D] text-brand"><i class="fa-regular fa-envelope"></i></span>
                        <div>
                            <div class="text-[13px] text-[#9DB0A4]">Walkthrough requests</div>
                            <div class="text-[15px] font-semibold">demo@doable.net</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-4"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#16261D] text-brand"><i class="fa-regular fa-life-ring"></i></span>
                        <div>
                            <div class="text-[13px] text-[#9DB0A4]">General inquiries</div>
                            <div class="text-[15px] font-semibold">Info@doable.net</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-4"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#16261D] text-brand"><i class="fa-solid fa-location-dot"></i></span>
                        <div>
                            <div class="text-[13px] text-[#9DB0A4]">Location</div>
                            <div class="text-[15px] font-semibold">United States</div>
                        </div>
                    </div>
                </div>

            </aside>
            <div class="col-span-7"><?php include __DIR__ . '/v4/includes/walkthrough-form.php'; ?></div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/v4/includes/footer.php'; ?>