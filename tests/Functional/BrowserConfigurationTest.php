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

namespace Playwright\Symfony\Tests\Functional;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Playwright\Browser\BrowserContextInterface;
use Playwright\Symfony\Client\BrowserRegistry;
use Playwright\Symfony\Test\PlaywrightTestCase;
use Playwright\Symfony\Tests\Fixtures\App\TestBrowserKernel;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The browser of PlaywrightTestCase is launched with the browsers entry named by playwright.test_browser (#77).
 */
final class BrowserConfigurationTest extends PlaywrightTestCase
{
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestBrowserKernel('test', false);
    }

    #[RunInSeparateProcess]
    public function testConfiguredContextOptionsReachTheServiceAndIsolatedClients(): void
    {
        $first = $this->visit('/hello');
        self::assertSame('context', $this->getLastRequest()->headers->get('X-Test'));
        self::assertNull($this->getLastRequest()->headers->get('X-Shared'));
        self::assertStringStartsWith('fr-FR', $this->getLastRequest()->headers->get('Accept-Language'));
        $first->evaluate('() => localStorage.setItem("shared", "no")');

        $second = self::createPlaywrightClient()->visit('/hello');
        self::assertNull($second->evaluate('() => localStorage.getItem("shared")'));

        $context = self::getContainer()->get(BrowserContextInterface::class);
        try {
            self::assertSame($context, $context->browser()->context());
            foreach ([$first, $second, $context->newPage()] as $page) {
                self::assertSame(['fr-FR', 'Asia/Tokyo', 930, 540], $page->evaluate(
                    '() => [navigator.language, Intl.DateTimeFormat().resolvedOptions().timeZone, innerWidth, innerHeight]'
                ));
            }
        } finally {
            $context->close();
        }
    }

    public function testConfiguredLaunchArgumentsReachTheBrowser(): void
    {
        if ('chromium' !== BrowserRegistry::fromEnvironment()->getBrowserType()) {
            self::markTestSkipped('--user-agent is a Chromium argument.');
        }

        $page = $this->visit('/hello');

        self::assertSame(TestBrowserKernel::USER_AGENT, $page->evaluate('() => navigator.userAgent'));
    }
}
