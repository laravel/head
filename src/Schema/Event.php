<?php

declare(strict_types=1);

namespace Laravel\Head\Schema;

use DateTimeInterface;
use Laravel\Head\Enums\EventAttendanceMode;
use Laravel\Head\Enums\EventStatus;
use Laravel\Head\SchemaType;

#[SchemaType('Event')]
class Event extends SchemaObject
{
    public function description(string $description): static
    {
        return $this->set('description', $description);
    }

    public function doorTime(DateTimeInterface|string $doorTime): static
    {
        return $this->date('doorTime', $doorTime);
    }

    public function endDate(DateTimeInterface|string $endDate): static
    {
        return $this->date('endDate', $endDate);
    }

    public function eventAttendanceMode(EventAttendanceMode $mode): static
    {
        return $this->set('eventAttendanceMode', $mode->url());
    }

    public function eventStatus(EventStatus $status): static
    {
        return $this->set('eventStatus', $status->url());
    }

    /**
     * @param  string|ImageObject|SchemaReference|array<int, string|ImageObject|SchemaReference>  $image
     */
    public function image(string|ImageObject|SchemaReference|array $image): static
    {
        return $this->set('image', $image);
    }

    /**
     * Google requires an address on a physical location, so this takes a Place (or a VirtualLocation) rather than a bare venue name.
     */
    public function location(SchemaObject|SchemaReference $location): static
    {
        return $this->set('location', $location);
    }

    public function name(string $name): static
    {
        return $this->set('name', $name);
    }

    /**
     * @param  Offer|array<int, Offer>  $offers
     */
    public function offers(Offer|array $offers): static
    {
        return $this->set('offers', $offers);
    }

    public function organizer(Organization|Person|SchemaReference $organizer): static
    {
        return $this->set('organizer', $organizer);
    }

    /**
     * @param  Organization|Person|SchemaReference|array<int, Organization|Person|SchemaReference>  $performer
     */
    public function performer(Organization|Person|SchemaReference|array $performer): static
    {
        return $this->set('performer', $performer);
    }

    public function startDate(DateTimeInterface|string $startDate): static
    {
        return $this->date('startDate', $startDate);
    }
}
