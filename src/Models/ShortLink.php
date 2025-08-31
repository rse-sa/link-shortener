<?php

namespace RSE\LinkShortener\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;

class ShortLink extends Model
{
    protected $table = 'short_links';

    protected $guarded = [];

    protected $casts = [
        'clicks'        => 'integer',
        'max_clicks'    => 'integer',
        'expires_at'    => 'immutable_datetime',
        'last_click_at' => 'immutable_datetime',
        'metadata'      => 'json',
    ];

    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->token    = $model->token ?? self::generateNewToken();
            $model->metadata = $model->metadata ?? [];
        });

        static::addGlobalScope('accessible', function (Builder $builder) {
            return $builder->where(function (Builder $query) {
                return $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })->where(function (Builder $query) {
                return $query->whereNull('max_clicks')->orWhereColumn('clicks', '<', 'max_clicks');
            });
        });
    }

    public function getTable()
    {
        return config('link-shortener.table');
    }

    public static function generateLink(
        string $url,
        ?CarbonInterface $expiresAt = null,
        ?int $maximumClicks = null,
        array $metadata = []
    ): self {
        return (new self)->query()->create([
            'url'          => $url,
            'expires_at'   => $expiresAt,
            'max_clicks'   => $maximumClicks,
            'metadata'     => $metadata,
        ]);
    }

    public function getCustomProperty(string $key): mixed
    {
        return data_get($this->metadata, $key);
    }

    public function isAccessible(): bool
    {
        return ! $this->isExpired() && ! $this->isOverMaximumClicks();
    }

    public function isOverMaximumClicks(): bool
    {
        if (empty($this->max_clicks)) {
            return false;
        }

        return $this->clicks >= $this->max_clicks;
    }

    public function isExpired(): bool
    {
        if (! $this->expires_at) {
            return false;
        }

        return $this->expires_at->isPast();
    }

    public function creator(): MorphTo
    {
        return $this->morphTo();
    }

    public function registerClick(): bool
    {
        return $this->toBase()->update([
            'clicks'        => DB::raw('`clicks` + 1'),
            'last_click_at' => now(),
        ]);
    }

    public static function generateNewToken(): string
    {
        $length = config('link-shortener.token_length');
        $table  = config('link-shortener.table');

        do {
            $token = self::generateRandomStringFromSequence($length);
        } while (DB::table($table)->where('token', $token)->exists());

        return $token;
    }

    protected static function generateRandomStringFromSequence(int $length): string
    {
        $characters = config('link-shortener.token_sequence');

        $charactersLength = strlen($characters);

        $randomString = '';

        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }

        return $randomString;
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }
}
