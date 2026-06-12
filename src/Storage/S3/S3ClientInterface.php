<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage\S3;

interface S3ClientInterface
{
    /**
     * @param array<string, mixed> $args
     */
    public function getObject(array $args): S3ResultInterface;
}
