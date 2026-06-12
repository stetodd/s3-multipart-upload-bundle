<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage\S3;

interface S3ResultInterface
{
    public function get(string $key): mixed;
}
