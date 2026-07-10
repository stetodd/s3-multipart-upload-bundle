<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage;

use Aws\S3\S3Client;
use Stetodd\S3MultipartUploadBundle\Model\MultipartDescriptor;
use Stetodd\S3MultipartUploadBundle\Model\Part;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class S3MultipartStorage implements MultipartStorageInterface
{
    public function __construct(
        private S3Client $client,
        private UploadKeyCreator $uploadKeyCreator,
        private NormalizerInterface $serializer,
        private RangeReaderInterface $rangeReader,
        private string $bucket,
        private string $basePath = '',
        private string $tag = '',
    ) {
    }

    public function createMultipartUpload(
        string $filename,
        string $contentType,
    ): MultipartDescriptor {
        $key = $this->prefixPath($this->uploadKeyCreator->create($filename, ''));

        $response = $this->client->createMultipartUpload([
            'Bucket' => $this->bucket,
            'Key' => $key,
            'ContentType' => $contentType,
            // Tagging not supported in R2: https://developers.cloudflare.com/r2/api/s3/api/
            // 'Tagging' => sprintf('CreatedWithTag=%s', $this->tag),
        ]);

        $uploadId = $response->hasKey('UploadId') && is_string($response->get('UploadId'))
            ? (string) $response->get('UploadId')
            : throw new \RuntimeException('AWS SDK Response did not return UploadId as expected');

        return new MultipartDescriptor(
            $filename,
            $uploadId,
            $key,
            $this->bucket,
            $this->tag,
        );
    }

    /**
     * @param Part[] $parts
     */
    public function completeMultipartUpload(
        string $uploadId,
        string $key,
        array $parts,
    ): void {
        $parts = $this->serializer->normalize($parts, 'array');

        /** @var array<array{PartNumber: int, ETag: string}> $parts */
        $this->client->completeMultipartUpload([
            'Bucket' => $this->bucket,
            'Key' => $key,
            'UploadId' => $uploadId,
            'MultipartUpload' => [
                'Parts' => $parts,
            ],
        ]);

        // CompleteMultipartUpload can return before S3 has finished assembling the
        // parts into a retrievable object. Consumers of MultipartUploadCompleted read
        // the object immediately (mime/size/hash/moderation), so block until the object
        // is actually retrievable rather than letting those readers race finalisation.
        $this->client->waitUntil('ObjectExists', [
            'Bucket' => $this->bucket,
            'Key' => $key,
            '@waiter' => [
                'delay' => 1,
                'maxAttempts' => 15,
            ],
        ]);
    }

    public function abortMultipartUpload(string $uploadId, string $key): void
    {
        $this->client->abortMultipartUpload([
            'Bucket' => $this->bucket,
            'Key' => $key,
            'UploadId' => $uploadId,
        ]);
    }

    // TODO: Return an array of Part objects
    public function getMultipartParts(string $uploadId, string $key): array
    {
        $parts = [];
        $getParts = true;
        $startAt = 0;
        $maxIterations = 10000;
        $iteration = 0;

        // Get parts uploaded so far
        while ($getParts && $iteration < $maxIterations) {
            $partsPage = $this->listPartsPage($uploadId, $key, $startAt, $parts);

            if ($partsPage['isTruncated']) {
                $startAt = $partsPage['nextPartNumberMarker'] ?? throw new \LogicException('No nextPartNumberMarker in result');
            } else {
                $getParts = false;
            }

            ++$iteration;
        }

        return $parts;
    }

    /** @return array{isTruncated: bool, nextPartNumberMarker?: int} */
    private function listPartsPage(string $uploadId, string $key, int $startAt, array &$parts): array
    {
        // Configure response
        $response = [
            'isTruncated' => false,
        ];

        // Get list of parts uploaded
        $result = $this->client->listParts([
            'Bucket' => $this->bucket,
            'Key' => $key,
            'PartNumberMarker' => $startAt,
            'UploadId' => $uploadId,
        ]);

        // Add found parts to parts array
        if ($result->hasKey('Parts')) {
            /** @psalm-suppress MixedAssigment
             * @psalm-suppress MixedArgument
             */
            array_push($parts, ...$result->get('Parts'));
        }

        // Check if parts are truncated
        if ($result->hasKey('IsTruncated') && $result->get('IsTruncated') !== null && $result->get('IsTruncated') !== false) {
            $response['isTruncated'] = true;
            /** @psalm-suppress MixedAssignment */
            $response['nextPartNumberMarker'] = $result->get('NextPartNumberMarker');
            assert(is_int($response['nextPartNumberMarker']));
        }

        return $response;
    }

    public function getTemporaryMultipartUrl(string $uploadId, string $key, int $partNumber, int|string|\DateTimeInterface $expires): string
    {
        $command = $this->client->getCommand('UploadPart', [
            'Bucket' => $this->bucket,
            'Key' => $key,
            'PartNumber' => $partNumber,
            'UploadId' => $uploadId,
            'Body' => '',
        ]);

        return (string) $this->client->createPresignedRequest($command, $expires)->getUri();
    }

    /**
     * @param int|string|\DateTimeInterface $expires The time at which the URL should
     *                                               expire. This can be a Unix
     *                                               timestamp, a PHP DateTime object,
     *                                               or a string that can be evaluated
     *                                               by strtotime().
     */
    public function getTemporaryUrl(string $key, int|string|\DateTimeInterface $expires): string
    {
        $command = $this->client->getCommand('GetObject', [
            'Bucket' => $this->bucket,
            'Key' => $key,
        ]);

        return (string) $this->client->createPresignedRequest($command, $expires)->getUri();
    }

    public function readRange(string $path, int $start, int $end): string
    {
        return $this->rangeReader->read(
            $this->prefixPath($path),
            $start,
            $end,
        );
    }

    private function prefixPath(string $path): string
    {
        $prefix = trim($this->basePath, '/');
        if ($prefix === '') {
            return ltrim($path, '/');
        }

        return $prefix.'/'.ltrim($path, '/');
    }
}
