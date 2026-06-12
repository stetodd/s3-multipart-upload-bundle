<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Request;

use Symfony\Component\Validator\Constraints as Assert;

class CreateMultipartUploadRequest
{
    #[Assert\NotBlank]
    public ?string $targetType = null;

    #[Assert\NotBlank]
    public ?string $contentType = null;

    #[Assert\NotBlank]
    public ?string $filename = null;
}
