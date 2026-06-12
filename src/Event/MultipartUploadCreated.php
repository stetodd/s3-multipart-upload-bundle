<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Event;

use Stetodd\S3MultipartUploadBundle\Model\MultipartDescriptor;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\Event;

final class MultipartUploadCreated extends Event
{
    private ?Response $response = null;

    public function __construct(
        public readonly MultipartDescriptor $descriptor,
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
