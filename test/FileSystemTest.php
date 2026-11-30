<?php

declare(strict_types=1);

namespace DotTest\GeoIP;

use Dot\GeoIP\Client;
use Dot\GeoIP\Extractor;
use Dot\GeoIP\FileSystem;
use DotTest\GeoIP\Fixture\TemporaryDirectory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function file_get_contents;
use function file_put_contents;
use function gzencode;
use function mkdir;

class FileSystemTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = TemporaryDirectory::create();
        file_put_contents($this->root . '/file.txt', 'content');
        mkdir($this->root . '/empty');
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->root);
    }

    public function testMkdirCreatesNestedDirectories(): void
    {
        $path = $this->root . '/a/b';
        (new FileSystem())->mkdir($path);

        $this->assertDirectoryExists($path);
    }

    public function testRemoveDeletesFileAndEmptyDirectory(): void
    {
        $fileSystem = new FileSystem();
        $fileSystem->remove($this->root . '/file.txt');
        $fileSystem->remove($this->root . '/empty');

        $this->assertFileDoesNotExist($this->root . '/file.txt');
        $this->assertDirectoryDoesNotExist($this->root . '/empty');
    }

    public function testRemoveIgnoresMissingPath(): void
    {
        (new FileSystem())->remove($this->root . '/missing');

        $this->assertFileDoesNotExist($this->root . '/missing');
    }

    public function testExtractorWritesDecompressedContent(): void
    {
        $source = $this->root . '/source.gz';
        file_put_contents($source, gzencode('decompressed'));
        $target = $this->root . '/target.txt';

        (new Extractor())->extract($source, $target);

        $this->assertSame('decompressed', file_get_contents($target));
    }

    public function testExtractorThrowsWhenSourceIsMissing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot open "/nonexistent/dot-geoip.gz".');
        (new Extractor())->extract('/nonexistent/dot-geoip.gz', $this->root . '/target.txt');
    }

    public function testClientThrowsWhenDownloadFails(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The download from "file:///nonexistent/dot-geoip.gz" failed:');
        (new Client())->get('file:///nonexistent/dot-geoip.gz', $this->root . '/target.gz');
    }
}
