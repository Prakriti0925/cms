<?php

namespace App\Console\Commands;

use App\Services\PackageSigner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

class PackageBuildCommand extends Command
{
    protected $signature = 'marketplace:package-build
        {source : Path to the package directory containing manifest.json}
        {--output= : Output directory for the deterministic ZIP}
        {--kid=mkt-2026-01 : Signing key ID}
        {--private-key= : Base64-encoded Ed25519 private key (defaults to MARKETPLACE_SIGNING_PRIVATE_KEY)}';

    protected $description = 'Build a deterministic extension ZIP and sign it with Ed25519 + SHA-256';

    public function handle(PackageSigner $signer): int
    {
        $source = realpath((string) $this->argument('source'));
        if ($source === false || ! File::exists($source.DIRECTORY_SEPARATOR.'manifest.json')) {
            $this->error('Source directory must exist and contain manifest.json.');

            return self::FAILURE;
        }

        $manifest = json_decode(File::get($source.DIRECTORY_SEPARATOR.'manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $slug = (string) $manifest['slug'];
        $version = (string) $manifest['version'];
        $minCms = (string) ($manifest['requires']['cms'] ?? '1.0.0');

        $outputDir = (string) ($this->option('output') ?: storage_path('app/releases'));
        File::ensureDirectoryExists($outputDir);
        $zipPath = rtrim($outputDir, '/\\').DIRECTORY_SEPARATOR."{$slug}-{$version}.zip";

        if (File::exists($zipPath)) {
            File::delete($zipPath);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Unable to create ZIP archive at {$zipPath}.");

            return self::FAILURE;
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $fullPath = $file->getRealPath();
                $relative = str_replace('\\', '/', substr($fullPath, strlen($source) + 1));
                $files[$relative] = $fullPath;
            }
        }
        ksort($files);

        foreach ($files as $relative => $fullPath) {
            $zip->addFile($fullPath, $relative);
            $zip->setMtimeName($relative, 1700000000);
        }

        $zip->close();

        $privateKey = (string) ($this->option('private-key') ?: env('MARKETPLACE_SIGNING_PRIVATE_KEY', ''));
        $kid = (string) $this->option('kid');

        if ($privateKey === '') {
            $this->warn('No Ed25519 private key supplied; ZIP built unsigned.');
            $this->line(json_encode([
                'zip' => $zipPath,
                'sha256' => hash_file('sha256', $zipPath),
            ], JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }

        $signed = $signer->signArchive($zipPath, $slug, $version, $minCms, $kid, $privateKey);

        $this->line(json_encode([
            'slug' => $slug,
            'version' => $version,
            'min_cms_version' => $minCms,
            'zip' => $zipPath,
            'sha256' => $signed['sha256'],
            'ed25519_sig' => $signed['signature'],
            'kid' => $signed['kid'],
        ], JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
