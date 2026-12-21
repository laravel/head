<?php

declare(strict_types=1);

use Laravel\Head\Enums\OfferAvailability;
use Laravel\Head\Exceptions\InvalidSchema;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;
use Laravel\Head\HeadBuilder;
use Laravel\Head\Schema\Article;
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

it('handles numeric breadcrumb names in bulk items', function (): void {
    Head::schema(
        Schema::breadcrumbs()
            ->items([
                '1984' => 'https://example.com/books/1984',
            ])
    );

    expect(Head::toHtml())
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('"position":1,"name":"1984"')
        ->toContain('"item":"https://example.com/books/1984"');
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

it('handles numeric faq question names in bulk questions', function (): void {
    Head::schema(
        Schema::faq()->questions([
            '1984' => 'A novel by George Orwell.',
        ])
    );

    expect(Head::toHtml())
        ->toContain('"@type":"FAQPage"')
        ->toContain('"name":"1984"')
        ->toContain('"text":"A novel by George Orwell."');
});

it('sets person image, same as and identifier properties', function (): void {
    Head::schema(
        Schema::person()
            ->name('Taylor Otwell')
            ->url('https://example.com/taylor')
            ->image('https://example.com/taylor.jpg')
            ->sameAs('https://twitter.com/taylorotwell', 'https://github.com/taylorotwell')
            ->identifier('taylorotwell')
    );

    expect(Head::toHtml())
        ->toContain('"@type":"Person"')
        ->toContain('"image":"https://example.com/taylor.jpg"')
        ->toContain('"sameAs":["https://twitter.com/taylorotwell","https://github.com/taylorotwell"]')
        ->toContain('"identifier":"taylorotwell"');
});

it('keeps a single same as url a string and accepts a property value identifier', function (): void {
    $person = Schema::person()
        ->sameAs('https://steamcommunity.com/id/example')
        ->identifier(
            Schema::make('PropertyValue')
                ->propertyID('steamId')
                ->value('76561198000000000')
        );

    expect($person->toArray())
        ->toBe([
            '@type' => 'Person',
            'sameAs' => 'https://steamcommunity.com/id/example',
            'identifier' => [
                '@type' => 'PropertyValue',
                'propertyID' => 'steamId',
                'value' => '76561198000000000',
            ],
        ]);
});

it('accepts same as urls as an array or a mix of arrays and strings', function (): void {
    expect(Schema::person()->sameAs(['https://x.com/taylorotwell', 'https://github.com/taylorotwell'])->toArray())
        ->toBe([
            '@type' => 'Person',
            'sameAs' => ['https://x.com/taylorotwell', 'https://github.com/taylorotwell'],
        ])
        ->and(Schema::organization()->sameAs(['https://x.com/laravelphp'], 'https://github.com/laravel')->toArray())
        ->toBe([
            '@type' => 'Organization',
            'sameAs' => ['https://x.com/laravelphp', 'https://github.com/laravel'],
        ])
        ->and(Schema::organization()->sameAs(['https://x.com/laravelphp'])->toArray())
        ->toBe([
            '@type' => 'Organization',
            'sameAs' => 'https://x.com/laravelphp',
        ]);
});

it('omits same as when no urls are given', function (): void {
    expect(Schema::person()->name('Taylor Otwell')->sameAs()->sameAs([])->toArray())
        ->toBe([
            '@type' => 'Person',
            'name' => 'Taylor Otwell',
        ]);
});

it('accepts an image object logo so the organization logo may carry its dimensions', function (): void {
    $organization = Schema::organization()
        ->name('Laravel')
        ->sameAs('https://twitter.com/laravelphp')
        ->logo(
            Schema::imageObject()
                ->url('https://example.com/logo.png')
                ->width(600)
                ->height(60)
        );

    expect($organization->toArray())
        ->toBe([
            '@type' => 'Organization',
            'name' => 'Laravel',
            'sameAs' => 'https://twitter.com/laravelphp',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => 'https://example.com/logo.png',
                'width' => 600,
                'height' => 60,
            ],
        ]);
});

it('adds extra properties to a faq question', function (): void {
    Head::schema(
        Schema::faq()->question('What is Laravel Head?', 'A fluent API for managing the document head.', [
            'url' => 'https://example.com/faq#what-is-laravel-head',
            'datePublished' => '2026-05-13',
            'inLanguage' => 'en-US',
            'answerCount' => 1,
        ])
    );

    expect(Head::toHtml())
        ->toContain('"@type":"Question"')
        ->toContain('"url":"https://example.com/faq#what-is-laravel-head"')
        ->toContain('"datePublished":"2026-05-13"')
        ->toContain('"inLanguage":"en-US"')
        ->toContain('"answerCount":1')
        ->toContain('"acceptedAnswer":{"@type":"Answer","text":"A fluent API for managing the document head."}');
});

it('accepts an answer schema object so the answer may carry its own properties', function (): void {
    $faq = Schema::faq()->question(
        'What is Laravel Head?',
        Schema::make('Answer')
            ->text('A fluent API for managing the document head.')
            ->date('dateModified', new DateTimeImmutable('2026-05-13T10:00:00+00:00'))
    );

    expect($faq->toArray()['mainEntity'][0]['acceptedAnswer'])
        ->toBe([
            '@type' => 'Answer',
            'text' => 'A fluent API for managing the document head.',
            'dateModified' => '2026-05-13T10:00:00+00:00',
        ]);
});

it('snapshots an answer schema object when the question is added', function (): void {
    $answer = Schema::make('Answer')->text('Original answer.');

    $faq = Schema::faq()->question('First?', $answer);
    $answer->text('Changed answer.');
    $faq->question('Second?', 'Another answer.');

    expect($faq->toArray()['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Original answer.');
});

it('coerces dates in extra faq question properties', function (): void {
    $faq = Schema::faq()->question('When?', 'Now.', [
        'datePublished' => new DateTimeImmutable('2026-05-13T10:00:00+00:00'),
    ]);

    expect($faq->toArray()['mainEntity'][0]['datePublished'])->toBe('2026-05-13T10:00:00+00:00');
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

it('conditionally sets schema properties with when and unless', function (): void {
    Head::schema(
        Schema::article()
            ->headline('Introducing Laravel Head')
            ->when('2026-05-14', fn (Article $schema, string $date): Article => $schema->modifiedAt($date))
            ->when(null, fn (Article $schema): Article => $schema->publishedAt('2026-05-13'))
            ->unless(false, fn (Article $schema): Article => $schema->description('A fluent API for the document head.'))
    );

    expect(Head::toHtml())
        ->toContain('"dateModified":"2026-05-14"')
        ->toContain('"description":"A fluent API for the document head."')
        ->not->toContain('"datePublished"')
        ->not->toContain('"when"')
        ->not->toContain('"unless"');
});

it('skips null schema property values', function (): void {
    Head::schema(
        Schema::article()
            ->headline('Introducing Laravel Head')
            ->set('description', null)
    )->schema(
        Schema::make('videoObject')
            ->name('Introducing Laravel Head')
            ->uploadDate(null)
    );

    expect(Head::toHtml())
        ->toContain('"headline":"Introducing Laravel Head"')
        ->not->toContain('"description"')
        ->not->toContain('"uploadDate"');
});

it('sets magic schema properties called without a value to true', function (): void {
    Head::schema(
        Schema::make('videoObject')
            ->name('Introducing Laravel Head')
            ->isFamilyFriendly()
    );

    expect(Head::toHtml())->toContain('"isFamilyFriendly":true');
});

it('sets product identifiers', function (): void {
    Head::schema(
        Schema::product()
            ->name('Smart Speaker')
            ->category('Electronics > Audio')
            ->mpn('SPK-2026-X')
            ->gtin('https://id.gs1.org/01/09506000134376')
            ->gtin8('12345670')
            ->gtin12('012345678905')
            ->gtin13('9780201379624')
            ->gtin14('10012345678902')
    );

    expect(Head::toHtml())
        ->toContain('"category":"Electronics \\u003E Audio"')
        ->toContain('"mpn":"SPK-2026-X"')
        ->toContain('"gtin":"https://id.gs1.org/01/09506000134376"')
        ->toContain('"gtin8":"12345670"')
        ->toContain('"gtin12":"012345678905"')
        ->toContain('"gtin13":"9780201379624"')
        ->toContain('"gtin14":"10012345678902"');
});

it('accepts a schema object as the product category', function (): void {
    $product = Schema::product()->category(Schema::make('CategoryCode')->set('codeValue', '1234'));

    expect($product->toArray()['category'])->toBe(['@type' => 'CategoryCode', 'codeValue' => '1234']);
});

it('accepts multiple product categories', function (): void {
    $product = Schema::product()->category([
        'Electronics > Audio',
        Schema::make('CategoryCode')->set('codeValue', '1234'),
    ]);

    expect($product->toArray()['category'])->toBe([
        'Electronics > Audio',
        ['@type' => 'CategoryCode', 'codeValue' => '1234'],
    ]);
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
        ->and(Schema::product()->category(Schema::ref('#category'))->toArray()['category'])->toBe(['@id' => '#category'])
        ->and(Schema::event()->organizer(Schema::ref('#organization'))->toArray()['organizer'])->toBe(['@id' => '#organization'])
        ->and(Schema::event()->location(Schema::ref('#venue'))->toArray()['location'])->toBe(['@id' => '#venue'])
        ->and(Schema::event()->performer([Schema::ref('#band'), Schema::person()->name('Taylor')])->toArray()['performer'])
        ->toBe([['@id' => '#band'], ['@type' => 'Person', 'name' => 'Taylor']]);
});

it('accepts references to main entities, images and logos', function (string $type, string $property): void {
    expect(Schema::make($type)->{$property}(Schema::ref('#node'))->toArray()[$property])->toBe(['@id' => '#node']);
})->with([
    ['profilePage', 'mainEntity'],
    ['organization', 'logo'],
    ['brand', 'logo'],
    ['article', 'image'],
    ['event', 'image'],
    ['person', 'image'],
    ['product', 'image'],
    ['softwareApplication', 'image'],
]);

it('accepts references as list items', function (): void {
    expect(Schema::itemList()->item(Schema::ref('#one'))->items([Schema::ref('#two')])->items(['three' => Schema::ref('#three')])->toArray()['itemListElement'])->toBe([
        ['@type' => 'ListItem', 'position' => 1, 'item' => ['@id' => '#one']],
        ['@type' => 'ListItem', 'position' => 2, 'item' => ['@id' => '#two']],
        ['@type' => 'ListItem', 'position' => 3, 'item' => ['@id' => '#three']],
    ]);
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
        ->schema(['@context' => 'https://schema.org', '@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme Inc.'])
        ->schema(Schema::organization()->id('#organization')->logo('https://acme.test/logo.png'));

    expect(Head::toArray()['schemas'][0]['@graph'])->toBe([
        ['@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme Inc.', 'url' => 'https://acme.test', 'logo' => 'https://acme.test/logo.png'],
        ['@type' => 'WebSite', 'name' => 'Acme'],
        ['@type' => 'WebPage', 'name' => 'Home'],
    ]);
});

it('validates each schema the same way with or without an identified schema beside it', function (array $schema): void {
    Head::schema(Schema::organization()->id('#organization')->name('Acme'))->schema($schema);

    expect(fn (): string => Head::toHtml())->toThrow(InvalidSchema::class, 'JSON-LD schemas must use the https://schema.org context.');
})->with([
    'missing context' => [['@type' => 'WebSite', 'name' => 'Acme']],
    'other context' => [['@context' => 'https://example.com/vocab', '@type' => 'Thing']],
]);

it('combines raw JSON LD graph documents with other schemas', function (): void {
    Head::schema([
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme'],
            ['@type' => 'WebSite', 'name' => 'Acme'],
        ],
    ])->schema([
        '@context' => 'https://schema.org',
        '@graph' => [['@type' => 'Organization', '@id' => '#organization', 'url' => 'https://acme.test']],
    ])->schema(Schema::article()->headline('Hello')->author(Schema::ref('#organization')));

    expect(Head::toArray()['schemas'])->toBe([[
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme', 'url' => 'https://acme.test'],
            ['@type' => 'WebSite', 'name' => 'Acme'],
            ['@type' => 'Article', 'headline' => 'Hello', 'author' => ['@id' => '#organization']],
        ],
    ]]);
});

it('leaves malformed graph nodes out of the combined graph in production', function (): void {
    app()->instance('env', 'production');

    Head::schema(['@context' => 'https://schema.org', '@graph' => ['#organization']])
        ->schema(Schema::organization()->id('#organization')->name('Acme'));

    expect(Head::toArray()['schemas'])->toBe([[
        '@context' => 'https://schema.org',
        '@graph' => [['@type' => 'Organization', '@id' => '#organization', 'name' => 'Acme']],
    ]]);
});
