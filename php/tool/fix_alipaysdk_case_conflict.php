<?php

$projectRoot = dirname(__DIR__);
$vendorRoot = $projectRoot . '/vendor/alipaysdk/openapi/v3';
$templateRoot = __DIR__ . '/vendor-fixes/alipaysdk/openapi/v3';

if (!is_dir($vendorRoot) || !is_dir($templateRoot)) {
    exit(0);
}

$obsoletePaths = [
    $vendorRoot . '/src/Api/AlipayEbppInvoiceApplystatusApi.php',
    $vendorRoot . '/docs/Api/AlipayEbppInvoiceApplystatusApi.md',
];

$copyMap = [
    $templateRoot . '/src/Api/AlipayEbppInvoiceApplyStatusApi.php'
        => $vendorRoot . '/src/Api/AlipayEbppInvoiceApplyStatusApi.php',
    $templateRoot . '/src/Api/AlipayEbppInvoiceApplyStatusQueryApi.php'
        => $vendorRoot . '/src/Api/AlipayEbppInvoiceApplyStatusQueryApi.php',
    $templateRoot . '/docs/Api/AlipayEbppInvoiceApplyStatusApi.md'
        => $vendorRoot . '/docs/Api/AlipayEbppInvoiceApplyStatusApi.md',
    $templateRoot . '/docs/Api/AlipayEbppInvoiceApplyStatusQueryApi.md'
        => $vendorRoot . '/docs/Api/AlipayEbppInvoiceApplyStatusQueryApi.md',
    $templateRoot . '/README.md'
        => $vendorRoot . '/README.md',
];

foreach ($obsoletePaths as $path) {
    if (path_exists_with_exact_case($path)) {
        unlink($path);
    }
}

foreach ($copyMap as $source => $target) {
    if (!is_file($source)) {
        fwrite(STDERR, "Missing template: {$source}\n");
        exit(1);
    }

    $targetDir = dirname($target);
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    if (!copy($source, $target)) {
        fwrite(STDERR, "Failed to copy {$source} to {$target}\n");
        exit(1);
    }
}

function path_exists_with_exact_case($path)
{
    $directory = dirname($path);
    $basename = basename($path);

    if (!is_dir($directory)) {
        return false;
    }

    $entries = scandir($directory);
    if ($entries === false) {
        return false;
    }

    return in_array($basename, $entries, true);
}
