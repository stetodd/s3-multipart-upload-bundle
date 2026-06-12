<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;

final class MultipartUploadAborted extends Event
{
    public function __construct(
        public readonly string $uploadId,
        public readonly string $key,
        public readonly string $target,
    ) {
    }
}
