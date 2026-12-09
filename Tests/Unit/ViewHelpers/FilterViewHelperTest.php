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

namespace Causal\FileList\Tests\Unit\ViewHelpers;

use Causal\FileList\ViewHelpers\FilterViewHelper;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Unit test cases for class \Causal\FileList\ViewHelpers\FilterViewHelper.
 */
class FilterViewHelperTest extends UnitTestCase
{
    private function createFile(string $extension): File
    {
        $file = self::createStub(File::class);
        $file->method('getExtension')->willReturn($extension);
        return $file;
    }

    /**
     * @param File[] $files
     * @param string|string[] $extensions
     * @return File[]
     */
    private function render(array $files, $extensions): array
    {
        $subject = new FilterViewHelper();
        $subject->setArguments(['subject' => $files, 'extensions' => $extensions]);
        return $subject->render();
    }

    #[Test]
    public function filesAreFilteredByCommaSeparatedExtensions(): void
    {
        $jpg = $this->createFile('jpg');
        $pdf = $this->createFile('pdf');
        $png = $this->createFile('png');

        self::assertSame([0 => $jpg, 2 => $png], $this->render([$jpg, $pdf, $png], 'jpg, png'));
    }

    #[Test]
    public function matchingIsCaseInsensitive(): void
    {
        $file = $this->createFile('JPG');

        self::assertSame([$file], $this->render([$file], ['Jpg']));
    }

    #[Test]
    public function nothingMatchesWithoutExtensions(): void
    {
        self::assertSame([], $this->render([$this->createFile('jpg')], ''));
    }
}
