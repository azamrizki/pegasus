<?php

use App\Support\RichText;

it('keeps everything the editor toolbar produces', function () {
    $html = '<h2>Title</h2><h3>Sub</h3><p>A <strong>b</strong> <em>i</em> <u>u</u> <s>s</s> <code>c</code><br />x</p>'
        .'<ul><li><p>one</p></li></ul><ol><li><p>two</p></li></ol><blockquote><p>q</p></blockquote>'
        .'<pre><code>let a = 1;</code></pre><hr />';

    $clean = RichText::sanitize($html);

    foreach (['<h2>', '<h3>', '<strong>', '<em>', '<u>', '<s>', '<code>', '<br', '<ul>', '<ol>', '<li>', '<blockquote>', '<pre>', '<hr'] as $tag) {
        expect($clean)->toContain($tag);
    }
});

it('keeps http, https and mailto links and forces rel', function (string $href) {
    $clean = html_entity_decode(RichText::sanitize('<p><a href="'.$href.'" target="_blank" rel="opener">link</a></p>'));

    expect($clean)
        ->toContain('href="'.$href.'"')
        ->toContain('rel="noopener noreferrer"')
        ->not->toContain('target=')
        ->not->toContain('rel="opener"');
})->with([
    'http' => 'http://example.com',
    'https' => 'https://example.com/a?b=1',
    'mailto' => 'mailto:someone@example.com',
]);

it('strips links with other schemes or relative urls', function (string $href) {
    $clean = RichText::sanitize('<p><a href="'.$href.'">link</a></p>');

    expect($clean)->not->toContain('href=')->toContain('link');
})->with([
    'javascript' => 'javascript:alert(1)',
    'javascript mixed case' => 'JaVaScRiPt:alert(1)',
    'data' => 'data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==',
    'vbscript' => 'vbscript:msgbox(1)',
    'relative' => '/admin',
]);

it('drops scripts, styles and embedded content with their content', function (string $html) {
    $clean = RichText::sanitize('<p>safe</p>'.$html);

    expect($clean)->toBe('<p>safe</p>');
})->with([
    'script' => '<script>alert(1)</script>',
    'style' => '<style>body{display:none}</style>',
    'iframe' => '<iframe src="https://evil.test"></iframe>',
    'object' => '<object data="x.swf"></object>',
    'svg' => '<svg onload="alert(1)"><script>alert(1)</script></svg>',
    'image' => '<img src="x" onerror="alert(1)">',
    'form control' => '<textarea>secret</textarea>',
]);

it('removes event handlers, style and class attributes', function () {
    $clean = RichText::sanitize('<p onclick="alert(1)" style="color:red" class="x"><strong onmouseover="alert(1)">bold</strong></p>');

    expect($clean)->toBe('<p><strong>bold</strong></p>');
});

it('unwraps elements outside the allow-list but keeps their text', function () {
    expect(RichText::sanitize('<div><h1>Big</h1><span>text</span></div>'))->toBe('Bigtext');
});

it('turns an empty document into an empty string', function (?string $html) {
    expect(RichText::sanitize($html))->toBe('');
})->with([
    'null' => null,
    'blank' => '   ',
    'empty paragraph' => '<p></p>',
    'only a break' => '<p><br></p>',
    'only a script' => '<script>alert(1)</script>',
]);

it('tells whether html has visible text', function (?string $html, bool $empty) {
    expect(RichText::isEmpty($html))->toBe($empty);
})->with([
    'null' => [null, true],
    'empty string' => ['', true],
    'empty paragraph' => ['<p></p>', true],
    'non-breaking spaces' => ['<p>&nbsp; &#160;</p>', true],
    'only a rule' => ['<hr>', true],
    'text' => ['<p>hello</p>', false],
    'entity text' => ['<p>&amp;</p>', false],
]);
