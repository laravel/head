<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * @implements Arrayable<string, string>
 */
class SchemaReference implements Arrayable, JsonSerializable
{
    public function __construct(protected string $id)
    {
        //
    }

    /**
     * @return array{'@id': string}
     */
    public function toArray(): array
    {
        return ['@id' => $this->id];
    }

    /**
     * @return array{'@id': string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
