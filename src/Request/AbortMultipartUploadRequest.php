<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Request;

use Symfony\Component\Validator\Constraints as Assert;

class AbortMultipartUploadRequest
{
    #[Assert\NotBlank]
    public ?string $uploadId = null;
}
