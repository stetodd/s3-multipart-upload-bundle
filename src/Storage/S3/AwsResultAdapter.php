<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage\S3;

use Aws\Result;

class AwsResultAdapter implements S3ResultInterface
{
    public function __construct(
        private Result $result,
    ) {
    }

    public function get(string $key): mixed
    {
        return $this->result->get($key);
    }
}
