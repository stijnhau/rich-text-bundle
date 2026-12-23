<?php

declare(strict_types=1);

namespace Stijnhau\RichTextBundle;

use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * No configuration on purpose: every app using it has the same rules, the
 * ones in Format. The other stijnhau bundles that store rich text get them
 * as their defaults, so an app doesn't set `sanitizer` or `body_max_length`.
 */
final class StijnhauRichTextBundle extends AbstractBundle
{
    protected string $extensionAlias = 'stijnhau_rich_text';

    /** Which format each bundle's bodies are. */
    private const array BUNDLES = [
        'stijnhau_forum' => Format::Post,
        'stijnhau_messaging' => Format::Post,
        'stijnhau_news' => Format::Page,
        'stijnhau_help' => Format::Page,
    ];

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        // For the sanitize_html Twig filter and form option.
        $framework = ['html_sanitizer' => ['enabled' => true]];
        if (interface_exists(AssetMapperInterface::class)) {
            $framework['asset_mapper'] = ['paths' => [__DIR__.'/../assets' => '@stijnhau/rich-text-bundle']];
        }
        $builder->prependExtensionConfig('framework', $framework);

        foreach (self::BUNDLES as $extension => $format) {
            if ($builder->hasExtension($extension)) {
                $builder->prependExtensionConfig($extension, [
                    'sanitizer' => self::sanitizerId($format),
                    'body_max_length' => $format->maxLength(),
                ]);
            }
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services()->defaults()->private();

        $services->set(RichTextSanitizer::class);

        foreach (Format::cases() as $format) {
            // The tag is how sanitize_html finds it: |sanitize_html('rich_text_post').
            $services->set(self::sanitizerId($format), HtmlSanitizer::class)
                ->factory([self::class, 'createSanitizer'])
                ->args([$format])
                ->tag('html_sanitizer', ['sanitizer' => 'rich_text_'.$format->value]);
        }
    }

    /** @internal the container's factory */
    public static function createSanitizer(Format $format): HtmlSanitizer
    {
        return new HtmlSanitizer($format->sanitizerConfig());
    }

    private static function sanitizerId(Format $format): string
    {
        return 'stijnhau_rich_text.sanitizer.'.$format->value;
    }
}
