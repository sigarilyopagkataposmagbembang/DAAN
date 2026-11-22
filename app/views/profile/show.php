<?php
$profileUser = $profileData['user'];
$learningSummary = $profileData['learning_summary'];
$notificationPreferences = $profileData['notification_preferences'];
$isActive = in_array($profileUser['is_active'], [true, 1, '1', 't', 'true'], true);
$emailVerified = $profileUser['email_verified_at'] !== null;
$createdDate = (new DateTimeImmutable((string) $profileUser['created_at']))->format('F j, Y');
$latestExam = $learningSummary['latest_practice_exam'];
?>
<div class="daan-profile-content daan-stack">
    <section class="daan-card daan-profile-overview" aria-labelledby="profile-overview-heading">
        <div class="daan-profile-avatar" role="img" aria-label="Default profile picture">
            <i data-lucide="user-round" aria-hidden="true"></i>
        </div>
        <div class="daan-profile-overview-content">
            <div class="daan-profile-title-row">
                <div>
                    <h2 id="profile-overview-heading" class="mb-1 text-xl font-semibold text-daan-ink"><?= e($profileUser['name']) ?></h2>
                    <p class="mb-0 text-sm text-daan-text-secondary"><?= e($profileUser['email']) ?></p>
                </div>
                <span class="daan-badge <?= $isActive ? 'daan-badge-success' : 'daan-badge-danger' ?>">
                    <?= $isActive ? 'Active account' : 'Inactive account' ?>
                </span>
            </div>
            <dl class="daan-profile-meta">
                <div>
                    <dt>Driver classification</dt>
                    <dd><?= e($profileUser['classification_name'] ?? 'Not selected') ?></dd>
                </div>
                <div>
                    <dt>Email status</dt>
                    <dd><span class="daan-badge <?= $emailVerified ? 'daan-badge-success' : 'daan-badge-warning' ?>"><?= $emailVerified ? 'Verified' : 'Not verified' ?></span></dd>
                </div>
                <div>
                    <dt>Account created</dt>
                    <dd><?= e($createdDate) ?></dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="daan-card" aria-labelledby="personal-information-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="personal-information-heading" class="daan-heading-subsection mb-1">Personal information</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Update the personal details associated with your account.</p>
            </div>
        </div>
        <form class="daan-profile-form" action="/profile" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="intent" value="update_personal">
            <div class="daan-profile-form-grid">
                <div>
                    <label class="form-label" for="first_name">First name</label>
                    <input class="form-control" id="first_name" name="first_name" type="text" autocomplete="given-name" maxlength="120" value="<?= e($profileUser['first_name'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="middle_name">Middle name <span class="daan-label-optional">Optional</span></label>
                    <input class="form-control" id="middle_name" name="middle_name" type="text" autocomplete="additional-name" maxlength="120" value="<?= e($profileUser['middle_name'] ?? '') ?>">
                </div>
                <div>
                    <label class="form-label" for="last_name">Last name</label>
                    <input class="form-control" id="last_name" name="last_name" type="text" autocomplete="family-name" maxlength="120" value="<?= e($profileUser['last_name'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="phone">Contact number <span class="daan-label-optional">Optional</span></label>
                    <input class="form-control" id="phone" name="phone" type="tel" autocomplete="tel" maxlength="32" value="<?= e($profileUser['phone'] ?? '') ?>">
                </div>
                <div>
                    <label class="form-label" for="birth_date">Birthdate <span class="daan-label-optional">Optional</span></label>
                    <input class="form-control" id="birth_date" name="birth_date" type="date" autocomplete="bday" value="<?= e($profileUser['birth_date'] ?? '') ?>">
                </div>
                <div class="daan-form-grid-full">
                    <label class="form-label" for="address">Address <span class="daan-label-optional">Optional</span></label>
                    <textarea class="form-control daan-textarea" id="address" name="address" autocomplete="street-address" maxlength="1000" rows="3"><?= e($profileUser['address'] ?? '') ?></textarea>
                </div>
            </div>
            <button class="daan-button daan-button-primary" type="submit">Save personal information</button>
        </form>

        <div class="daan-profile-divider"></div>
        <div class="daan-profile-section-heading">
            <div>
                <h3 class="mb-1 text-base font-semibold text-daan-ink">Change email address</h3>
                <p class="mb-0 text-sm text-daan-text-secondary">Your current email remains active until you verify the new address.</p>
            </div>
        </div>
        <?php if (!empty($profileUser['pending_email'])): ?>
            <p class="daan-alert daan-alert-info mt-4" role="status">Verification is pending for <?= e($profileUser['pending_email']) ?>. Check that inbox for the confirmation link.</p>
        <?php endif; ?>
        <form class="daan-profile-form daan-email-change-form mt-4" action="/profile" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="intent" value="request_email_change">
            <div>
                <label class="form-label" for="current_email">Current email</label>
                <input class="form-control" id="current_email" type="email" value="<?= e($profileUser['email']) ?>" readonly>
            </div>
            <div>
                <label class="form-label" for="new_email">New email</label>
                <input class="form-control" id="new_email" name="new_email" type="email" autocomplete="email" maxlength="254" required>
            </div>
            <div>
                <label class="form-label" for="email_current_password">Confirm with your current password</label>
                <input class="form-control" id="email_current_password" name="current_password" type="password" autocomplete="current-password" maxlength="4096" required>
            </div>
            <button class="daan-button daan-button-secondary" type="submit">Send verification link</button>
        </form>
    </section>

    <section class="daan-card" aria-labelledby="driver-information-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="driver-information-heading" class="daan-heading-subsection mb-1">Driver information</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Driver classification is separate from your DAAN account role.</p>
            </div>
        </div>
        <form class="daan-profile-form" action="/profile" method="post" data-confirm-classification data-current-classification="<?= e($profileUser['classification_code'] ?? '') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="intent" value="update_driver">
            <div class="daan-profile-form-grid">
                <div>
                    <label class="form-label" for="classification_code">Driver classification</label>
                    <select class="form-select" id="classification_code" name="classification_code">
                        <option value="">Not selected</option>
                        <?php foreach ($profileData['classifications'] as $classification): ?>
                            <option value="<?= e($classification['code']) ?>" <?= ($profileUser['classification_code'] ?? '') === $classification['code'] ? 'selected' : '' ?>><?= e($classification['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="license_number">License number <span class="daan-label-optional">Optional</span></label>
                    <input class="form-control" id="license_number" name="license_number" type="text" maxlength="40" value="<?= e($profileUser['license_number'] ?? '') ?>">
                </div>
                <div>
                    <label class="form-label" for="license_expiry_date">License expiry date <span class="daan-label-optional">Optional</span></label>
                    <input class="form-control" id="license_expiry_date" name="license_expiry_date" type="date" value="<?= e($profileUser['license_expiry_date'] ?? '') ?>">
                </div>
            </div>
            <button class="daan-button daan-button-primary" type="submit">Save driver information</button>
        </form>
    </section>

    <section class="daan-card" aria-labelledby="learning-summary-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="learning-summary-heading" class="daan-heading-subsection mb-1">Learning summary</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Based on your saved course enrollments and assessment attempts.</p>
            </div>
        </div>
        <div class="daan-profile-summary-grid mt-5">
            <article class="daan-summary-card">
                <span class="daan-summary-label">Enrolled courses</span>
                <strong class="daan-summary-value"><?= e($learningSummary['enrolled_courses']) ?></strong>
            </article>
            <article class="daan-summary-card">
                <span class="daan-summary-label">Completed courses</span>
                <strong class="daan-summary-value"><?= e($learningSummary['completed_courses']) ?></strong>
            </article>
            <article class="daan-summary-card daan-summary-card-unavailable">
                <span class="daan-summary-label">Completed lessons</span>
                <strong class="daan-summary-value" aria-label="Not available">&mdash;</strong>
                <span class="daan-summary-note">See lesson progress on <a class="daan-text-link" href="/my-courses">My Courses</a>.</span>
            </article>
            <article class="daan-summary-card">
                <span class="daan-summary-label">Practice examinations taken</span>
                <strong class="daan-summary-value"><?= e($learningSummary['practice_examinations_taken']) ?></strong>
            </article>
            <article class="daan-summary-card daan-summary-card-wide">
                <span class="daan-summary-label">Latest practice examination score</span>
                <?php if (is_array($latestExam)): ?>
                    <strong class="daan-summary-value"><?= e(rtrim(rtrim(number_format((float) $latestExam['score'], 2, '.', ''), '0'), '.')) ?>%</strong>
                    <span class="daan-summary-note"><?= e($latestExam['title']) ?> &middot; <?= e((new DateTimeImmutable((string) $latestExam['submitted_at']))->format('M j, Y')) ?></span>
                <?php else: ?>
                    <strong class="daan-summary-value" aria-label="No graded examinations">&mdash;</strong>
                    <span class="daan-summary-note">No graded practice examination is recorded yet.</span>
                <?php endif; ?>
            </article>
        </div>
    </section>

    <section class="daan-card" aria-labelledby="notification-preferences-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="notification-preferences-heading" class="daan-heading-subsection mb-1">Notification preferences</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Choose which platform updates you want to receive.</p>
            </div>
        </div>
        <form class="daan-profile-form mt-4" action="/profile" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="intent" value="update_notifications">
            <div class="daan-preference-list">
                <?php foreach ([
                    'course_announcements' => 'Course announcements',
                    'new_learning_materials' => 'New learning materials',
                    'examination_reminders' => 'Examination reminders',
                    'platform_announcements' => 'Platform announcements',
                ] as $key => $label): ?>
                    <label class="daan-preference-row" for="<?= e($key) ?>">
                        <span><?= e($label) ?></span>
                        <span class="daan-toggle-control">
                            <input type="hidden" name="<?= e($key) ?>" value="0">
                            <input id="<?= e($key) ?>" name="<?= e($key) ?>" type="checkbox" value="1" <?= $notificationPreferences[$key] ? 'checked' : '' ?>>
                            <span class="daan-toggle-track" aria-hidden="true"></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <button class="daan-button daan-button-primary" type="submit">Save notification preferences</button>
        </form>
    </section>

    <section class="daan-card" aria-labelledby="account-security-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="account-security-heading" class="daan-heading-subsection mb-1">Account security</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Choose a unique password that is at least 10 characters long.</p>
            </div>
        </div>
        <form class="daan-profile-form daan-password-form mt-4" action="/profile" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="intent" value="change_password">
            <div>
                <label class="form-label" for="password_current">Current password</label>
                <input class="form-control" id="password_current" name="current_password" type="password" autocomplete="current-password" maxlength="4096" required>
            </div>
            <div>
                <label class="form-label" for="password_new">New password</label>
                <input class="form-control" id="password_new" name="new_password" type="password" autocomplete="new-password" minlength="10" maxlength="4096" required>
            </div>
            <div>
                <label class="form-label" for="password_confirm">Confirm new password</label>
                <input class="form-control" id="password_confirm" name="confirm_password" type="password" autocomplete="new-password" minlength="10" maxlength="4096" required>
            </div>
            <button class="daan-button daan-button-secondary" type="submit">Change password</button>
        </form>
    </section>
</div>
