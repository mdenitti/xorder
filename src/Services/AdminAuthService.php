<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Session;

/**
 * Separate authentication service for the /admin backoffice.
 * Decoupled from merchant accounts so admins never pollute registration metrics.
 */
final class AdminAuthService
{
    private Config $config;
    private Session $session;

    public function __construct(Config $config, Session $session)
    {
        $this->config = $config;
        $this->session = $session;
    }

    public function isConfigured(): bool
    {
        return $this->configuredEmail() !== '' && $this->configuredHash() !== '';
    }

    public function currentAdminEmail(): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $email = $this->session->adminEmail();
        if ($email === null) {
            return null;
        }

        if (!hash_equals(strtolower($this->configuredEmail()), strtolower($email))) {
            $this->session->clearAdmin();
            return null;
        }

        return $email;
    }

    public function isAuthenticated(): bool
    {
        return $this->currentAdminEmail() !== null;
    }

    public function attemptLogin(string $email, string $password): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        $normalized = strtolower(trim($email));
        $expected = strtolower($this->configuredEmail());
        $emailMatch = hash_equals($expected, $normalized);
        $passwordMatch = password_verify($password, $this->configuredHash());

        if (!$emailMatch || !$passwordMatch) {
            return false;
        }

        $this->session->setAdminEmail($this->configuredEmail());

        return true;
    }

    public function logout(): void
    {
        $wasImpersonating = $this->session->isAdminImpersonating();
        $this->session->clearAdmin();
        if ($wasImpersonating) {
            $this->session->clearUser();
        }
    }

    public function impersonateUser(int $userId): void
    {
        if (!$this->isAuthenticated()) {
            return;
        }

        $this->session->setUserId($userId);
        $this->session->setAdminImpersonating(true);
    }

    public function stopImpersonation(): void
    {
        $this->session->clearUser();
    }

    private function configuredEmail(): string
    {
        return trim((string) $this->config->get('admin.email', ''));
    }

    private function configuredHash(): string
    {
        return trim((string) $this->config->get('admin.password_hash', ''));
    }
}
