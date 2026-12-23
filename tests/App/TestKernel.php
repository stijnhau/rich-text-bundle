<?php

declare(strict_types=1);

namespace Stijnhau\RichTextBundle\Tests\App;

use Stijnhau\RichTextBundle\StijnhauRichTextBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

/** "own_limit": the app sets its own messaging limit. */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new StijnhauRichTextBundle();
        yield new StubBundle('stijnhau_messaging');
        // Symfony registers a bundle class once, so the second is a class of its own.
        yield new class('stijnhau_help') extends StubBundle {};
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/stijnhau_rich_text_bundle_tests/cache/'.$this->environment;
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/stijnhau_rich_text_bundle_tests/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'router' => ['utf8' => true, 'resource' => 'kernel::loadRoutes'],
            'form' => ['csrf_protection' => ['enabled' => false]],
            'asset_mapper' => ['paths' => []],
        ]);
        $container->extension('twig', ['strict_variables' => true]);
        if ('own_limit' === $this->environment) {
            $container->extension('stijnhau_messaging', ['body_max_length' => 100]);
        }
        $container->services()->alias('test.form.factory', 'form.factory')->public();
        $container->services()->alias('test.twig', 'twig')->public();
        $container->services()->alias('test.asset_mapper', 'asset_mapper')->public();
    }
}
