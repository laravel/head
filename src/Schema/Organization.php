<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use Laravel\Head\Schema\Concerns\HasSameAs;
use Laravel\Head\SchemaType;

#[SchemaType('Organization')]
class Organization extends SchemaObject
{
    use HasSameAs;

    public function name(string $name): static
    {
        return $this->set('name', $name);
    }

    public function url(string $url): static
    {
        return $this->set('url', $url);
    }

    /**
     * @param  string|SchemaObject  $logo  The logo URL, or an ImageObject schema object carrying its dimensions.
     */
    public function logo(string|SchemaObject $logo): static
    {
        return $this->set('logo', $logo);
    }
}
