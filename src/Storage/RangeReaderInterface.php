<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage;

interface RangeReaderInterface
{
    public function read(string $path, int $start, int $end): string;
}
