# Upgrade guide

## From 2.x to 3.0

> Draft: this section is incomplete until v3.0.0 is tagged.

### Requirements

- PHP 8.2 or later.
- WordPress 6.5 or later.
- For maintainers only (require-dev): `themeplate/tester` `^3`.

### Breaking changes

#### `CustomData::filter()` is removed

- Affects: code that calls `filter()` on a `ThemePlate\Enqueue\CustomData`.
- If not migrated: a fatal `Error`, "Call to undefined method
  ThemePlate\Enqueue\CustomData::filter()".
- Migrate: pass the same data to the static `filter_attributes()` of
  `ThemePlate\Enqueue\ScriptsTag` for `'scripts'`, or of `ThemePlate\Enqueue\StylesTag` for
  `'styles'`. It returns the same attributes.

  ```php
  // 2.x
  $attributes = $custom_data->filter( $data, 'scripts' );
  $attributes = $custom_data->filter( $data, 'styles' );
  // 3.0
  $attributes = ScriptsTag::filter_attributes( $data );
  $attributes = StylesTag::filter_attributes( $data );
  ```

  A call with any other type only reported `_doing_it_wrong()` and returned an empty array:
  remove it.

#### `CustomData::add()` is removed

- Affects: code that calls `add()` on a `ThemePlate\Enqueue\CustomData`.
- If not migrated: a fatal `Error`, "Call to undefined method
  ThemePlate\Enqueue\CustomData::add()".
- Migrate: call `script()` for `'script'` or `style()` for `'style'`, with the same handle
  and data.

  ```php
  // 2.x
  $custom_data->add( 'script', 'my-handle', $data );
  $custom_data->add( 'style', 'my-handle', $data );
  // 3.0
  $custom_data->script( 'my-handle', $data );
  $custom_data->style( 'my-handle', $data );
  ```

  A call with any other type only reported `_doing_it_wrong()`: remove it.

### Behaviour changes

#### A repeated `Enqueue::init()` adds nothing

- Affects: code that calls `Enqueue::init()` more than once in a request, or after
  `Enqueue::instance()->register()`.
- If not migrated: nothing fails. Only the first registration adds the
  `wp_enqueue_scripts` callbacks, at the priority it was given, and every later
  `Enqueue::init()` or `Enqueue::instance()->register()` call does nothing.
  `Enqueue::$priority` therefore takes effect only when `Enqueue::init()` makes that first
  registration. In 2.x, each `Enqueue::init()` call added another set of callbacks on new
  objects, and assets queued with `Enqueue::script()` or `Enqueue::style()` after it were
  enqueued by that set. From 2.1.0, that set used the `Enqueue::$priority` of that moment.
- Migrate: set `Enqueue::$priority` before the first `Enqueue::init()` call, or pass the
  priority to the first `register()` call.

### Deprecations

#### `Enqueue` static calls and `Enqueue::$priority`

- Affects: callers of `Enqueue::init()`, `Enqueue::script()` and `Enqueue::style()`, and
  code that sets `Enqueue::$priority`.
- If not migrated: nothing fails. These keep working through 3.x and are removed in 4.0.
  Their docblocks mark them `@deprecated` for IDEs and static analysis.
- Migrate: call `register()`, `script()` and `style()` on `Enqueue::instance()`, and pass
  the priority to `register()`. `Enqueue::instance()` returns the manager the static calls
  use, so migrated and unmigrated code share one queue and can move over one call at a
  time.

  ```php
  // 2.x
  Enqueue::$priority = 20;
  add_action( 'init', array( Enqueue::class, 'init' ) );
  Enqueue::script( 'slick-carousel' );
  // 3.0
  Enqueue::instance()->register( 20 );
  Enqueue::instance()->script( 'slick-carousel' );
  ```

  Call `register()` directly, not as a hook callback: WordPress passes an empty string to
  `init` callbacks, and `register()` rejects it with a `TypeError`.
