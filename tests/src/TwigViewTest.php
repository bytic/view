<?php

declare(strict_types=1);

namespace Nip\View\Tests;

use Nip\View\TwigView;
use Twig\Error\LoaderError;
use Twig\Error\SyntaxError;

/**
 * Class TwigViewTest.
 */
class TwigViewTest extends AbstractTest
{
    public function testLoadFunctionsAndEscaping()
    {
        $view = $this->newView();
        $view->addMethod('shout', function ($text) {
            return strtoupper($text) . '!';
        });

        self::assertSame(
            '<b>a&amp;b</b>|A&amp;B!|a&amp;b',
            $view->getContents('/page', ['item' => 'a&b'])
        );
    }

    public function testDataOfTheViewIsUsedAndCanBeOverwritten()
    {
        $view = $this->newView();
        $view->set('title', 'Shared');

        self::assertStringContainsString('<h1>Shared</h1>', $view->load('/test', [], true));
        self::assertStringContainsString('<h1>Own</h1>', $view->load('/test', ['title' => 'Own'], true));
    }

    public function testBlocks()
    {
        $view = $this->newView();
        $view->setBlock('content', 'test');

        self::assertStringContainsString('test template', $view->render('content'));
    }

    public function testPathsAndNamespaces()
    {
        $view = $this->newView();
        $view->addPath(TEST_FIXTURE_PATH . '/twig_theme', 'theme');

        self::assertSame('THEME x', $view->render('theme::test', ['title' => 'x']));
        self::assertTrue($view->existPath('theme::/test'));
        self::assertFalse($view->existPath('/missing'));

        $view->prependPath(TEST_FIXTURE_PATH . '/twig_theme');
        self::assertSame('THEME x', $view->render('/test', ['title' => 'x']));
        self::assertTrue($view->exists('/page'));
    }

    public function testMissingTemplateThrows()
    {
        $this->expectException(LoaderError::class);

        $this->newView()->render('/missing');
    }

    public function testUnknownFunctionThrows()
    {
        $this->expectException(SyntaxError::class);

        $this->newView()->getAdapter()->getEngine()->createTemplate('{{ unknownThing() }}');
    }

    public function testViewHelpers()
    {
        $view = $this->newView();
        $template = $view->getAdapter()->getEngine()->createTemplate('{{ Doctype()|raw }}');

        self::assertStringContainsString('DOCTYPE', $template->render());
    }

    protected function newView(): TwigView
    {
        return new TwigView(TEST_FIXTURE_PATH . '/twig_templates');
    }
}
