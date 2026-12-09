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

namespace Causal\FileList\Tests\Unit\Utility;

use Causal\FileList\Utility\Helper;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Unit test cases for class \Causal\FileList\Utility\Helper.
 */
class HelperTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    protected function setUp(): void
    {
        parent::setUp();

        // EXT:fal_protect is not loaded
        $packageManager = self::createStub(PackageManager::class);
        $packageManager->method('isPackageActive')->willReturn(false);
        ExtensionManagementUtility::setPackageManager($packageManager);
    }

    private function setApplicationType(int $type): void
    {
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('https://example.com/'))
            ->withAttribute('applicationType', $type);
    }

    /**
     * @param int[] $groupIds
     */
    private function setFrontendUserGroups(array $groupIds): void
    {
        $context = new Context();
        $context->setAspect('frontend.user', new UserAspect(null, $groupIds));
        GeneralUtility::setSingletonInstance(Context::class, $context);
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function createFile(array $properties): File
    {
        $file = self::createStub(File::class);
        $file->method('hasProperty')->willReturnCallback(static fn(string $name) => array_key_exists($name, $properties));
        $file->method('getProperty')->willReturnCallback(static fn(string $name) => $properties[$name] ?? null);
        return $file;
    }

    #[Test]
    public function filesAreNotFilteredOutsideOfTheFrontend(): void
    {
        $this->setApplicationType(SystemEnvironmentBuilder::REQUESTTYPE_BE);
        $files = [$this->createFile(['visible' => 0])];

        self::assertSame($files, Helper::filterInaccessibleFiles($files));
    }

    #[Test]
    public function invisibleFilesAreFilteredOut(): void
    {
        $this->setApplicationType(SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $this->setFrontendUserGroups([]);
        $visible = $this->createFile(['visible' => 1]);
        $invisible = $this->createFile(['visible' => 0]);

        self::assertSame([$visible], Helper::filterInaccessibleFiles([$invisible, $visible]));
    }

    #[Test]
    public function filesRestrictedToOtherGroupsAreFilteredOut(): void
    {
        $this->setApplicationType(SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $this->setFrontendUserGroups([2]);
        $public = $this->createFile(['fe_groups' => '']);
        $allowed = $this->createFile(['fe_groups' => '1,2']);
        $denied = $this->createFile(['fe_groups' => '3']);

        self::assertSame([$public, $allowed], Helper::filterInaccessibleFiles([$public, $denied, $allowed]));
    }

    #[Test]
    public function filesWithoutVisibilityNorGroupsAreKept(): void
    {
        // Happens if EXT:filemetadata is not present
        $this->setApplicationType(SystemEnvironmentBuilder::REQUESTTYPE_FE);
        $this->setFrontendUserGroups([]);
        $file = $this->createFile([]);

        self::assertSame([$file], Helper::filterInaccessibleFiles([$file]));
    }
}
