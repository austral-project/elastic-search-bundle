<?php

/*
 * This file is part of the Austral ElasticSearch Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\ElasticSearchBundle\Tests;

use Austral\ElasticSearchBundle\AustralElasticSearchBundle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

/**
 * The bundle can be loaded, and its path is the root of the package (modern structure), where config/ is.
 */
final class BundleTest extends TestCase
{
  public function testBundleCanBeInstantiated(): void
  {
    self::assertInstanceOf(BundleInterface::class, new AustralElasticSearchBundle());
  }

  public function testThePathIsTheRootOfThePackage(): void
  {
    self::assertSame(\dirname(__DIR__), new AustralElasticSearchBundle()->getPath());
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function resourceFiles(): iterable
  {
    foreach (['config/services.yaml', 'config/command.yaml'] as $file)
    {
      yield $file => [$file];
    }
  }

  #[DataProvider('resourceFiles')]
  public function testTheResourcesAreAtTheRootOfThePackage(string $file): void
  {
    self::assertFileExists(new AustralElasticSearchBundle()->getPath().'/'.$file);
  }

  public function testNoResourceIsLeftInTheOldStructure(): void
  {
    self::assertDirectoryDoesNotExist(\dirname(__DIR__).'/src/Resources');
  }
}
