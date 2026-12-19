<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * An uploaded image with the URLs of its generated conversions.
 *
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->conversionUrl('large') ?? $this->getUrl(),
            'original' => $this->getUrl(),
            'card' => $this->conversionUrl('card'),
            'thumb' => $this->conversionUrl('thumb'),
            'width' => $this->getCustomProperty('width'),
            'height' => $this->getCustomProperty('height'),
            'alt' => $this->getCustomProperty('alt'),
            'description' => $this->description(),
        ];
    }

    /**
     * The image's description in the current language, or in English when it has no translation.
     */
    private function description(): ?string
    {
        $descriptions = $this->getCustomProperty('description', []);

        return ($descriptions[app()->getLocale()] ?? null) ?: ($descriptions['en'] ?? null) ?: null;
    }

    private function conversionUrl(string $conversion): ?string
    {
        return $this->hasGeneratedConversion($conversion) ? $this->getUrl($conversion) : null;
    }
}
