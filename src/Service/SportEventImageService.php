<?php

namespace App\Service;

use App\Entity\SportEvent;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SportEventImageService
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    public function __construct(
        private readonly string $uploadDirectory,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
        $this->ensureUploadDirectoryExists();
    }

    public function upload(SportEvent $event, UploadedFile $file): void
    {
        $mimeType = $file->getMimeType();
        if (!\in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new \InvalidArgumentException('Le fichier doit être une image (JPEG, PNG, GIF ou WebP).');
        }

        $this->deleteFile($event->getImagePath());

        $extension = $file->guessExtension() ?? 'jpg';
        $filename = uniqid('event_', true).'.'.$extension;
        $file->move($this->uploadDirectory, $filename);
        $event->setImagePath($filename);
    }

    public function removeImage(SportEvent $event): void
    {
        $this->deleteFile($event->getImagePath());
        $event->setImagePath(null);
    }

    private function deleteFile(?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $fullPath = $this->uploadDirectory.'/'.$filename;
        if ($this->filesystem->exists($fullPath)) {
            $this->filesystem->remove($fullPath);
        }
    }

    private function ensureUploadDirectoryExists(): void
    {
        if (!$this->filesystem->exists($this->uploadDirectory)) {
            $this->filesystem->mkdir($this->uploadDirectory);
        }
    }
}
