# Twig templates

Views render League Plates templates by default, and that does not change. A view can also render Twig templates. This needs Twig in your application:

```bash
composer require twig/twig
```

## Creating a Twig view

```php
$factory = new \Nip\View\ViewFactory();

$view = $factory->createWithTwig('/path/to/templates', ['cache' => '/path/to/cache']);
$view->set('title', 'My page');

echo $view->render('/pages/home', ['name' => 'John']); // pages/home.twig
```

To use Twig for all views of the factory:

```php
$factory->setDefaultEngine('twig');
$factory->setEngineOptions(['twig' => ['cache' => '/path/to/cache']]);

$view = $factory->create('/path/to/templates');
```

The array under `twig` holds the options of `Twig\Environment`. `createWithPlates()` always creates a Plates view.

## What works the same in both

- data: `set()`, `with()`, `assign()` and the array given to `render()`
- `load()`, `getContents()`, `setBlock()` and `existPath()`
- `addPath()`, `prependPath()`, `setBasePath()` and names such as `emails::welcome`
- view helpers and functions added with `addMethod()`, called in a template as `{{ myFunction('value') }}`

## What is different in Twig templates

- Output is escaped. Use the `raw` filter for a helper or function that returns HTML.
- Template names start at the root of the paths. In Plates templates, a name without a leading `/` is relative to the calling file.
- `{{ load('/pages/menu', {item: 'home'}) }}` returns the template instead of printing it. Twig's `include()` works too.
- A Twig template cannot load a Plates template, or the other way round. Create a view for each engine.
- For layouts, use Twig's `extends` and `block`. Plates methods such as `make()`, `layout()` and `section()` are not available.

## Adapters

`AdapterFactory`, `PlatesAdapter` and `TwigAdapter` give both engines the same small interface (`EngineAdapterInterface`), for code that needs only the engine and not a view. `TwigAdapter` can also wrap an existing `Twig\Environment`, such as the one from TwigBundle:

```php
$adapter = new \Nip\View\Adapters\TwigAdapter($twig);
$view = new \Nip\View\TwigView('/path/to/templates', 'html.twig', $adapter);
```

The view then renders with that environment, and adds its functions and paths to it.
