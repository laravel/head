<?php

declare(strict_types=1);

use Laravel\Head\Enums\OfferAvailability;
use Laravel\Head\Exceptions\InvalidSchema;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;
use Laravel\Head\HeadBuilder;
use Laravel\Head\Tests\Fixtures\JobPosting;

it('renders built in schema objects as JSON LD', function (): void {
    Head::schema(
        Schema::article()
            ->headline('Introducing Laravel Head')
            ->description('A fluent API for the document head.')
            ->author(Schema::person()->name('Taylor Otwell'))
            ->publishedAt('2026-05-13')
            ->modifiedAt('2026-05-14')
    );

    expect(Head::toHtml())
        ->toContain('<script type="application/ld+json">')
        ->toContain('"@context":"https://schema.org"')
        ->toContain('"@type":"Article"')
        ->toContain('"description":"A fluent API for the document head."')
        ->toContain('"@type":"Person"')
        ->toContain('"datePublished":"2026-05-13"')
        ->toContain('"dateModified":"2026-05-14"');
});

it('escapes html sensitive characters in JSON LD to prevent script breakout', function (): void {
    Head::schema(
        Schema::article()->headline('</script><script>alert(1)</script>')
    );

    expect(Head::toHtml())
        ->not->toContain('</script><script>alert(1)</script>')
        ->toContain('\\u003C/script\\u003E\\u003Cscript\\u003Ealert(1)\\u003C/script\\u003E');
});

it('resolves factory methods for classes whose schema type differs from the class name', function (): void {
    Head::schema(
        Schema::breadcrumbs()
            ->item('Home', 'https://example.com')
            ->item('Shop', 'https://example.com/shop')
    )->schema(
        Schema::faq()->question('What is Laravel Head?', 'A fluent API for managing the document head.')
    );

    expect(Head::toHtml())
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('"itemListElement"')
        ->toContain('"item":"https://example.com/shop"')
        ->toContain('"@type":"FAQPage"')
        ->toContain('"@type":"Question"')
        ->toContain('"@type":"Answer"');
});

it('sets breadcrumb items in bulk with sequential positions', function (): void {
    Head::schema(
        Schema::breadcrumbs()
            ->item('Home', 'https://example.com')
            ->items([
                'Shop' => 'https://example.com/shop',
                'Shoes' => 'https://example.com/shop/shoes',
            ])
    );

    expect(Head::toHtml())
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('"position":1,"name":"Home"')
        ->toContain('"position":2,"name":"Shop"')
        ->toContain('"position":3,"name":"Shoes"')
        ->toContain('"item":"https://example.com/shop/shoes"');
});

it('sets faq questions in bulk', function (): void {
    Head::schema(
        Schema::faq()->questions([
            'What is Laravel Head?' => 'A fluent API for managing the document head.',
            'Is it free?' => 'Yes, it is open source.',
        ])
    );

    expect(Head::toHtml())
        ->toContain('"@type":"FAQPage"')
        ->toContain('"name":"What is Laravel Head?"')
        ->toContain('"name":"Is it free?"')
        ->toContain('"text":"Yes, it is open source."');
});

it('registers custom schema types as first class factory methods', function (): void {
    Schema::register(JobPosting::class);

    Head::schema(
        Schema::jobPosting()
            ->title('Senior Laravel Developer')
            ->datePosted('2026-05-13')
    );

    expect(Head::toHtml())
        ->toContain('"@type":"JobPosting"')
        ->toContain('"title":"Senior Laravel Developer"')
        ->toContain('"datePosted":"2026-05-13"');
});

it('sets offer availability from schema org enum values', function (): void {
    Head::schema(
        Schema::product()
            ->name('Desk')
            ->brand(Schema::brand()->name('Acme'))
            ->offers(
                Schema::offer()
                    ->price(125)
                    ->currency('USD')
                    ->availability(OfferAvailability::InStock)
            )
    );

    expect(Head::toHtml())
        ->toContain('"brand":{"@type":"Brand","name":"Acme"}')
        ->toContain('"priceCurrency":"USD"')
        ->toContain('"availability":"https://schema.org/InStock"');
});

it('includes all schema org item availability values', function (): void {
    expect(OfferAvailability::MadeToOrder->url())->toBe('https://schema.org/MadeToOrder')
        ->and(OfferAvailability::Reserved->url())->toBe('https://schema.org/Reserved');
});

it('throws when a magic schema property setter receives multiple arguments', function (): void {
    Schema::make('videoObject')->name('Introducing Laravel Head', 'https://example.com/video');
})->throws(
    BadMethodCallException::class,
    'Magic schema property setters accept a single value, and [Laravel\Head\Schema\GenericSchemaObject] does not define a [name] method.',
);

it('makes schema objects directly from class names without registration', function (): void {
    Head::schema(
        Schema::make(JobPosting::class)
            ->title('Senior Laravel Developer')
            ->datePosted('2026-05-13')
    );

    expect(Head::toHtml())
        ->toContain('"@type":"JobPosting"')
        ->toContain('"title":"Senior Laravel Developer"');
});

