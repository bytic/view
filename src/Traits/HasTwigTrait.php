<?php

declare(strict_types=1);

namespace Nip\View\Traits;

use LogicException;
use Nip\View\ResolveTemplatePath\ThemeFolderResolveTemplatePath;
use Nip\View\Twig\TemplateLoader;
use Psr\Container\ContainerInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Lets a view render Twig templates next to its Plates templates.
 */
trait HasTwigTrait
{
    private ?Environment $twig = null;

    /**
     * @return $this
     */
    public function setTwig(Environment $twig)
    {
        $this->twig = $twig;

        return $this;
    }

    /**
     * The environment of the application, such as the one of TwigBundle, or else a new one
     * with the options in the configuration "view.twig".
     */
    public function getTwig(): Environment
    {
        if ($this->twig === null) {
            if (!class_exists(Environment::class)) {
                throw new LogicException('Twig is not installed. Run: composer require twig/twig');
            }
            $this->twig = $this->findTwig() ?? $this->createTwig();
        }

        return $this->twig;
    }

    public function getTwigLoader(): TemplateLoader
    {
        return TemplateLoader::for($this->getTwig());
    }

    /**
     * The file of a Twig template in the paths of this view.
     *
     * @param string $name layouts/default.html.twig, /layouts/default, theme::header or @theme/header.html.twig
     */
    public function findTwigTemplate(string $name): ?string
    {
        $finder = $this->getResolveTemplatePath();
        if (!$finder instanceof ThemeFolderResolveTemplatePath || in_array('..', preg_split('#[/\\\\]#', $name), true)) {
            return null;
        }
        $this->getBasePath();

        return $finder->findTwig($name);
    }

    private function findTwig(): ?Environment
    {
        $container = function_exists('app') ? app() : null;
        if (!$container instanceof ContainerInterface) {
            return null;
        }
        // The second one is the service of TwigBundle in bytic/application
        foreach (['twig', 'bundles.twig'] as $id) {
            $twig = $container->has($id) ? $container->get($id) : null;
            if ($twig instanceof Environment) {
                return $twig;
            }
        }

        return null;
    }

    private function createTwig(): Environment
    {
        $options = function_exists('config') && function_exists('app') && app()->has('config')
            ? config('view.twig', [])
            : [];
        $options = is_object($options) && method_exists($options, 'toArray') ? $options->toArray() : (array) $options;

        return new Environment(new ArrayLoader(), $options);
    }
}
