<?php

namespace HiEvents\Http\Request\Image;

use HiEvents\DomainObjects\Enums\ImageType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateImageRequest extends FormRequest
{
    // Under Cloudflare's 100 MB request limit.
    public const MAX_VIDEO_KILOBYTES = 95 * 1024;

    public const VIDEO_MIME_TYPES = ['video/mp4', 'video/quicktime', 'video/webm', 'video/x-m4v'];

    public function isVideo(): bool
    {
        $file = $this->file('image');

        return $file !== null && str_starts_with((string)$file->getMimeType(), 'video/');
    }

    public function rules(): array
    {
        $imageType = $this->input('image_type')
            ? ImageType::fromName($this->input('image_type'))
            : ImageType::GENERIC;

        [$minWidth, $minHeight] = ImageType::getMinimumDimensionsMap($imageType);

        if ($imageType === ImageType::EVENT_COVER && $this->isVideo()) {
            return [
                'image' => [
                    'required',
                    'file',
                    'max:' . self::MAX_VIDEO_KILOBYTES,
                    'mimetypes:' . implode(',', self::VIDEO_MIME_TYPES),
                ],
                'image_type' => ['required', Rule::in(ImageType::uploadableValues())],
                'entity_id' => ['required', 'integer'],
            ];
        }

        return [
            'image' => [
                'required',
                'image',
                'max:30720', //30mb
                'dimensions:min_width=' . $minWidth . ',min_height=' . $minHeight . ',max_width=10000,max_height=10000',
                'mimes:jpeg,png,jpg,webp,gif',
                'extensions:jpeg,png,jpg,webp,gif',
            ],
            'image_type' => [
                Rule::in(ImageType::uploadableValues()),
                'required_with:entity_id'
            ],
            'entity_id' => ['integer', 'required_with:image_type'],
        ];
    }

    public function messages(): array
    {
        $imageType = $this->input('image_type')
            ? ImageType::fromName($this->input('image_type'))
            : ImageType::GENERIC;

        [$minWidth, $minHeight] = ImageType::getMinimumDimensionsMap($imageType);

        return [
            'image.max' => $this->isVideo()
                ? __('The video must not be larger than :size MB.', ['size' => self::MAX_VIDEO_KILOBYTES / 1024])
                : __('The image must not be larger than 30 MB.'),
            'image.mimetypes' => __('The video must be an MP4, MOV or WebM file.'),
            'image.dimensions' => __('The image must be at least :minWidth x :minHeight pixels.', [
                'minWidth' => $minWidth,
                'minHeight' => $minHeight,
            ]),
            'entity_id.required_with' => __('The entity ID is required when type is provided.'),
            'image_type.required_with' => __('The type is required when entity ID is provided.'),
        ];
    }
}
