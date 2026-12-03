<?php

// Usage: php deploy/zip-dir.php <source-dir> <out.zip>
// Zips the contents of <source-dir> (not the folder itself) with forward-slash paths,
// hidden files (.env, .htaccess, .user.ini) included, so cPanel's Extract works on Linux.

[$script, $source, $out] = $argv + [null, null, null];
if (! $source || ! $out || ! is_dir($source)) {
    fwrite(STDERR, "Usage: php zip-dir.php <source-dir> <out.zip>\n");
    exit(1);
}

$source = rtrim(str_replace('\\', '/', realpath($source)), '/');
@unlink($out);

$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Cannot create $out\n");
    exit(1);
}

$files = 0;
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($it as $item) {
    $path = str_replace('\\', '/', $item->getPathname());
    $name = substr($path, strlen($source) + 1);
    if ($item->isDir()) {
        $zip->addEmptyDir($name);
    } else {
        $zip->addFile($path, $name);
        $files++;
    }
}

$zip->close();
echo "Zipped $files files into $out (" . round(filesize($out) / 1048576, 1) . " MB)\n";
