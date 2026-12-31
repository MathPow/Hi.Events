<?php

namespace HiEvents\Services\Infrastructure\Image\DTO;

use Illuminate\Http\UploadedFile;

class TranscodedVideoDTO
{
    public function __construct(
        public readonly UploadedFile $video,
        public readonly UploadedFile $poster,
    ) {}
}
