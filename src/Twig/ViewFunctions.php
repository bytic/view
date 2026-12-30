<?php

declare(strict_types=1);

namespace Nip\View\Twig;

use LogicException;
use Nip\View\Template\Template;
use Twig\Environment;
use Twig\TwigFunction;

/**
 * Makes what a Plates template can call on $this available in Twig templates.
 *
 * Functions of Twig itself and of its extensions go first. The variable "view" has the others:
 * view.url('home') is the function "url" of the view, also when TwigBundle has its own.
 */
final class ViewFunctions
{
    /**
     * Functions that take the name of a template, with the position of that name. Their output is HTML.
     */
    private const TEMPLATES = ['load' => 0, 'render' => 0, 'fetch' => 0, 'loadIfExists' => 0, 'loadIf' => 1, 'loadWithFallback' => 0];

    public static function register(Environment $twig, TemplateLoader $loader): void
    {
        $twig->registerUndefinedFunctionCallback(static function (string $name) use ($loader) {
            $template = $loader->current();
            if ($template === null) {
                return false;
            }
            if (isset(self::TEMPLATES[$name])) {
                return new TwigFunction($name, static function (...$arguments) use ($loader, $name) {
                    return self::template($loader->current(), $name, $arguments);
                }, ['is_safe' => ['html']]);
            }
            if ($name === 'section') {
                return new TwigFunction($name, static function (string $section, $default = null) use ($loader) {
                    return $loader->current()->section($section, $default);
                }, ['is_safe' => ['html']]);
            }
            if ($name === 'layout') {
                return new TwigFunction($name, static function (string $layout, array $data = []) use ($loader) {
                    $loader->current()->layout(self::fromRoot($layout), $data);
                });
            }
            if (!self::viewHas($template, $name)) {
                return false;
            }

            return new TwigFunction($name, static function (...$arguments) use ($loader, $name) {
                return $loader->current()->{$name}(...$arguments);
            }, strpos($name, 'form') === 0 ? ['is_safe' => ['html']] : []);
        });
    }

    private static function template(Template $template, string $name, array $arguments): ?string
    {
        $position = self::TEMPLATES[$name];
        $view = (string) $arguments[$position];
        $isPart = $name === 'render' && ($template->section($view) !== null || $template->isBlock($view));
        if (!$isPart) {
            $arguments[$position] = self::fromRoot($view);
        }
        if ($name === 'loadWithFallback') {
            $arguments[1] = self::fromRoot((string) $arguments[1]);
        }
        if ($name === 'render' && !$isPart) {
            $name = 'fetch';
        }
        if ($name !== 'load') {
            return $template->{$name}(...$arguments);
        }

        // In a Plates template, load() prints
        return $template->getEngine()->load($arguments[0], $arguments[1] ?? [], true);
    }

    /**
     * As in Twig, names start at the root of the paths, not at the folder of the calling template.
     */
    private static function fromRoot(string $name): string
    {
        return strpos($name, '::') > 0 || strpos($name, '/') === 0 || strpos($name, '@') === 0 ? $name : '/' . $name;
    }

    private static function viewHas(Template $template, string $name): bool
    {
        try {
            $template->getEngine()->getFunction($name);

            return true;
        } catch (LogicException $exception) {
            return false;
        }
    }
}
