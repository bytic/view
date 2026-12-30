<?php

declare(strict_types=1);

namespace Nip\View;

use InvalidArgumentException;
use Nip\View\Adapters\AdapterFactory;

/**
 * Creates views that render Plates (default) or Twig templates.
 */
class ViewFactory
{
    public const ENGINE_PLATES = 'plates';
    public const ENGINE_TWIG = 'twig';

    /**
     * @var string
     */
    protected $defaultEngine = self::ENGINE_PLATES;

    /**
     * @var array
     */
    protected $engineOptions = [];

    /**
     * @param string $engine 'plates' or 'twig'
     * @return $this
     */
    public function setDefaultEngine(string $engine)
    {
        $this->defaultEngine = $engine;

        return $this;
    }

    public function getDefaultEngine(): string
    {
        return $this->defaultEngine;
    }

    /**
     * Options for the views created after this call:
     * - directory: used when create() gets no directory
     * - fileExtension: used when create() gets no file extension
     * - twig: options for Twig\Environment, such as cache and debug
     *
     * @return $this
     */
    public function setEngineOptions(array $options)
    {
        $this->engineOptions = $options;

        return $this;
    }

    public function getEngineOptions(): array
    {
        return $this->engineOptions;
    }

    /**
     * @param string|null $directory Base directory for templates
     * @param string|null $fileExtension File extension, by default php for Plates and twig for Twig
     * @param string|null $engineType 'plates' or 'twig', by default the default engine
     */
    public function create(?string $directory = null, ?string $fileExtension = null, ?string $engineType = null): View
    {
        $directory = $directory ?? $this->engineOptions['directory'] ?? null;
        $fileExtension = $fileExtension ?? $this->engineOptions['fileExtension'] ?? null;
        $engineType = strtolower($engineType ?? $this->defaultEngine);

        switch ($engineType) {
            case self::ENGINE_PLATES:
                $view = new View(null, $fileExtension ?? 'php');

                return $view->setBasePath($directory);
            case self::ENGINE_TWIG:
                return $this->newTwigView($directory, $fileExtension, $this->engineOptions['twig'] ?? []);
        }

        throw new InvalidArgumentException('Unknown template engine [' . $engineType . '].');
    }

    /**
     * @param string|null $directory Base directory for templates
     * @param array $twigOptions Options for Twig\Environment, added to the ones from setEngineOptions()
     */
    public function createWithTwig(?string $directory = null, array $twigOptions = []): View
    {
        return $this->newTwigView(
            $directory ?? $this->engineOptions['directory'] ?? null,
            null,
            array_merge($this->engineOptions['twig'] ?? [], $twigOptions)
        );
    }

    /**
     * @param string|null $directory Base directory for templates
     * @param string|null $fileExtension File extension for templates
     */
    public function createWithPlates(?string $directory = null, ?string $fileExtension = null): View
    {
        return $this->create($directory, $fileExtension ?? 'php', self::ENGINE_PLATES);
    }

    protected function newTwigView(?string $directory, ?string $fileExtension, array $twigOptions): TwigView
    {
        $adapter = AdapterFactory::createTwigAdapter(null, ['twig' => $twigOptions]);

        return new TwigView($directory, $fileExtension ?? 'twig', $adapter);
    }
}
