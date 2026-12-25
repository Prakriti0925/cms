<?php

namespace App\PageBuilder;

use App\Content\Models\Page;
use App\Content\Models\PageEditLock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PageEditLockService
{
    /**
     * A short lease keeps abandoned editor tabs from blocking a page for long.
     * The builder renews the lease while the tab is open.
     */
    public const TTL_SECONDS = 180;

    /**
     * @return array{acquired: bool, lock: PageEditLock|null}
     */
    public function acquire(Page $page, ?User $user): array
    {
        return DB::transaction(function () use ($page, $user): array {
            Page::query()->lockForUpdate()->find($page->getKey());

            $lock = PageEditLock::query()
                ->where('page_id', $page->getKey())
                ->lockForUpdate()
                ->first();

            if ($lock !== null && $this->isHeldByAnotherUser($lock, $user)) {
                return ['acquired' => false, 'lock' => $lock];
            }

            $sameOwner = $lock !== null
                && $user !== null
                && (int) $lock->user_id === (int) $user->getKey()
                && ! $lock->isExpired();

            $token = $sameOwner ? $lock->token : Str::random(64);

            if ($lock === null) {
                $lock = PageEditLock::query()->create([
                    'page_id' => $page->getKey(),
                    'user_id' => $user?->getKey(),
                    'token' => $token,
                    'expires_at' => now()->addSeconds(self::TTL_SECONDS),
                ]);
            } else {
                $lock->forceFill([
                    'user_id' => $user?->getKey(),
                    'token' => $token,
                    'expires_at' => now()->addSeconds(self::TTL_SECONDS),
                ])->save();
            }

            return ['acquired' => true, 'lock' => $lock->fresh()];
        });
    }

    /**
     * Renew a lease. Returns the current lock token when the caller still owns
     * the page, or null when another user has taken it over.
     *
     * @return array{acquired: bool, lock: PageEditLock|null, token: string|null}
     */
    public function heartbeat(Page $page, ?User $user, ?string $token = null): array
    {
        return DB::transaction(function () use ($page, $user, $token): array {
            Page::query()->lockForUpdate()->find($page->getKey());

            $lock = PageEditLock::query()
                ->where('page_id', $page->getKey())
                ->lockForUpdate()
                ->first();

            if ($lock !== null && $this->isHeldByAnotherUser($lock, $user)) {
                return ['acquired' => false, 'lock' => $lock, 'token' => null];
            }

            $sameOwner = $lock !== null
                && $user !== null
                && (int) $lock->user_id === (int) $user->getKey();

            $resolvedToken = $sameOwner
                ? $lock->token
                : ($token !== null && $token !== '' ? $token : Str::random(64));

            if ($lock === null) {
                $lock = PageEditLock::query()->create([
                    'page_id' => $page->getKey(),
                    'user_id' => $user?->getKey(),
                    'token' => $resolvedToken,
                    'expires_at' => now()->addSeconds(self::TTL_SECONDS),
                ]);
            } else {
                $lock->forceFill([
                    'user_id' => $user?->getKey(),
                    'token' => $resolvedToken,
                    'expires_at' => now()->addSeconds(self::TTL_SECONDS),
                ])->save();
            }

            return ['acquired' => true, 'lock' => $lock->fresh(), 'token' => $resolvedToken];
        });
    }

    public function release(Page $page, ?User $user, ?string $token = null): void
    {
        $lock = PageEditLock::query()->where('page_id', $page->getKey())->first();

        if ($lock === null) {
            return;
        }

        if ($user !== null && (int) $lock->user_id !== (int) $user->getKey()) {
            return;
        }

        if ($token !== null && $token !== '' && ! hash_equals($lock->token, $token)) {
            return;
        }

        $lock->delete();
    }

    public function current(Page $page): ?PageEditLock
    {
        return PageEditLock::query()->where('page_id', $page->getKey())->first();
    }

    /**
     * Confirm that a save request still owns a live lease for the page.
     */
    public function owns(Page $page, ?User $user, ?string $token, bool $allowMissing = false): bool
    {
        $lock = $this->current($page);

        if ($lock === null) {
            return $allowMissing;
        }

        if ($lock->isExpired()) {
            return false;
        }

        if ($user === null || (int) $lock->user_id !== (int) $user->getKey()) {
            return false;
        }

        return $token === null || $token === '' || hash_equals($lock->token, $token);
    }

    private function isHeldByAnotherUser(PageEditLock $lock, ?User $user): bool
    {
        if ($lock->isExpired() || $lock->user_id === null) {
            return false;
        }

        return $user === null || (int) $lock->user_id !== (int) $user->getKey();
    }
}
