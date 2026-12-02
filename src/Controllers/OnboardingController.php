<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\OnboardingTourService;

/**
 * Persists a merchant user's onboarding tour progress, completion, and dismissal.
 * The server decides which tour applies; the client only sends the step index.
 */
final class OnboardingController extends BaseController
{
    private UserRepository $users;
    private OnboardingTourService $tours;

    public function __construct(
        App $app,
        AuthService $auth,
        UserRepository $users,
        OnboardingTourService $tours
    ) {
        parent::__construct($app, $auth);
        $this->users = $users;
        $this->tours = $tours;
    }

    public function state(Request $request): Response
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return Response::json(['error' => 'Unauthenticated'], 401);
        }

        return Response::json($this->tours->state($user));
    }

    public function progress(Request $request): Response
    {
        $guard = $this->guardMutation($request);
        if ($guard instanceof Response) {
            return $guard;
        }
        [$user, $key] = $guard;

        $rawStep = $request->post('step');
        if ($rawStep === null || (!is_int($rawStep) && !preg_match('/^-?\d+$/', (string) $rawStep))) {
            return Response::json(['error' => 'Invalid step'], 422);
        }

        $total = $this->tours->totalSteps($key, $user);
        if ($total <= 0) {
            return Response::json(['error' => 'Tour not found'], 404);
        }

        $step = max(0, min($total - 1, (int) $rawStep));
        $this->users->saveOnboardingProgress($user->id, $key, $step);

        return Response::json(['success' => true, 'step' => $step]);
    }

    public function complete(Request $request): Response
    {
        $guard = $this->guardMutation($request);
        if ($guard instanceof Response) {
            return $guard;
        }
        [$user, $key] = $guard;

        $total = $this->tours->totalSteps($key, $user);
        if ($total <= 0) {
            return Response::json(['error' => 'Tour not found'], 404);
        }

        $this->users->markOnboardingCompleted($user->id, $key, $total - 1);

        return Response::json(['success' => true]);
    }

    public function dismiss(Request $request): Response
    {
        $guard = $this->guardMutation($request);
        if ($guard instanceof Response) {
            return $guard;
        }
        [$user] = $guard;

        $this->users->markOnboardingDismissed($user->id);

        return Response::json(['success' => true]);
    }

    /**
     * @return Response|array{0: User, 1: string}
     */
    private function guardMutation(Request $request): Response|array
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return Response::json(['error' => 'Unauthenticated'], 401);
        }

        if ($this->tours->isPreviewing()) {
            return Response::json(['error' => 'Preview mode'], 403);
        }

        $token = $request->header('X-CSRF-TOKEN');
        if ($token === '') {
            $postToken = $request->post('_csrf');
            $token = is_string($postToken) ? $postToken : '';
        }
        if (!$this->app->csrf->verify($token)) {
            return Response::json(['error' => 'Invalid CSRF token'], 403);
        }

        $key = $this->tours->tourKeyFor($user);
        if ($key === null) {
            return Response::json(['error' => 'Tour not found'], 404);
        }

        return [$user, $key];
    }
}
