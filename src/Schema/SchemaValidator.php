<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use Illuminate\Contracts\Foundation\Application;
use Laravel\Head\Exceptions\InvalidSchema;
use Psr\Log\LoggerInterface;

class SchemaValidator
{
    public function __construct(protected Application $app)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    public function validate(array $schema): void
    {
        $message = match (true) {
            ($schema['@context'] ?? null) !== 'https://schema.org' => 'JSON-LD schemas must use the https://schema.org context.',
            array_key_exists('@graph', $schema) => $this->graphError($schema['@graph']),
            default => $this->nodeError($schema),
        };

        if (is_null($message)) {
            return;
        }

        if ($this->app->environment('production')) {
            if ($this->app->bound(LoggerInterface::class)) {
                $this->app->make(LoggerInterface::class)->warning($message, ['schema' => $schema]);
            }

            return;
        }

        throw new InvalidSchema($message);
    }

    protected function graphError(mixed $graph): ?string
    {
        if (! is_array($graph) || ! array_is_list($graph)) {
            return 'JSON-LD @graph must be a list of schema nodes.';
        }

        foreach ($graph as $node) {
            $message = match (true) {
                ! is_array($node) => 'JSON-LD @graph must be a list of schema nodes.',
                array_key_exists('@context', $node) => 'JSON-LD @graph nodes may not define their own @context.',
                default => $this->nodeError($node),
            };

            if (! is_null($message)) {
                return $message;
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $node
     */
    protected function nodeError(array $node): ?string
    {
        return match (true) {
            ! isset($node['@type']) || $node['@type'] === '' => 'JSON-LD schemas must define an @type.',
            $this->containsEmptyValue($node) => 'JSON-LD schemas may not contain null or empty string values.',
            default => null,
        };
    }

    /**
     * @param  array<mixed>  $values
     */
    protected function containsEmptyValue(array $values): bool
    {
        foreach ($values as $value) {
            if ($value === null || $value === '') {
                return true;
            }

            if (is_array($value) && $this->containsEmptyValue($value)) {
                return true;
            }
        }

        return false;
    }
}
