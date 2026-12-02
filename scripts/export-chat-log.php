<?php
/**
 * Exports the Claude Code conversation(s) for this project to a readable,
 * redacted Markdown chat log (assignment deliverable: docs/chat-log.md).
 *
 * Usage (from the repo root):
 *   php scripts/export-chat-log.php docs/chat-log.md                # all sessions of this project
 *   php scripts/export-chat-log.php docs/chat-log.md a.jsonl b.jsonl  # specific transcripts
 *
 * Where transcripts live: Claude Code writes one JSONL file per session to
 *   ~/.claude/projects/<project path with non-alphanumerics replaced by "-">/
 * Each line is one JSON entry. Relevant entry types:
 *   - "user"        typed messages (string or text blocks) and tool results
 *   - "assistant"   Claude's text, tool calls (thinking blocks are left out)
 *   - "attachment"  with attachment.type = "queued_command": messages the user
 *                   sent while Claude was working (easy to miss!)
 * Everything else (API request copies, account/environment context, file
 * history...) is internal bookkeeping and is skipped. The raw JSONL must never
 * be published: it contains unredacted context.
 *
 * Redacted (and nothing else): secrets (Laravel APP_KEYs, Neon passwords,
 * database URLs with credentials, GitHub tokens, Stripe keys), email addresses
 * (and their name part on its own), and the
 * local Windows username (replaced with <user>).
 *
 * Fail-closed: the output is scanned again after redaction; if anything
 * secret-looking remains, nothing is written.
 */

const MAX_TOOL_CHARS = 3000;   // longer tool input/output is truncated in the log

$args = array_slice($argv, 1);
$out = array_shift($args);
if (! $out) {
    fwrite(STDERR, "usage: php scripts/export-chat-log.php <output.md> [session.jsonl ...]\n");
    exit(1);
}
$files = $args ?: discoverTranscripts(dirname(__DIR__));
if (! $files) {
    fwrite(STDERR, "No transcripts found. Pass the .jsonl files explicitly.\n");
    exit(1);
}

// ---------------------------------------------------------------- conversion

$md = [];
$stats = ['sessions' => count($files), 'user' => 0, 'midturn' => 0, 'assistant_text' => 0, 'tool_use' => 0, 'tool_result' => 0, 'images' => 0];
$seen = [];

foreach ($files as $i => $file) {
    if (count($files) > 1) {
        $md[] = '## Session '.($i + 1);
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $e = json_decode($line, true);
        if (! is_array($e) || ! empty($e['isSidechain']) || ! empty($e['isMeta'])) {
            continue;
        }
        $uuid = $e['uuid'] ?? null;
        if ($uuid !== null) {
            if (isset($seen[$uuid])) {
                continue;   // same entry written twice
            }
            $seen[$uuid] = true;
        }
        $type = $e['type'] ?? '';
        $time = isset($e['timestamp']) ? ' · '.substr($e['timestamp'], 0, 16).' UTC' : '';

        // Messages typed while Claude was working.
        if ($type === 'attachment' && ($e['attachment']['type'] ?? '') === 'queued_command') {
            $md[] = "---\n\n### 🧑 User (sent while Claude was working){$time}\n\n".stripReminders((string) $e['attachment']['prompt']);
            $stats['midturn']++;

            continue;
        }

        if ($type === 'user') {
            convertUser($e, $time, $md, $stats);
        } elseif ($type === 'assistant') {
            convertAssistant($e, $time, $md, $stats);
        }
    }
}

$doc = "# Agent chat log\n\n"
    ."Full conversation with Claude Code (prompts, responses, tool calls and results), exported from the session transcripts with `scripts/export-chat-log.php`.\n\n"
    ."- Tool calls and their output are collapsed; outputs longer than ".MAX_TOOL_CHARS." characters are truncated.\n"
    ."- Claude's internal thinking blocks are not included.\n"
    ."- Redacted, and nothing else: secrets (keys, passwords, tokens), email addresses, and the local Windows username (`<user>`).\n\n"
    .implode("\n\n", $md)."\n";

// ----------------------------------------------------------------- redaction

