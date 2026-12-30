<?php

declare(strict_types=1);

namespace Nip\View\Tests;

use Nip\View\TwigView;
use Nip\View\View;
use Nip\View\ViewFactory;

/**
 * Class ViewFactoryTest.
 */
class ViewFactoryTest extends AbstractTest
{
    public function testCreateDefaultView()
    {
        $factory = new ViewFactory();
        $view = $factory->create();

        self::assertInstanceOf(View::class, $view);
    }

    public function testCreateWithDirectory()
    {
        $factory = new ViewFactory();
        $view = $factory->create(TEST_FIXTURE_PATH . '/views');

        self::assertInstanceOf(View::class, $view);
    }

    public function testSetGetDefaultEngine()
    {
        $factory = new ViewFactory();

        self::assertEquals('plates', $factory->getDefaultEngine());

        $factory->setDefaultEngine('twig');
        self::assertEquals('twig', $factory->getDefaultEngine());
    }

    public function testSetGetEngineOptions()
    {
        $factory = new ViewFactory();
        $options = ['cache' => false, 'debug' => true];

        $factory->setEngineOptions($options);
        self::assertEquals($options, $factory->getEngineOptions());
    }

    public function testCreateWithPlates()
    {
        $factory = new ViewFactory();
        $view = $factory->createWithPlates(TEST_FIXTURE_PATH . '/views');

        self::assertInstanceOf(View::class, $view);

        // Test that it can render Plates templates
        $content = $view->load('/index/index', [], true);
        self::assertStringContainsString('ITEM', $content);
    }

    public function testCreateWithTwig()
    {
        $factory = new ViewFactory();
        $view = $factory->createWithTwig(TEST_FIXTURE_PATH . '/twig_templates');

        self::assertInstanceOf(View::class, $view);
        self::assertInstanceOf(TwigView::class, $view);
        self::assertStringContainsString('<h1>Hi</h1>', $view->render('/test', ['title' => 'Hi']));
    }

    public function testDefaultEngineAndOptionsAreUsed()
    {
        $factory = new ViewFactory();
        $factory->setDefaultEngine('twig');
        $factory->setEngineOptions([
            'directory' => TEST_FIXTURE_PATH . '/twig_templates',
            'twig' => ['debug' => true],
        ]);

        $view = $factory->create();
        self::assertInstanceOf(TwigView::class, $view);
        self::assertTrue($view->getAdapter()->getEngine()->isDebug());
        self::assertTrue($view->existPath('/test'));

        self::assertFalse($factory->createWithTwig(null, ['debug' => false])->getAdapter()->getEngine()->isDebug());
        self::assertNotInstanceOf(TwigView::class, $factory->createWithPlates());
    }

    public function testUnknownEngineThrows()
    {
        $this->expectException(\InvalidArgumentException::class);

        (new ViewFactory())->create(null, null, 'blade');
    }

    public function testCreateWithCustomFileExtension()
    {
        $factory = new ViewFactory();
        // Parameters: create($directory, $fileExtension, $engineType)
        $directory = null;
        $fileExtension = 'phtml';
        $engineType = 'plates';

        $view = $factory->create($directory, $fileExtension, $engineType);

        self::assertInstanceOf(View::class, $view);
        self::assertEquals('phtml', $view->getFileExtension());
    }

    public function testFactoryMethodsReturnThis()
    {
        $factory = new ViewFactory();

        $result = $factory->setDefaultEngine('twig');
        self::assertSame($factory, $result);

        $result = $factory->setEngineOptions(['test' => 'value']);
        self::assertSame($factory, $result);
    }
}
