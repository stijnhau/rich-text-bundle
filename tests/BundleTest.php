<?php

declare(strict_types=1);

namespace Stijnhau\RichTextBundle\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use Stijnhau\RichTextBundle\Tests\App\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

final class BundleTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        restore_exception_handler();
    }

    #[TestWith(['stijnhau_messaging', 20000, 'Hi'])]
    #[TestWith(['stijnhau_help', 50000, '<h3>Hi</h3>'])]
    public function testOtherBundlesGetTheRules(string $bundle, int $maxLength, string $clean): void
    {
        self::bootKernel();

        self::assertSame($maxLength, self::getContainer()->getParameter($bundle.'.body_max_length'));
        self::assertSame($clean, self::getContainer()->get($bundle.'.stub')[0]->sanitize('<h3 class="x">Hi</h3>'));
    }

    public function testAnAppCanStillSetItsOwn(): void
    {
        self::bootKernel(['environment' => 'own_limit']);

        self::assertSame(100, self::getContainer()->getParameter('stijnhau_messaging.body_max_length'));
    }

    public function testTwigFilterAndFormOption(): void
    {
        self::bootKernel();

        $twig = self::getContainer()->get('test.twig');
        self::assertSame('Hi', $twig->createTemplate("{{ '<h3>Hi</h3>'|sanitize_html('rich_text_post') }}")->render());
        self::assertSame('<h3>Hi</h3>', $twig->createTemplate("{{ '<h3>Hi</h3>'|sanitize_html('rich_text_page') }}")->render());

        $form = self::getContainer()->get('test.form.factory')->create(TextareaType::class, null, ['sanitize_html' => true, 'sanitizer' => 'rich_text_post']);
        self::assertSame('<p>Hi</p>', $form->submit('<p onclick="x()">Hi</p>')->getData());
    }

    public function testTheEditorIsAnAsset(): void
    {
        self::bootKernel();

        self::assertNotNull(self::getContainer()->get('test.asset_mapper')->getAsset('@stijnhau/rich-text-bundle/editor.js'));
    }
}
