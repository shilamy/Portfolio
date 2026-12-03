<?php
declare(strict_types=1);

function portfolio_rich_text_html(string $html): string
{
    if (!class_exists('DOMDocument')) {
        throw new RuntimeException('The PHP DOM extension is required to safely publish rich-text content.');
    }

    $document = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $loaded = $document->loadHTML(
        '<?xml encoding="UTF-8"><!doctype html><html><body><main>' . $html . '</main></body></html>',
        LIBXML_NONET | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
        throw new RuntimeException('Article content could not be processed.');
    }

    $container = $document->getElementsByTagName('main')->item(0);
    if (!$container) {
        return '';
    }
    $output = '';
    foreach ($container->childNodes as $child) {
        $output .= portfolio_rich_text_node($child);
    }
    return $output;
}

function portfolio_rich_text_node(DOMNode $node): string
{
    if ($node->nodeType === XML_TEXT_NODE) {
        return htmlspecialchars((string) $node->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    if ($node->nodeType !== XML_ELEMENT_NODE) {
        return '';
    }

    $tag = strtolower($node->nodeName);
    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'template'], true)) {
        return '';
    }

    $children = '';
    foreach ($node->childNodes as $child) {
        $children .= portfolio_rich_text_node($child);
    }
    $tags = [
        'p' => 'p',
        'div' => 'p',
        'h2' => 'h2',
        'h3' => 'h3',
        'h4' => 'h4',
        'ul' => 'ul',
        'ol' => 'ol',
        'li' => 'li',
        'blockquote' => 'blockquote',
        'strong' => 'strong',
        'b' => 'b',
        'em' => 'em',
        'i' => 'i',
        'a' => 'a',
        'code' => 'code',
        'pre' => 'pre',
        'br' => 'br',
        'hr' => 'hr',
    ];
    if (!isset($tags[$tag])) {
        return $children;
    }

    $safeTag = $tags[$tag];
    if ($safeTag === 'a') {
        $href = portfolio_rich_text_href($node instanceof DOMElement ? $node->getAttribute('href') : '');
        if ($href === '') {
            return $children;
        }
        return '<a href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '">' . $children . '</a>';
    }
    if (in_array($safeTag, ['br', 'hr'], true)) {
        return '<' . $safeTag . '>';
    }
    return '<' . $safeTag . '>' . $children . '</' . $safeTag . '>';
}

function portfolio_rich_text_href(string $href): string
{
    $href = trim($href);
    if ($href === '' || strpos($href, '\\') !== false || strpos($href, '//') === 0) {
        return '';
    }
    if (preg_match('/\A(?:\/(?!\/)|#)[^\s]*\z/D', $href) === 1) {
        return $href;
    }
    if (filter_var($href, FILTER_VALIDATE_URL) === false) {
        return '';
    }
    $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https', 'mailto'], true) ? $href : '';
}
