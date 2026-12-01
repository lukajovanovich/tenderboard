<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\View;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ViewTest extends TestCase
{
    protected function setUp(): void
    {
        View::setPath(__DIR__ . '/../fixtures/views');
    }

    public function testEscapeHelperNeutralizesHtml(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
            e('<script>alert("x")</script>'),
        );
    }

    public function testEscapeHelperEscapesSingleQuotes(): void
    {
        self::assertSame('&#039; onclick=&#039;x', e("' onclick='x"));
    }

    public function testEscapeHelperHandlesNullAndNumbers(): void
    {
        self::assertSame('', e(null));
        self::assertSame('42', e(42));
    }

    public function testEscapeHelperKeepsSerbianCharacters(): void
    {
        self::assertSame('Građevina, Čačak', e('Građevina, Čačak'));
    }

    public function testRendersTemplateWithDataAndEscaping(): void
    {
        $html = View::render('hello', ['name' => '<b>Luka</b>'], layout: null);

        self::assertSame('<p>Zdravo, &lt;b&gt;Luka&lt;/b&gt;</p>', trim($html));
    }

    public function testWrapsTemplateInLayout(): void
    {
        $html = View::render('hello', ['name' => 'Ana'], layout: 'test-layout');

        self::assertSame('<main><p>Zdravo, Ana</p></main>', preg_replace('/\s+(?=<)|(?<=>)\s+/', '', $html));
    }

    public function testRejectsPathTraversalInTemplateName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        View::render('../../.env', layout: null);
    }

    public function testThrowsForMissingTemplate(): void
    {
        $this->expectException(RuntimeException::class);
        View::render('does-not-exist', layout: null);
    }
}
