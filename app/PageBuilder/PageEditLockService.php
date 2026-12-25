<?php

declare(strict_types=1);

namespace App\PageBuilder;

use App\Content\Models\Page;
use App\Content\Models\PageEditLock;
use App\Content\Models\PageEditLockLease;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PageEditLockService
{
    public const TTL_SECONDS = 180;

    /**
     * @return array{acquired: bool, lock: PageEditLock|null, token: string|null}
     */
    public function acquire(Page $page, ?User $user): array
    {
        return DB::transaction(function () use ($page, $user): array {
            Page::query()->lockForUpdate()->find($page->getKey());

            $lock = PageEditLock::query()
                ->where('page_id', $page->getKey())
                ->lockForUpdate()
                ->first();

            if ($lock !== null) {
                $this->pruneExpiredLeases($lock);
                $lock->refresh();
            }

            if ($lock !== null && $this->isHeldByAnotherUser($lock, $user)) {
                return ['acquired' => false, 'lock' => $lock, 'token' => null];
            }

            $rawToken = Str::random(64);
            $expiresAt = now()->addSeconds(self::TTL_SECONDS);

            if ($lock === null) {
                $lock = PageEditLock::query()->create([
                    'page_id' => $page->getKey(),
                    'user_id' => $user?->getKey(),
                    'token' => hash('sha256', $rawToken),
                    'expires_at' => $expiresAt,
                ]);
            } else {
                $sameOwner = $user !== null && (int) $lock->user_id === (int) $user->getKey();
                if (! $sameOwner) {
                    $this->clearAllLeases($lock);
                }
                $lock->forceFill([
                    'user_id' => $user?->getKey(),
                    'expires_at' => $expiresAt,
                ])->save();
            }

            if ($this->hasLeasesTable()) {
                PageEditLockLease::query()->create([
                    'page_edit_lock_id' => $lock->getKey(),
                    'token_hash' => hash('sha256', $rawToken),
                    'last_heartbeat_at' => now(),
                    'expires_at' => $expiresAt,
                ]);
            } else {
                $lock->forceFill(['token' => $rawToken])->save();
            }

            $fresh = $lock->fresh();
            if ($fresh !== null) {
                // Expose raw token in-memory only for the owning tab's bootstrap response.
                $fresh->setAttribute('token', $rawToken);
            }

            return ['acquired' => true, 'lock' => $fresh, 'token' => $rawToken];
        });
    }

    /**
     * Renew an existing tab lease or acquire a new one when the page is free.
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

            if ($lock !== null) {
                $this->pruneExpiredLeases($lock);
                $lock->refresh();
            }

            if ($lock !== null && $this->isHeldByAnotherUser($lock, $user)) {
                return ['acquired' => false, 'lock' => $lock, 'token' => null];
            }

            $expiresAt = now()->addSeconds(self::TTL_SECONDS);

            if ($this->hasLeasesTable() && $lock !== null && $token !== null && $token !== '') {
                $sameOwner = $user !== null && (int) $lock->user_id === (int) $user->getKey();
                if ($sameOwner) {
                    $lease = PageEditLockLease::query()
                        ->where('page_edit_lock_id', $lock->getKey())
                        ->where('token_hash', hash('sha256', $token))
                        ->first();
                    if ($lease !== null) {
                        $lease->forceFill([
                            'last_heartbeat_at' => now(),
                            'expires_at' => $expiresAt,
                        ])->save();
                        $lock->forceFill(['expires_at' => $expiresAt])->save();

                        return ['acquired' => true, 'lock' => $lock->fresh(), 'token' => $token];
                    }
                }
            }

            // No matching active lease: acquire a fresh lease for this tab.
            return $this->acquire($page, $user);
        });
    }

    /**
     * Release only the calling tab's lease. The page lock remains active while
     * any other valid lease exists for the same user.
     */
    public function release(Page $page, ?User $user, ?string $token = null): void
    {
        DB::transaction(function () use ($page, $user, $token): void {
            Page::query()->lockForUpdate()->find($page->getKey());

            $lock = PageEditLock::query()
                ->where('page_id', $page->getKey())
                ->lockForUpdate()
                ->first();

            if ($lock === null) {
                return;
            }

            if ($user !== null && (int) $lock->user_id !== (int) $user->getKey()) {
                return;
            }

            if ($this->hasLeasesTable()) {
                $this->pruneExpiredLeases($lock);

                if ($token !== null && $token !== '') {
                    $deleted = PageEditLockLease::query()
                        ->where('page_edit_lock_id', $lock->getKey())
                        ->where('token_hash', hash('sha256', $token))
                        ->delete();

                    // Invalid or stale token cannot release another tab's active lease.
                    if ($deleted === 0) {
                        return;
                    }
                } else {
                    PageEditLockLease::query()
                        ->where('page_edit_lock_id', $lock->getKey())
                        ->delete();
                }

                $remaining = PageEditLockLease::query()
                    ->where('page_edit_lock_id', $lock->getKey())
                    ->where('expires_at', '>', now())
                    ->count();

                if ($remaining === 0) {
                    $lock->delete();
                }

                return;
            }

            if ($token !== null && $token !== '' && ! hash_equals($lock->token, $token)) {
                return;
            }

            $lock->delete();
        });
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

        if ($token === null || $token === '') {
            return true;
        }

        if ($this->hasLeasesTable()) {
            $hasActiveLease = PageEditLockLease::query()
                ->where('page_edit_lock_id', $lock->getKey())
                ->where('token_hash', hash('sha256', $token))
                ->where('expires_at', '>', now())
                ->exists();

            if ($hasActiveLease) {
                return true;
            }
        }

        // Backward compatibility for legacy locks created before leases table existed.
        return hash_equals($lock->token, $token);
    }

    private function isHeldByAnotherUser(PageEditLock $lock, ?User $user): bool
    {
        if ($lock->isExpired() || $lock->user_id === null) {
            return false;
        }

        if ($this->hasLeasesTable()) {
            $activeLeases = PageEditLockLease::query()
                ->where('page_edit_lock_id', $lock->getKey())
                ->where('expires_at', '>', now())
                ->count();

            $totalLeases = PageEditLockLease::query()
                ->where('page_edit_lock_id', $lock->getKey())
                ->count();

            // If leases exist for this lock and all of them have expired, lock is no longer held.
            if ($totalLeases > 0 && $activeLeases === 0) {
                return false;
            }
        }

        if ($user === null) {
            return true;
        }

        return (int) $lock->user_id !== (int) $user->getKey();
    }

    private function pruneExpiredLeases(PageEditLock $lock): void
    {
        if (! $this->hasLeasesTable()) {
            return;
        }

        PageEditLockLease::query()
            ->where('page_edit_lock_id', $lock->getKey())
            ->where('expires_at', '<=', now())
            ->delete();
    }

    private function clearAllLeases(PageEditLock $lock): void
    {
        if (! $this->hasLeasesTable()) {
            return;
        }

        PageEditLockLease::query()
            ->where('page_edit_lock_id', $lock->getKey())
            ->delete();
    }

    private function hasLeasesTable(): bool
    {
        return Schema::hasTable('page_edit_lock_leases');
    }
}
