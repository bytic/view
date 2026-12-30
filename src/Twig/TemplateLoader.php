<?php

declare(strict_types=1);

namespace Nip\View\Twig;

use Nip\View\Template\Template;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Loader\LoaderInterface;
use Twig\Source;
use WeakMap;

/**
 * Finds the Twig templates in the paths of the view that is being rendered, and otherwise
 * in the loader that the environment already had, such as the one of TwigBundle.
 */
final class TemplateLoader implements LoaderInterface
{
    /**
     * One loader for each environment, because several views can share it.
     */
    private static ?WeakMap $loaders = null;

    private LoaderInterface $fallback;

    /** @var Template[] the last one is being rendered */
    private array $templates = [];

    /** @var array<string, bool> files that a view found itself */
    private array $files = [];

    private function __construct(LoaderInterface $fallback)
    {
        $this->fallback = $fallback;
    }

    public static function for(Environment $twig): self
    {
        self::$loaders ??= new WeakMap();
        if (!isset(self::$loaders[$twig])) {
            $loader = new self($twig->getLoader());
            $twig->setLoader($loader);
            ViewFunctions::register($twig, $loader);
            self::$loaders[$twig] = $loader;
        }

        return self::$loaders[$twig];
    }

    /**
     * @param string $name A file found by the view, or a name for the other loader
     */
    public function render(Environment $twig, Template $template, string $name): string
    {
        if (is_file($name)) {
            $this->files[$name] = true;
        }
        $this->templates[] = $template;
        try {
            return $twig->render($name, $template->data() + ['view' => $template]);
        } finally {
            array_pop($this->templates);
        }
    }

    public function current(): ?Template
    {
        return $this->templates[count($this->templates) - 1] ?? null;
    }

    public function hasFallback(string $name): bool
    {
        return $this->fallback->exists($name);
    }

    public function getSourceContext(string $name): Source
    {
        $file = $this->find($name);
        if ($file === null) {
            return $this->fallback->getSourceContext($name);
        }
        $code = file_get_contents($file);
        if ($code === false) {
            throw new LoaderError('Cannot read the template "' . $file . '".');
        }

        return new Source($code, $name, $file);
    }

    public function getCacheKey(string $name): string
    {
        return $this->find($name) ?? $this->fallback->getCacheKey($name);
    }

    public function isFresh(string $name, int $time): bool
    {
        $file = $this->find($name);

        return $file === null ? $this->fallback->isFresh($name, $time) : filemtime($file) < $time;
    }

    public function exists(string $name): bool
    {
        return $this->find($name) !== null || $this->fallback->exists($name);
    }

    private function find(string $name): ?string
    {
        if (isset($this->files[$name])) {
            return $name;
        }
        $template = $this->current();

        return $template === null ? null : $template->getEngine()->findTwigTemplate($name);
    }
}
