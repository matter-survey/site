<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\DclSyncCommand;
use App\Service\DclApiService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Recorder\RecorderConfiguration;
use Symfony\Component\HttpClient\Recorder\RecorderMode;
use Symfony\Component\HttpClient\RecorderHttpClient;
use Symfony\Component\Yaml\Yaml;

final class DclSyncReplayTest extends TestCase
{
    public function testFullSyncExportsComplianceDetailsForTheOldestCertifiedVersion(): void
    {
        $client = new RecorderHttpClient(new MockHttpClient(), new RecorderConfiguration(
            RecorderMode::Replay,
            __DIR__.'/fixtures/dcl-certified-product.har',
        ));
        $outputDir = sys_get_temp_dir().'/dcl-replay-'.bin2hex(random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->mkdir($outputDir);

        try {
            $tester = new CommandTester(new DclSyncCommand(new DclApiService($client, new NullLogger()), $outputDir));
            $this->assertSame(Command::SUCCESS, $tester->execute(['--output-dir' => '.']));

            $products = Yaml::parseFile($outputDir.'/products.yaml');
            $this->assertCount(1, $products);
            $this->assertSame('Example lamp', $products[0]['productName']);
            $this->assertSame([10, 20], $products[0]['certifiedSoftwareVersions']);
            $this->assertSame('EXAMPLE-001', $products[0]['certificateId']);
            $this->assertSame('1.0', $products[0]['softwareVersionString']);
        } finally {
            $filesystem->remove($outputDir);
        }
    }
}
