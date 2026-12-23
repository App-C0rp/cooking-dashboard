<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Enums\VideoSource;
use App\Rules\ExistingVideoFile;
use App\Support\Media\VideoPath;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * The video of a `HasVideo` model: a switch between uploading a file and linking one already on the media disk
 * (by path or URL), the input for the chosen source, and the read-only length. Only the chosen source is saved:
 * choosing upload clears the link, and linking deletes the uploaded file (see `HasVideo`).
 */
class VideoFieldset extends Fieldset
{
    private const int MAX_PATH_LENGTH = 1024;

    protected bool $isVideoRequired = false;

    public static function make(Htmlable|Closure|string|null $label = null): static
    {
        return parent::make($label ?? __('dashboard.video.label'));
    }

    public function videoRequired(): static
    {
        $this->isVideoRequired = true;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->columns(1);

        $this->schema(fn (): array => [
            $this->sourceInput(),
            $this->uploadInput(),
            $this->linkInput(),
            $this->linkPreview(),
            $this->durationInput(),
        ]);
    }

    private function sourceInput(): ToggleButtons
    {
        return ToggleButtons::make('video_source')
            ->label(__('dashboard.video.source'))
            ->options(VideoSource::class)
            ->inline()
            ->default(VideoSource::Upload)
            ->live()
            ->dehydrated(false)
            ->afterStateHydrated(function (ToggleButtons $component, ?Model $record): void {
                $component->state(filled($record?->video_path) ? VideoSource::Link : VideoSource::Upload);
            });
    }

    private function uploadInput(): VideoUpload
    {
        return VideoUpload::make('video')
            ->label(__('dashboard.video.file'))
            ->helperText(__('dashboard.video.file_help'))
            ->visible(fn (Get $get): bool => self::isSource($get, VideoSource::Upload))
            ->required(fn (Get $get): bool => $this->isVideoRequired && self::isSource($get, VideoSource::Upload));
    }

    private function linkInput(): TextInput
    {
        return TextInput::make('video_path')
            ->label(__('dashboard.video.path'))
            ->helperText(__('dashboard.video.path_help'))
            ->maxLength(self::MAX_PATH_LENGTH)
            ->live(onBlur: true)
            ->rules(fn (Get $get): array => self::isSource($get, VideoSource::Link) ? [new ExistingVideoFile] : [])
            ->visible(fn (Get $get): bool => self::isSource($get, VideoSource::Link))
            ->required(fn (Get $get): bool => $this->isVideoRequired && self::isSource($get, VideoSource::Link))
            ->dehydratedWhenHidden()
            ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => self::isSource($get, VideoSource::Link)
                ? VideoPath::normalize($state)
                : null);
    }

    /**
     * Plays the linked file, so the admin sees it is the right one, and reads its length in the browser: the file
     * is not on this server.
     */
    private function linkPreview(): ViewField
    {
        return ViewField::make('video_preview')
            ->hiddenLabel()
            ->view('filament.forms.components.video-link-preview')
            ->viewData(fn (Get $get): array => ['url' => self::previewUrl($get('video_path'))])
            ->visible(fn (Get $get): bool => self::isSource($get, VideoSource::Link) && filled($get('video_path')))
            ->dehydrated(false);
    }

    /**
     * Shown greyed out: the admin never types it. Saved from the form only for a linked video, whose length the
     * browser preview fills in. An uploaded video's length comes from the file (see `VideoUpload`), so a stale value
     * in the form never overwrites it.
     */
    private function durationInput(): TextInput
    {
        return TextInput::make('video_duration')
            ->label(__('dashboard.video.duration'))
            ->helperText(__('dashboard.video.duration_help'))
            ->integer()
            ->minValue(1)
            ->disabled()
            ->dehydrated(fn (Get $get): bool => self::isSource($get, VideoSource::Link));
    }

    /**
     * Whether the form, as filled, gives the record a video: an uploaded file or a link, whichever source is chosen.
     * Call it from a field next to the fieldset.
     */
    public static function hasVideo(Get $get): bool
    {
        return self::isSource($get, VideoSource::Upload) ? filled($get('video')) : filled($get('video_path'));
    }

    private static function isSource(Get $get, VideoSource $source): bool
    {
        $state = $get('video_source');

        return ($state instanceof VideoSource ? $state : VideoSource::tryFrom((string) $state)) === $source;
    }

    private static function previewUrl(?string $input): ?string
    {
        $path = VideoPath::normalize($input);

        return $path === null ? null : VideoPath::url($path);
    }
}
