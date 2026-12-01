<?php

namespace App\Support;

use App\Models\InventoryItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Expiry and low-supply alerting for laboratory inventory.
 *
 * Alerts are fanned out to admins and laboratory personnel only - the same
 * audience that can see the Laboratory Inventory section - and each item/alert
 * pair stays quiet for a window after it is announced, so the scheduled scan
 * does not fill the bell with the same expired item every day.
 */
class InventoryAlerts
{
    /** How long an item/alert pair stays quiet after being announced. */
    private const QUIET_HOURS = 20;

    /** Roles allowed to see inventory alerts. */
    private const RECIPIENT_ROLES = ['admin', 'laboratory_personnel', 'laboratory'];

    /** Stock states worth telling somebody about. */
    public const ALERT_STATUSES = ['expired', 'expiring_soon', 'low_stock', 'out_of_stock'];

    /**
     * Walk every item and announce whatever it is currently suffering from.
     *
     * @return array<string,int> announced counts per status
     */
    public static function scan(): array
    {
        $counts = array_fill_keys(self::ALERT_STATUSES, 0);

        foreach (InventoryItem::query()->get() as $item) {
            $status = InventoryItem::statusOf($item);

            if (self::announce($item, $status)) {
                $counts[$status]++;
            }
        }

        return $counts;
    }

    /**
     * Announce an item's current state, optionally limited to specific statuses
     * (used after a stock movement, where only low/out of stock are caused by it).
     *
     * @param  array<int,string>  $only
     */
    public static function announceStatus(InventoryItem $item, array $only = []): bool
    {
        $status = InventoryItem::statusOf($item);

        if ($only !== [] && ! in_array($status, $only, true)) {
            return false;
        }

        return self::announce($item, $status);
    }

    /**
     * Create the notifications for one item/status, unless it was already
     * announced recently.
     */
    private static function announce(InventoryItem $item, string $status): bool
    {
        if (! in_array($status, self::ALERT_STATUSES, true)) {
            return false;
        }

        $quietKey = 'inventory-alert:'.$item->getKey().':'.$status;

        if (! Cache::store('file')->add($quietKey, true, now()->addHours(self::QUIET_HOURS))) {
            return false;
        }

        $recipients = self::recipients();

        if ($recipients === []) {
            return false;
        }

        [$title, $message] = self::compose($item, $status);

        Notification::notifyUsers(
            $recipients,
            $message,
            'inventory',
            $title,
            (int) $item->getKey(),
            'inventory'
        );

        return true;
    }

    /**
     * Send a one-off inventory notification to the same audience.
     */
    public static function notifyRecipients(string $title, string $message, ?int $itemId = null): void
    {
        $recipients = self::recipients();

        if ($recipients === []) {
            return;
        }

        Notification::notifyUsers($recipients, $message, 'inventory', $title, $itemId, 'inventory');
    }

    /**
     * Active users who are allowed to see inventory alerts.
     *
     * @return array<int,int>
     */
    private static function recipients(): array
    {
        return User::query()
            ->whereIn('role', self::RECIPIENT_ROLES)
            ->where('status', 'active')
            ->pluck('user_id')
            ->all();
    }

    /**
     * @return array{0:string,1:string} title and message
     */
    private static function compose(InventoryItem $item, string $status): array
    {
        $name = (string) $item->item_name;
        $unit = $item->unit ? ' '.$item->unit : '';
        $where = $item->location ? ' Location: '.$item->location.'.' : '';

        if ($status === 'out_of_stock') {
            return [
                'Inventory: Out of stock',
                $name.' is out of stock.'.$where,
            ];
        }

        if ($status === 'low_stock') {
            return [
                'Inventory: Low stock',
                $name.' is low on stock: '.((int) $item->quantity).$unit.' left, minimum is '
                    .((int) $item->min_stock_level).$unit.'.'.$where,
            ];
        }

        $expiry = $item->expiry_date;
        $days = $expiry
            ? now()->startOfDay()->diffInDays($expiry->copy()->startOfDay(), false)
            : 0;
        $on = $expiry ? $expiry->format('M j, Y') : '-';

        if ($status === 'expired') {
            $when = $days === 0
                ? 'expires today ('.$on.')'
                : 'expired '.(abs($days)).' day'.(abs($days) === 1 ? '' : 's').' ago ('.$on.')';

            return [
                'Inventory: Expired item',
                $name.' '.$when.'.'.$where,
            ];
        }

        return [
            'Inventory: Expiring soon',
            $name.' expires in '.$days.' day'.($days === 1 ? '' : 's').' ('.$on.').'.$where,
        ];
    }
}
