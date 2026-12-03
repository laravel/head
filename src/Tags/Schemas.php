<?php

declare(strict_types=1);

namespace Laravel\Head\Tags;

use Laravel\Head\Rendering\ResolvedHead;
use Laravel\Head\Rendering\TagRenderer;
use Laravel\Head\Schema\SchemaObject;

/**
 * @phpstan-consistent-constructor
 *
 * @phpstan-type SchemaData array<string, mixed>
 */
class Schemas extends GroupedTagBuilder
{
    /**
     * @param  array<string, SchemaObject|SchemaData>  $schemas
     */
    public function __construct(protected array $schemas = [])
    {
        //
    }

    public static function key(): string
    {
        return 'schemas';
    }

    public static function routeAttributeKeys(): array
    {
        return ['schema'];
    }

    public static function fromRouteAttribute(string $key, mixed $value): ?self
    {
        if ($key !== 'schema' || (! $value instanceof SchemaObject && ! is_array($value))) {
            return null;
        }

        $builder = new self;

        if ($value instanceof SchemaObject || ! array_is_list($value)) {
            return $builder->schema($value instanceof SchemaObject ? $value : self::named($value));
        }

        foreach ($value as $schema) {
            if ($schema instanceof SchemaObject || is_array($schema)) {
                $builder->schema($schema instanceof SchemaObject ? $schema : self::named($schema));
            }
        }

        return $builder;
    }

    /**
     * Add a schema, keyed by content so identical schemas render once.
     *
     * @param  SchemaObject|SchemaData  $schema
     */
    public function schema(SchemaObject|array $schema): static
    {
        $this->schemas[$schema instanceof SchemaObject ? spl_object_hash($schema) : md5(json_encode($schema, JSON_THROW_ON_ERROR))] = $schema;

        return $this;
    }

    public function overlayOn(?TagBuilder $base): static
    {
        if (! $base instanceof self) {
            return $this;
        }

        return new static(array_replace($base->schemas, $this->schemas));
    }

    public function isEmpty(): bool
    {
        return $this->schemas === [];
    }

    /**
     * @return array<int, SchemaData>
     */
    public function toHeadArray(ResolvedHead $head): array
    {
        $schemas = array_map(
            fn (SchemaObject|array $schema): array => $schema instanceof SchemaObject ? $schema->toJsonLd() : $schema,
            $this->headArray(),
        );

        if (count($schemas) > 1 && $this->hasIdentifiedNode($schemas)) {
            $schemas = [$this->graph($schemas)];
        }

        foreach ($schemas as $schema) {
            $head->validateSchema($schema);
        }

        return $schemas;
    }

    public function toTags(ResolvedHead $head, TagRenderer $tags): array
    {
        return array_map(
            fn (array $schema): string => $tags->jsonLd($schema, $tags->stableKey('schema', json_encode($schema, JSON_THROW_ON_ERROR))),
            $this->toHeadArray($head),
        );
    }

    /**
     * @param  array<int, SchemaData>  $schemas
     */
    protected function hasIdentifiedNode(array $schemas): bool
    {
        foreach ($schemas as $schema) {
            if (isset($schema['@id'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Combine the schemas into one @graph, merging nodes that share an @id.
     *
     * @param  array<int, SchemaData>  $schemas
     * @return SchemaData
     */
    protected function graph(array $schemas): array
    {
        $nodes = [];

        foreach ($schemas as $schema) {
            if (($schema['@context'] ?? null) === 'https://schema.org') {
                unset($schema['@context']);
            }

            if (is_string($schema['@id'] ?? null)) {
                $key = 'id:'.$schema['@id'];
                $nodes[$key] = array_replace($nodes[$key] ?? [], $schema);
            } else {
                $nodes[] = $schema;
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => array_values($nodes)];
    }

    /**
     * @return array<int, SchemaObject|SchemaData>
     */
    protected function headArray(): array
    {
        return array_values($this->schemas);
    }
}
