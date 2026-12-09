<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace Causal\FileList\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Functional test cases rendering the plugin in the frontend.
 */
class PluginRenderingTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['causal/file_list'];

    protected function setUp(): void
    {
        parent::setUp();

        // The file system of the test instance is shared by the tests of this class, unlike the database
        $fileadmin = Environment::getPublicPath() . '/fileadmin';
        GeneralUtility::rmdir($fileadmin, true);
        GeneralUtility::mkdir_deep($fileadmin);

        $siteDirectory = Environment::getConfigPath() . '/sites/test';
        GeneralUtility::mkdir_deep($siteDirectory);
        copy(__DIR__ . '/Fixtures/sites/test/config.yaml', $siteDirectory . '/config.yaml');

        $this->importCSVDataSet(__DIR__ . '/Fixtures/root_page.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/storage.csv');
        $this->setUpFrontendRootPage(1, ['EXT:file_list/Tests/Functional/Fixtures/page.typoscript']);
    }

    private function createFile(string $name): void
    {
        $path = Environment::getPublicPath() . '/fileadmin/' . $name;
        GeneralUtility::mkdir_deep(dirname($path));
        file_put_contents($path, 'content of ' . $name);

        // Index the file
        $this->get(StorageRepository::class)->findByUid(1)->getFile('/' . $name);
    }

    private function render(): string
    {
        $response = $this->executeFrontendSubRequest(new InternalRequest('https://example.com/'));
        self::assertSame(200, $response->getStatusCode());
        return (string)$response->getBody();
    }

    #[Test]
    public function filesOfTheConfiguredFolderAreListed(): void
    {
        $this->createFile('docs/report.pdf');
        $this->createFile('docs/notes.txt');

        $html = $this->render();

        self::assertStringContainsString('report.pdf', $html);
        self::assertStringContainsString('notes.txt', $html);
    }

    #[Test]
    public function filesOutsideTheConfiguredFolderAreNotListed(): void
    {
        $this->createFile('docs/report.pdf');
        $this->createFile('other/secret.pdf');

        self::assertStringNotContainsString('secret.pdf', $this->render());
    }

    #[Test]
    public function filesAreSortedByName(): void
    {
        $this->createFile('docs/b.txt');
        $this->createFile('docs/a.txt');

        $html = $this->render();

        self::assertLessThan(strpos($html, 'b.txt'), strpos($html, 'a.txt'));
    }

    #[Test]
    public function emptyFolderShowsANotice(): void
    {
        $this->createFile('other/file.txt');
        GeneralUtility::mkdir_deep(Environment::getPublicPath() . '/fileadmin/docs');

        $html = $this->render();

        self::assertStringNotContainsString('file.txt', $html);
        self::assertStringContainsString('No files or folders found in this directory!', $html);
    }
}
