# Twig templates

Views render League Plates templates by default, and that does not change. The same view can also render Twig templates. This needs Twig in your application:

```bash
composer require twig/twig
```

## Both in the same view

Put a `.html.twig` or `.twig` file in the folders of your views, and load it by its name:

```php
$view->load('/pages/home');            // home.php, or else home.html.twig or home.twig
$view->load('/pages/home.html.twig');  // always the Twig one
```

If one path has both, the `.php` file is used, so existing pages do not change. The order of the paths goes first, so a theme can replace a Plates template with a Twig one.

Each kind can load the other, and a layout of one kind can hold a page of the other:

```twig
{# layouts/default.html.twig, with a content block in PHP or Twig #}
<title>{{ title }}</title>
{{ render('content') }}
{{ load('/modules/menu', {item: 'home'}) }}
```

```php
<?php $this->load('/modules/menu.html.twig', ['item' => 'home']) ?>
```

In a Twig template, `layout()`, `section()` and the functions of the view work as in Plates. If Twig or a bundle has a function with the same name, use `view`: `{{ view.url('home') }}`.

`extends`, `include` and `block` work between Twig templates only.

The view uses the first of these that exists:

1. the environment given to `$view->setTwig($twig)`
2. the `twig` service of the application
3. the environment of TwigBundle, with its extensions, globals and `@Bundle` templates (needs `bytic/application` 2.1)
4. a new environment, with the options in the config key `view.twig`

With `bytic/form` 2.2, both kinds of templates also have `form_start()`, `form_row()` and Symfony's other form functions.

The rest of this page is about views that use Twig for all their templates.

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
- A view made with `createWithTwig()` only has Twig templates. Use a normal view to mix them, see above.
- For layouts in such a view, use Twig's `extends` and `block`.

## Adapters

`AdapterFactory`, `PlatesAdapter` and `TwigAdapter` give both engines the same small interface (`EngineAdapterInterface`), for code that needs only the engine and not a view. `TwigAdapter` can also wrap an existing `Twig\Environment`, such as the one from TwigBundle:

```php
$adapter = new \Nip\View\Adapters\TwigAdapter($twig);
$view = new \Nip\View\TwigView('/path/to/templates', 'html.twig', $adapter);
```

The view then renders with that environment, and adds its functions and paths to it.