$redactions = [
    '/base64:[A-Za-z0-9+\/]{40,}={0,2}/' => 'base64:[REDACTED_APP_KEY]',
    '/npg_[A-Za-z0-9]{6,}/' => '[REDACTED_DB_PASSWORD]',
    '/(postgres(?:ql)?:\/\/)(?!user:password@)[^\s:\/"]+:[^\s@"]+@/' => '$1[REDACTED]@',
    '/\b(?:gh[pousr]_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]{20,})/' => '[REDACTED_GITHUB_TOKEN]',
    // Stripe secret/restricted/publishable keys and webhook signing secrets.
    '/\b(?:(?:sk|rk|pk)_(?:test|live)|whsec)_[A-Za-z0-9]{16,}/' => '[REDACTED_STRIPE_KEY]',
    // (?i) inside the exclusion: "Buyer@Example.com" in a test is still a test address.
    '/[A-Za-z0-9._%+-]+@(?!(?i)users\.noreply\.github\.com|anthropic\.com|example\.com)[A-Za-z0-9.-]+\.[a-z]{2,}/' => '[REDACTED_EMAIL]',
];
// The part before "@" of every redacted email address, wherever it appears
// on its own (e.g. typed as a search pattern), so the address can't be
// pieced back together. Only parts of 5+ characters, to avoid hitting words.
preg_match_all('/([A-Za-z0-9._%+-]+)@(?!(?i)users\.noreply\.github\.com|anthropic\.com|example\.com)[A-Za-z0-9.-]+\.[a-z]{2,}/', $doc, $emailMatches);
foreach (array_unique($emailMatches[1]) as $localPart) {
    if (strlen($localPart) >= 5) {
        $redactions['/(?<![A-Za-z0-9])'.preg_quote($localPart, '/').'(?![A-Za-z0-9])/i'] = '[REDACTED_EMAIL_NAME]';
    }
}
foreach (localUsernames() as $name) {
    // Whole word, any case: C:\Users\Name, C:\\Users\\Name, /c/Users/Name, ...
    // (Longer words that merely start with the name are left alone.)
    $redactions['/(?<![A-Za-z0-9])'.preg_quote($name, '/').'(?![A-Za-z0-9])/i'] = '<user>';
}

$counts = [];
foreach ($redactions as $re => $replacement) {
    $doc = preg_replace($re, $replacement, $doc, -1, $n);
    $counts[$replacement] = ($counts[$replacement] ?? 0) + $n;
}

// Fail-closed: re-scan the result before writing anything.
$leftovers = [];
foreach ($redactions as $re => $replacement) {
    if (preg_match($re, $doc)) {
        $leftovers[] = $replacement;
    }
}
if ($leftovers) {
    fwrite(STDERR, 'REFUSING to write: redaction incomplete for '.implode(', ', $leftovers)."\n");
    exit(2);
}

if (! is_dir(dirname($out)) && ! mkdir(dirname($out), 0777, true)) {
    fwrite(STDERR, 'Cannot create directory '.dirname($out)."\n");
    exit(3);
}
if (file_put_contents($out, $doc) === false) {
    fwrite(STDERR, "Cannot write {$out}\n");
    exit(3);
}

echo 'wrote '.round(strlen($doc) / 1024)." KB to {$out}\n";
foreach ($stats as $k => $v) {
    printf("  %-16s %d\n", $k, $v);
}
echo "redactions:\n";
foreach ($counts as $r => $n) {
    printf("  %-28s %d\n", $r, $n);
}

// ------------------------------------------------------------------ helpers

function convertUser(array $e, string $time, array &$md, array &$stats): void
{
    $content = $e['message']['content'] ?? '';
    if (! empty($e['isCompactSummary'])) {
        $md[] = "---\n\n> *[Claude Code summarized earlier context here to fit the context window]*";

        return;
    }
    if (is_string($content)) {
        $content = [['type' => 'text', 'text' => $content]];
    }

    $texts = [];
    foreach ($content as $b) {
        switch ($b['type'] ?? '') {
            case 'text':
                $t = stripReminders($b['text']);
                if ($t !== '') {
                    $texts[] = $t;
                }
                break;
            case 'image':
                $texts[] = '*[image attached]*';
                $stats['images']++;
                break;
            case 'tool_result':
                $label = ! empty($b['is_error']) ? '❌ Tool error' : '📤 Tool result';
                $md[] = details($label, fence(truncate(resultText($b['content'] ?? ''))));
                $stats['tool_result']++;
                break;
        }
    }
    if ($texts) {
        $md[] = "---\n\n### 🧑 User{$time}\n\n".implode("\n\n", $texts);
        $stats['user']++;
    }
}

