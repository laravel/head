<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use Laravel\Head\Schema\Concerns\HasSameAs;
use Laravel\Head\SchemaType;

#[SchemaType('Person')]
class Person extends SchemaObject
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
     * @param  string|ImageObject|SchemaReference|array<int, string|ImageObject|SchemaReference>  $image
     */
    public function image(string|ImageObject|SchemaReference|array $image): static
    {
        return $this->set('image', $image);
    }

    /**
     * @param  string|SchemaObject  $identifier  An identifier value, or a PropertyValue schema object naming its scheme.
     */
    public function identifier(string|SchemaObject $identifier): static
    {
        return $this->set('identifier', $identifier);
    }
}
