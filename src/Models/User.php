<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Authenticated caterer/merchant account entity.
 */
final class User
{
    public int $id;
    public string $businessName;
    public string $sector;
    public string $email;
    public string $passwordHash;
    public string $locale;

    /** @var array<int, string> */
    public array $pickupDates;

    /** @var array<int, string> */
    public array $timeSlots;

    public bool $isFoundingUser;
    public bool $hasDemoData;
    public bool $isActive;
    public string $adminNotes;
    public ?string $lastLoginAt;
    public ?string $lastBackupAt;
    public ?string $onboardingTour;
    public ?int $onboardingLastStep;
    public ?string $onboardingCompletedAt;
    public ?string $onboardingDismissedAt;
    public string $createdAt;
    public string $updatedAt;

    /**
     * @param array<int, string> $pickupDates
     * @param array<int, string> $timeSlots
     */
    public function __construct(
        int $id,
        string $businessName,
        string $sector,
        string $email,
        string $passwordHash,
        string $locale,
        array $pickupDates,
        array $timeSlots,
        bool $isFoundingUser,
        bool $hasDemoData,
        ?string $lastBackupAt,
        string $createdAt,
        string $updatedAt,
        bool $isActive = true,
        string $adminNotes = '',
        ?string $lastLoginAt = null,
        ?string $onboardingTour = null,
        ?int $onboardingLastStep = null,
        ?string $onboardingCompletedAt = null,
        ?string $onboardingDismissedAt = null
    ) {
        $this->id = $id;
        $this->businessName = $businessName;
        $this->sector = $sector;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->locale = $locale;
        $this->pickupDates = $pickupDates;
        $this->timeSlots = $timeSlots;
        $this->isFoundingUser = $isFoundingUser;
        $this->hasDemoData = $hasDemoData;
        $this->isActive = $isActive;
        $this->adminNotes = $adminNotes;
        $this->lastLoginAt = $lastLoginAt;
        $this->lastBackupAt = $lastBackupAt;
        $this->onboardingTour = $onboardingTour;
        $this->onboardingLastStep = $onboardingLastStep;
        $this->onboardingCompletedAt = $onboardingCompletedAt;
        $this->onboardingDismissedAt = $onboardingDismissedAt;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        $dates = json_decode((string) ($row['pickup_dates_json'] ?? '[]'), true);
        $slots = json_decode((string) ($row['time_slots_json'] ?? '[]'), true);
        $rawLastStep = $row['onboarding_last_step'] ?? null;

        return new self(
            (int) $row['id'],
            (string) $row['business_name'],
            (string) ($row['sector'] ?? 'traiteur'),
            (string) $row['email'],
            (string) $row['password_hash'],
            (string) ($row['locale'] ?? 'nl'),
            is_array($dates) ? array_values(array_map('strval', $dates)) : [],
            is_array($slots) ? array_values(array_map('strval', $slots)) : [],
            (bool) ($row['is_founding_user'] ?? true),
            (bool) ($row['has_demo_data'] ?? false),
            isset($row['last_backup_at']) && $row['last_backup_at'] !== '' ? (string) $row['last_backup_at'] : null,
            (string) $row['created_at'],
            (string) $row['updated_at'],
            array_key_exists('is_active', $row) ? (bool) ((int) $row['is_active']) : true,
            (string) ($row['admin_notes'] ?? ''),
            isset($row['last_login_at']) && $row['last_login_at'] !== '' ? (string) $row['last_login_at'] : null,
            isset($row['onboarding_tour']) && $row['onboarding_tour'] !== '' ? (string) $row['onboarding_tour'] : null,
            $rawLastStep !== null && $rawLastStep !== '' ? (int) $rawLastStep : null,
            isset($row['onboarding_completed_at']) && $row['onboarding_completed_at'] !== '' ? (string) $row['onboarding_completed_at'] : null,
            isset($row['onboarding_dismissed_at']) && $row['onboarding_dismissed_at'] !== '' ? (string) $row['onboarding_dismissed_at'] : null
        );
    }
}