function convertAssistant(array $e, string $time, array &$md, array &$stats): void
{
    foreach ($e['message']['content'] ?? [] as $b) {
        if (($b['type'] ?? '') === 'text' && trim($b['text']) !== '') {
            $md[] = "### 🤖 Claude{$time}\n\n".$b['text'];
            $stats['assistant_text']++;
        } elseif (($b['type'] ?? '') === 'tool_use') {
            $input = $b['input'] ?? [];
            $desc = $input['description'] ?? $input['file_path'] ?? $input['url'] ?? $input['pattern'] ?? '';
            $summary = '🔧 '.$b['name'].($desc !== '' ? ': '.htmlspecialchars(mb_strimwidth((string) $desc, 0, 100, '…')) : '');
            $json = json_encode($input, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $md[] = details($summary, fence(truncate((string) $json), 'json'));
            $stats['tool_use']++;
        }
        // 'thinking' blocks are intentionally left out.
    }
}

/** Claude Code stores each project's sessions in ~/.claude/projects/<slug>/ */
function discoverTranscripts(string $repoRoot): array
{
    $home = getenv('USERPROFILE') ?: getenv('HOME') ?: '';
    $slug = preg_replace('/[^A-Za-z0-9]/', '-', realpath($repoRoot) ?: $repoRoot);
    $files = glob($home.'/.claude/projects/'.$slug.'/*.jsonl') ?: [];

    // Oldest session first, by the first timestamp inside each file.
    usort($files, fn ($a, $b) => firstTimestamp($a) <=> firstTimestamp($b));

    return $files;
}

function firstTimestamp(string $file): string
{
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $ts = json_decode($line, true)['timestamp'] ?? null;
        if ($ts) {
            return $ts;
        }
    }

    return '';
}

/**
 * Local account names, read from the environment, never hardcoded.
 * On Windows the login name (USERNAME) and the profile folder name
 * (C:\Users\<folder>) can differ, e.g. after an account rename, so both are used.
 */
function localUsernames(): array
{
    $candidates = [
        getenv('USERNAME'),
        getenv('USER'),
        basename((string) getenv('USERPROFILE')),
        basename((string) getenv('HOME')),
    ];
    $names = [];
    foreach ($candidates as $name) {
        // Skip empty/tiny values so we don't replace common short substrings.
        if (is_string($name) && strlen($name) >= 3) {
            $names[strtolower($name)] = $name;
        }
    }

    return array_values($names);
}

/** Removes context the app injects into messages; it isn't part of what the user typed. */
function stripReminders(string $text): string
{
    return trim(preg_replace('/<system-reminder>.*?<\/system-reminder>/s', '', $text));
}

function resultText(mixed $content): string
{
    if (is_string($content)) {
        return $content;
    }
    $parts = [];
    foreach ((array) $content as $c) {
        $parts[] = match ($c['type'] ?? '') {
            'text' => $c['text'],
            'image' => '[image]',
            default => '['.($c['type'] ?? 'block').']',
        };
    }

    return implode("\n", $parts);
}

function truncate(string $text): string
{
    $len = mb_strlen($text);

    return $len > MAX_TOOL_CHARS
        ? mb_substr($text, 0, MAX_TOOL_CHARS)."\n… [truncated, ".($len - MAX_TOOL_CHARS).' more characters]'
        : $text;
}

/** A code fence longer than any backtick run inside the text, so it can't break out. */
function fence(string $text, string $lang = ''): string
{
    preg_match_all('/`+/', $text, $m);
    $f = str_repeat('`', max(3, ...array_map('strlen', $m[0] ?: [''])) + 1);

    return "{$f}{$lang}\n{$text}\n{$f}";
}

function details(string $summary, string $body): string
{
    return "<details><summary>{$summary}</summary>\n\n{$body}\n\n</details>";
}
