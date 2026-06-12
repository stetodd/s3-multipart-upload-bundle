<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage\S3;

use Psr\Http\Message\StreamInterface;
use Stetodd\S3MultipartUploadBundle\Storage\RangeReaderInterface;

class S3RangeReader implements RangeReaderInterface
{
    public function __construct(
        private S3ClientInterface $s3Client,
        private string $bucket,
    ) {
    }

    public function read(string $path, int $start, int $end): string
    {
        $result = $this->s3Client
            ->getObject([
                'Bucket' => $this->bucket,
                'Key' => $path,
                'Range' => "bytes=$start-$end",
            ]);

        /** @var ?StreamInterface $body */
        $body = $result->get('Body');
        if ($body === null) {
            return '';
        }

        return $body->getContents();
    }
}
