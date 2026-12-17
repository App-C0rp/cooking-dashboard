<?php

declare(strict_types=1);

use App\Support\Media\VideoDuration;
use App\Support\Media\VideoPath;

beforeEach(function (): void {
    config([
        'media-library.disk_name' => 'bunny',
        'filesystems.disks.bunny.url' => 'https://orange.b-cdn.net',
    ]);
});

it('reduces a linked video to its path on the media disk', function (?string $input, ?string $path): void {
    expect(VideoPath::normalize($input))->toBe($path);
})->with([
    'a path' => ['videos/koshari.mp4', 'videos/koshari.mp4'],
    'a path with a leading slash' => ['/videos/koshari.mp4', 'videos/koshari.mp4'],
    'the file URL' => ['https://orange.b-cdn.net/videos/koshari.mp4', 'videos/koshari.mp4'],
    'an encoded file URL' => ['https://orange.b-cdn.net/videos/my%20koshari.mp4', 'videos/my koshari.mp4'],
    'another address of the file' => ['https://storage.bunnycdn.com/videos/koshari.mp4', 'videos/koshari.mp4'],
    'spaces around it' => ['  videos/koshari.mp4 ', 'videos/koshari.mp4'],
    'nothing' => ['', null],
    'null' => [null, null],
]);

it('plays a linked video from the media disk', function (): void {
    expect(VideoPath::url('videos/koshari.mp4'))->toBe('https://orange.b-cdn.net/videos/koshari.mp4');
});

it('reads the length of a video file', function (): void {
    expect(VideoDuration::ofFile(base_path('tests/Fixtures/three-seconds.mp4')))->toBe(3);
});

it('reads no length from a file that is not a video', function (): void {
    expect(VideoDuration::ofFile(base_path('composer.json')))->toBeNull();
});
