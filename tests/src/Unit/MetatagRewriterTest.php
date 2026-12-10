<?php

declare(strict_types=1);

namespace Drupal\Tests\neo_migrate\Unit;

use Drupal\neo_migrate\Importer\MetatagRewriter;
use Drupal\Tests\UnitTestCase;

/**
 * Tests the token swap in a single metatag value.
 *
 * @coversDefaultClass \Drupal\neo_migrate\Importer\MetatagRewriter
 * @group neo_migrate
 */
final class MetatagRewriterTest extends UnitTestCase {

  private const MAP = [
    '[node:exo_alchemist_smart_image:meta:url]' => '[neo:image]',
    '[node:exo_alchemist_smart_image:meta:width]' => '[neo:image:width]',
  ];

  /**
   * @covers ::rewriteValue
   */
  public function testPlainValue(): void {
    $this->assertSame('[neo:image]', MetatagRewriter::rewriteValue('[node:exo_alchemist_smart_image:meta:url]', self::MAP));
    $this->assertSame('[site:name]', MetatagRewriter::rewriteValue('[site:name]', self::MAP));
  }

  /**
   * @covers ::rewriteValue
   */
  public function testSerializedValueStaysValid(): void {
    $value = serialize([
      '@type' => 'ImageObject',
      'url' => '[node:exo_alchemist_smart_image:meta:url]',
      'width' => '[node:exo_alchemist_smart_image:meta:width]',
      'nested' => ['url' => '[node:exo_alchemist_smart_image:meta:url]'],
    ]);
    $new = MetatagRewriter::rewriteValue($value, self::MAP);
    $this->assertSame([
      '@type' => 'ImageObject',
      'url' => '[neo:image]',
      'width' => '[neo:image:width]',
      'nested' => ['url' => '[neo:image]'],
    ], unserialize($new, ['allowed_classes' => FALSE]));
  }

  /**
   * @covers ::rewriteValue
   */
  public function testTextThatOnlyLooksSerialized(): void {
    $this->assertSame('a: [neo:image]', MetatagRewriter::rewriteValue('a: [node:exo_alchemist_smart_image:meta:url]', self::MAP));
  }

}
