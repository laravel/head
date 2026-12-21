<?php

declare(strict_types=1);

namespace Laravel\Head\Schema\Concerns;

trait HasSameAs
{
    /**
     * @param  string|array<int, string>  ...$urls  Authoritative pages for the same entity, such as a social profile or a Wikipedia entry.
     */
    public function sameAs(string|array ...$urls): static
    {
        $urls = array_merge(...array_map(fn (string|array $url): array => (array) $url, $urls));

        if ($urls === []) {
            return $this;
        }

        return $this->set('sameAs', count($urls) === 1 ? $urls[0] : $urls);
    }
}
