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

use Causal\FileList\Domain\Repository\FileRepository;
use Causal\FileList\Hooks\DataHandler;
use Causal\FileList\Routing\Aspect\FileListFolderMapper;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Functional test cases checking the wiring of the extension within TYPO3.
 */
class ExtensionWiringTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = ['causal/file_list'];

    #[Test]
    public function servicesCanBeAutowired(): void
    {
        self::assertInstanceOf(FileRepository::class, $this->get(FileRepository::class));
    }

    #[Test]
    public function hooksAndAspectsAreRegistered(): void
    {
        self::assertSame(
            FileListFolderMapper::class,
            $GLOBALS['TYPO3_CONF_VARS']['SYS']['routing']['aspects']['FileListFolderMapper']
        );
        self::assertSame(
            DataHandler::class,
            $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['file_list']
        );
    }

    #[Test]
    public function defaultTemplateLayoutsAreRegistered(): void
    {
        $layouts = array_column($GLOBALS['TYPO3_CONF_VARS']['EXT']['file_list']['templateLayouts'], 1);

        self::assertSame(['Simple', 'ThumbnailDescription'], $layouts);
    }
}
