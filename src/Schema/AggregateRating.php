<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use Laravel\Head\SchemaType;

#[SchemaType('AggregateRating')]
class AggregateRating extends SchemaObject
{
    public function ratingValue(float|int|string $value): static
    {
        return $this->set('ratingValue', $value);
    }

    public function ratingCount(int $count): static
    {
        return $this->set('ratingCount', $count);
    }

    public function reviewCount(int $count): static
    {
        return $this->set('reviewCount', $count);
    }

    public function bestRating(float|int|string $rating): static
    {
        return $this->set('bestRating', $rating);
    }

    public function worstRating(float|int|string $rating): static
    {
        return $this->set('worstRating', $rating);
    }
}
