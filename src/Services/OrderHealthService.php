<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use DateTimeImmutable;

/**
 * Bestelcontrole: spoort mogelijke problemen op in actieve bestellingen
 * (ontbrekende gegevens, verstreken afhaling, dubbele bestellingen).
 */
final class OrderHealthService
{
    private const IGNORED_STATUSES = ['cancelled', 'picked_up'];

    /**
     * @param array<int, Order> $orders
     * @return array{
     *     results: array<int, array{order: Order, status: string, messages: array<int, string>}>,
     *     counts: array{healthy: int, warning: int, problem: int},
     *     percentage: int
     * }
     */
    public function evaluate(array $orders, DateTimeImmutable $now): array
    {
        $active = array_values(array_filter(
            $orders,
            static fn (Order $o): bool => !in_array($o->status, self::IGNORED_STATUSES, true)
        ));

        $today = $now->format('Y-m-d');
        $counts = ['healthy' => 0, 'warning' => 0, 'problem' => 0];
        $results = [];

        foreach ($active as $order) {
            $errors = [];
            $warnings = [];

            if (trim($order->customerName) === '') {
                $errors[] = 'order_check.msg.name_missing';
            }

            if (trim($order->customerPhone) === '' && trim($order->customerEmail) === '') {
                $errors[] = 'order_check.msg.contact_missing';
            }
            if (trim($order->customerEmail) !== '' && filter_var($order->customerEmail, FILTER_VALIDATE_EMAIL) === false) {
                $warnings[] = 'order_check.msg.email_invalid';
            }

            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $order->pickupDate);
            $validDate = $date !== false && $date->format('Y-m-d') === $order->pickupDate;
            if (!$validDate) {
                $errors[] = 'order_check.msg.date_invalid';
            }
            if (trim($order->pickupSlot) === '') {
                $errors[] = 'order_check.msg.slot_missing';
            }

            if (count($order->items) === 0) {
                $errors[] = 'order_check.msg.no_items';
            }
            foreach ($order->items as $item) {
                if ($item->quantity <= 0) {
                    $errors[] = 'order_check.msg.bad_quantity';
                    break;
                }
            }

            if ($validDate && $order->pickupDate < $today) {
                $errors[] = 'order_check.msg.day_passed';
            }

            if (
                $validDate
                && $order->pickupDate === $today
                && preg_match('/(\d{2}:\d{2})\s*[-–]\s*(\d{2}:\d{2})/u', $order->pickupSlot, $m) === 1
            ) {
                $end = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $today . ' ' . $m[2]);
                if ($end !== false && $end->format('H:i') === $m[2] && $end < $now) {
                    $errors[] = 'order_check.msg.slot_passed';
                }
            }

            if ($validDate && trim($order->pickupSlot) !== '' && $this->hasDuplicate($order, $active)) {
                $warnings[] = 'order_check.msg.duplicate';
            }

            $status = $errors !== [] ? 'problem' : ($warnings !== [] ? 'warning' : 'healthy');
            $counts[$status]++;
            $results[] = ['order' => $order, 'status' => $status, 'messages' => array_merge($errors, $warnings)];
        }

        $priority = ['problem' => 0, 'warning' => 1, 'healthy' => 2];
        usort($results, static fn (array $a, array $b): int => $priority[$a['status']] <=> $priority[$b['status']]);

        $total = count($results);

        return [
            'results' => $results,
            'counts' => $counts,
            'percentage' => $total > 0 ? (int) round(($counts['healthy'] / $total) * 100) : 0,
        ];
    }

    /**
     * @param array<int, Order> $active
     */
    private function hasDuplicate(Order $order, array $active): bool
    {
        $phone = (string) preg_replace('/\D+/', '', $order->customerPhone);
        $email = strtolower(trim($order->customerEmail));

        foreach ($active as $other) {
            if ($other->id === $order->id) {
                continue;
            }
            $samePhone = $phone !== '' && $phone === (string) preg_replace('/\D+/', '', $other->customerPhone);
            $sameEmail = $email !== '' && $email === strtolower(trim($other->customerEmail));

            if (
                ($samePhone || $sameEmail)
                && $order->pickupDate === $other->pickupDate
                && $order->pickupSlot === $other->pickupSlot
            ) {
                return true;
            }
        }

        return false;
    }
}
