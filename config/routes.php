<?php

declare(strict_types=1);

use Stetodd\S3MultipartUploadBundle\Controller\MultipartUploadController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('s3_multipart_upload_options', '/create')
        ->controller([MultipartUploadController::class, 'handlePreflight'])
        ->methods(['OPTIONS']);

    $routes->add('s3_multipart_upload_post', '/create')
        ->controller([MultipartUploadController::class, 'createMultipartUpload'])
        ->methods(['POST'])
        ->defaults(['_format' => 'json']);

    $routes->add('s3_multipart_upload_sign_part_upload', '/parts/sign')
        ->controller([MultipartUploadController::class, 'signPartUpload'])
        ->methods(['GET'])
        ->defaults(['_format' => 'json']);

    $routes->add('s3_multipart_upload_complete', '/complete')
        ->controller([MultipartUploadController::class, 'completeMultipartUpload'])
        ->methods(['POST'])
        ->defaults(['_format' => 'json']);

    $routes->add('s3_multipart_upload_abort', '/abort')
        ->controller([MultipartUploadController::class, 'abortMultipartUpload'])
        ->methods(['DELETE'])
        ->defaults(['_format' => 'json']);
};
