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

namespace Causal\FileList\Tests\Unit\Routing\Aspect;

use Causal\FileList\Routing\Aspect\FileListFolderMapper;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Unit test cases for class \Causal\FileList\Routing\Aspect\FileListFolderMapper.
 */
class FileListFolderMapperTest extends UnitTestCase
{
    #[Test]
    public function pathsAreMappedAsIs(): void
    {
        $subject = new FileListFolderMapper([]);

        self::assertSame('/docs/2024', $subject->generate('/docs/2024'));
        self::assertSame('/docs/2024', $subject->resolve('/docs/2024'));
    }
}
