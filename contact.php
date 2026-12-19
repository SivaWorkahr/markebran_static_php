<?php
require_once __DIR__ . '/config.php';

$page        = 'contact';
$title       = 'Contact Us — MarkeBran | Get a Free Consultation';
$description = 'Get in touch with MarkeBran for performance marketing, branding, website development, SEO and lead generation. Share your project and our team will reply within one business day.';
$keywords    = 'contact MarkeBran, digital marketing agency Trichy, free marketing consultation, branding agency contact, SEO services Trichy';

$services = [
    'Performance Marketing',
    'Branding & Brand Strategy',
    'Website Development',
    'Social Media Marketing',
    'SEO',
    'Content & Creative',
    'Lead Generation',
    'Marketing Consultation',
    'Something Else',
];

$fields = [
    'name'    => ['Your Name', 'text', 'Your Name', true, ''],
    'email'   => ['Your Email', 'email', 'Your Email', true, ''],
    'phone'   => ['Phone Number', 'tel', '10-digit Phone Number', false, 'maxlength="10" inputmode="numeric" pattern="[0-9]{10}" autocomplete="tel-national"'],
    'company' => ['Company Name', 'text', 'Your Company', false, ''],
];

$contacts = [
    ['telephone-fill', 'Give Us a Call', '+91 8220822367', 'tel:+918220822367', 'Mon – Fri, 9:00 AM – 6:00 PM'],
    ['envelope-fill', 'Email Us', 'collab@markebran.com', 'mailto:collab@markebran.com', 'We’ll get back within 24 hours'],
    ['geo-alt-fill', 'Visit Our Office', '', '', '#6/3985, THIRU Complex, Anandh Nagar, No 1 Tolgate, Trichy - 621 216<br>Mon – Fri, 9:00 AM – 6:00 PM'],
    ['people-fill', 'Let’s Collaborate', 'collab@markebran.com', 'mailto:collab@markebran.com', 'Have a partnership or bulk project? We’re always open to new opportunities.'],
];

$faqs = [
    'How quickly will I get a response?' => 'We aim to respond to enquiries within one business day.',
    'Can you help with a complete marketing strategy?' => 'Yes. We can discuss your goals and recommend a strategy across the services that fit your business.',
    'Do you work with small businesses?' => 'Yes. We work with businesses at different stages and tailor our approach to their goals.',
    'What information should I include in my message?' => 'Share your business, the outcome you want, your timeline, and any services you’re interested in.',
    'Are you open to long-term partnerships?' => 'Absolutely. Tell us what you have in mind and we can explore whether it’s a good fit.',
];

$map = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3918.126787746958!2d78.7112339!3d10.8779601!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3baaf7352191a4ef%3A0xa3d739eecd6c73ae!2sWorkahr%20Tech%20Private%20Limited!5e0!3m2!1sen!2sin!4v1792127723858!5m2!1sen!2sin';

require_once __DIR__ . '/includes/header.php';
?>

<section class="mb-hero">
    <div class="container-fluid p-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6 hero-copy">
                <div class="eyebrow">GET IN TOUCH</div>
                <h1>Let’s Build<br>Something<br><span>Great Together.</span></h1>
                <p>Have a project in mind or just want to say hello? We’d love to hear from you. Our team is here to help you turn ideas into real results.</p>
                <a href="#contact-form" class="btn btn-gradient">Get a Free Consultation <i class="bi bi-arrow-right ms-2"></i></a>
            </div>
            <div class="col-lg-6"><img src="assets/images/contact-hero.png" alt="Contact MarkeBran" class="img-fluid w-100"></div>
        </div>
    </div>
</section>

