<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Models\UserNotification;

class NotificationService
{
    public static function send(int $userId, string $type, string $title, string $message, ?string $actionUrl = null): UserNotification
    {
        return UserNotification::query()->create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
        ]);
    }

    /**
     * Notify lost-item owners when a matching found item is published (or vice versa).
     */
    public static function notifyMatchesForItem(Item $item, ItemMatchingService $matcher): void
    {
        if ($item->status !== 'published') {
            return;
        }

        $matches = $matcher->findPossibleMatches($item);

        foreach ($matches as $entry) {
            /** @var Item $match */
            $match = $entry['item'];
            if ($item->type === 'found' && $match->type === 'lost' && $match->user_id !== $item->user_id) {
                self::send(
                    userId: $match->user_id,
                    type: 'item_match',
                    title: 'Possible Match Found for Your Lost Item!',
                    message: "A found item \"{$item->title}\" ({$item->location}) may match your lost report \"{$match->title}\".",
                    actionUrl: route('items.show', $item),
                );
            } elseif ($item->type === 'lost' && $match->type === 'found' && $item->user_id !== $match->user_id) {
                self::send(
                    userId: $item->user_id,
                    type: 'item_match',
                    title: 'Possible Match Available!',
                    message: "Found report \"{$match->title}\" ({$match->location}) matches your lost item \"{$item->title}\".",
                    actionUrl: route('items.show', $match),
                );
            }
        }
    }

    public static function notifyItemStatus(Item $item, string $status): void
    {
        if ($status === 'published') {
            self::send(
                userId: $item->user_id,
                type: 'item_approved',
                title: 'Found Report Approved',
                message: "Your found-item report \"{$item->title}\" has been approved and published.",
                actionUrl: route('items.show', $item),
            );
        } elseif ($status === 'rejected') {
            self::send(
                userId: $item->user_id,
                type: 'item_rejected',
                title: 'Found Report Rejected',
                message: "Your found-item report \"{$item->title}\" was rejected by an administrator.",
                actionUrl: route('items.show', $item),
            );
        }
    }

    public static function notifyClaimStatus(Claim $claim): void
    {
        $itemTitle = $claim->item?->title ?? 'item';

        if ($claim->status === 'approved') {
            self::send(
                userId: $claim->user_id,
                type: 'claim_approved',
                title: 'Ownership Claim Approved!',
                message: "Your claim {$claim->claim_reference} for \"{$itemTitle}\" has been approved.",
                actionUrl: route('claims.index'),
            );
        } elseif ($claim->status === 'rejected') {
            self::send(
                userId: $claim->user_id,
                type: 'claim_rejected',
                title: 'Ownership Claim Rejected',
                message: "Your claim {$claim->claim_reference} for \"{$itemTitle}\" was rejected.",
                actionUrl: route('claims.index'),
            );
        }
    }

    /**
     * Get live pending + unread notification summary for a user.
     *
     * @return array{
     *     unread_count: int,
     *     pending_approvals: int,
     *     pending_claims: int,
     *     total_count: int
     * }
     */
    public static function summaryFor(User $user): array
    {
        $unreadCount = UserNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $pendingApprovals = $user->isAdmin()
            ? Item::query()->where('status', 'pending_approval')->count()
            : 0;

        $pendingClaims = $user->isAdmin()
            ? Claim::query()->where('status', 'pending')->count()
            : 0;

        return [
            'unread_count' => $unreadCount,
            'pending_approvals' => $pendingApprovals,
            'pending_claims' => $pendingClaims,
            'total_count' => $unreadCount + $pendingApprovals + $pendingClaims,
        ];
    }
}
