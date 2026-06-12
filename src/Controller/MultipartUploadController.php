<?php

declare(strict_types=1);

namespace Stetodd\S3MultipartUploadBundle\Controller;

use Psr\EventDispatcher\EventDispatcherInterface;
use Stetodd\S3MultipartUploadBundle\Event\MultipartUploadAborted;
use Stetodd\S3MultipartUploadBundle\Event\MultipartUploadCompleted;
use Stetodd\S3MultipartUploadBundle\Event\MultipartUploadCreated;
use Stetodd\S3MultipartUploadBundle\Request\AbortMultipartUploadRequest;
use Stetodd\S3MultipartUploadBundle\Request\CompleteMultipartUploadRequest;
use Stetodd\S3MultipartUploadBundle\Request\CreateMultipartUploadRequest;
use Stetodd\S3MultipartUploadBundle\Request\SignMultipartPartRequest;
use Stetodd\S3MultipartUploadBundle\Storage\TargetStorageLocator;
use Stetodd\S3MultipartUploadBundle\Upload\ResolvedUpload;
use Stetodd\S3MultipartUploadBundle\Upload\UploadNotFoundException;
use Stetodd\S3MultipartUploadBundle\Upload\UploadResolverInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

class MultipartUploadController
{
    /**
     * @param array<string, list<string>> $allowedContentTypes content types allowed per configured target; an empty list allows all
     */
    public function __construct(
        private TargetStorageLocator $storageLocator,
        private EventDispatcherInterface $eventDispatcher,
        private ?UploadResolverInterface $uploadResolver = null,
        private ?AuthorizationCheckerInterface $authorizationChecker = null,
        private array $allowedContentTypes = [],
        private ?string $requiredGrant = null,
        private int|string $presignExpiry = '+20 minutes',
    ) {
    }

    public function handlePreflight(): Response
    {
        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    public function createMultipartUpload(
        #[MapRequestPayload] CreateMultipartUploadRequest $createMultipartUploadRequest,
    ): Response {
        $this->denyAccessUnlessGranted();

        $target = $createMultipartUploadRequest->targetType ?? throw new \InvalidArgumentException('Missing targetType');
        $contentType = $createMultipartUploadRequest->contentType ?? throw new \InvalidArgumentException('Missing contentType');
        $filename = $createMultipartUploadRequest->filename ?? throw new \InvalidArgumentException('Missing filename');

        $this->validateTargetAndContentType($createMultipartUploadRequest, $target, $contentType);

        $descriptor = $this->storageLocator->get($target)->createMultipartUpload($filename, $contentType);

        $event = new MultipartUploadCreated($descriptor, $target);
        $this->eventDispatcher->dispatch($event);

        return $event->getResponse() ?? new JsonResponse([
            'key' => $descriptor->key,
            'uploadId' => $descriptor->uploadId,
        ]);
    }

    public function signPartUpload(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)]
        SignMultipartPartRequest $signMultipartPartRequest,
    ): Response {
        $this->denyAccessUnlessGranted();

        $uploadId = $signMultipartPartRequest->uploadId ?? throw new \InvalidArgumentException('Missing uploadId');
        $partNumber = $signMultipartPartRequest->partNumber ?? throw new \InvalidArgumentException('Missing partNumber');

        $resolved = $this->resolve($uploadId);

        $url = $this->storageLocator->get($resolved->target)->getTemporaryMultipartUrl(
            $uploadId,
            $resolved->key,
            $partNumber,
            $this->presignExpiry,
        );

        return new JsonResponse(['url' => $url]);
    }

    public function completeMultipartUpload(
        #[MapRequestPayload] CompleteMultipartUploadRequest $completeMultipartUploadRequest,
    ): Response {
        $this->denyAccessUnlessGranted();

        $uploadId = $completeMultipartUploadRequest->uploadId ?? throw new \InvalidArgumentException('Missing uploadId');
        $parts = $completeMultipartUploadRequest->parts ?? throw new \InvalidArgumentException('Missing parts');

        $resolved = $this->resolve($uploadId);

        $this->storageLocator->get($resolved->target)->completeMultipartUpload(
            $uploadId,
            $resolved->key,
            $parts,
        );

        $event = new MultipartUploadCompleted($uploadId, $resolved->key, $resolved->target);
        $this->eventDispatcher->dispatch($event);

        return $event->getResponse() ?? new JsonResponse(['success' => true]);
    }

    public function abortMultipartUpload(
        #[MapRequestPayload] AbortMultipartUploadRequest $abortMultipartUploadRequest,
    ): Response {
        $this->denyAccessUnlessGranted();

        $uploadId = $abortMultipartUploadRequest->uploadId ?? throw new \InvalidArgumentException('Missing uploadId');

        $resolved = $this->resolve($uploadId);

        $this->storageLocator->get($resolved->target)->abortMultipartUpload($uploadId, $resolved->key);

        $this->eventDispatcher->dispatch(new MultipartUploadAborted($uploadId, $resolved->key, $resolved->target));

        return new JsonResponse([]);
    }

    private function resolve(string $uploadId): ResolvedUpload
    {
        if ($this->uploadResolver === null) {
            throw new \LogicException(sprintf('No %s is registered. Implement it and alias it to the interface so uploads can be resolved to their key and target.', UploadResolverInterface::class));
        }

        try {
            return $this->uploadResolver->resolve($uploadId);
        } catch (UploadNotFoundException $e) {
            throw new NotFoundHttpException('File not found', $e);
        }
    }

    private function denyAccessUnlessGranted(): void
    {
        if ($this->requiredGrant === null) {
            return;
        }

        if ($this->authorizationChecker === null) {
            throw new \LogicException('The required_grant option is configured but no authorization checker is available. Install symfony/security-bundle.');
        }

        if (!$this->authorizationChecker->isGranted($this->requiredGrant)) {
            throw new AccessDeniedException();
        }
    }

    private function validateTargetAndContentType(CreateMultipartUploadRequest $request, string $target, string $contentType): void
    {
        $violations = new ConstraintViolationList();

        if (!$this->storageLocator->has($target)) {
            $violations->add(new ConstraintViolation(
                'The value you selected is not a valid choice.',
                null,
                ['{{ value }}' => $target],
                $request,
                'targetType',
                $target,
            ));
        } else {
            $allowed = $this->allowedContentTypes[$target] ?? [];
            if ($allowed !== [] && !in_array($contentType, $allowed, true)) {
                $violations->add(new ConstraintViolation(
                    sprintf('The content type "%s" is not allowed for target type "%s".', $contentType, $target),
                    null,
                    ['{{ contentType }}' => $contentType, '{{ targetType }}' => $target],
                    $request,
                    'contentType',
                    $contentType,
                ));
            }
        }

        if (count($violations) > 0) {
            throw HttpException::fromStatusCode(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                implode("\n", array_map(static fn (ConstraintViolation $v): string => (string) $v->getMessage(), iterator_to_array($violations))),
                new ValidationFailedException($request, $violations),
            );
        }
    }
}
