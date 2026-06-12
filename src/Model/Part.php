<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Model;

use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

class Part
{
    #[Assert\NotBlank]
    #[SerializedName('PartNumber')]
    public ?int $partNumber = null;

    #[Assert\NotBlank]
    #[SerializedName('ETag')]
    public ?string $etag = null;
}
