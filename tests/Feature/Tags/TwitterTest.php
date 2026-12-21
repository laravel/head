<?php

declare(strict_types=1);

use Laravel\Head\Enums\TwitterCard;
use Laravel\Head\Facades\Head;
use Laravel\Head\HeadBuilder;

it('renders twitter image tags', function (): void {
    Head::twitter(card: TwitterCard::SummaryWithLargeImage, image: 'https://example.com/twitter.jpg')
        ->twitterImage('https://example.com/twitter-alt.jpg', alt: 'Twitter alt');

    expect(Head::toHtml())
        ->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->toContain('<meta name="twitter:image" content="https://example.com/twitter-alt.jpg">')
        ->toContain('<meta name="twitter:image:alt" content="Twitter alt">');
});

it('does not render twitter fallback tags by default', function (): void {
    Head::title('Gallery')
        ->description('Gallery description.')
        ->ogImage('https://example.com/gallery.jpg', alt: 'Gallery image');

    expect(Head::toHtml())
        ->not->toContain('name="twitter:title"')
        ->not->toContain('name="twitter:description"')
        ->not->toContain('name="twitter:image"');

    expect(Head::toArray()['twitter'])->toBe([]);
});

it('falls back from document tags to twitter tags when configured', function (): void {
    Head::defaults(fn (HeadBuilder $head): HeadBuilder => $head->twitter());

    Head::title('Gallery')
        ->description('Gallery description.')
        ->ogImage('https://example.com/gallery.jpg', alt: 'Gallery image');

    expect(Head::toHtml())
        ->toContain('<meta name="twitter:title" content="Gallery">')
        ->toContain('<meta name="twitter:description" content="Gallery description.">')
        ->toContain('<meta name="twitter:image" content="https://example.com/gallery.jpg">')
        ->toContain('<meta name="twitter:image:alt" content="Gallery image">');

    expect(Head::toArray()['twitter']['image'])->toBe([
        'url' => 'https://example.com/gallery.jpg',
        'alt' => 'Gallery image',
    ]);
});

it('prefers explicit twitter image tags over open graph image tags', function (): void {
    Head::ogImage('https://example.com/gallery.jpg', alt: 'Gallery image')
        ->twitterImage('https://example.com/twitter.jpg', alt: 'Twitter image');

    expect(Head::toHtml())
        ->toContain('<meta name="twitter:image" content="https://example.com/twitter.jpg">')
        ->toContain('<meta name="twitter:image:alt" content="Twitter image">')
        ->not->toContain('<meta name="twitter:image" content="https://example.com/gallery.jpg">');

    expect(Head::toArray()['twitter']['image'])->toBe([
        'url' => 'https://example.com/twitter.jpg',
        'alt' => 'Twitter image',
    ]);
});

it('renders twitter player card tags', function (): void {
    Head::twitterPlayer(
        url: 'https://example.com/embed/video-123',
        width: 1280,
        height: 720,
        stream: 'https://example.com/videos/stream.mp4',
    );

    expect(Head::toHtml())
        ->toContain('<meta name="twitter:card" content="player">')
        ->toContain('<meta name="twitter:player" content="https://example.com/embed/video-123">')
        ->toContain('<meta name="twitter:player:width" content="1280">')
        ->toContain('<meta name="twitter:player:height" content="720">')
        ->toContain('<meta name="twitter:player:stream" content="https://example.com/videos/stream.mp4">');

    expect(Head::toArray()['twitter'])->toMatchArray([
        'card' => 'player',
        'player' => [
            'url' => 'https://example.com/embed/video-123',
            'width' => 1280,
            'height' => 720,
            'stream' => 'https://example.com/videos/stream.mp4',
        ],
    ]);
});

it('replaces the whole twitter player when set again', function (): void {
    Head::twitterPlayer('https://example.com/embed/1', 1280, 720, 'https://example.com/videos/1.mp4');
    Head::twitterPlayer('https://example.com/embed/2', 640, 360);

    expect(Head::toHtml())
        ->toContain('<meta name="twitter:player" content="https://example.com/embed/2">')
        ->not->toContain('twitter:player:stream');

    expect(Head::toArray()['twitter']['player'])->toBe([
        'url' => 'https://example.com/embed/2',
        'width' => 640,
        'height' => 360,
    ]);
});

it('switches an existing twitter card to player when a player is set', function (): void {
    Head::twitter(card: TwitterCard::SummaryWithLargeImage);
    Head::twitterPlayer('https://example.com/embed/1', 1280, 720);

    expect(Head::toArray()['twitter']['card'])->toBe('player');
});

it('allows the twitter card to be overridden after setting a player', function (): void {
    Head::twitterPlayer('https://example.com/embed/1', 1280, 720);
    Head::twitter(card: TwitterCard::Summary);

    expect(Head::toArray()['twitter']['card'])->toBe('summary');
});
