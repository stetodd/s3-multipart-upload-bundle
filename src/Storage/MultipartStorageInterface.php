<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage;

use Stetodd\S3MultipartUploadBundle\Model\MultipartDescriptor;
use Stetodd\S3MultipartUploadBundle\Model\Part;

interface MultipartStorageInterface
{
    public function createMultipartUpload(string $filename, string $contentType): MultipartDescriptor;

    /**
     * @param Part[] $parts
     */
    public function completeMultipartUpload(string $uploadId, string $key, array $parts): void;

    public function abortMultipartUpload(string $uploadId, string $key): void;

    public function getMultipartParts(string $uploadId, string $key): array;

    public function getTemporaryMultipartUrl(string $uploadId, string $key, int $partNumber, int|string|\DateTimeInterface $expires): string;

    public function getTemporaryUrl(string $key, int|string|\DateTimeInterface $expires): string;

    public function readRange(string $path, int $start, int $end): string;
}
