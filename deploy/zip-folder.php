<?php

/**
 * Zips the content of a folder with Unix permissions (folders 755, files 644), so
 * cPanel's "Extract" does not leave them world-writable like a plain Windows zip.
 * Refuses to package any ".env": the server keeps its own.
 *
 * Usage: php zip-folder.php <source folder> <zip file>
 */
$source = $argv[1] ?? '';
$target = $argv[2] ?? '';

if ($target === '' || ! is_dir($source)) {
    fwrite(STDERR, "Usage: php zip-folder.php <source folder> <zip file>\n");
    exit(1);
}

$base = rtrim(str_replace('\\', '/', realpath($source)), '/').'/';
$items = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(realpath($source), FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST,
);

$entries = [];

foreach ($items as $item) {
    $name = substr(str_replace('\\', '/', $item->getPathname()), strlen($base));

    if (basename($name) === '.env') {
        fwrite(STDERR, "Refusing to package {$name}: it holds secrets.\n");
        exit(1);
    }

    $entries[$name] = $item->isDir() ? null : $item->getPathname();
}

$zip = new ZipArchive;

if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Cannot write {$target}\n");
    exit(1);
}

foreach ($entries as $name => $path) {
    if ($path === null) {
        $zip->addEmptyDir($name);
        $zip->setExternalAttributesName($name.'/', ZipArchive::OPSYS_UNIX, 040755 << 16);
    } else {
        $zip->addFile($path, $name);
        $zip->setExternalAttributesName($name, ZipArchive::OPSYS_UNIX, 0100644 << 16);
    }
}

if (! $zip->close()) {
    fwrite(STDERR, "Writing {$target} failed\n");
    exit(1);
}

echo count($entries)." entries -> {$target}\n";
