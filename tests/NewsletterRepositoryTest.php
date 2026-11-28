<?php

declare(strict_types=1);

use App\Core\Database;
use App\Repositories\CustomerRepository;
use App\Repositories\NewsletterRepository;

function draftData(array $o = []): array
{
    return array_merge(['subject' => 'Kerst', 'preheader' => '', 'headline' => 'Feest', 'body' => 'Tekst', 'cta_label' => '', 'cta_url' => ''], $o);
}

test('newsletter_validate_draft_rules', function (Database $db): void {
    assertSame(true, NewsletterRepository::validateDraft(draftData())['ok']);
    foreach (['subject', 'headline', 'body'] as $field) {
        assertSame('newsletter.error_required', NewsletterRepository::validateDraft(draftData([$field => '  ']))['error'], $field);
    }
    assertSame('newsletter.error_too_long', NewsletterRepository::validateDraft(draftData(['subject' => str_repeat('a', 151)]))['error']);
    assertSame('newsletter.error_too_long', NewsletterRepository::validateDraft(draftData(['body' => str_repeat('a', 10001)]))['error']);
    assertSame('newsletter.error_cta_pair', NewsletterRepository::validateDraft(draftData(['cta_label' => 'Klik']))['error']);
    assertSame('newsletter.error_cta_pair', NewsletterRepository::validateDraft(draftData(['cta_url' => 'https://a.be']))['error']);
    foreach (['javascript:alert(1)', 'ftp://a.be/x', 'data:text/html,x', 'a.be', 'http://'] as $bad) {
        assertSame('newsletter.error_cta_url', NewsletterRepository::validateDraft(draftData(['cta_label' => 'Klik', 'cta_url' => $bad]))['error'], $bad);
    }
    assertSame(true, NewsletterRepository::validateDraft(draftData(['cta_label' => 'Klik', 'cta_url' => 'HTTPS://voorbeeld.be/menu?a=1']))['ok']);
    assertSame('Kerst', NewsletterRepository::validateDraft(draftData(['subject' => '  Kerst  ']))['data']['subject']);
});

test('newsletter_draft_crud_is_tenant_scoped_and_sorted', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new NewsletterRepository($db);
    $a = $repo->saveDraft($u1, null, draftData(['subject' => 'A']));
    $b = $repo->saveDraft($u1, null, draftData(['subject' => 'B']));
    $db->execute('UPDATE newsletters SET updated_at = ? WHERE id = ?', ['2020-01-01 00:00:00', $a]);

    assertSame(['B', 'A'], array_column($repo->drafts($u1), 'subject'));
    assertSame(0, $repo->saveDraft($u2, $a, draftData(['subject' => 'Gekaapt'])));
    assertSame(null, $repo->findDraft($a, $u2));
    assertSame(false, $repo->deleteDraft($a, $u2));
    assertSame($a, $repo->saveDraft($u1, $a, draftData(['subject' => 'A2', 'cta_label' => 'Klik', 'cta_url' => 'https://x.be'])));
    assertSame(['A2', 'Klik'], [$repo->findDraft($a, $u1)['subject'], $repo->findDraft($a, $u1)['cta_label']]);
    assertSame(true, $repo->deleteDraft($b, $u1));
    assertSame(1, count($repo->drafts($u1)));
    assertSame([], $repo->drafts($u2));
});

test('newsletter_validate_recipient_lowercases_and_checks', function (Database $db): void {
    $ok = NewsletterRepository::validateRecipient(' Alex ', ' ALEX@Example.BE ');
    assertSame([true, 'alex@example.be', 'Alex'], [$ok['ok'], $ok['data']['email'], $ok['data']['name']]);
    assertSame('newsletter.error_recipient_required', NewsletterRepository::validateRecipient('', 'a@b.be')['error']);
    assertSame('newsletter.error_recipient_required', NewsletterRepository::validateRecipient('A', '')['error']);
    assertSame('newsletter.error_recipient_name_length', NewsletterRepository::validateRecipient(str_repeat('a', 101), 'a@b.be')['error']);
    assertSame('newsletter.error_recipient_email', NewsletterRepository::validateRecipient('A', 'geen-email')['error']);
    assertSame('newsletter.error_recipient_email', NewsletterRepository::validateRecipient('A', str_repeat('a', 250) . '@b.be')['error']);
});

