<?php
$translations = require __DIR__ . '/../config/translations.php';

$supportedLanguages = ['sq', 'en', 'de', 'it'];
if (isset($_GET['lang']) && in_array($_GET['lang'], $supportedLanguages, true)) {
    $_SESSION['language'] = $_GET['lang'];
}
if (!isset($_SESSION['language']) || !in_array($_SESSION['language'], $supportedLanguages, true)) {
    $_SESSION['language'] = 'sq';
}

function currentLanguage(): string
{
    return $_SESSION['language'] ?? 'sq';
}

function localizedText(string $text): string
{
    global $translations;
    $language = currentLanguage();
    $languageIndex = ['en' => 0, 'de' => 1, 'it' => 2][$language] ?? null;
    if ($languageIndex === null) {
        return $text;
    }
    if (isset($translations[$text])) {
        return $translations[$text][$languageIndex] ?? $text;
    }

    foreach (['Përshëndetje, ', 'Dalje (', 'Shiko '] as $prefix) {
        if (str_starts_with($text, $prefix)) {
            return localizedText($prefix) . substr($text, strlen($prefix));
        }
    }
    if (preg_match('/^(\d+) nga (\d+) prona të shfaqura$/u', $text, $match)) {
        return $match[1] . ' ' . localizedText('nga') . ' ' . $match[2] . ' ' . localizedText('prona të shfaqura');
    }
    if (preg_match('/^(\d+) rezultate$/u', $text, $match)) {
        return $match[1] . ' ' . localizedText('rezultate');
    }
    if (preg_match('/^(\d+) gjithsej$/u', $text, $match)) {
        return $match[1] . ' ' . localizedText('gjithsej');
    }

    return $text;
}

function translateHtmlOutput(string $html): string
{
    $parts = preg_split('/(<[^>]*>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return $html;
    }

    $insideScript = false;
    foreach ($parts as &$part) {
        if (isset($part[0]) && $part[0] === '<') {
            if (preg_match('/^<script\b/i', $part)) {
                $insideScript = true;
            } elseif (preg_match('/^<\/script\b/i', $part)) {
                $insideScript = false;
            }
            if (!$insideScript) {
                $part = preg_replace_callback(
                    '/\b(placeholder|aria-label|title|alt|onclick)=(["\'])(.*?)\2/is',
                    static function (array $match): string {
                        $value = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $translated = localizedText($value);
                        if (str_starts_with($match[1], 'onclick')) {
                            $translated = preg_replace_callback(
                                '/confirm\((["\'])(.*?)\1\)/',
                                static function (array $confirmation): string {
                                    return 'confirm(' . $confirmation[1] . localizedText($confirmation[2]) . $confirmation[1] . ')';
                                },
                                $translated
                            );
                        }
                        return $match[1] . '=' . $match[2] . htmlspecialchars($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8') . $match[2];
                    },
                    $part
                );
            }
        } elseif (!$insideScript) {
            $leadingLength = strlen($part) - strlen(ltrim($part));
            $trailingLength = strlen($part) - strlen(rtrim($part));
            $contentLength = strlen($part) - $leadingLength - $trailingLength;
            if ($contentLength > 0) {
                $content = html_entity_decode(substr($part, $leadingLength, $contentLength), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $translated = localizedText($content);
                if ($translated !== $content) {
                    $part = substr($part, 0, $leadingLength)
                        . htmlspecialchars($translated, ENT_NOQUOTES | ENT_HTML5, 'UTF-8')
                        . ($trailingLength > 0 ? substr($part, -$trailingLength) : '');
                }
            }
        }
    }
    unset($part);

    return implode('', $parts);
}

ob_start('translateHtmlOutput');
