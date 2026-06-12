<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage;

use Psr\Container\ContainerInterface;

class TargetStorageLocator
{
    public function __construct(
        private ContainerInterface $storages,
    ) {
    }

    public function has(string $target): bool
    {
        return $this->storages->has($target);
    }

    public function get(string $target): MultipartStorageInterface
    {
        if (!$this->storages->has($target)) {
            throw new \RuntimeException(sprintf('No storage configured for target "%s". Configure it under stetodd_s3_multipart_upload.targets.', $target));
        }

        /** @var MultipartStorageInterface */
        return $this->storages->get($target);
    }
}
