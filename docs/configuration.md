# Configuration Reference

Configure the bundle in `config/packages/playwright.yaml`. When the bundle is
registered only in `test`, wrap its configuration in `when@test` so Symfony
can load the same file in other environments.

To see the options supported by your installed version, run
`php bin/console config:dump-reference playwright --env=test`.

## Example configuration

```yaml
# config/packages/playwright.yaml
when@test:
    playwright:
        enabled: true
        debug: '%kernel.debug%'
        test_browser: default
        base_url: 'http://localhost'
        intercepted_hosts:
            - 'localhost'
            - '127.0.0.1'
            - 'testapp.local'

        browsers:
            default:
                type: 'chromium'
                headless: true
                timeout_ms: 30000
                slowmo_ms: 0
```

## Options

### `enabled`

**Type**: `bool` | **Default**: `true`

When set to `false`, the bundle registers no service and no parameter. Use this to keep the bundle
in `config/bundles.php` while deactivating it for a specific environment.

### `intercepted_hosts`

**Type**: `string[]` | **Default**: `['localhost', '127.0.0.1', 'testapp.local']`

List of hostnames that the browser should intercept and route into the Symfony Kernel. Any request to a host *not* in
this list will be handled as a standard external request by the browser.

A hostname such as `localhost` matches every port. Use an entry such as `localhost:82` to intercept only that port.

### `base_url`

**Type**: `string` | **Default**: `%env(default::PLAYWRIGHT_BASE_URL)%`

The base URL used when calling `$this->visit()`. By default the value comes from the
`PLAYWRIGHT_BASE_URL` environment variable when it is defined. When neither the option nor the
environment variable is set, `PlaywrightTestCase` falls back to `http://localhost`.

### `node_path`

**Type**: `string|null` | **Default**: `null`

Path to the Node.js executable running the Playwright server. When `null`, the executable is
auto-detected. Can be overridden per browser.

### `test_browser`

See [Remote browser](remote-browser.md) for a container example using `ws_endpoint`.

**Type**: `string|null` | **Default**: `null`

Selects the named browser that `PlaywrightTestCase` uses. Environment variables
override its settings. Leave this option unset to use environment variables alone.

```yaml
# config/packages/playwright.yaml
when@test:
    playwright:
        test_browser: default
        browsers:
            default:
                locale: fr-FR
                timezone_id: Europe/Paris
                viewport: { width: 864, height: 486 }
                extra_http_headers: { X-Test: artifacts }
                screenshot_dir: '%kernel.project_dir%/var/screenshots'
                downloads_dir: '%kernel.project_dir%/var/downloads'
                record_video:
                    dir: '%kernel.project_dir%/var/videos'
                    size: { width: 640, height: 360 }
                tracing:
                    enabled: true
                    dir: '%kernel.project_dir%/var/traces'
```

The browser service and each isolated test client inherit the same context
options. Each client has its own cookies and local storage. Playwright sends
`extra_http_headers` to every origin in the context. Avoid credentials here.

Use strings for `locale`, `timezone_id`, `record_video.dir` and each header
value. In YAML, quote numeric or boolean header values, as in
`extra_http_headers: { X-Mobile: '0' }`.

This example records video for every test. Only failed tests keep a screenshot
and a trace. If you omit `tracing.dir`, traces use the screenshot directory.

### `defaults`

