<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Storage;

class UploadKeyCreator
{
    public function create(string $filename, string $prefix = ''): string
    {
        $extension = pathinfo($filename, PATHINFO_EXTENSION);

        $name = \str_replace('.', '', \uniqid('', true));
        $suffix = sprintf('%s.%s', $name, $extension);

        if ($prefix === '' || $prefix === '/') {
            return $suffix;
        }

        // Remove trailing slash from prefix
        $prefix = rtrim($prefix, '/');

        // Remove leading slash from suffix
        $suffix = ltrim($suffix, '/');

        return $prefix.'/'.$suffix;
    }
}
