<?php
/**
 * config/android_compat.php
 *
 * Polyfills PHP functions that may be missing in the Android NDK (Bionic API 24)
 * build of libphp_cli.so — notably glob(), because Bionic libc did not include
 * glob(3) until Android 9 (API 28).
 *
 * Automatically loaded via `-d auto_prepend_file=...` in MainActivity.java, and
 * safe to `require_once` on desktop/server PHP as well.
 */

if (!defined('GLOB_MARK'))     define('GLOB_MARK', 1 << 0);
if (!defined('GLOB_NOSORT'))   define('GLOB_NOSORT', 1 << 1);
if (!defined('GLOB_NOCHECK'))  define('GLOB_NOCHECK', 1 << 2);
if (!defined('GLOB_NOESCAPE')) define('GLOB_NOESCAPE', 1 << 3);
if (!defined('GLOB_BRACE'))    define('GLOB_BRACE', 1 << 4);
if (!defined('GLOB_ONLYDIR'))  define('GLOB_ONLYDIR', 1 << 5);
if (!defined('GLOB_ERR'))      define('GLOB_ERR', 1 << 6);

if (!function_exists('glob')) {
    /**
     * Pure-PHP fallback for glob() when compiled without libc glob(3).
     *
     * @param string $pattern
     * @param int    $flags
     * @return array|false
     */
    function glob(string $pattern, int $flags = 0): array|false
    {
        if ($pattern === '') {
            return ($flags & GLOB_NOCHECK) ? [$pattern] : [];
        }

        // Expand {a,b,c} brace expressions when GLOB_BRACE is set.
        if (($flags & GLOB_BRACE) && strpos($pattern, '{') !== false) {
            $expanded = _android_compat_expand_braces($pattern);
            $results = [];
            foreach ($expanded as $subPattern) {
                $sub = glob($subPattern, $flags & ~GLOB_BRACE);
                if ($sub === false) {
                    if ($flags & GLOB_ERR) {
                        return false;
                    }
                    continue;
                }
                foreach ($sub as $item) {
                    $results[$item] = true;
                }
            }
            $list = array_keys($results);
            if (empty($list) && ($flags & GLOB_NOCHECK)) {
                return [$pattern];
            }
            if (!($flags & GLOB_NOSORT)) {
                sort($list, SORT_STRING);
            }
            return $list;
        }

        $normalized = str_replace('\\', '/', $pattern);
        $segments = explode('/', $normalized);

        $isAbsolute = ($normalized[0] === '/');
        if ($isAbsolute) {
            array_shift($segments);
            $candidates = ['/'];
        } else {
            $candidates = [''];
        }

        $noEscape = (bool)($flags & GLOB_NOESCAPE);

        foreach ($segments as $segIndex => $seg) {
            $isLast = ($segIndex === count($segments) - 1);

            if ($seg === '' && !$isLast) {
                continue;
            }

            $nextCandidates = [];
            $hasWildcard = _android_compat_has_wildcard($seg, $noEscape);

            if (!$hasWildcard) {
                $literal = $noEscape ? $seg : stripcslashes($seg);
                foreach ($candidates as $base) {
                    $path = ($base === '' || $base === '/') ? ($base . $literal) : ($base . '/' . $literal);
                    if ($isLast) {
                        if (file_exists($path) || is_link($path)) {
                            $nextCandidates[] = $path;
                        }
                    } else {
                        if (is_dir($path)) {
                            $nextCandidates[] = $path;
                        }
                    }
                }
            } else {
                $regex = _android_compat_glob_to_regex($seg, $noEscape);
                $matchDot = ($seg !== '' && $seg[0] === '.');
                foreach ($candidates as $base) {
                    $scanDir = ($base === '') ? '.' : $base;
                    if (!is_dir($scanDir)) {
                        continue;
                    }
                    $entries = @scandir($scanDir, SCANDIR_SORT_NONE);
                    if ($entries === false) {
                        if ($flags & GLOB_ERR) {
                            return false;
                        }
                        continue;
                    }
                    foreach ($entries as $entry) {
                        if ($entry === '.' || $entry === '..') {
                            continue;
                        }
                        if (!$matchDot && $entry[0] === '.') {
                            continue;
                        }
                        if (!preg_match($regex, $entry)) {
                            continue;
                        }
                        $path = ($base === '' || $base === '/') ? ($base . $entry) : ($base . '/' . $entry);
                        if ($isLast || is_dir($path)) {
                            $nextCandidates[] = $path;
                        }
                    }
                }
            }

            $candidates = $nextCandidates;
            if (empty($candidates)) {
                break;
            }
        }

        $final = [];
        foreach ($candidates as $path) {
            if (($flags & GLOB_ONLYDIR) && !is_dir($path)) {
                continue;
            }
            if (($flags & GLOB_MARK) && is_dir($path) && substr($path, -1) !== '/') {
                $path .= '/';
            }
            $final[] = $path;
        }

        if (empty($final)) {
            return ($flags & GLOB_NOCHECK) ? [$pattern] : [];
        }

        if (!($flags & GLOB_NOSORT)) {
            sort($final, SORT_STRING);
        }

        return $final;
    }

    /**
     * @internal
     */
    function _android_compat_has_wildcard(string $segment, bool $noEscape): bool
    {
        $len = strlen($segment);
        for ($i = 0; $i < $len; $i++) {
            $ch = $segment[$i];
            if (!$noEscape && $ch === '\\') {
                $i++;
                continue;
            }
            if ($ch === '*' || $ch === '?' || $ch === '[') {
                return true;
            }
        }
        return false;
    }

    /**
     * @internal
     */
    function _android_compat_glob_to_regex(string $segment, bool $noEscape): string
    {
        $regex = '/^';
        $len = strlen($segment);
        for ($i = 0; $i < $len; $i++) {
            $ch = $segment[$i];
            if (!$noEscape && $ch === '\\' && $i + 1 < $len) {
                $regex .= preg_quote($segment[++$i], '/');
            } elseif ($ch === '*') {
                $regex .= '.*';
            } elseif ($ch === '?') {
                $regex .= '.';
            } elseif ($ch === '[') {
                $j = $i + 1;
                if ($j < $len && ($segment[$j] === '!' || $segment[$j] === '^')) {
                    $j++;
                }
                if ($j < $len && $segment[$j] === ']') {
                    $j++;
                }
                while ($j < $len && $segment[$j] !== ']') {
                    $j++;
                }
                if ($j >= $len) {
                    $regex .= '\\[';
                } else {
                    $class = substr($segment, $i + 1, $j - $i - 1);
                    if ($class !== '' && $class[0] === '!') {
                        $class = '^' . substr($class, 1);
                    }
                    $regex .= '[' . str_replace('/', '\\/', $class) . ']';
                    $i = $j;
                }
            } else {
                $regex .= preg_quote($ch, '/');
            }
        }
        return $regex . '$/s';
    }

    /**
     * @internal
     */
    function _android_compat_expand_braces(string $pattern): array
    {
        $open = strpos($pattern, '{');
        if ($open === false) {
            return [$pattern];
        }
        $depth = 0;
        $close = -1;
        $len = strlen($pattern);
        for ($i = $open; $i < $len; $i++) {
            if ($pattern[$i] === '{') {
                $depth++;
            } elseif ($pattern[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    $close = $i;
                    break;
                }
            }
        }
        if ($close === -1) {
            return [$pattern];
        }

        $prefix = substr($pattern, 0, $open);
        $inside = substr($pattern, $open + 1, $close - $open - 1);
        $suffix = substr($pattern, $close + 1);

        $parts = [];
        $buf = '';
        $d = 0;
        $inLen = strlen($inside);
        for ($i = 0; $i < $inLen; $i++) {
            $c = $inside[$i];
            if ($c === '{') $d++;
            elseif ($c === '}') $d--;
            if ($c === ',' && $d === 0) {
                $parts[] = $buf;
                $buf = '';
            } else {
                $buf .= $c;
            }
        }
        $parts[] = $buf;

        $out = [];
        foreach ($parts as $part) {
            foreach (_android_compat_expand_braces($prefix . $part . $suffix) as $expanded) {
                $out[] = $expanded;
            }
        }
        return $out;
    }
}