Set launch and context options shared by every browser, including the implicit
default browser. The available keys are the same as for [a named browser](#browsers).
Set `test_browser` explicitly to use these settings in `PlaywrightTestCase`.

```yaml
# config/packages/playwright.yaml
when@test:
    playwright:
        defaults:
            headless: true
            locale: fr-FR
            extra_http_headers: { X-Test: shared }
            record_video: { dir: '%kernel.project_dir%/var/videos' }
        browsers:
            default: {}
            mobile:
                type: webkit
                extra_http_headers: { X-Mobile: '1' }
                record_video: false
        test_browser: mobile
```

Both browsers use French. The mobile browser sends only `X-Mobile` as an
extra header and skips video recording. Each browser option replaces the
entire shared value, even when a later file changes `defaults`. Symfony still
merges multiple declarations of the same browser across files.

### `browsers`

**Type**: `array`

Defines named browser configurations.

| Key              | Description                                                     | Default    |
|------------------|-----------------------------------------------------------------|------------|
| `type`           | `chromium`, `firefox`, or `webkit`                              | `chromium` |
| `headless`       | Run browser without UI                                          | `true`     |
| `timeout_ms`     | Timeout in milliseconds for Playwright operations               | `30000`    |
| `slowmo_ms`      | Slow down operations by X ms                                    | `0`        |
| `args`           | Array of browser launch arguments                               | `[]`       |
| `env`            | Environment variables for the Playwright Node.js server process | `[]`       |
| `node_path`      | Override the global `node_path` for this browser                | `null`     |
| `min_node_version` | Minimum Node.js version required to launch the server         | `20.0.0`   |
| `channel`        | Browser distribution channel, e.g. `chrome-beta` or `msedge`    | `null`     |
| `ws_endpoint`    | WebSocket endpoint for a remote browser, e.g. `ws://host:3000` | `null`     |
| `screenshot_dir` | Default directory where page screenshots are saved              | `null`     |
| `downloads_dir`  | Directory where downloads are stored                            | `null`     |
| `locale`         | Browser locale, e.g. `fr-FR`                                    | System     |
| `timezone_id`    | Browser time zone, e.g. `Europe/Paris`                          | System     |
| `viewport`       | Page dimensions in CSS pixels, with `width` and `height`         | Playwright |
| `extra_http_headers` | HTTP header names and values for all requests               | `{}`       |
| `record_video`   | Recording directory (`dir`) and optional frame `size`           | disabled   |
| `tracing`        | Trace recording, see below                                      | disabled   |
| `proxy`          | Proxy applied to the browser, see below                         | `null`     |

`tracing` keys: `enabled` (`false`), `dir` (`null`), `screenshots` (`false`),
`snapshots` (`false`). `proxy` keys: `server` (required), `username`, `password`,
`bypass`.

Use `record_video.dir` for the output directory. Set `record_video.size.width`
and `record_video.size.height` to choose a frame size independently of the
viewport. Set `record_video: false` to disable inherited recording.

`videos_dir` is deprecated. Existing configurations still work and emit
a deprecation notice when Symfony processes the browser configuration.
Move the directory to `record_video.dir` or replace `videosDir($dir)` with
`recordVideo()->dir($dir)` in the generated PHP builder. Setting both keys
in the same browser declaration is an error.

### `assets`

**Type**: `array`

Configures how static assets are served during in-process tests.

```yaml
# config/packages/playwright.yaml
when@test:
    playwright:
        assets:
            public_roots:
                - '%kernel.project_dir%/public'
            prefixes:
                - '/assets'
                - '/build'
            disable_cache: true
```

| Key             | Description                                     |
|-----------------|-------------------------------------------------|
| `public_roots`  | Directories to search for static files.         |
| `prefixes`      | URL paths that should be treated as assets.     |
| `disable_cache` | If true, adds headers to prevent asset caching. |

## Environment Variables

Configuration can be overridden at runtime using environment variables:

- `PLAYWRIGHT_BROWSER`: `chromium`, `firefox`, or `webkit`.
- `PLAYWRIGHT_HEADLESS`: `true` or `false`.
- `PLAYWRIGHT_REUSE_BROWSER`: `false`, `0`, `off` or `no` stops the browser after each test class. Any other value keeps the default: one browser serves the whole PHP process and stops on PHP shutdown. Contexts are closed after every test either way.
- `PLAYWRIGHT_CHANNEL`: Chromium channel, such as `chrome` or `msedge`, for `PlaywrightTestCase` and `BrowserRegistry::fromEnvironment()`. Falls back to `PW_CHANNEL` when unset. The selected browser must be installed separately.
- `PLAYWRIGHT_WS_ENDPOINT`: WebSocket endpoint for remote browsers in `PlaywrightTestCase` and `BrowserRegistry::fromEnvironment()`. The registry prefers this variable and falls back to `PW_WS_ENDPOINT` when unset or empty; the Playwright library's `PlaywrightConfigBuilder::fromEnv()` gives `PW_WS_ENDPOINT` precedence.
- `PLAYWRIGHT_BASE_URL`: Override the default base URL.