it('sets the schema node identifier', function (): void {
    expect(Schema::organization()->id('https://example.com/#organization')->name('Acme')->toArray())
        ->toBe(['@type' => 'Organization', '@id' => 'https://example.com/#organization', 'name' => 'Acme']);
});

it('references schema nodes by identifier', function (): void {
    expect(Schema::ref('#organization')->toArray())->toBe(['@id' => '#organization']);

    expect(Schema::faq()->set('publisher', Schema::ref('#organization'))->toArray())
        ->toBe(['@type' => 'FAQPage', 'publisher' => ['@id' => '#organization']]);
});

it('accepts references in typed schema setters', function (): void {
    expect(Schema::article()->author(Schema::ref('#author'))->toArray()['author'])->toBe(['@id' => '#author'])
        ->and(Schema::product()->brand(Schema::ref('#brand'))->toArray()['brand'])->toBe(['@id' => '#brand'])
        ->and(Schema::event()->organizer(Schema::ref('#organization'))->toArray()['organizer'])->toBe(['@id' => '#organization'])
        ->and(Schema::event()->location(Schema::ref('#venue'))->toArray()['location'])->toBe(['@id' => '#venue'])
        ->and(Schema::event()->performer([Schema::ref('#band'), Schema::person()->name('Taylor')])->toArray()['performer'])
        ->toBe([['@id' => '#band'], ['@type' => 'Person', 'name' => 'Taylor']]);
});

it('accepts JSON LD graph documents', function (): void {
    Head::schema([
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme'],
            ['@type' => 'WebSite', 'publisher' => ['@id' => '#organization']],
        ],
    ]);

    expect(Head::toHtml())->toContain('"@graph":[{"@type":"Organization","@id":"#organization","name":"Acme"}');
});

it('rejects invalid JSON LD graph documents', function (mixed $graph, string $message): void {
    Head::schema(['@context' => 'https://schema.org', '@graph' => $graph]);

    expect(fn (): string => Head::toHtml())->toThrow(InvalidSchema::class, $message);
})->with([
    'not a list' => [['organization' => ['@type' => 'Organization']], 'JSON-LD @graph must be a list of schema nodes.'],
    'scalar node' => [['#organization'], 'JSON-LD @graph must be a list of schema nodes.'],
    'node context' => [[['@context' => 'https://schema.org', '@type' => 'Organization']], 'JSON-LD @graph nodes may not define their own @context.'],
    'missing type' => [[['@id' => '#organization']], 'JSON-LD schemas must define an @type.'],
    'empty value' => [[['@type' => 'Organization', 'name' => '']], 'JSON-LD schemas may not contain null or empty string values.'],
]);

it('keeps schemas without an identifier in separate JSON LD blocks', function (): void {
    Head::schema(Schema::webSite()->name('Acme'))->schema(Schema::webPage()->name('Home'));

    expect(substr_count(Head::toHtml(), '<script type="application/ld+json">'))->toBe(2);
});

it('keeps a lone identified schema in its own JSON LD block', function (): void {
    Head::schema(Schema::organization()->id('#organization')->name('Acme'));

    expect(Head::toArray()['schemas'])->toBe([
        ['@context' => 'https://schema.org', '@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme'],
    ]);
});

it('combines schemas into one JSON LD graph once any of them has an identifier', function (): void {
    Head::schema(Schema::organization()->id('#organization')->name('Acme'))
        ->schema(Schema::faq()->set('publisher', Schema::ref('#organization')))
        ->schema(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Acme']);

    expect(Head::toArray()['schemas'])->toBe([[
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme'],
            ['@type' => 'FAQPage', 'publisher' => ['@id' => '#organization']],
            ['@type' => 'WebSite', 'name' => 'Acme'],
        ],
    ]])->and(substr_count(Head::toHtml(), '<script type="application/ld+json">'))->toBe(1);
});

it('merges graph nodes that share an identifier with later properties winning', function (): void {
    Head::defaults(fn (HeadBuilder $head) => $head
        ->schema(Schema::organization()->id('#organization')->name('Acme')->url('https://acme.test'))
        ->schema(Schema::webSite()->name('Acme')));

    Head::schema(Schema::webPage()->name('Home'))
        ->schema(['@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme Inc.'])
        ->schema(Schema::organization()->id('#organization')->logo('https://acme.test/logo.png'));

    expect(Head::toArray()['schemas'][0]['@graph'])->toBe([
        ['@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme Inc.', 'url' => 'https://acme.test', 'logo' => 'https://acme.test/logo.png'],
        ['@type' => 'WebSite', 'name' => 'Acme'],
        ['@type' => 'WebPage', 'name' => 'Home'],
    ]);
});

it('rejects graph nodes with a context other than schema org', function (): void {
    Head::schema(Schema::organization()->id('#organization')->name('Acme'))
        ->schema(['@context' => 'https://example.com/vocab', '@type' => 'Thing']);

    expect(fn (): string => Head::toHtml())->toThrow(InvalidSchema::class, 'JSON-LD @graph nodes may not define their own @context.');
});
