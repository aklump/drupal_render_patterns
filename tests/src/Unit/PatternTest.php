<?php

declare(strict_types=1);

namespace Drupal\Tests\render_patterns\Unit;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Component\Render\MarkupInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\render_patterns\Pattern;
use Drupal\render_patterns\PatternException;
use Drupal\Tests\UnitTestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Tests the base class of all patterns.
 *
 * @group render_patterns
 * @coversDefaultClass \Drupal\render_patterns\Pattern
 */
class PatternTest extends UnitTestCase {

  /**
   * Tests the error names the property, the actual type and the allowed type.
   *
   * @covers ::__set
   */
  public function testWrongObjectTypeIsExplained(): void {
    $pattern = $this->createPattern(MarkupInterface::class);
    $this->expectException(PatternException::class);
    $this->expectExceptionMessage('Property "content", (ArrayObject), is not an instance of ' . MarkupInterface::class . '.');
    $pattern->content = new \ArrayObject();
  }

  /**
   * Tests an object of the right type is accepted.
   *
   * @covers ::__set
   */
  public function testRightObjectTypeIsAccepted(): void {
    $markup = new FormattableMarkup('foo', []);
    $pattern = $this->createPattern(MarkupInterface::class);
    $pattern->content = $markup;
    $this->assertSame($markup, $pattern->content);
  }

  /**
   * Tests a pattern without dependencies is created with its values.
   *
   * @covers ::get
   */
  public function testGetCreatesPattern(): void {
    $class = get_class($this->createPattern('string'));
    $pattern = $class::get(['content' => 'lorem']);
    $this->assertInstanceOf($class, $pattern);
    $this->assertSame('lorem', $pattern->content);
  }

  /**
   * Tests a pattern with dependencies is created from the container.
   *
   * @covers ::get
   */
  public function testGetInjectsContainer(): void {
    $container = new ContainerBuilder();
    \Drupal::setContainer($container);
    $class = get_class(new class() extends Pattern implements ContainerInjectionInterface {

      /**
       * The container given to ::create().
       *
       * @var \Symfony\Component\DependencyInjection\ContainerInterface|null
       */
      public ?ContainerInterface $container = NULL;

      /**
       * {@inheritdoc}
       */
      public static function create(ContainerInterface $container) {
        $instance = new static();
        $instance->container = $container;

        return $instance;
      }

      /**
       * {@inheritdoc}
       */
      protected function getProperties(): array {
        return [];
      }

      /**
       * {@inheritdoc}
       */
      public function build(): array {
        return [];
      }

    });
    $this->assertSame($container, $class::get()->container);
  }

  /**
   * Creates a pattern that has one property, "content".
   *
   * @param string $type
   *   The type of the property.
   *
   * @return \Drupal\render_patterns\Pattern
   *   The pattern.
   */
  protected function createPattern(string $type): Pattern {
    $pattern = new class() extends Pattern {

      /**
       * The type of the property.
       *
       * @var string
       */
      public static string $type;

      /**
       * {@inheritdoc}
       */
      protected function getProperties(): array {
        return ['content' => ['type' => self::$type, 'default' => NULL]];
      }

      /**
       * {@inheritdoc}
       */
      public function build(): array {
        return [];
      }

    };
    $pattern::$type = $type;

    return $pattern;
  }

}
