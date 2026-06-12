<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Request;

use Symfony\Component\Validator\Constraints as Assert;

class SignMultipartPartRequest
{
    #[Assert\NotBlank]
    public ?string $uploadId = null;

    #[Assert\NotBlank]
    #[Assert\Range(min: 1, max: 10000)]
    public ?int $partNumber = null;
}
