<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Event;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\Event;

final class MultipartUploadCompleted extends Event
{
    private ?Response $response = null;

    public function __construct(
        public readonly string $uploadId,
        public readonly string $key,
        public readonly string $target,
    ) {
    }

    public function setResponse(Response $response): void
    {
        $this->response = $response;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }
}
