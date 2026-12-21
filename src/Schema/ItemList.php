<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use Laravel\Head\Enums\ItemListOrder;
use Laravel\Head\SchemaType;

#[SchemaType('ItemList')]
class ItemList extends SchemaObject
{
    /** @var array<int, array<string, mixed>> */
    protected array $items = [];

    public function name(string $name): static
    {
        return $this->set('name', $name);
    }

    public function url(string $url): static
    {
        return $this->set('url', $url);
    }

    /**
     * Append an item, positioned by the order the items are added.
     *
     * @param  SchemaObject|SchemaReference|string  $item  A schema object describing the item, a reference to one, or the item name, which the URL then links to.
     */
    public function item(SchemaObject|SchemaReference|string $item, ?string $url = null): static
    {
        $element = ['@type' => 'ListItem', 'position' => count($this->items) + 1];

        if ($item instanceof SchemaObject || $item instanceof SchemaReference) {
            $element['item'] = $item->toArray();
        } else {
            $element['name'] = $item;

            if ($url !== null) {
                $element['url'] = $url;
            }
        }

        $this->items[] = $element;

        return $this->set('itemListElement', $this->items);
    }

    /**
     * @param  array<array-key, string>|list<SchemaObject|SchemaReference|string>  $items  Item names keyed to their URLs, or a list of names, schema objects or references.
     */
    public function items(array $items): static
    {
        // PHP casts numeric string keys like '1917' to ints, so the key type can't tell a name-to-URL map from a list.
        if (array_is_list($items)) {
            foreach ($items as $item) {
                $this->item($item);
            }

            return $this;
        }

        foreach ($items as $name => $item) {
            $item instanceof SchemaObject || $item instanceof SchemaReference ? $this->item($item) : $this->item((string) $name, $item);
        }

        return $this;
    }

    public function itemListOrder(ItemListOrder $order): static
    {
        return $this->set('itemListOrder', $order->url());
    }
}
