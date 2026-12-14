to start project with sail:

```
docker run --rm \
-u "$(id -u):$(id -g)" \
-v $(pwd):/var/www/html \
-w /var/www/html \
laravelsail/php84-composer:latest \
composer install --ignore-platform-reqs
```

## Bootstrap Icons

Use a literal icon name in Blade, for example `<x-icon name="check-square-fill" />`. Run `npm ci` to install the locked packages. `npm run build` generates the sprite from the icons used in `resources/views`, and `npm run dev` updates it as you edit. With Sail, use `./vendor/bin/sail npm` in place of `npm`.

Laravel serves the generated `public/vendor/bootstrap-icons-1.13.2/icons.svg` directly. A runtime-computed icon name such as `:name="$icon"` needs the full set because the build cannot determine its value.
