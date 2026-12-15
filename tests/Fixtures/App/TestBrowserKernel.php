<?php

declare(strict_types=1);

/*
 * This file is part of the community-maintained Playwright PHP project.
 * It is not affiliated with or endorsed by Microsoft.
 *
 * (c) 2025-Present - Playwright PHP - https://github.com/playwright-php
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Playwright\Symfony\Tests\Fixtures\App;

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/**
 * The BrowserConfigKernel application with its default browser named as test_browser.
 */
final class TestBrowserKernel extends BrowserConfigKernel
{
    protected function configureContainer(ContainerConfigurator $container): void
    {
        parent::configureContainer($container);

        $container->extension('playwright', [
            'test_browser' => 'default',
            'defaults' => [
                'locale' => 'fr-FR',
                'timezone_id' => 'Europe/Paris',
                'viewport' => ['width' => 930, 'height' => 540],
                'extra_http_headers' => ['X-Shared' => 'shared'],
            ],
            'browsers' => ['default' => [
                'timezone_id' => 'Asia/Tokyo',
                'extra_http_headers' => ['X-Test' => 'context'],
            ]],
        ]);
    }
}
