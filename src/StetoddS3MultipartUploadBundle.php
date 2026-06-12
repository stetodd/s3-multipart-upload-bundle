<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle;

use Stetodd\S3MultipartUploadBundle\Controller\MultipartUploadController;
use Stetodd\S3MultipartUploadBundle\Storage\S3\AwsS3ClientAdapter;
use Stetodd\S3MultipartUploadBundle\Storage\S3\S3RangeReader;
use Stetodd\S3MultipartUploadBundle\Storage\S3MultipartStorage;
use Stetodd\S3MultipartUploadBundle\Storage\TargetStorageLocator;
use Stetodd\S3MultipartUploadBundle\Storage\UploadKeyCreator;
use Stetodd\S3MultipartUploadBundle\Upload\UploadResolverInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service_locator;

final class StetoddS3MultipartUploadBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        /** @psalm-suppress PossiblyUndefinedMethod, MixedMethodCall */
        $definition->rootNode()
            ->children()
                ->scalarNode('required_grant')
                    ->info('Security attribute checked on every endpoint (e.g. IS_AUTHENTICATED). Null leaves access control to the application.')
                    ->defaultNull()
                ->end()
                ->scalarNode('presign_expiry')
                    ->info('Expiry for presigned part-upload URLs; anything strtotime() accepts.')
                    ->defaultValue('+20 minutes')
                ->end()
                ->arrayNode('targets')
                    ->isRequired()
                    ->requiresAtLeastOneElement()
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('client')
                                ->info('Service id of an Aws\S3\S3Client to use for this target.')
                                ->isRequired()
                                ->cannotBeEmpty()
                            ->end()
                            ->scalarNode('bucket')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('base_path')->defaultValue('')->end()
                            ->scalarNode('tag')->defaultValue('')->end()
                            ->arrayNode('allowed_content_types')
                                ->info('Content types accepted for this target. Empty allows all.')
                                ->scalarPrototype()->end()
                                ->defaultValue([])
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array{
     *     required_grant: ?string,
     *     presign_expiry: string,
     *     targets: array<string, array{client: string, bucket: string, base_path: string, tag: string, allowed_content_types: list<string>}>,
     * } $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $services->set(UploadKeyCreator::class);

        $storageRefs = [];
        $allowedContentTypes = [];
        foreach ($config['targets'] as $name => $target) {
            $adapterId = sprintf('stetodd_s3_multipart_upload.s3_adapter.%s', $name);
            $services->set($adapterId, AwsS3ClientAdapter::class)
                ->args([service($target['client'])]);

            $rangeReaderId = sprintf('stetodd_s3_multipart_upload.range_reader.%s', $name);
            $services->set($rangeReaderId, S3RangeReader::class)
                ->args([service($adapterId), $target['bucket']]);

            $storageId = sprintf('stetodd_s3_multipart_upload.storage.%s', $name);
            $services->set($storageId, S3MultipartStorage::class)
                ->args([
                    service($target['client']),
                    service(UploadKeyCreator::class),
                    service('serializer'),
                    service($rangeReaderId),
                    $target['bucket'],
                    $target['base_path'],
                    $target['tag'],
                ]);

            $storageRefs[$name] = service($storageId);
            $allowedContentTypes[$name] = $target['allowed_content_types'];
        }

        $services->set(TargetStorageLocator::class)
            ->args([service_locator($storageRefs)]);

        $services->set(MultipartUploadController::class)
            ->args([
                service(TargetStorageLocator::class),
                service('event_dispatcher'),
                service(UploadResolverInterface::class)->nullOnInvalid(),
                service('security.authorization_checker')->nullOnInvalid(),
                $allowedContentTypes,
                $config['required_grant'],
                $config['presign_expiry'],
            ])
            ->tag('controller.service_arguments');
    }
}
