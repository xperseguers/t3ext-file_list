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

use Causal\FileList\ViewHelpers\LimitViewHelper;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Unit test cases for class \Causal\FileList\ViewHelpers\LimitViewHelper.
 */
class LimitViewHelperTest extends UnitTestCase
{
    /**
     * @param array<string, mixed> $arguments
     * @return array<int, mixed>
     */
    private function render(array $arguments): array
    {
        $subject = new LimitViewHelper();
        $subject->setArguments($arguments + ['offset' => 0, 'length' => 9999]);
        return $subject->render();
    }

    #[Test]
    public function offsetAndLengthAreApplied(): void
    {
        self::assertSame(['c', 'd'], $this->render(['subject' => ['a', 'b', 'c', 'd', 'e'], 'offset' => 2, 'length' => 2]));
    }

    #[Test]
    public function resultIsReindexed(): void
    {
        self::assertSame([0, 1], array_keys($this->render(['subject' => [5 => 'a', 9 => 'b']])));
    }

    #[Test]
    public function allItemsAreReturnedByDefault(): void
    {
        self::assertSame(['a', 'b'], $this->render(['subject' => ['a', 'b']]));
    }

    #[Test]
    public function nonArraySubjectGivesAnEmptyList(): void
    {
        self::assertSame([], $this->render(['subject' => 'not an array']));
    }
}
