<?php

namespace RSE\LinkShortener;

use Carbon\CarbonInterface;
use RSE\LinkShortener\Models\ShortLink;

class LinkShortener
{
    public ?string $url;

    public ?int $maxClicks = null;

    public ?CarbonInterface $expiresAt = null;

    public array $metadata = [];

    public function __construct(?string $url = null)
    {
        $this->url = $url;
    }

    public function locate(string $token): ?ShortLink
    {
        return ShortLink::where('token', $token)->first();
    }

    public function setUrl(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function setMaxClicks(?int $maxClicks): self
    {
        $this->maxClicks = $maxClicks;

        return $this;
    }

    public function setExpiresAt(?CarbonInterface $expiresAt): self
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function setCustomProperty(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;

        return $this;
    }

    public function setCustomProperties(array $metadata): self
    {
        $this->metadata = [
            ...$this->metadata,
            ...$metadata,
        ];

        return $this;
    }

    public function save(): ShortLink
    {
        return ShortLink::generateLink(
            url: $this->url,
            expiresAt: $this->expiresAt,
            maximumClicks: $this->maxClicks,
            metadata: $this->metadata
        );
    }
}
