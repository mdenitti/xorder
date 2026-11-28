<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Repositories\NewsletterRepository;
use App\Services\AuthService;

/**
 * Nieuwsbriefstudio: concepten opstellen (met voorbeeld) en mailinglijst beheren. Er wordt niets verzonden.
 */
final class NewsletterController extends BaseController
{
    private const EMPTY_DRAFT = ['subject' => '', 'preheader' => '', 'headline' => '', 'body' => '', 'cta_label' => '', 'cta_url' => ''];

    private NewsletterRepository $newsletters;

    public function __construct(App $app, AuthService $auth, NewsletterRepository $newsletters)
    {
        parent::__construct($app, $auth);
        $this->newsletters = $newsletters;
    }

    public function index(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }

        $view = $this->viewName($request);
        if ($view === 'recipients') {
            $form = ['name' => '', 'email' => ''];
            $editingId = null;
            $rawId = $request->query('recipient_id', '');
            if (is_string($rawId) && $rawId !== '') {
                $recipient = ctype_digit($rawId) ? $this->newsletters->findRecipient((int) $rawId, $user->id) : null;
                if ($recipient === null) {
                    return $this->back('error', 'newsletter.error_recipient_not_found', 'recipients');
                }
                $editingId = $recipient['id'];
                $form = ['name' => $recipient['name'], 'email' => $recipient['email']];
            }

            return $this->render($user, 'recipients', ['recipientForm' => $form, 'editingRecipientId' => $editingId, 'recipientError' => null]);
        }

        $draft = self::EMPTY_DRAFT;
        $editingId = null;
        $rawId = $request->query('id', '');
        if (is_string($rawId) && $rawId !== '') {
            $found = ctype_digit($rawId) ? $this->newsletters->findDraft((int) $rawId, $user->id) : null;
            if ($found === null) {
                return $this->back('error', ctype_digit($rawId) ? 'newsletter.not_found' : 'newsletter.error_edit', 'editor');
            }
            $editingId = $found['id'];
            $draft = array_intersect_key($found, self::EMPTY_DRAFT);
        }

