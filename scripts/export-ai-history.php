<?php

/**
 * Экспорт транскрипта сессии Claude Code (jsonl) в читаемый Markdown.
 *
 * Использование:
 *   php scripts/export-ai-history.php <session.jsonl> <out.md> ["Заголовок"]
 *
 * Что попадает в файл: сообщения пользователя, ответы ассистента, вызовы
 * инструментов (кратко) и усечённые результаты. Скрытые рассуждения модели,
 * системные вставки и служебные записи пропускаются.
 * Личные данные вычищаются: e-mail, домашний путь, имя пользователя ОС.
 */

if ($argc < 3) {
    fwrite(STDERR, "Usage: php scripts/export-ai-history.php <session.jsonl> <out.md> [title]\n");
    exit(1);
}

[$_, $in, $out] = $argv;
$title = $argv[3] ?? 'История работы с AI';

const RESULT_MAX_LINES = 20;
const INPUT_MAX_CHARS = 1500;

function scrub(string $s): string
{
    $home = getenv('HOME') ?: '';
    $user = $home !== '' ? basename($home) : '';
    $s = preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '<email>', $s);
    if ($home !== '') {
        $s = str_replace($home, '~', $s);
    }
    if ($user !== '') {
        $s = str_replace($user, '<user>', $s);
    }
    // Ключи и токены на всякий случай.
    return preg_replace('/\b(sk|pk|ghp|gho|xox[abp])[-_][A-Za-z0-9_-]{16,}\b/', '<secret>', $s);
}

function stripSystem(string $s): string
{
    $s = preg_replace('#<system-reminder>.*?</system-reminder>#s', '', $s);
    // Вставленный текст показываем без служебных тегов.
    $s = preg_replace('#</?pasted_content[^>]*>#', '', $s);
    return trim($s);
}

function truncateLines(string $s, int $max): string
{
    $lines = explode("\n", $s);
    if (count($lines) <= $max) {
        return $s;
    }
    return implode("\n", array_slice($lines, 0, $max))."\n… (усечено, всего строк: ".count($lines).')';
}

function fence(string $s, string $lang = ''): string
{
    $ticks = str_contains($s, '```') ? '````' : '```';
    return "{$ticks}{$lang}\n{$s}\n{$ticks}";
}

function describeToolUse(array $block): string
{
    $name = $block['name'] ?? 'tool';
    $input = $block['input'] ?? [];
    $head = "**🔧 {$name}**";
    if (! empty($input['description'])) {
        $head .= ' — '.$input['description'];
    }

    $body = match (true) {
        isset($input['command']) => fence($input['command'], 'bash'),
        in_array($name, ['Write', 'Edit', 'Read'], true) => '`'.($input['file_path'] ?? '').'`',
        default => fence(json_encode($input, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'json'),
    };

    if (mb_strlen($body) > INPUT_MAX_CHARS) {
        $body = mb_substr($body, 0, INPUT_MAX_CHARS)."\n… (усечено)";
        $body = fence(trim($body, "`\n"));
    }

    return $head."\n\n".$body;
}

function resultText(array $block): string
{
    $c = $block['content'] ?? '';
    if (is_array($c)) {
        $c = implode("\n", array_map(fn ($x) => $x['text'] ?? '', $c));
    }
    return trim((string) $c);
}

$md = ["# {$title}", '', '_Экспорт транскрипта Claude Code. Скрытые рассуждения модели и системные вставки опущены, длинные результаты инструментов усечены, личные данные заменены плейсхолдерами._', ''];

foreach (file($in, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $o = json_decode($line, true);
    if (! is_array($o) || empty($o['message']) || ! in_array($o['type'] ?? '', ['user', 'assistant'], true)) {
        continue;
    }
    if (! empty($o['isMeta'])) {
        continue;
    }
    $content = $o['message']['content'] ?? '';

    if ($o['type'] === 'user') {
        if (is_string($content)) {
            $text = stripSystem($content);
            if ($text !== '' && ! str_starts_with($text, '<command-')) {
                $md[] = "## 👤 Пользователь\n\n{$text}\n";
            }
            continue;
        }
        foreach ($content as $block) {
            $type = $block['type'] ?? '';
            if ($type === 'text') {
                $text = stripSystem($block['text']);
                if ($text !== '') {
                    $md[] = "## 👤 Пользователь\n\n{$text}\n";
                }
            } elseif ($type === 'tool_result') {
                $text = stripSystem(resultText($block));
                if ($text !== '') {
                    $md[] = "<details><summary>Результат</summary>\n\n".fence(truncateLines($text, RESULT_MAX_LINES))."\n\n</details>\n";
                }
            }
        }
        continue;
    }

    foreach ((array) $content as $block) {
        $type = $block['type'] ?? '';
        if ($type === 'text' && trim($block['text']) !== '') {
            $md[] = "## 🤖 Claude\n\n".trim($block['text'])."\n";
        } elseif ($type === 'tool_use') {
            $md[] = describeToolUse($block)."\n";
        }
    }
}

file_put_contents($out, scrub(implode("\n", $md))."\n");
echo "Written: {$out}\n";
