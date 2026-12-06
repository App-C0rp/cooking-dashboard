<?php

namespace Modules\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Modules\Core\Enums\AttachmentType;
use Modules\Core\Models\Media;
use Symfony\Component\Mime\MimeTypes;

/**
 * Validates submitted media ids (files uploaded beforehand through the upload endpoint): every id must exist,
 * be within the size limit and have one of the allowed types.
 */
class ValidMediaRule implements ValidationRule
{
    public function __construct(protected string $allowedExtensions = '', protected int $maxSizeInKB = 2048) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value) {
            return;
        }

        $mediaIds = array_unique(Arr::wrap($value));

        if (collect($mediaIds)->contains(fn (mixed $id): bool => ! is_numeric($id))) {
            $fail(__('core::validation.uploaded_file_is_invalid'));

            return;
        }

        $validMediaCount = Media::query()
            ->whereIn('id', $mediaIds)
            ->where('size', '<=', $this->maxSizeInKB * 1024)
            ->whereIn('mime_type', $this->allowedMimeTypes())
            ->count();

        if ($validMediaCount !== count($mediaIds)) {
            $fail(__('core::validation.uploaded_file_is_invalid'));
        }
    }

    /**
     * @return array<int, string>
     */
    protected function allowedMimeTypes(): array
    {
        $mimeTypes = new MimeTypes;

        return collect(explode(',', $this->allowedExtensions))
            ->filter()
            ->flatMap(fn (string $extension): array => $mimeTypes->getMimeTypes($extension))
            ->reject(fn (string $mimeType): bool => in_array($mimeType, AttachmentType::restrictedMimeTypes()))
            ->values()
            ->all();
    }
}
