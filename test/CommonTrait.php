<?php

declare(strict_types=1);

namespace DotTest\GeoIP;

use Dot\GeoIP\Service\LocationService;
use DotTest\GeoIP\Fixture\TemporaryDirectory;
use RuntimeException;

use function copy;
use function date;
use function mkdir;
use function sprintf;

/**
 * @phpstan-import-type GeoIpConfig from LocationService
 */
trait CommonTrait
{
    use DefaultsTrait;

    protected string $temporaryDirectory;
    /** @var GeoIpConfig */
    protected array $config;

    protected function setUp(): void
    {
        $this->temporaryDirectory = TemporaryDirectory::create();

        $targetDir = sprintf('%s/data/geoip', $this->temporaryDirectory);
        mkdir($targetDir, 0o777, true);

        $target = sprintf('%s/%s.mmdb', $targetDir, LocationService::DATABASE_ASN);
        if (! copy(sprintf('%s/sample.mmdb', __DIR__), $target)) {
            throw new RuntimeException('Cannot copy the sample database.');
        }

        $this->config = $this->generateConfig($targetDir);
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->temporaryDirectory);
    }

    /**
     * @return GeoIpConfig
     */
    protected function getConfig(): array
    {
        return $this->config;
    }

    /**
     * @return GeoIpConfig
     */
    protected function generateConfig(string $targetDir): array
    {
        $year  = date('Y');
        $month = date('m');

        return [
            'targetDir' => $targetDir,
            'databases' => [
                LocationService::DATABASE_ASN     => [
                    'source' => sprintf('https://download.db-ip.com/free/dbip-asn-lite-%s-%s.mmdb.gz', $year, $month),
                ],
                LocationService::DATABASE_CITY    => [
                    'source' => sprintf('https://download.db-ip.com/free/dbip-city-lite-%s-%s.mmdb.gz', $year, $month),
                ],
                LocationService::DATABASE_COUNTRY => [
                    'source' => sprintf(
                        'https://download.db-ip.com/free/dbip-country-lite-%s-%s.mmdb.gz',
                        $year,
                        $month
                    ),
                ],
            ],
        ];
    }
}
