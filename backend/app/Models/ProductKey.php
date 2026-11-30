<?php

namespace App\Models;

use App\Enums\KeyStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// A single activation key. The secret `code` is:
//   - encrypted at rest ('encrypted' cast, uses APP_KEY)
//   - hidden from JSON, so it can only be revealed deliberately (paid orders)
//   - fingerprinted in `code_hash` (HMAC) so duplicates are rejected by a UNIQUE index
#[Fillable(['offer_id', 'code', 'status', 'reserved_until', 'order_item_id'])]
#[Hidden(['code', 'code_hash'])]
class ProductKey extends Model
{
    protected function casts(): array
    {
        return [
            'code' => 'encrypted',              // encrypt on save, decrypt on read
            'status' => KeyStatus::class,
            'reserved_until' => 'datetime',
        ];
    }

    // Runs once per model class. The 'saving' hook fires before every insert/update.
    protected static function booted(): void
    {
        static::saving(function (ProductKey $key) {
            if ($key->isDirty('code')) {        // only when the code was set/changed
                $key->code_hash = self::hashCode($key->code);
            }
        });
    }

    // Keyed fingerprint ("blind index") of a key code.
    // Normalized first, so "abcd-efgh" and "ABCD EFGH" count as the same key.
    // HMAC with APP_KEY: without the server's secret, a leaked hash can't be
    // used to test guesses (see docs/ARCHITECTURE.md).
    public static function hashCode(string $code): string
    {
        $normalized = strtoupper(preg_replace('/[\s-]+/', '', $code));

        return hash_hmac('sha256', $normalized, config('app.key'));
    }

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    // Keys that can be sold right now: available, or reserved by a checkout
    // whose reservation has expired (abandoned cart). This is how reservations
    // "expire" without a cron job (Render's free tier has no scheduler).
    #[Scope]
    protected function sellable(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->where('status', KeyStatus::Available)
                ->orWhere(function (Builder $q) {
                    $q->where('status', KeyStatus::Reserved)
                        ->where('reserved_until', '<', now());
                });
        });
    }
}