<section class="container-fluid px-3 py-2" id="contact-form">
    <div class="row g-0 bg-white border border-light-subtle rounded-4 shadow-sm overflow-hidden">
        <div class="col-lg-7 p-2">
            <div class="bg-peach rounded-4 p-4 h-100">
                <div class="h3 fw-bolder mb-1">Send Us a <span class="text-gradient">Message</span></div>
                <p class="small">Fill out the form below and we’ll get back to you as soon as possible.</p>
                <form id="enquiryForm" class="row g-3" method="post" action="admin/operations/save-enquiry.php" novalidate>
                    <input type="hidden" name="ip_address_hash" value="<?= e(ip_hash() ?? '') ?>">

                    <div style="position:absolute; opacity:0; pointer-events:none; height:0; width:0; overflow:hidden;" aria-hidden="true">
                        <label for="website">Leave this field empty</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <?php foreach ($fields as $name => [$label, $type, $placeholder, $required, $attrs]): ?>
                        <div class="col-md-6">
                            <label for="<?= $name ?>" class="form-label small fw-bold"><?= $label ?> <?php if ($required): ?><span class="text-danger">*</span><?php endif; ?></label>
                            <input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" class="form-control form-control-sm rounded-3 py-2" placeholder="<?= $placeholder ?>" <?= $attrs ?>>
                            <div class="invalid-feedback"></div>
                        </div>
                    <?php endforeach; ?>

                    <div class="col-12">
                        <label for="service" class="form-label small fw-bold">How Can We Help? <span class="text-danger">*</span></label>
                        <select id="service" name="service" class="form-select form-select-sm rounded-3 py-2">
                            <option value="" selected disabled>Select a Service</option>
                            <?php foreach ($services as $service): ?>
                                <option><?= e($service) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="col-12">
                        <label for="message" class="form-label small fw-bold">Your Message <span class="text-danger">*</span></label>
                        <textarea id="message" name="message" rows="4" maxlength="2000" class="form-control form-control-sm rounded-3" placeholder="Tell us about your project, goals or any questions..."></textarea>
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="col-12">
                        <div id="captchaWrap" class="captcha-wrapper">
                            <div id="captchaBox"></div>
                        </div>
                    </div>

                    <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                        <button type="submit" id="submitBtn" class="btn btn-gradient" disabled>Send Message <i class="bi bi-arrow-right ms-2"></i></button>
                        <span class="small text-secondary">We typically respond within one business day.</span>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-5 p-4">
            <div class="h3 fw-bolder mb-1">Other Ways to <span class="text-gradient">Reach Us</span></div>
            <p class="small">Prefer a different way? Here are other ways to connect with our team.</p>
            <div class="d-grid gap-2">
                <?php foreach ($contacts as [$icon, $heading, $bold, $link, $note]): ?>
                    <div class="card flex-row align-items-center gap-3 p-3 rounded-4 border-light-subtle">
                        <span class="mb-circle-sm mb-pink"><i class="bi bi-<?= $icon ?>"></i></span>
                        <div class="text-break">
                            <div class="small fw-bolder mb-1"><?= $heading ?></div>
                            <?php if ($icon === 'people-fill'): ?><div class="small text-secondary"><?= $note ?></div><?php endif; ?>
                            <?php if ($bold): ?><a href="<?= $link ?>" class="small fw-bold stretched-link"><?= $bold ?></a><?php endif; ?>
                            <?php if ($icon !== 'people-fill'): ?><div class="small text-secondary"><?= $note ?></div><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="container-fluid px-3 pt-2 pb-4">
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="bg-white border border-light-subtle rounded-4 shadow-sm p-4 h-100">
                <div class="h3 fw-bolder mb-1">Our <span class="text-gradient">Location</span></div>
                <p class="small">Drop by our office or find us on the map.</p>
                <iframe src="<?= e($map) ?>" title="Office location" class="w-100 border-0" height="250" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="bg-white border border-light-subtle rounded-4 shadow-sm p-4 h-100">
                <div class="h3 fw-bolder mb-1">Frequently <span class="text-gradient">Asked Questions</span></div>
                <p class="small">Quick answers to common questions.</p>
                <div class="accordion d-grid gap-2" id="faq">
                    <?php $i = 0; foreach ($faqs as $question => $answer): $i++; ?>
                        <div class="accordion-item border rounded-3 overflow-hidden">
                            <div class="accordion-header"><button class="accordion-button collapsed bg-white text-dark shadow-none small py-3" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>"><?= e($question) ?></button></div>
                            <div id="faq<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#faq">
                                <div class="accordion-body small text-secondary"><?= e($answer) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="toast-container position-fixed top-0 end-0 p-3" style="margin-top:90px; z-index:1090;">
    <div id="appToast" class="toast border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="appToastMsg"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script>