test('newsletter_duplicate_email_rejected_case_insensitive_per_tenant', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new NewsletterRepository($db);

    assertSame('ok', $repo->addRecipient($u1, 'Alex', 'Alex@Example.be'));
    assertSame('duplicate', $repo->addRecipient($u1, 'Alex 2', 'alex@example.BE'));
    assertSame('ok', $repo->addRecipient($u2, 'Alex', 'alex@example.be'));
    assertSame(1, count($repo->recipients($u1)));
});

test('newsletter_update_recipient_handles_duplicate_not_found_and_tenant', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new NewsletterRepository($db);
    $repo->addRecipient($u1, 'A', 'a@x.be');
    $repo->addRecipient($u1, 'B', 'b@x.be');
    $ids = array_column($repo->recipients($u1), 'id', 'email');

    assertSame('duplicate', $repo->updateRecipient($ids['b@x.be'], $u1, 'B', 'a@x.be'));
    assertSame('ok', $repo->updateRecipient($ids['b@x.be'], $u1, 'B2', 'b@x.be'));
    assertSame('not_found', $repo->updateRecipient($ids['b@x.be'], $u2, 'Gekaapt', 'z@x.be'));
    assertSame('not_found', $repo->updateRecipient(999999, $u1, 'X', 'x@x.be'));
    assertSame(['A', 'B2'], array_column($repo->recipients($u1), 'name'));
});

test('newsletter_toggle_delete_and_stats_are_tenant_scoped', function (Database $db): void {
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    $repo = new NewsletterRepository($db);
    $repo->addRecipient($u1, 'A', 'a@x.be');
    $repo->addRecipient($u1, 'B', 'b@x.be');
    $id = (int) $repo->recipients($u1)[0]['id'];

    assertSame(false, $repo->setRecipientStatus($id, $u2, 'unsubscribed'));
    assertSame(false, $repo->setRecipientStatus($id, $u1, 'onzin'));
    assertSame(true, $repo->setRecipientStatus($id, $u1, 'unsubscribed'));
    assertSame(['total' => 2, 'subscribed' => 1], $repo->recipientStats($u1));
    assertSame(['total' => 0, 'subscribed' => 0], $repo->recipientStats($u2));
    assertSame(false, $repo->deleteRecipient($id, $u2));
    assertSame(true, $repo->deleteRecipient($id, $u1));
    assertSame(1, $repo->recipientStats($u1)['total']);
});

test('newsletter_import_customers_skips_existing_blank_and_invalid', function (Database $db): void {
    $uid = makeUser($db);
    $customers = new CustomerRepository($db);
    $customers->create($uid, ['name' => 'Anna', 'email' => 'anna@x.be']);
    $customers->create($uid, ['name' => 'Bert', 'email' => '']);
    $customers->create($uid, ['name' => 'Cleo', 'email' => 'geen-email']);
    $customers->create($uid, ['name' => 'Dirk', 'email' => 'DIRK@x.be']);
    $customers->create($uid, ['name' => 'Dirk dubbel', 'email' => 'dirk@x.be']);
    $repo = new NewsletterRepository($db);
    $repo->addRecipient($uid, 'Anna oud', 'anna@x.be');
    $annaId = (int) $repo->recipients($uid)[0]['id'];
    $repo->setRecipientStatus($annaId, $uid, 'unsubscribed');

    assertSame(1, $repo->importCustomers($uid));
    assertSame(0, $repo->importCustomers($uid));
    $byEmail = array_column($repo->recipients($uid), 'status', 'email');
    assertSame(['anna@x.be' => 'unsubscribed', 'dirk@x.be' => 'subscribed'], $byEmail);
});

test('newsletter_setting_the_current_status_again_still_succeeds', function (Database $db): void {
    $uid = makeUser($db);
    $repo = new NewsletterRepository($db);
    $repo->addRecipient($uid, 'A', 'a@x.be');
    $id = (int) $repo->recipients($uid)[0]['id'];

    assertSame(true, $repo->setRecipientStatus($id, $uid, 'subscribed'));
}
);
