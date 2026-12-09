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

use Causal\FileList\ViewHelpers\FileIconViewHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Unit test cases for class \Causal\FileList\ViewHelpers\FileIconViewHelper.
 */
class FileIconViewHelperTest extends UnitTestCase
{
    private string $iconPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->iconPath = sys_get_temp_dir() . '/file_list_icons_' . uniqid() . '/';
        mkdir($this->iconPath);
        touch($this->iconPath . 'xls.png');
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->iconPath . '*') ?: []);
        rmdir($this->iconPath);
        parent::tearDown();
    }

    /**
     * Settings as provided by Extbase (no trailing dots).
     *
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        return [
            'fileIconRootPath' => $this->iconPath,
            'extension' => [
                'category' => ['document' => 'doc, xls, xlsx', 'image' => 'jpg, tif'],
                'remap' => ['xlsx' => 'xls'],
            ],
        ];
    }

    private function getIcon(string $fileName): string
    {
        $method = new \ReflectionMethod(FileIconViewHelper::class, 'getFileTypeIcon');
        return $method->invoke(null, $this->settings(), $fileName);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function iconProvider(): array
    {
        return [
            'dedicated icon' => ['sheet.xls', 'xls.png'],
            'remapped extension' => ['sheet.XLSX', 'xls.png'],
            'category fallback' => ['picture.jpg', 'category_image.png'],
            'category without icon or remap' => ['letter.doc', 'category_document.png'],
            'unknown extension' => ['data.foo', 'blank_document.png'],
        ];
    }

    #[Test]
    #[DataProvider('iconProvider')]
    public function iconIsResolvedFromPlainSettings(string $fileName, string $expected): void
    {
        self::assertSame($expected, $this->getIcon($fileName));
    }
}