        return $this->render($user, 'editor', ['formDraft' => $draft, 'editingId' => $editingId, 'formError' => null]);
    }

    public function action(Request $request): Response
    {
        $user = $this->requireUser($request);
        if ($user instanceof Response) {
            return $user;
        }
        if (($csrfError = $this->verifyCsrf($request, '/app/newsletter')) !== null) {
            return $csrfError;
        }

        $action = $request->post('action', '');
        $action = is_string($action) ? $action : '';
        $id = $this->postId($request, 'id');
        $recipientId = $this->postId($request, 'recipient_id');

        switch ($action) {
            case 'save':
                return $this->saveDraft($request, $user, $id);

            case 'delete':
                $ok = $id !== null && $this->newsletters->deleteDraft($id, $user->id);

                return $this->back($ok ? 'success' : 'error', $ok ? 'newsletter.deleted' : 'newsletter.not_found', 'editor');

            case 'save_recipient':
                return $this->saveRecipient($request, $user, $recipientId);

            case 'toggle_recipient':
                $status = $request->post('next_status');
                if (!is_string($status) || !in_array($status, ['subscribed', 'unsubscribed'], true)) {
                    return $this->back('error', 'newsletter.error_recipient_status', 'recipients');
                }
                $ok = $recipientId !== null && $this->newsletters->setRecipientStatus($recipientId, $user->id, $status);

                return $this->back($ok ? 'success' : 'error', $ok ? 'newsletter.recipient_status_updated' : 'newsletter.error_recipient_not_found', 'recipients');

            case 'delete_recipient':
                $ok = $recipientId !== null && $this->newsletters->deleteRecipient($recipientId, $user->id);

                return $this->back($ok ? 'success' : 'error', $ok ? 'newsletter.recipient_deleted' : 'newsletter.error_recipient_not_found', 'recipients');

            case 'import_customers':
                $added = $this->newsletters->importCustomers($user->id);
                $this->app->session->flash(
                    $added > 0 ? 'success' : 'info',
                    $added === 0
                        ? $this->app->i18n->t('newsletter.import_none')
                        : ($added === 1 ? $this->app->i18n->t('newsletter.import_one') : $this->app->i18n->t('newsletter.import_many', ['n' => $added]))
                );

                return Response::redirect($request->url('/app/newsletter') . '?view=recipients');
        }

        return $this->back('error', 'newsletter.unknown_action', $this->viewName($request));
    }

    private function saveDraft(Request $request, User $user, ?int $id): Response
    {
        $rawId = $request->post('id', '');
        if ($id === null && (!is_string($rawId) || trim($rawId) !== '')) {
            // Er werd een (ongeldig) id meegestuurd
            return $this->render($user, 'editor', [
                'formDraft' => self::EMPTY_DRAFT, 'editingId' => null, 'formError' => $this->app->i18n->t('newsletter.error_edit'),
            ]);
        }
        if ($id !== null && $this->newsletters->findDraft($id, $user->id) === null) {
            return $this->back('error', 'newsletter.not_found', 'editor');
        }

        $input = [];
        foreach (array_keys(self::EMPTY_DRAFT) as $field) {
            $input[$field] = $request->post($field, '');
        }
        $result = NewsletterRepository::validateDraft($input);
        if (!$result['ok']) {
            return $this->render($user, 'editor', [
                'formDraft' => $result['data'], 'editingId' => $id, 'formError' => $this->app->i18n->t($result['error']),
            ], 422);
        }

        $savedId = $this->newsletters->saveDraft($user->id, $id, $result['data']);
        $this->app->session->flash('success', $this->app->i18n->t('newsletter.saved'));

        return Response::redirect($request->url('/app/newsletter') . '?id=' . $savedId);
    }

    private function saveRecipient(Request $request, User $user, ?int $recipientId): Response
    {
        $name = $request->post('recipient_name', '');
        $email = $request->post('recipient_email', '');
        $form = ['name' => is_string($name) ? trim($name) : '', 'email' => is_string($email) ? mb_strtolower(trim($email)) : ''];

        $error = null;
        if (!is_string($name) || !is_string($email)) {
            $error = 'newsletter.error_recipient_type';
        } else {
            $check = NewsletterRepository::validateRecipient($name, $email);
            $error = $check['ok'] ? null : $check['error'];
        }

        if ($error === null && $recipientId !== null) {
            $result = $this->newsletters->updateRecipient($recipientId, $user->id, $form['name'], $form['email']);
            if ($result === 'not_found') {
                return $this->back('error', 'newsletter.error_recipient_not_found', 'recipients');
            }
            $error = $result === 'duplicate' ? 'newsletter.error_recipient_duplicate' : null;
            if ($error === null) {
                return $this->back('success', 'newsletter.recipient_saved', 'recipients');
            }
        } elseif ($error === null) {
            $error = $this->newsletters->addRecipient($user->id, $form['name'], $form['email']) === 'duplicate'
                ? 'newsletter.error_recipient_duplicate'
                : null;
            if ($error === null) {
                return $this->back('success', 'newsletter.recipient_added', 'recipients');
            }
        }

        return $this->render($user, 'recipients', [
            'recipientForm' => $form, 'editingRecipientId' => $recipientId, 'recipientError' => $this->app->i18n->t((string) $error),
        ], 422);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function render(User $user, string $view, array $extra, int $status = 200): Response
    {
        $t = $this->app->i18n;
        $data = array_merge([
            'pageTitle' => $t->t($view === 'editor' ? 'newsletter.hero_title' : 'newsletter.manager_title'),
            'user' => $user,
            'activeView' => $view,
            'locale' => $t->locale() === 'fr' ? 'fr' : 'nl',
            'pageStyles' => ['newsletter.css'],
            'pageScripts' => ['newsletter.js'],
        ], $extra);

        if ($view === 'recipients') {
            $data['recipients'] = $this->newsletters->recipients($user->id);
            $data['recipientStats'] = $this->newsletters->recipientStats($user->id);
        } else {
            $data['drafts'] = $this->newsletters->drafts($user->id);
        }

        $html = $this->app->view->render('app/newsletter', $data);

        return new Response($html, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function back(string $type, string $messageKey, string $view): Response
    {
        $this->app->session->flash($type, $this->app->i18n->t($messageKey));
        $path = $this->app->request->url('/app/newsletter') . ($view === 'recipients' ? '?view=recipients' : '');

        return Response::redirect($path);
    }

    private function viewName(Request $request): string
    {
        return $request->query('view') === 'recipients' ? 'recipients' : 'editor';
    }

    private function postId(Request $request, string $field): ?int
    {
        $value = $request->post($field, '');
        if (!is_string($value) || !ctype_digit(trim($value)) || (int) trim($value) < 1) {
            return null;
        }

        return (int) trim($value);
    }
}
