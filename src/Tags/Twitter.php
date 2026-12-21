<?php

declare(strict_types=1);

namespace Laravel\Head\Tags;

use Illuminate\Support\Arr;
use Laravel\Head\Enums\TwitterCard;
use Laravel\Head\Rendering\ResolvedHead;
use Laravel\Head\Rendering\TagRenderer;

/**
 * @phpstan-consistent-constructor
 *
 * @phpstan-type ImageAttributes array<string, string>
 * @phpstan-type PlayerAttributes array<string, string|int>
 */
class Twitter extends GroupedTagBuilder
{
    /**
     * @param  array<string, string>  $properties
     * @param  ImageAttributes|null  $image
     * @param  PlayerAttributes|null  $player
     */
    public function __construct(
        protected array $properties = [],
        protected ?array $image = null,
        protected ?array $player = null,
    ) {
        //
    }

    public static function key(): string
    {
        return 'twitter';
    }

    public static function routeAttributeKeys(): array
    {
        return ['twitter', 'twitterImage', 'twitterPlayer'];
    }

    public static function make(
        TwitterCard|string|null $card = null,
        ?string $site = null,
        ?string $creator = null,
        ?string $title = null,
        ?string $description = null,
        ?string $image = null,
    ): self {
        $twitter = new self;

        $twitter->set([
            'card' => $card instanceof TwitterCard ? $card->value : $card,
            'site' => $site,
            'creator' => $creator,
            'title' => $title,
            'description' => $description,
        ]);

        if (! is_null($image)) {
            $twitter->image($image);
        }

        return $twitter;
    }

    public static function fromRouteAttribute(string $key, mixed $value): ?self
    {
        return match ($key) {
            'twitter' => is_array($value) ? self::fromAttributes($value) : null,
            'twitterImage' => self::fromImageAttributes($value),
            'twitterPlayer' => is_array($value) ? self::fromPlayerAttributes($value) : null,
            default => null,
        };
    }

    /**
     * @param  array<mixed, mixed>  $values
     */
    public static function fromAttributes(array $values): self
    {
        return self::make(
            card: self::twitterCard($values['card'] ?? null),
            site: self::string($values['site'] ?? null),
            creator: self::string($values['creator'] ?? null),
            title: self::string($values['title'] ?? null),
            description: self::string($values['description'] ?? null),
            image: self::string($values['image'] ?? null),
        );
    }

    public static function fromImageAttributes(mixed $image): self
    {
        $twitter = new self;

        if (is_string($image)) {
            return $twitter->image($image);
        }

        if (is_array($image) && is_string($image['url'] ?? null)) {
            return $twitter->image($image['url'], alt: self::string($image['alt'] ?? null));
        }

        return $twitter;
    }

    /**
     * @param  array<mixed, mixed>  $values
     */
    public static function fromPlayerAttributes(array $values): self
    {
        $twitter = new self;
        $url = self::string($values['url'] ?? null);
        $width = self::int($values['width'] ?? null);
        $height = self::int($values['height'] ?? null);

        if (is_null($url) || is_null($width) || is_null($height)) {
            return $twitter;
        }

        return $twitter->player($url, $width, $height, self::string($values['stream'] ?? null));
    }

    public function image(string $url, ?string $alt = null): static
    {
        $this->image = Arr::whereNotNull([
            'url' => $url,
            'alt' => $alt,
        ]);

        return $this;
    }

    public function player(
        string $url,
        int $width,
        int $height,
        ?string $stream = null,
    ): static {
        $this->properties['card'] = TwitterCard::Player->value;
        $this->player = Arr::whereNotNull([
            'url' => $url,
            'width' => $width,
            'height' => $height,
            'stream' => $stream,
        ]);

        return $this;
    }

    public function overlayOn(?TagBuilder $base): static
    {
        if (! $base instanceof self) {
            return $this;
        }

        return new static(
            array_replace($base->properties, $this->properties),
            $this->image ?? $base->image,
            $this->player ?? $base->player,
        );
    }

    public function isEmpty(): bool
    {
        return $this->properties === [] && is_null($this->image) && is_null($this->player);
    }

    /**
     * Get the Twitter card properties, falling back to the page title and description.
     *
     * @return array<string, string>
     */
    public function render(?string $title = null, ?string $description = null): array
    {
        $properties = $this->properties;

        if ($title && ! isset($properties['title'])) {
            $properties['title'] = $title;
        }

        if ($description && ! isset($properties['description'])) {
            $properties['description'] = $description;
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public function toHeadArray(ResolvedHead $head): array
    {
        return $this->headArray($head->title(), $head->description(), $head->openGraphImage());
    }

    public function toTags(ResolvedHead $head, TagRenderer $tags): array
    {
        $properties = $this->render($head->title(), $head->description());
        $rendered = array_map(
            fn (string $name, string $content): string => $tags->meta('name', 'twitter:'.$name, $content, 'twitter:'.$name),
            array_keys($properties),
            $properties,
        );

        foreach ($this->player ?? [] as $attribute => $value) {
            $name = $attribute === 'url' ? 'twitter:player' : 'twitter:player:'.$attribute;
            $rendered[] = $tags->meta('name', $name, $value, $name);
        }

        if (is_null($image = $this->headArrayImage($head->openGraphImage()))) {
            return $rendered;
        }

        $rendered[] = $tags->meta('name', 'twitter:image', $image['url'], 'twitter:image');

        if (isset($image['alt'])) {
            $rendered[] = $tags->meta('name', 'twitter:image:alt', $image['alt'], 'twitter:image:alt');
        }

        return $rendered;
    }

    /**
     * @param  ImageAttributes|null  $fallback
     * @return ImageAttributes|null
     */
    protected function headArrayImage(?array $fallback = null): ?array
    {
        return $this->image ?? $fallback;
    }

    /**
     * @param  ImageAttributes|null  $fallbackImage
     * @return array<string, mixed>
     */
    protected function headArray(?string $title = null, ?string $description = null, ?array $fallbackImage = null): array
    {
        return array_filter([
            ...$this->render($title, $description),
            'image' => $this->headArrayImage($fallbackImage),
            'player' => $this->player,
        ]);
    }

    /**
     * @param  array<string, string|null>  $properties
     */
    protected function set(array $properties): void
    {
        foreach ($properties as $property => $value) {
            if (! is_null($value)) {
                $this->properties[$property] = $value;
            }
        }
    }

    protected static function twitterCard(mixed $value): TwitterCard|string|null
    {
        return $value instanceof TwitterCard || is_string($value) ? $value : null;
    }
}
