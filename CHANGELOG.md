# Changelog

## 2.2.0 - Unreleased

### Added

- A view renders both Plates and Twig templates. They can load each other and share layouts.
  See [TWIG.md](TWIG.md).
- `setTwig()` and `getTwig()` on views. By default the view uses the Twig service of the application.
- With `bytic/form` 2.2, Symfony's form functions in templates.