let captchaId = null;


function fitCaptcha() {
    const wrap = document.getElementById('captchaWrap');
    const box  = document.getElementById('captchaBox');

    if (!wrap || !box) {
        return;
    }

    const WIDTH = 304, HEIGHT = 78;
    const scale = Math.min(1, wrap.clientWidth / WIDTH);

    box.style.transform = scale < 1 ? 'scale(' + scale + ')' : '';
    wrap.style.height   = scale < 1 ? Math.ceil(HEIGHT * scale) + 'px' : '';
}

function initCaptcha() {
    if (typeof grecaptcha === 'undefined') {
        return;
    }

    const captchaBox = document.getElementById('captchaBox');
    const submitBtn  = document.getElementById('submitBtn');

    if (!captchaBox || captchaId !== null) {
        return;
    }

    captchaId = grecaptcha.render('captchaBox', {
        sitekey: <?= json_encode(RECAPTCHA_SITE_KEY) ?>,
        size: 'normal',
        callback: function (response) {
            submitBtn.disabled = !response;
        },
        'expired-callback': function () {
            submitBtn.disabled = true;
        },
        'error-callback': function () {
            submitBtn.disabled = true;
        }
    });

    fitCaptcha();
}

window.addEventListener('resize', fitCaptcha);

document.addEventListener('DOMContentLoaded', () => {
    fitCaptcha();

    const form = document.getElementById('enquiryForm');
    const toastEl = document.getElementById('appToast');
    const toast = new bootstrap.Toast(toastEl, { delay: 4000 });

    const showToast = (message, ok) => {
        document.getElementById('appToastMsg').textContent = message;
        toastEl.classList.toggle('text-bg-success', ok);
        toastEl.classList.toggle('text-bg-danger', !ok);
        toast.show();
    };

    ['show', 'hide'].forEach((type) => {
        document.getElementById('faq').addEventListener(type + '.bs.collapse', (ev) => {
            const button = ev.target.previousElementSibling.firstElementChild;
            button.classList.toggle('bg-white', type === 'hide');
            button.classList.toggle('bg-danger', type === 'show');
            button.classList.toggle('bg-opacity-10', type === 'show');
        });
    });

    document.getElementById('phone').addEventListener('input', (ev) => {
        ev.target.value = ev.target.value.replace(/\D/g, '').slice(0, 10);
    });

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();

        const button = form.querySelector('[type="submit"]');

        if (typeof grecaptcha === 'undefined' || captchaId === null || !grecaptcha.getResponse(captchaId)) {
            showToast('Please tick "I\'m not a robot" before submitting.', false);
            button.disabled = true;
            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 20000);

        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        button.disabled = true;

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                signal: controller.signal
            });
            const data = await res.json();

            if (data.ok) {
                form.reset();
                showToast(data.message || 'Thank you! Your enquiry has been sent.', true);
                return;
            }

            if (data.errors) {
                for (const [name, message] of Object.entries(data.errors)) {
                    const field = form.elements[name];

                    if (!field) {
                        continue;
                    }

                    field.classList.add('is-invalid');
                    field.parentElement.querySelector('.invalid-feedback').textContent = message;
                }
            } else {
                showToast(data.error || 'Something went wrong. Please try again.', false);
            }
        } catch (err) {
            console.error('Enquiry request failed:', err);
            showToast(err.name === 'AbortError'
                ? 'The request took too long. Please try again.'
                : 'Could not reach the server. Please try again.', false);
        } finally {
            clearTimeout(timer);
          
            if (typeof grecaptcha !== 'undefined' && captchaId !== null) {
                grecaptcha.reset(captchaId);
            }
            button.disabled = true;
        }
    });
});
</script>
<script src="https://www.google.com/recaptcha/api.js?onload=initCaptcha&render=explicit" async defer></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>