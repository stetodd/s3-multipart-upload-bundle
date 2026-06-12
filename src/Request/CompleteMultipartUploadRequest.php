<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Request;

use Stetodd\S3MultipartUploadBundle\Model\Part;
use Symfony\Component\Validator\Constraints as Assert;

class CompleteMultipartUploadRequest
{
    #[Assert\NotBlank]
    public ?string $uploadId = null;

    /** @var Part[] */
    #[Assert\Valid]
    #[Assert\NotBlank]
    #[Assert\All([new Assert\Type(Part::class)])]
    #[Assert\Count(min: 1, minMessage: 'At least one value is required')]
    public ?array $parts = null;
}
