<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Upload;

readonly class ResolvedUpload
{
    public function __construct(
        public string $key,
        public string $target,
    ) {
    }
}
