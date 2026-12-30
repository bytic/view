<?php

declare(strict_types=1);

namespace Nip\View\Tests;

use League\Plates\Exception\TemplateNotFound;
use Nip\View\View;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\SyntaxError;
use Twig\Loader\ArrayLoader;

/**
 * Plates and Twig templates in the same view.
 */
class TwigTemplatesInViewTest extends AbstractTest
{
    /**
     * @dataProvider pages
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function testPages(string $page, string $layout, string $expected)
    {
        $view = $this->view();
        $view->set('title', 'T&T');
        $view->with(['text' => 'a&b']);
        $view->setBlock('content', $page);

        self::assertSame($expected, $this->clean($view->load($layout, [], true)));
    }

    public static function pages(): array
    {
        return [
            'twig in twig' => ['pages/twig', '/layouts/twig', '<html><title>T&amp;T</title><p>a&amp;b</p>first|<i>a&lt;b</i></html>'],
            'twig in plates' => ['pages/twig', '/layouts/plates', '<div>T&amp;T:<p>a&amp;b</p>first</div>'],
            'plates in twig' => ['pages/plates', '/layouts/twig', '<html><title>T&amp;T</title><p>a&amp;b</p>near:x|<i>a&lt;b</i></html>'],
            'with extension' => ['pages/twig.html.twig', '/layouts/plates', '<div>T&amp;T:<p>a&amp;b</p>first</div>'],
        ];
    }

    public function testExtends()
    {
        self::assertSame(
            '<html><title></title>own x|<i>a&lt;b</i></html>',
            $this->render($this->view(), '/pages/extends', ['text' => 'x'])
        );
    }

    public function testLayoutsOfPlates()
    {
        $view = $this->view();
        self::assertSame('<div>twig in plates|none</div>', $this->render($view, '/pages/in_plates'));
        self::assertSame('<div>plates in twig|<b>side</b>|n&amp;n</div>', $this->render($view, '/pages/in_twig'));
    }

    public function testFunctionsOfTheView()
    {
        $view = $this->view();
        $view->set('title', 'Title');
        $view->addPath(TEST_FIXTURE_PATH . '/mixed/second', 'theme');
        $view->addMethod('shout', function ($text) {
            return strtoupper($text) . '<!>';
        });

        self::assertSame(
            'X&lt;!&gt;|V&lt;!&gt;||yes|Title|part|part',
            $this->render($view, '/pages/functions', ['text' => 'x'])
        );
    }

    public function testViewsCanShareAnEnvironmentWithACache()
    {
        $cache = sys_get_temp_dir() . '/view-twig-' . uniqid();
        $twig = new Environment(new ArrayLoader(['bundle.html.twig' => 'bundle {{ name }}']), ['cache' => $cache]);
        $first = $this->view()->setTwig($twig);
        $second = $this->view('second')->setTwig($twig);

        self::assertSame('first', $this->render($first, '/pages/same'));
        self::assertSame('second', $this->render($second, '/pages/same'));
        self::assertSame('first', $this->render($first, 'pages/same.html.twig'));
        self::assertSame('bundle x', $this->render($first, 'bundle.html.twig', ['name' => 'x']));
        self::assertSame('bundle y', $twig->render('bundle.html.twig', ['name' => 'y']));

        // Outside a view, only the templates of the application are found
        $this->expectException(LoaderError::class);
        $twig->render('modules/twig.html.twig');
    }

    public function testPathsGoBeforeEngines()
    {
        $view = $this->view();
        self::assertSame('php wins', $this->render($view, '/pages/both'));
        self::assertSame('twig', $this->render($view, '/pages/both.html.twig'));
        $view->prependPath(TEST_FIXTURE_PATH . '/mixed/second');
        self::assertSame('twig theme', $this->render($view, '/pages/both'));
        self::assertTrue($view->existPath('/pages/twig'));
        self::assertFalse($view->existPath('/pages/none.html.twig'));
    }

    public function testNamesCannotLeaveThePaths()
    {
        self::assertNull($this->view()->findTwigTemplate('../second/modules/twig.html.twig'));
    }

    public function testMissingTemplate()
    {
        $this->expectException(TemplateNotFound::class);
        $this->view()->render('/pages/none.html.twig');
    }

    public function testUnknownFunction()
    {
        $this->expectException(SyntaxError::class);
        $this->view()->render('/pages/unknown');
    }

    private function view(string $folder = 'first'): View
    {
        $view = new View();
        $view->setBasePath(TEST_FIXTURE_PATH . '/mixed/' . $folder);

        return $view;
    }

    private function render(View $view, string $name, array $data = []): string
    {
        return $this->clean($view->load($name, $data, true));
    }

    private function clean(string $html): string
    {
        return str_replace("\n", '', $html);
    }
}
