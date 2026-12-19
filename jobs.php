<?php
require_once __DIR__ . '/config.php';

$page        = 'jobs';
$title       = 'Jobs and Careers — MarkeBran | Current Openings in Trichy';
$description = 'Explore current job openings at MarkeBran, a digital marketing agency in Trichy. View open roles, salary details and apply online with your resume.';
$keywords    = 'MarkeBran careers, jobs in Trichy, digital marketing jobs, marketing agency jobs Trichy, apply online, job openings';

$result = $db->query('SELECT * FROM jobs
                      WHERE status = 1 AND active = 1
                        AND (last_date IS NULL OR last_date >= CURDATE())
                      ORDER BY id DESC');

$jobs = [];

while ($row = $result->fetch_assoc()) {
    $salary = [];

    foreach ([$row['salary_from'], $row['salary_to']] as $amount) {
        if ($amount !== null) {
            $salary[] = '₹' . number_format((float) $amount);
        }
    }

    $jobs[] = [
        'id'          => $row['id'],
        'title'       => $row['job_title'],
        'type'        => $row['job_type'] ?? '',
        'location'    => $row['location'] ?? '',
        'description' => $row['description'] ?? '',
        'salary'      => implode(' - ', $salary),
        'last_date'   => $row['last_date'],
        'is_new'      => !empty($row['created_date']) && strtotime($row['created_date']) >= strtotime('-7 days'),
    ];
}

$qualifications = ['10th / SSLC', '12th / HSC', 'Diploma', 'Degree', 'Post graduate', 'Other'];

require_once __DIR__ . '/includes/header.php';
?>

<section class="mb-hero py-5">
    <div class="container">
        <div class="mb-5">
            <p class="mb-label">Careers</p>
            <h1 class="mb-h2-lg text-navy mb-2">Join the <span class="text-gradient">MarkeBran</span> Team</h1>
            <p class="text-secondary mb-0">Explore our current openings and grow your career with us.</p>
        </div>

        <?php if ($jobs): ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php foreach ($jobs as $job): ?>
                    <div class="col">
                        <div class="card h-100 rounded-4 border border-light-subtle shadow-sm p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <h6 class="text-navy fw-bold mb-0"><?= e($job['title']) ?></h6>
                                <?php if ($job['is_new']): ?>
                                    <span class="badge rounded-pill text-bg-success-subtle text-success">New</span>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <?php foreach (array_filter([$job['type'], $job['location']]) as $tag): ?>
                                    <span class="badge rounded-pill bg-light text-secondary border"><?= e($tag) ?></span>
                                <?php endforeach; ?>
                            </div>

                            <p class="text-secondary small mb-2"><?= e($job['description']) ?></p>

                            <?php if ($job['salary']): ?>
                                <p class="text-navy fw-semibold small mb-2">Salary: <?= e($job['salary']) ?></p>
                            <?php endif; ?>
                            <?php if ($job['last_date']): ?>
                                <p class="text-secondary small mb-3">Last date: <?= e(date('d M Y', strtotime($job['last_date']))) ?></p>
                            <?php endif; ?>

                            <button type="button" class="btn btn-brand px-4 py-2 mt-auto align-self-start" data-bs-toggle="modal" data-bs-target="#applyModal" data-job-id="<?= (int) $job['id'] ?>" data-job-title="<?= e($job['title']) ?>">Apply now <i class="bi bi-arrow-right ms-2"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center bg-peach rounded-4 p-5">
                <i class="bi bi-briefcase text-navy fs-1"></i>
                <h5 class="text-navy fw-bold mt-3">No openings right now</h5>
                <p class="text-secondary mb-3">Check back soon, or get in touch to know about upcoming roles.</p>
                <a href="contact.php" class="btn btn-brand px-4 py-2">Contact Us <i class="bi bi-arrow-right ms-2"></i></a>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal fade" id="applyModal" tabindex="-1" aria-labelledby="applyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold text-navy" id="applyModalLabel">Apply for this job</h5>
                    <p class="text-secondary small mb-0" id="applyJobTitle"></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <form id="applyForm" novalidate>
                    <input type="hidden" name="job_id" value="">

                    <div style="position:absolute; opacity:0; pointer-events:none; height:0; width:0; overflow:hidden;" aria-hidden="true">
                        <label for="website">Leave this field empty</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="apply_name">Full Name <span class="text-danger">*</span></label>
                            <input type="text" id="apply_name" name="name" class="form-control" maxlength="100" placeholder="Enter your name" required>
                            <div class="invalid-feedback">Please enter your name.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="apply_mobile">Mobile Number <span class="text-danger">*</span></label>
                            <input type="tel" id="apply_mobile" name="mobile" class="form-control" maxlength="10" inputmode="numeric" pattern="[6-9][0-9]{9}" placeholder="10-digit mobile number" required>
                            <div class="invalid-feedback">Enter a valid 10-digit mobile number.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="apply_email">Email Address <span class="text-secondary">(optional)</span></label>
                            <input type="email" id="apply_email" name="email" class="form-control" maxlength="150" placeholder="Enter your email address">
                            <div class="invalid-feedback">Enter a valid email address.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="apply_qualification">Qualification <span class="text-danger">*</span></label>
                            <select id="apply_qualification" name="qualification" class="form-select" required>
                                <option value="">Select qualification</option>
                                <?php foreach ($qualifications as $item): ?>
                                    <option value="<?= e($item) ?>"><?= e($item) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select your qualification.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small" for="apply_resume">Upload Resume <span class="text-danger">*</span></label>
                            <input type="file" id="apply_resume" name="resume" class="form-control" accept=".pdf,.doc,.docx" required>
                            <div class="invalid-feedback">Please upload your resume.</div>
                            <div class="form-text">PDF, DOC or DOCX. Maximum 2 MB.</div>
                        </div>

                        <div class="col-12">
                            <div id="captchaWrap" class="captcha-wrapper">
                                <div id="captchaBox"></div>
                            </div>
                        </div>

                        <div class="col-12">
                            <button type="submit" id="submitBtn" class="btn btn-brand w-100 py-2" disabled>Submit application <i class="bi bi-arrow-right ms-2"></i></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed end-0 p-3" style="top:110px; z-index:1090;">
    <div id="appToast" class="toast border-0 overflow-hidden" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fw-semibold" id="appToastMsg"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div id="appToastBar" class="bg-white opacity-75" style="height:4px;"></div>
    </div>
</div>

<style>
    @keyframes toastTimer { from { width: 100%; } to { width: 0; } }
</style>

<script>
let captchaId = null;

function fitCaptcha() {
    const wrap = document.getElementById('captchaWrap');
    const box  = document.getElementById('captchaBox');

    if (!wrap || !box || wrap.clientWidth === 0) {
        return;
    }

    const WIDTH = 304, HEIGHT = 78;
    const scale = Math.min(1, wrap.clientWidth / WIDTH);

    box.style.transform = scale < 1 ? 'scale(' + scale + ')' : '';
    wrap.style.height   = scale < 1 ? Math.ceil(HEIGHT * scale) + 'px' : '';
}

function initCaptcha() {
    if (typeof grecaptcha === 'undefined' || typeof grecaptcha.render !== 'function') {
        return;
    }

    const captchaBox = document.getElementById('captchaBox');
    const submitBtn  = document.getElementById('submitBtn');

    if (!captchaBox || !submitBtn || captchaId !== null) {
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
    const modalEl    = document.getElementById('applyModal');
    const form       = document.getElementById('applyForm');
    const jobTitleEl = document.getElementById('applyJobTitle');
    const resume     = document.getElementById('apply_resume');
    const resumeMsg  = resume.parentElement.querySelector('.invalid-feedback');
    const submitBtn  = document.getElementById('submitBtn');
    const toastEl    = document.getElementById('appToast');
    const toastMsg   = document.getElementById('appToastMsg');
    const toastBar   = document.getElementById('appToastBar');
    const toast      = new bootstrap.Toast(toastEl, { autohide: false });

    const MAX_RESUME_BYTES = 2 * 1024 * 1024;

    const fields = Array.from(form.querySelectorAll('input, select'))
        .filter((el) => el.type !== 'hidden' && el.name !== 'website');

    const checkField = (el) => {
        el.classList.toggle('is-invalid', !el.checkValidity());
    };

    const showToast = (message, ok) => {
        toastMsg.textContent = message;
        toastEl.classList.toggle('text-bg-success', ok);
        toastEl.classList.toggle('text-bg-danger', !ok);
        toast.show();
        toastBar.style.animation = 'none';
        void toastBar.offsetWidth;
        toastBar.style.animation = 'toastTimer 4s linear forwards';
    };

    toastBar.addEventListener('animationend', () => toast.hide());

    modalEl.addEventListener('show.bs.modal', (ev) => {
        const trigger = ev.relatedTarget;

        form.reset();
        fields.forEach((el) => el.classList.remove('is-invalid'));
        resume.setCustomValidity('');
        resumeMsg.textContent = 'Please upload your resume.';
        submitBtn.disabled = true;

        if (captchaId !== null && typeof grecaptcha !== 'undefined') {
            grecaptcha.reset(captchaId);
        }

        if (trigger) {
            form.elements.job_id.value = trigger.dataset.jobId;
            jobTitleEl.textContent     = trigger.dataset.jobTitle;
        }
    });

    modalEl.addEventListener('shown.bs.modal', () => {
        initCaptcha();
        fitCaptcha();
    });

    fields.forEach((el) => {
        ['input', 'change'].forEach((evt) => {
            el.addEventListener(evt, () => {
                if (el.classList.contains('is-invalid')) {
                    checkField(el);
                }
            });
        });
    });

    document.getElementById('apply_mobile').addEventListener('input', (ev) => {
        ev.target.value = ev.target.value.replace(/\D/g, '').slice(0, 10);
    });

    resume.addEventListener('change', () => {
        const file = resume.files[0];
        let message = '';

        if (file) {
            const ext = file.name.split('.').pop().toLowerCase();

            if (!['pdf', 'doc', 'docx'].includes(ext)) {
                message = 'Upload a PDF, DOC or DOCX file.';
            } else if (file.size > MAX_RESUME_BYTES) {
                message = 'File is too large. Maximum size is 2 MB.';
            }
        }

        resume.setCustomValidity(message);
        resumeMsg.textContent = message || 'Please upload your resume.';
        resume.classList.toggle('is-invalid', message !== '');
    });

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();

        fields.forEach(checkField);

        const firstInvalid = fields.find((el) => el.classList.contains('is-invalid'));

        if (firstInvalid) {
            firstInvalid.focus();
            return;
        }

        if (typeof grecaptcha === 'undefined' || captchaId === null || !grecaptcha.getResponse(captchaId)) {
            showToast('Please tick "I\'m not a robot" before submitting.', false);
            submitBtn.disabled = true;
            return;
        }

        const button = submitBtn;
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 30000);

        button.disabled = true;

        try {
            const res = await fetch('admin/operations/save-job-application.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'fetch' },
                body: new FormData(form),
                signal: controller.signal
            });
            const data = await res.json();

            if (data.ok) {
                bootstrap.Modal.getInstance(modalEl).hide();
                showToast('Application submitted successfully!', true);
            } else {
                showToast(data.error || 'Something went wrong. Please try again.', false);
            }
        } catch (err) {
            console.error('Job application request failed:', err);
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