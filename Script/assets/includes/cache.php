<?php
class Cache {
    function Wo_OpenCacheDir() {
        if (!file_exists('cache')) {
            $oldmask = umask(0);
            @mkdir('cache', 0755, true);
            @umask($oldmask);
        }
        if (!file_exists('cache/users')) {
            $oldmask = umask(0);
            @mkdir('cache/users', 0755, true);
            @umask($oldmask);
        }
        if (!file_exists('cache/groups')) {
            $oldmask = umask(0);
            @mkdir('cache/groups', 0755, true);
            @umask($oldmask);
        }
        if (!file_exists('cache/system')) {
            $oldmask = umask(0);
            @mkdir('cache/system', 0755, true);
            @umask($oldmask);
        }
        if (!file_exists('cache/.htaccess')) {
            $f = @fopen("cache/.htaccess", "w");
            if ($f) {
                @fwrite($f, "deny from all");
                @fclose($f);
            }
        }
        if (!file_exists('cache/index.html')) {
            $f = @fopen("cache/index.html", "w");
            if ($f) {
                @fclose($f);
            }
        }
    }
    function read($fileName) {
        $fileName = 'cache/' . $fileName;
        if (is_file($fileName) && filesize($fileName) > 0) {
            $variable = @file_get_contents($fileName);
            if ($variable !== false && $variable !== '') {
                $val = @unserialize($variable);
                return ($val === false && $variable !== 'b:0;') ? null : $val;
            }
        }
        return null;
    }
    function write($fileName, $variable) {
        $fileName = 'cache/' . $fileName;
        $dir = dirname($fileName);
        if (!is_dir($dir)) {
            $oldmask = umask(0);
            @mkdir($dir, 0755, true);
            @umask($oldmask);
        }
        $payload = serialize($variable);
        $tmpFile = $fileName . '.' . uniqid('', true) . '.tmp';
        if (@file_put_contents($tmpFile, $payload, LOCK_EX) !== false) {
            if (!@rename($tmpFile, $fileName)) {
                @unlink($tmpFile);
                @file_put_contents($fileName, $payload, LOCK_EX);
            }
        } else {
            @file_put_contents($fileName, $payload, LOCK_EX);
        }
    }
    function delete($fileName) {
        $fileName = 'cache/' . $fileName;
        @unlink($fileName);
    }
}

if (!function_exists('Wo_SystemCacheDir')) {
    function Wo_SystemCacheDir() {
        return dirname(__DIR__, 2) . '/cache/system';
    }
}

if (!function_exists('Wo_SystemCacheGet')) {
    function Wo_SystemCacheGet($key, $ttl = 300) {
        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $key);
        $file    = Wo_SystemCacheDir() . '/' . $safeKey . '.ser';
        if (!is_file($file)) {
            return null;
        }
        if ($ttl > 0) {
            $mtime = @filemtime($file);
            if ($mtime === false || (time() - $mtime) >= $ttl) {
                return null;
            }
        }
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return null;
        }
        $val = @unserialize($raw);
        return ($val === false && $raw !== 'b:0;') ? null : $val;
    }
}

if (!function_exists('Wo_SystemCacheSet')) {
    function Wo_SystemCacheSet($key, $data) {
        $safeKey  = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $key);
        $dir      = Wo_SystemCacheDir();
        $cacheDir = dirname($dir);
        if (!is_dir($dir)) {
            $oldmask = umask(0);
            @mkdir($dir, 0755, true);
            @umask($oldmask);
        }
        if (!file_exists($cacheDir . '/.htaccess')) {
            @file_put_contents($cacheDir . '/.htaccess', 'deny from all');
        }
        $file    = $dir . '/' . $safeKey . '.ser';
        $payload = serialize($data);
        $tmpFile = $file . '.' . uniqid('', true) . '.tmp';
        if (@file_put_contents($tmpFile, $payload, LOCK_EX) !== false) {
            if (!@rename($tmpFile, $file)) {
                @unlink($tmpFile);
                @file_put_contents($file, $payload, LOCK_EX);
            }
        } else {
            @file_put_contents($file, $payload, LOCK_EX);
        }
    }
}

if (!function_exists('Wo_SystemCacheClear')) {
    function Wo_SystemCacheClear($prefix = '') {
        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $prefix);
        $pattern    = Wo_SystemCacheDir() . '/' . $safePrefix . '*.ser';
        $files      = @glob($pattern);
        if (is_array($files)) {
            foreach ($files as $f) {
                @unlink($f);
            }
        }
    }
}
?>
