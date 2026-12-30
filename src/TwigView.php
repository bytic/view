<?php

declare(strict_types=1);

namespace Nip\View;

use Nip\View\Adapters\TwigAdapter;
use Nip\View\ResolveTemplatePath\ThemeFolderResolveTemplatePath;
use Twig\Environment;
use Twig\TwigFunction;

/**
 * View that renders Twig templates instead of Plates templates.
 *
 * Data, blocks, helpers and registered functions work as in View.
 * Templates are found from the root of the paths, never relative to the calling file.
 */
class TwigView extends View
{
    /**
     * @var TwigAdapter
     */
    protected $adapter;

    /**
     * @param string|null $directory
     * @param string $fileExtension
     * @param TwigAdapter|null $adapter
     */
    public function __construct($directory = null, $fileExtension = 'twig', ?TwigAdapter $adapter = null)
    {
        $this->adapter = $adapter ?? new TwigAdapter();
        $this->adapter->setFileExtension($fileExtension);
        parent::__construct(null, $fileExtension);
        $this->setBasePath($directory);
        $this->registerTwigFunctions();
    }

    public function getAdapter(): TwigAdapter
    {
        return $this->adapter;
    }

    public function getTwig(): Environment
    {
        return $this->adapter->getEngine();
    }

    /**
     * {@inheritdoc}
     */
    public function render($name, array $data = [])
    {
        $this->getBasePath();
        if ($this->isBlock($name)) {
            $name = $this->blocks[$name];
        }

        return $this->adapter->render($this->twigName($name), array_merge($this->getData($name), $data));
    }

    /**
     * {@inheritdoc}
     */
    public function exists($name)
    {
        return $this->existPath($name);
    }

    /**
     * {@inheritdoc}
     */
    public function existPath($view): bool
    {
        $this->getBasePath();

        return $this->adapter->exists($this->twigName($view));
    }

    /**
     * {@inheritdoc}
     */
    public function setBasePath($path)
    {
        if ($path) {
            $this->setDirectory(rtrim($path, '/\\') . DIRECTORY_SEPARATOR);
            $this->prependPath($path);
        }

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function addPath($path, $namespace = ThemeFolderResolveTemplatePath::MAIN_NAMESPACE)
    {
        $this->adapter->addPath($path, $namespace);
    }

    /**
     * {@inheritdoc}
     */
    public function prependPath($path, $namespace = ThemeFolderResolveTemplatePath::MAIN_NAMESPACE)
    {
        $this->adapter->getLoader()->prependPath($path, $namespace);
    }

    /**
     * {@inheritdoc}
     */
    public function addFolder($name, $directory, $fallback = false)
    {
        $this->adapter->addFolder($name, $directory, $fallback);

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function setFileExtension($fileExtension)
    {
        $this->adapter->setFileExtension((string) $fileExtension);

        return parent::setFileExtension($fileExtension);
    }

    /**
     * Changes the names used by View to Twig names: /index/index and namespace::index.
     */
    protected function twigName(string $name): string
    {
        $name = trim($name);
        if (strpos($name, ThemeFolderResolveTemplatePath::HINT_PATH_DELIMITER) > 0) {
            [$namespace, $view] = explode(ThemeFolderResolveTemplatePath::HINT_PATH_DELIMITER, $name, 2);

            return '@' . $namespace . '/' . ltrim($view, '/');
        }

        return ltrim($name, '/');
    }

    /**
     * Makes the functions and helpers of the view available in the templates.
     */
    protected function registerTwigFunctions(): void
    {
        $twig = $this->adapter->getEngine();

        // In Plates templates load() prints the template, in Twig a function returns its output
        $twig->addFunction(new TwigFunction('load', function ($view, $variables = []) {
            return $this->getContents($view, (array) $variables);
        }, ['is_safe' => ['html']]));

        $twig->registerUndefinedFunctionCallback(function ($name) {
            if (!$this->doesFunctionExist($name) && !$this->hasHelper($name)) {
                return false;
            }

            return new TwigFunction($name, function (...$arguments) use ($name) {
                return $this->getFunction($name)->call(null, $arguments);
            });
        });
    }
}
