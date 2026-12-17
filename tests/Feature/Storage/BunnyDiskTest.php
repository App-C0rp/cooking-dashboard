<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use PlatformCommunity\Flysystem\BunnyCDN\BunnyCDNAdapter;

beforeEach(function (): void {
    config([
        'filesystems.disks.bunny.storage_zone' => 'orange-media',
        'filesystems.disks.bunny.api_key' => 'storage-password',
        'filesystems.disks.bunny.url' => 'https://media.example.b-cdn.net',
    ]);
});

it('keeps media on a Bunny Storage zone', function (): void {
    expect(Storage::disk('bunny')->getAdapter())->toBeInstanceOf(BunnyCDNAdapter::class);
});

it('serves media through the pull zone', function (): void {
    expect(Storage::disk('bunny')->url('media/1/koshari.jpg'))->toBe('https://media.example.b-cdn.net/media/1/koshari.jpg');
});

it('keeps media on the public disk unless MEDIA_DISK says otherwise', function (): void {
    expect(config('media-library.disk_name'))->toBe('public');
});
