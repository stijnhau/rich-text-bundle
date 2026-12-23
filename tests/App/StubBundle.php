<?php

declare(strict_types=1);

namespace Stijnhau\RichTextBundle\Tests\App;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/** Stands in for a bundle that stores rich text, and takes the same two options. */
class StubBundle extends AbstractBundle
{
    public function __construct(string $alias)
    {
        $this->extensionAlias = $alias;
        $this->name = $alias;
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->integerNode('body_max_length')->defaultValue(4000)->end()
                ->scalarNode('sanitizer')->defaultNull()->end()
            ->end();
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()->set($this->extensionAlias.'.body_max_length', $config['body_max_length']);
        $container->services()->set($this->extensionAlias.'.stub', \ArrayObject::class)
            ->args([[null !== $config['sanitizer'] ? service($config['sanitizer']) : null]])
            ->public();
    }
}
