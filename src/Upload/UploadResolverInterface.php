<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Upload;

interface UploadResolverInterface
{
    /**
     * Resolve an S3 multipart upload id to the object key and configured
     * target it was created against. Implementations are expected to look
     * this up from wherever they persisted the upload on creation.
     *
     * @throws UploadNotFoundException when the upload id is unknown
     */
    public function resolve(string $uploadId): ResolvedUpload;
}
