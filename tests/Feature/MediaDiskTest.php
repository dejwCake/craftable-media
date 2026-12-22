<?php

declare(strict_types=1);

namespace Brackets\Media\Tests\Feature;

use Brackets\Media\Tests\TestCase;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Collection;

use function dirname;
use function fileperms;
use function sprintf;

final class MediaDiskTest extends TestCase
{
    public function testThePublicDiskCreatesDirectoriesTheWebServerCanRead(): void
    {
        $this->usePackageDisks();
        $this->testModel->addMediaCollection('gallery');

        $this->addTestImage('gallery');

        self::assertSame('755', $this->directoryMode('gallery'));
    }

    public function testThePrivateDiskKeepsItsDirectoriesClosed(): void
    {
        $this->usePackageDisks();
        $this->testModel->addMediaCollection('documents')->private();

        $this->addTestImage('documents');

        self::assertSame('700', $this->directoryMode('documents'));
    }

    /**
     * The test case replaces the package's disks with its own; put the package's definitions back,
     * rooted in the test's fresh temp directory.
     */
    private function usePackageDisks(): void
    {
        $disks = require __DIR__ . '/../../config/filesystems.php';
        $config = $this->app->make(Config::class);
        $config->set('filesystems.disks.media', [...$disks['media'], 'root' => $this->getMediaDirectory()]);
        $config->set(
            'filesystems.disks.media_private',
            [...$disks['media_private'], 'root' => $this->getMediaDirectory('storage')],
        );

        $filesystemManager = $this->app->make(FilesystemManager::class);
        $filesystemManager->forgetDisk('media');
        $filesystemManager->forgetDisk('media_private');
    }

    private function addTestImage(string $collection): void
    {
        $this->testModel->processMedia(new Collection([
            $collection => [
                [
                    'collection_name' => $collection,
                    'path' => 'test.jpg',
                    'action' => 'add',
                    'meta_data' => [
                        'name' => 'test',
                    ],
                ],
            ],
        ]));
    }

    private function directoryMode(string $collection): string
    {
        $media = $this->testModel->fresh()->getFirstMedia($collection);

        return sprintf('%o', fileperms(dirname($media->getPath())) & 0777);
    }
}
