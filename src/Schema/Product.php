<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use Laravel\Head\SchemaType;

#[SchemaType('Product')]
class Product extends SchemaObject
{
    public function name(string $name): static
    {
        return $this->set('name', $name);
    }

    public function description(string $description): static
    {
        return $this->set('description', $description);
    }

    /**
     * @param  string|ImageObject|SchemaReference|array<int, string|ImageObject|SchemaReference>  $image
     */
    public function image(string|ImageObject|SchemaReference|array $image): static
    {
        return $this->set('image', $image);
    }

    public function sku(string $sku): static
    {
        return $this->set('sku', $sku);
    }

    public function brand(Brand|Organization|SchemaReference $brand): static
    {
        return $this->set('brand', $brand);
    }

    /**
     * @param  Offer|array<int, Offer>  $offers
     */
    public function offers(Offer|array $offers): static
    {
        return $this->set('offers', $offers);
    }

    /**
     * @param  string  $gtin  A GTIN-8, -12, -13 or -14 digit string, or a GS1 Digital Link URL.
     */
    public function gtin(string $gtin): static
    {
        return $this->set('gtin', $gtin);
    }

    public function gtin8(string $gtin): static
    {
        return $this->set('gtin8', $gtin);
    }

    public function gtin12(string $gtin): static
    {
        return $this->set('gtin12', $gtin);
    }

    public function gtin13(string $gtin): static
    {
        return $this->set('gtin13', $gtin);
    }

    public function gtin14(string $gtin): static
    {
        return $this->set('gtin14', $gtin);
    }

    public function mpn(string $mpn): static
    {
        return $this->set('mpn', $mpn);
    }

    /**
     * @param  string|SchemaObject|SchemaReference|array<int, string|SchemaObject|SchemaReference>  $category
     */
    public function category(string|SchemaObject|SchemaReference|array $category): static
    {
        return $this->set('category', $category);
    }
}
