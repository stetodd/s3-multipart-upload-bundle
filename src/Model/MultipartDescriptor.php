<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Model;

readonly class MultipartDescriptor
{
    public function __construct(
        public string $filename,
        public string $uploadId,
        public string $key,
        public string $bucket,
        public string $tag,
    ) {
    }
}
