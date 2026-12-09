<?php

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace Causal\FileList\ViewHelpers;

use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\TypoScript\TypoScriptService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContextInterface;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * View helper for the icon associated to a file.
 *
 * @category    ViewHelpers
 * @author      Xavier Perseguers <xavier@causal.ch>
 * @copyright   Causal Sàrl
 * @license     http://www.gnu.org/copyleft/gpl.html
 */
class FileIconViewHelper extends AbstractViewHelper
{
    /**
     * @var bool
     */
    protected $escapeOutput = false;

    /**
     * Initialize arguments.
     */
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('file', 'object', 'File to show icon', false);
    }

    /**
     * Renders the icon of the supplied file resource.
     */
    public function render(): string
    {
        $file = $this->arguments['file'];
        if ($file !== null && !($file instanceof File || $file instanceof FileReference)) {
            throw new \InvalidArgumentException('$file must be an instance of ' . File::class . ' or ' . FileReference::class .
                ' but is of type ' . get_class($file), 1509369347);
        }
        return static::renderStatic(
            [
                'file' => $file,
            ],
            $this->buildRenderChildrenClosure(),
            $this->renderingContext
        );
    }

    /**
     * Applies htmlspecialchars() on the specified value.
     *
     * @param array $arguments
     * @param \Closure $renderChildrenClosure
     * @param RenderingContextInterface $renderingContext
     * @return string
     */
    public static function renderStatic(array $arguments, \Closure $renderChildrenClosure, RenderingContextInterface $renderingContext): string
    {
        /** @var File $file */
        $file = $arguments['file'];
        if ($file === null) {
            $file = $renderChildrenClosure();
        }

        $settings = $renderingContext->getVariableProvider()->get('settings');
        if (empty($settings['fileIconRootPath'])) {
            // Maybe used in the context of another extension
            $settings = static::getSettingsFromTypoScript();
            if (empty($settings['fileIconRootPath'])) {
                return '';
            }
        }
        $settings['fileIconRootPath'] = GeneralUtility::getFileAbsFileName($settings['fileIconRootPath']);
        $fileName = $file->getProperty('name');
        $iconFileName = static::getFileTypeIcon($settings, $fileName);

        $iconWebPath = PathUtility::getAbsoluteWebPath($settings['fileIconRootPath'] . $iconFileName);
        $output = '<img src="' . htmlspecialchars($iconWebPath) . '" alt="" />';

        return $output;
    }

    /**
     * Returns the plugin settings from TypoScript, in the "plain" (Extbase) format.
     */
    protected static function getSettingsFromTypoScript(): array
    {
        $frontendTypoScript = ($GLOBALS['TYPO3_REQUEST'] ?? null)?->getAttribute('frontend.typoscript');
        if ($frontendTypoScript !== null) {
            $setup = $frontendTypoScript->getSetupArray();
        } elseif (is_object($GLOBALS['TSFE'] ?? null) && isset($GLOBALS['TSFE']->tmpl->setup)) {
            // TYPO3 v12 (the TypoScriptFrontendController API no longer exists in newer versions)
            $setup = $GLOBALS['TSFE']->tmpl->setup;
        } else {
            return [];
        }
        $settings = $setup['plugin.']['tx_filelist.']['settings.'] ?? [];
        return GeneralUtility::makeInstance(TypoScriptService::class)->convertTypoScriptArrayToPlainArray($settings);
    }

    /**
     * Returns the icon which represents a file type
     *
     * @param array $settings
     * @param string $fileName Name of the specified file
     * @return string File name of the icon
     */
    protected static function getFileTypeIcon(array $settings, string $fileName): string
    {
        // $settings is expected in the "plain" (Extbase) format, i.e., without trailing dots
        $categories = [];
        foreach ($settings['extension']['category'] ?? [] as $category => $extensions) {
            $categories[$category] = GeneralUtility::trimExplode(',', (string)$extensions, true);
        }
        $remapExtensions = $settings['extension']['remap'] ?? [];

        // Extract the file extension
        $ext = strtolower(substr($fileName, strrpos($fileName, '.') + 1));

        // Try to find a dedicated icon
        for ($i = 0; $i < 2; $i++) {
            if ($i === 1) {
                // Remap the extension
                if (isset($remapExtensions[$ext])) {
                    $ext = $remapExtensions[$ext];
                } else {
                    break;
                }
            }
            if (is_file($settings['fileIconRootPath'] . $ext . '.png')) {
                return $ext . '.png';
            }
            if (is_file($settings['fileIconRootPath'] . $ext . '.gif')) {
                return $ext . '.gif';
            }
        }

        // Try to find a file type category icon
        foreach ($categories as $cat => $extensions) {
            if (in_array($ext, $extensions, true)) {
                return 'category_' . $cat . '.png';
            }
        }

        // Fallback icon
        return 'blank_document.png';
    }
}
