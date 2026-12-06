<?php

namespace Modules\Core\Enums;

use Symfony\Component\Mime\MimeTypes;

enum AttachmentType: string
{
    case Image = 'image';
    case Document = 'document';
    case Any = 'any';

    public function mimes(): string
    {
        return match ($this) {
            self::Image => 'jpg,jpeg,png,bmp,gif,svg,webp',
            self::Document => 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,rar,zip',
            self::Any => implode(',', array_unique([...self::Image->extensions(), ...self::Document->extensions()])),
        };
    }

    /**
     * @return array<int, string>
     */
    public function extensions(): array
    {
        return explode(',', $this->mimes());
    }

    public function label(): string
    {
        return __("core::enums.attachment_types.{$this->value}");
    }

    public function mimeTypes(): string
    {

        $mimeTypes = new MimeTypes;

        return collect(explode(',', $this->mimes()))->flatMap(function ($item) use ($mimeTypes) {
            if (empty($item)) {
                return;
            }

            return $mimeTypes->getMimeTypes($item);

        })->filter(fn ($item) => ! in_array($item, self::restrictedMimeTypes()))->implode(',');

    }

    public function maxFileSize(?string $unit = null): float
    {
        $factor = match ($unit) {
            'KB' => 1024,
            default => 1
        };

        return match ($this) {
            self::Image => min(config('media-library.max_file_size'), config('model-media-library.max_image_size')),
            self::Document => min(config('media-library.max_file_size'), config('model-media-library.max_document_size')),
            self::Any => max(self::Image->maxFileSize(), self::Document->maxFileSize()),
        } / $factor;
    }

    public static function restrictedMimeTypes(): array
    {
        return ['image/apng', 'image/vnd.mozilla.apng', 'application/acrobat', 'application/nappdf', 'application/x-pdf', 'image/pdf', 'zz-application/*'];
    }
}
