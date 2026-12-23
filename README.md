# StijnhauRichTextBundle

One set of rich text rules for Symfony apps: which HTML a text may hold and how long it may be. Shared by [CityWars](https://github.com/stijnhau/CityWars), [Crime-Life](https://github.com/stijnhau/Crime-life) and [F1Manager](https://github.com/stijnhau/F1Manager), so a post is written and cleaned the same way in each.

## The rules

| | `Format::Post` | `Format::Page` |
|---|---|---|
| Written by | users: messages, forum posts, profile texts | admins: news, help, legal pages |
| Text | bold, italic, underline, strikethrough | same |
| Blocks | paragraphs, lists, quotes | same, plus `h2`, `h3`, `h4` |
| Links | `http`, `https`, `mailto` | same, plus links within the site |
| Longest, as sanitized HTML | 20,000 characters | 50,000 characters |

Every link opens in a new tab with `rel="nofollow noopener noreferrer ugc"`. Styles, classes, event handlers, images, scripts and embeds go. Any other element is unwrapped and keeps its text.

There is no configuration: to change a rule, change `src/Format.php` (and `assets/editor.js`; a test compares the two) and release.

## Install

```bash
composer require stijnhau/rich-text-bundle
```

Without Flex, register `Stijnhau\RichTextBundle\StijnhauRichTextBundle` in `config/bundles.php`.

[forum-bundle](https://github.com/stijnhau/forum-bundle) (0.1.3 or later) and [messaging-bundle](https://github.com/stijnhau/messaging-bundle) then use the post rules, [news-bundle](https://github.com/stijnhau/news-bundle) and [help-bundle](https://github.com/stijnhau/help-bundle) the page rules. Leave `sanitizer` and `body_max_length` out of their configuration: what the app sets there wins.

## Use

```php
use Stijnhau\RichTextBundle\Format;
use Stijnhau\RichTextBundle\RichTextSanitizer;

$body = $sanitizer->sanitize($html);                  // a post
$body = $sanitizer->sanitize($html, Format::Page);

if (RichTextSanitizer::isBlank($body)) { /* nothing visible in it */ }
if (mb_strlen($body) > Format::POST_MAX_LENGTH) { /* too long */ }

RichTextSanitizer::toPlainText($body);                // previews, notifications
RichTextSanitizer::fromPlainText($typed);             // a textarea without the editor
```

In a form or a template:

```php
->add('body', TextareaType::class, ['sanitize_html' => true, 'sanitizer' => 'rich_text_post'])
```

```twig
{{ message.body|sanitize_html('rich_text_post') }}
```

## Editor

`editor.js` holds TinyMCE options that offer exactly what the server keeps. The app loads TinyMCE itself (7 or 8), with its `lists` and `link` plugins.

```php
// importmap.php
'@stijnhau/rich-text-bundle/editor.js' => ['path' => '@stijnhau/rich-text-bundle/editor.js'],
```

```js
import { editorOptions } from '@stijnhau/rich-text-bundle/editor.js';

tinymce.init({ ...editorOptions({ format: 'page', headingLabel: 'Question' }), license_key: 'gpl', target: textarea, height: 300 });
```

TinyMCE writes underlined text as a styled `<span>`, which the sanitizer unwraps; these options make it a `<u>`.

## Tests

```bash
composer install && vendor/bin/phpunit
```
