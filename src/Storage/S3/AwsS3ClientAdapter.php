<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage\S3;

use Aws\S3\S3Client;

class AwsS3ClientAdapter implements S3ClientInterface
{
    public function __construct(
        private S3Client $client,
    ) {
    }

    public function getObject(array $args): S3ResultInterface
    {
        $result = $this->client->getObject($args);

        return new AwsResultAdapter($result);
    }
}
