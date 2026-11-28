<?php

declare(strict_types=1);

/**
 * @var string $activeView 'editor' of 'recipients'
 * @var string $locale 'nl' of 'fr'
 * @var array<int, array{id: int, subject: string, headline: string, updated_at: string}> $drafts (editor)
 * @var array<string, string> $formDraft (editor)
 * @var ?int $editingId (editor)
 * @var ?string $formError (editor)
 * @var array<int, array{id: int, name: string, email: string, status: string, created_at: string}> $recipients (recipients)
 * @var array{total: int, subscribed: int} $recipientStats (recipients)
 * @var array{name: string, email: string} $recipientForm (recipients)
 * @var ?int $editingRecipientId (recipients)
 * @var ?string $recipientError (recipients)
 * @var callable $e
 * @var callable $t
 * @var callable $url
 * @var callable $csrfField
 */
$pageUrl = $url('/app/newsletter');
$viewUrl = static fn (string $view): string => $pageUrl . '?view=' . $view;
?>
<div class="container app-shell newsletter-page">

<div class="newsletter-newsletter">
    <header class="newsletter-intro">
        <div>
            <p class="newsletter-eyebrow"><?= $e($t($activeView === 'editor' ? 'newsletter.hero_eyebrow' : 'newsletter.manager_eyebrow')) ?></p>
            <h1><?= $e($t($activeView === 'editor' ? 'newsletter.hero_title' : 'newsletter.manager_title')) ?></h1>
            <p><?= $e($t($activeView === 'editor' ? 'newsletter.hero_description' : 'newsletter.manager_description')) ?></p>
        </div>
        <span class="newsletter-status"><?= $e($t($activeView === 'editor' ? 'newsletter.status' : 'newsletter.manager_status')) ?></span>
    </header>

    <nav class="newsletter-tabs" aria-label="<?= $e($t('newsletter.manager_nav_label')) ?>">
        <a href="<?= $e($viewUrl('editor')) ?>" <?= $activeView === 'editor' ? 'aria-current="page"' : '' ?>><?= $e($t('newsletter.editor_tab')) ?></a>
        <a href="<?= $e($viewUrl('recipients')) ?>" <?= $activeView === 'recipients' ? 'aria-current="page"' : '' ?>><?= $e($t('newsletter.recipients_tab')) ?></a>
    </nav>

    <?php if ($activeView === 'editor'): ?>
    <div class="newsletter-workspace">
        <section class="newsletter-editor card" aria-labelledby="newsletter-editor-title">
            <div class="newsletter-section-heading">
                <div>
                    <p class="newsletter-eyebrow"><?= $e($t('newsletter.new_edition')) ?></p>
                    <h2 id="newsletter-editor-title"><?= $e($t($editingId === null ? 'newsletter.editor_new' : 'newsletter.editor_edit')) ?></h2>
                </div>
                <?php if ($editingId !== null): ?>
                    <a class="newsletter-text-link" href="<?= $e($pageUrl) ?>"><?= $e($t('newsletter.new_draft')) ?></a>
                <?php endif; ?>
            </div>

            <?php if ($formError !== null): ?>
                <p class="newsletter-error" role="alert"><?= $e($formError) ?></p>
            <?php endif; ?>

            <form method="post" action="<?= $e($pageUrl) ?>" class="newsletter-form">
                <?= $csrfField() ?>
                <input type="hidden" name="action" value="save">
                <?php if ($editingId !== null): ?>
                    <input type="hidden" name="id" value="<?= $e($editingId) ?>">
                <?php endif; ?>

                <div class="newsletter-field">
                    <label class="form-label" for="newsletter-subject"><?= $e($t('newsletter.subject')) ?> <span><?= $e($t('newsletter.required')) ?></span></label>
                    <input class="form-control" id="newsletter-subject" name="subject" maxlength="150" value="<?= $e($formDraft['subject']) ?>" placeholder="<?= $e($t('newsletter.subject_placeholder')) ?>" required data-newsletter-preview="subject" data-newsletter-default="<?= $e($t('newsletter.preview_subject_default')) ?>">
                    <small class="newsletter-hint"><?= $e($t('newsletter.subject_hint')) ?></small>
                </div>

                <div class="newsletter-field">
                    <label class="form-label" for="newsletter-preheader"><?= $e($t('newsletter.preheader')) ?></label>
                    <input class="form-control" id="newsletter-preheader" name="preheader" maxlength="200" value="<?= $e($formDraft['preheader']) ?>" placeholder="<?= $e($t('newsletter.preheader_placeholder')) ?>" data-newsletter-preview="preheader" data-newsletter-default="<?= $e($t('newsletter.preview_preheader_default')) ?>">
                </div>

                <div class="newsletter-field">
                    <label class="form-label" for="newsletter-headline"><?= $e($t('newsletter.headline')) ?> <span><?= $e($t('newsletter.required')) ?></span></label>
                    <input class="form-control" id="newsletter-headline" name="headline" maxlength="120" value="<?= $e($formDraft['headline']) ?>" placeholder="<?= $e($t('newsletter.headline_placeholder')) ?>" required data-newsletter-preview="headline" data-newsletter-default="<?= $e($t('newsletter.preview_headline_default')) ?>">
                </div>

                <div class="newsletter-field">
                    <label class="form-label" for="newsletter-body"><?= $e($t('newsletter.body')) ?> <span><?= $e($t('newsletter.required')) ?></span></label>
                    <textarea class="form-textarea" id="newsletter-body" name="body" rows="8" maxlength="10000" placeholder="<?= $e($t('newsletter.body_placeholder')) ?>" required data-newsletter-preview="body" data-newsletter-default="<?= $e($t('newsletter.preview_body_default')) ?>"><?= $e($formDraft['body']) ?></textarea>
                    <small class="newsletter-hint"><span id="newsletter-body-count"><?= $e(mb_strlen($formDraft['body'], 'UTF-8')) ?></span><?= $e($t('newsletter.body_count_suffix')) ?></small>
                </div>

                <div class="newsletter-optional">
                    <p class="newsletter-optional-title"><?= $e($t('newsletter.cta_section')) ?></p>
                    <div class="newsletter-field">
                        <label class="form-label" for="newsletter-cta-label"><?= $e($t('newsletter.cta_label')) ?></label>
                        <input class="form-control" id="newsletter-cta-label" name="cta_label" maxlength="60" value="<?= $e($formDraft['cta_label']) ?>" placeholder="<?= $e($t('newsletter.cta_label_placeholder')) ?>" data-newsletter-preview="cta-label">
                    </div>
                    <div class="newsletter-field">
                        <label class="form-label" for="newsletter-cta-url"><?= $e($t('newsletter.cta_url')) ?></label>
                        <input class="form-control" id="newsletter-cta-url" name="cta_url" maxlength="2048" type="url" value="<?= $e($formDraft['cta_url']) ?>" placeholder="<?= $e($t('newsletter.cta_url_placeholder')) ?>">
                        <small class="newsletter-hint"><?= $e($t('newsletter.cta_url_hint')) ?></small>
                    </div>
                </div>

                <div class="newsletter-form-actions">
                    <button class="btn btn-primary" type="submit"><?= $e($t('newsletter.save_draft')) ?></button>
                    <button class="btn btn-secondary" type="button" aria-describedby="newsletter-publish-help" data-newsletter-alert="<?= $e($t('newsletter.publish_alert')) ?>"><?= $e($t('newsletter.publish')) ?></button>
                </div>
                <p class="newsletter-publish-help" id="newsletter-publish-help"><?= $e($t('newsletter.publish_help')) ?></p>
            </form>
        </section>

        <aside class="newsletter-preview-column" aria-labelledby="newsletter-preview-title">
            <div class="newsletter-preview-heading">
                <div>
                    <p class="newsletter-eyebrow"><?= $e($t('newsletter.preview_eyebrow')) ?></p>
                    <h2 id="newsletter-preview-title"><?= $e($t('newsletter.preview_title')) ?></h2>
                </div>
                <span class="newsletter-preview-device"><?= $e($t('newsletter.email')) ?></span>
            </div>
            <div class="newsletter-email-shell">
                <div class="newsletter-email-meta">
                    <span><?= $e($t('newsletter.subject')) ?></span>
                    <strong id="newsletter-preview-subject"><?= $formDraft['subject'] !== '' ? $e($formDraft['subject']) : $e($t('newsletter.preview_subject_default')) ?></strong>
                </div>
                <div class="newsletter-email-card">
                    <div class="newsletter-email-brand">
                        <span class="newsletter-brand-mark" aria-hidden="true">X</span>
                        <span>XOrder</span>
                        <span class="newsletter-brand-label"><?= $e($t('newsletter.email_brand_label')) ?></span>
                    </div>
                    <div class="newsletter-email-content">
                        <p class="newsletter-email-preheader" id="newsletter-preview-preheader"><?= $formDraft['preheader'] !== '' ? $e($formDraft['preheader']) : $e($t('newsletter.preview_preheader_default')) ?></p>
                        <p class="newsletter-email-kicker"><?= $e($t('newsletter.email_kicker')) ?></p>
                        <h3 id="newsletter-preview-headline"><?= $formDraft['headline'] !== '' ? $e($formDraft['headline']) : $e($t('newsletter.preview_headline_default')) ?></h3>
                        <p class="newsletter-email-body" id="newsletter-preview-body"><?= $formDraft['body'] !== '' ? $e($formDraft['body']) : $e($t('newsletter.preview_body_default')) ?></p>
                        <div class="newsletter-preview-cta-wrap" id="newsletter-preview-cta-wrap"<?= $formDraft['cta_label'] === '' ? ' hidden' : '' ?>>
                            <span class="newsletter-preview-cta" id="newsletter-preview-cta"><?= $formDraft['cta_label'] !== '' ? $e($formDraft['cta_label']) : '' ?></span>
                        </div>
                    </div>
                    <div class="newsletter-email-footer"><?= $e($t('newsletter.email_footer')) ?></div>
                </div>
                <p class="newsletter-preview-note"><?= $e($t('newsletter.preview_note')) ?></p>
            </div>
        </aside>
    </div>

    <section class="newsletter-drafts" aria-labelledby="newsletter-drafts-title">
        <div class="newsletter-section-heading">
            <div>
                <p class="newsletter-eyebrow"><?= $e($t('newsletter.drafts_eyebrow')) ?></p>
                <h2 id="newsletter-drafts-title"><?= $e($t('newsletter.drafts_title')) ?></h2>
            </div>
            <span class="newsletter-draft-count"><?= count($drafts) ?> <?= $e($t(count($drafts) === 1 ? 'newsletter.draft_count_one' : 'newsletter.draft_count_many')) ?></span>
        </div>

        <?php if ($drafts === []): ?>
            <div class="newsletter-empty card">
                <span class="newsletter-empty-icon" aria-hidden="true">✉</span>
                <h3><?= $e($t('newsletter.empty_title')) ?></h3>
                <p><?= $e($t('newsletter.empty_message')) ?></p>
            </div>
        <?php else: ?>
            <ul class="newsletter-draft-list">
                <?php foreach ($drafts as $draft): ?>
                    <?php $updatedAt = new DateTimeImmutable((string) $draft['updated_at']); ?>
                    <li class="newsletter-draft card">
                        <div class="newsletter-draft-copy">
                            <span class="newsletter-draft-tag"><?= $e($t('newsletter.draft_tag')) ?></span>
                            <h3><?= $e($draft['subject']) ?></h3>
                            <p><?= $e($draft['headline']) ?></p>
                            <small><?= $e($t('newsletter.updated_at')) ?> <?= $e($updatedAt->format($locale === 'fr' ? 'd/m/Y H:i' : 'd-m-Y H:i')) ?></small>
                        </div>
                        <div class="newsletter-draft-actions">
                            <a class="btn btn-secondary" href="<?= $e($pageUrl . '?id=' . (int) $draft['id']) ?>"><?= $e($t('newsletter.edit')) ?></a>
                            <form method="post" action="<?= $e($pageUrl) ?>" data-newsletter-confirm="<?= $e($t('newsletter.confirm_delete')) ?>">
                                <?= $csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $e($draft['id']) ?>">
                                <button class="newsletter-delete" type="submit"><?= $e($t('newsletter.delete')) ?></button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php else: ?>
    <section class="newsletter-recipient-manager">
        <div class="newsletter-recipient-toolbar">
            <div>
                <p class="newsletter-eyebrow"><?= $e($t('newsletter.list_title')) ?></p>
                <h2><?= (int) $recipientStats['total'] ?> <?= $e($t((int) $recipientStats['newsletter.total'] === 1 ? 'newsletter.recipient_count_one' : 'newsletter.recipient_count_many')) ?></h2>
                <p class="newsletter-recipient-summary"><?= (int) $recipientStats['subscribed'] ?> <?= $e($t('newsletter.active_count')) ?></p>
            </div>
        </div>

        <p class="newsletter-list-notice" role="note"><?= $e($t('newsletter.list_notice')) ?></p>
        <form method="post" action="<?= $e($viewUrl('recipients')) ?>" class="newsletter-import-form">
            <?= $csrfField() ?>
            <input type="hidden" name="action" value="import_customers">
            <button class="btn btn-outline btn-sm" type="submit"><?= $e($t('newsletter.import_customers')) ?></button>
            <small class="newsletter-hint"><?= $e($t('newsletter.import_hint')) ?></small>
        </form>

        <div class="newsletter-recipient-workspace">
            <section class="newsletter-recipient-editor card" aria-labelledby="newsletter-recipient-editor-title">
                <div class="newsletter-section-heading">
                    <div>
                        <p class="newsletter-eyebrow"><?= $e($t('newsletter.manager_eyebrow')) ?></p>
                        <h2 id="newsletter-recipient-editor-title"><?= $e($t($editingRecipientId === null ? 'newsletter.add_recipient' : 'newsletter.edit_recipient')) ?></h2>
                    </div>
                </div>

                <?php if ($recipientError !== null): ?>
                    <p class="newsletter-error" role="alert"><?= $e($recipientError) ?></p>
                <?php endif; ?>

                <form method="post" action="<?= $e($viewUrl('recipients')) ?>" class="newsletter-form">
                    <?= $csrfField() ?>
                    <input type="hidden" name="action" value="save_recipient">
                    <?php if ($editingRecipientId !== null): ?>
                        <input type="hidden" name="recipient_id" value="<?= $e($editingRecipientId) ?>">
                    <?php endif; ?>

                    <div class="newsletter-field">
                        <label class="form-label" for="newsletter-recipient-name"><?= $e($t('newsletter.name_label')) ?></label>
                        <input class="form-control" id="newsletter-recipient-name" name="recipient_name" maxlength="100" value="<?= $e($recipientForm['name']) ?>" placeholder="<?= $e($t('newsletter.name_placeholder')) ?>" required>
                    </div>
                    <div class="newsletter-field">
                        <label class="form-label" for="newsletter-recipient-email"><?= $e($t('newsletter.email_label')) ?></label>
                        <input class="form-control" id="newsletter-recipient-email" name="recipient_email" type="email" maxlength="254" value="<?= $e($recipientForm['email']) ?>" placeholder="<?= $e($t('newsletter.email_placeholder')) ?>" required>
                        <small class="newsletter-hint"><?= $e($t('newsletter.email_hint')) ?></small>
                    </div>

                    <div class="newsletter-form-actions">
                        <button class="btn btn-primary" type="submit"><?= $e($t($editingRecipientId === null ? 'newsletter.add_recipient' : 'newsletter.save_recipient')) ?></button>
                        <?php if ($editingRecipientId !== null): ?>
                            <a class="btn btn-secondary" href="<?= $e($viewUrl('recipients')) ?>"><?= $e($t('newsletter.cancel')) ?></a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="newsletter-recipient-list-panel card" aria-labelledby="newsletter-recipient-list-title">
                <div class="newsletter-section-heading">
                    <div>
                        <p class="newsletter-eyebrow"><?= $e($t('newsletter.list_title')) ?></p>
                        <h2 id="newsletter-recipient-list-title"><?= $e($t('newsletter.recipients_tab')) ?></h2>
                    </div>
                    <span class="newsletter-draft-count"><?= (int) $recipientStats['total'] ?> <?= $e($t((int) $recipientStats['newsletter.total'] === 1 ? 'newsletter.recipient_count_one' : 'newsletter.recipient_count_many')) ?></span>
                </div>

                <?php if ($recipients === []): ?>
                    <div class="newsletter-empty">
                        <span class="newsletter-empty-icon" aria-hidden="true">+</span>
                        <h3><?= $e($t('newsletter.recipients_empty_title')) ?></h3>
                        <p><?= $e($t('newsletter.recipients_empty_message')) ?></p>
                    </div>
                <?php else: ?>
                    <ul class="newsletter-recipient-list">
                        <?php foreach ($recipients as $recipient): ?>
                            <?php $isSubscribed = $recipient['status'] === 'subscribed'; ?>
                            <li class="newsletter-recipient">
                                <div class="newsletter-recipient-copy">
                                    <h3><?= $e($recipient['name']) ?></h3>
                                    <p><?= $e($recipient['email']) ?></p>
                                    <span class="newsletter-recipient-status <?= $isSubscribed ? 'newsletter-recipient-status--subscribed' : 'newsletter-recipient-status--unsubscribed' ?>">
                                        <?= $e($t($isSubscribed ? 'newsletter.status_subscribed' : 'newsletter.status_unsubscribed')) ?>
                                    </span>
                                </div>
                                <div class="newsletter-recipient-actions">
                                    <a class="newsletter-text-link" href="<?= $e($viewUrl('recipients') . '&recipient_id=' . (int) $recipient['id']) ?>"><?= $e($t('newsletter.edit_recipient')) ?></a>
                                    <form method="post" action="<?= $e($viewUrl('recipients')) ?>">
                                        <?= $csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_recipient">
                                        <input type="hidden" name="recipient_id" value="<?= $e($recipient['id']) ?>">
                                        <input type="hidden" name="next_status" value="<?= $isSubscribed ? 'unsubscribed' : 'subscribed' ?>">
                                        <button class="newsletter-text-button" type="submit"><?= $e($t($isSubscribed ? 'newsletter.unsubscribe_action' : 'newsletter.resubscribe_action')) ?></button>
                                    </form>
                                    <form method="post" action="<?= $e($viewUrl('recipients')) ?>" data-newsletter-confirm="<?= $e($t('newsletter.confirm_delete_recipient')) ?>">
                                        <?= $csrfField() ?>
                                        <input type="hidden" name="action" value="delete_recipient">
                                        <input type="hidden" name="recipient_id" value="<?= $e($recipient['id']) ?>">
                                        <button class="newsletter-delete" type="submit"><?= $e($t('newsletter.delete_recipient')) ?></button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </section>
    <?php endif; ?>
</div>
</div>
