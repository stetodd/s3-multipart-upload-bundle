<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Upload;

class UploadNotFoundException extends \RuntimeException
{
    public static function forUploadId(string $uploadId): self
    {
        return new self(sprintf('No upload found for upload id "%s"', $uploadId));
    }
}
