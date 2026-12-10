<?php

declare(strict_types=1);

namespace Drupal\neo_migrate\Content;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\neo_migrate\IconNameResolver;

/**
 * Turns one legacy field value into one prop value.
 *
 * A prop's entry in the mapping file names the legacy field (`from`) and how
 * to read it (`transform`), or gives a fixed `value`. The result is the prop's
 * stored value — what goes under `value` in the component's props — or NULL
 * when the legacy field is empty, which leaves the prop unset.
 *
 * Transforms:
 * - `string`: the first value, trimmed.
 * - `markup`: rich text, rewritten by the mapping's markup rules. With
 *   `breaks: true`, every line break in the stored HTML becomes a `<br>`
 *   first, for a legacy template that printed them so (exo_alchemist
 *   components whose text went through a site's line-break helper).
 * - `flag`: TRUE when the first value equals `when` (or, without `when`, is
 *   truthy).
 * - `image_media`: an image field's file, as an image media entity. A media
 *   entity already holding the same file with the same alt text is reused,
 *   so a file used twice becomes one library item. With `as: <key>`, every
 *   value of the field, as an array prop's entries `{<key>: <media>}`. A
 *   reference to a media entity of another image-sourced bundle (a `logo`
 *   bundle, say) is read as its source file, so an image prop, which takes
 *   image media only, can hold it; one to a media entity that no longer
 *   exists showed nothing and converts to nothing.
 * - `link`: a link field's first value: uri, title and options. With
 *   `as: <key>`, every value as an array prop's entries `{<key>: <link>}`;
 *   `class: <key>` adds each link's class attribute to its entry under that
 *   key (through `class_map`, where '' leaves it out), since a link prop
 *   keeps no attributes.
 * - `wrap`: a plain value as rich text inside one tag: `{transform: wrap,
 *   from: field_title, tag: h2}` gives `<h2>…</h2>` in the mapping's format.
 * - `target`: an entity reference's target id, as a component filter value
 *   (a webform picked per instance, say). With `join: <operator>`, every
 *   value's id, in order, joined by it: a multiple entity filter's value
 *   (`+` or `,`, the filter's multiple operator).
 * - `number`: a number from the first value's `key` (default `value`),
 *   divided by `divide` and rounded to `precision` decimals (default 0, a
 *   whole number): `{transform: number, key: rating, divide: 20}` turns a
 *   0–100 rating into 0–5 stars; `{key: lat, precision: 6}` keeps a
 *   coordinate.
 * - `heading`: a heading built from several fields, named per part:
 *   `{transform: heading, supertitle: field_a, title: field_b}`. `size` sets
 *   its title grade (`sm`, `md`, …), or reads it from a style option with
 *   a `modifier` spec (`size: {transform: modifier, key: _global.small,
 *   default: '0', map: {'0': xl, '1': md}}`), and `fallback: {title: host_label}`
 *   fills an empty part from the host's title, as exo_alchemist's page
 *   title fields did.
 * - `each`: nested items (a paragraphs field) as an array prop, one entry
 *   per published item, each built from its own `props:` mapping:
 *   `{from: field_items, transform: each, bundle: item, props: {…}}`.
 *   `from: '@self'` makes the item itself the one entry, for a legacy item
 *   that stood alone where the component expects a list.
 *   The nested items obey the same rule as their parent: a filled field no
 *   prop takes is an error unless listed under `ignore:`.
 * - `media`: a media reference (exo_alchemist's image, video and document
 *   fields), as it is. With `as: <key>`, every value as an array prop's
 *   entries `{<key>: <media>}`.
 * - `icon`: an icon id, mapped onto neo_icon's names by IconNameResolver
 *   (exo's `regular-cog` is `cog`; ids of imported libraries stay).
 * - `modifier`: one of the item's style options (exo_alchemist modifiers),
 *   by dotted `key` (`_global.position`), with the value the component
 *   definition falls back to when none is stored as `default`, optionally
 *   translated through `map`: `{transform: modifier, key: _global.color_bg,
 *   default: white, map: {white: default, primary: primary}}`. The value is
 *   stored as the field item's `value`, or as `property` (a scheme prop's
 *   `target_id`).
 * `string` also takes `fallback: host_label`, for a field the legacy system
 * filled from the host's title when empty (exo_alchemist's page titles), and
 * `key`, a dotted path into the field item instead of its `value`, optionally
 * translated through `map`: `{from: link, transform: string, key:
 * options.attributes.data-icon-position}` reads a link's icon position,
 * which the link prop does not keep.
 *
 * A field the editor hid (exo_alchemist) reads as empty everywhere: visible()
 * clears it before any transform sees it, so a hidden value is neither
 * converted nor reported as unmapped. Where the legacy component's own code
 * read the stored value regardless (a listing's picked entities, say), the
 * entry takes `hidden: read` to use it: visible() keeps it aside for that.
 * `target` takes `join: '+'` for every target id of a multi-value reference
 * in one string, as a multi-value entity filter stores them.
 */
final class ValueTransformer {

  /**
   * The text parts of a heading prop.
   */
  public const HEADING_PARTS = ['supertitle', 'title', 'subtitle'];

  public function __construct(
    private readonly MarkupRewriter $markup,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ?IconNameResolver $icons = NULL,
  ) {}

  /**
   * An item with every field its editor hid emptied, nested items included.
   */
  public static function visible(array $item): array {
    foreach ($item['fields'] ?? [] as $name => $field) {
      if (!empty($field['hidden'])) {
        $item['fields'][$name]['hidden_items'] = $field['items'] ?? [];
        $item['fields'][$name]['items'] = [];
        if (isset($field['children'])) {
          $item['fields'][$name]['children'] = [];
        }
        continue;
      }
      if (isset($field['children'])) {
        $item['fields'][$name]['children'] = array_map([self::class, 'visible'], $field['children']);
      }
    }
    return $item;
  }

  /**
   * A field as an entry reads it: with its hidden value for `hidden: read`.
   */
  public static function readable(array $field, array $spec): array {
    if (($spec['hidden'] ?? NULL) === 'read' && !empty($field['hidden'])) {
      $field['items'] = $field['hidden_items'] ?? [];
    }
    return $field;
  }

  /**
   * The prop value for one mapping entry and one legacy item.
   *
   * @param array $spec
   *   The prop's mapping entry.
   * @param array $item
   *   The legacy item, as the source adapter reads it.
   * @param \Drupal\neo_migrate\Content\ContentMapping $mapping
   *   The mapping file.
   */
  public function transform(array $spec, array $item, ContentMapping $mapping): mixed {
    if (array_key_exists('value', $spec)) {
      // A fixed value; a scalar is a single-value field item.
      return is_array($spec['value']) ? $spec['value'] : ['value' => $spec['value']];
    }
    if (($spec['transform'] ?? NULL) === 'heading') {
      return $this->heading($spec, $item);
    }
    if (($spec['transform'] ?? NULL) === 'each' && ($spec['from'] ?? NULL) === '@self') {
      return $this->each(['bundle' => $item['bundle']] + $spec, [$item], $mapping);
    }
    if (($spec['transform'] ?? NULL) === 'modifier') {
      return $this->modifier($spec, $item);
    }
    $field = $item['fields'][$spec['from'] ?? ''] ?? NULL;
    if ($field === NULL) {
      throw new \RuntimeException(sprintf('%s has no field "%s".', $item['bundle'], $spec['from'] ?? ''));
    }
    if (($spec['transform'] ?? NULL) === 'each') {
      return $this->each($spec, $field['children'] ?? [], $mapping);
    }
    $field = self::readable($field, $spec);
    $first = $field['items'][0] ?? NULL;
    return match ($spec['transform'] ?? 'string') {
      'markup' => $this->markup($first, $mapping, !empty($spec['breaks'])),
      'string' => $this->string($first, $spec, $item),
      'media' => isset($spec['as'])
        ? (array_values(array_filter(array_map(static fn ($value) => empty($value['target_id']) ? NULL : [$spec['as'] => ['target_id' => (string) $value['target_id']]], $field['items'] ?? []))) ?: NULL)
        : (empty($first['target_id']) ? NULL : ['target_id' => (string) $first['target_id']]),
      'icon' => trim((string) ($first['value'] ?? '')) === '' ? NULL : ['value' => $this->icons?->resolve(trim((string) $first['value'])) ?? trim((string) $first['value'])],
      'flag' => ['value' => isset($spec['when']) ? (string) ($first['value'] ?? '') === (string) $spec['when'] : !empty($first['value'])],
      'image_media' => isset($spec['as'])
        ? (array_values(array_filter(array_map(fn ($value) => ($media = $this->imageMedia($value, $mapping, $field['type'] ?? '')) ? [$spec['as'] => $media] : NULL, $field['items'] ?? []))) ?: NULL)
        : $this->imageMedia($first, $mapping, $field['type'] ?? ''),
      'wrap' => trim((string) ($first['value'] ?? '')) === '' ? NULL : [
        'value' => sprintf('<%1$s>%2$s</%1$s>', $spec['tag'] ?? 'p', htmlspecialchars(trim((string) $first['value']), ENT_QUOTES)),
        'format' => $mapping->markup()['format'],
      ],
      'target' => isset($spec['join'])
        ? (implode((string) $spec['join'], array_filter(array_map(static fn ($value) => (string) ($value['target_id'] ?? ''), $field['items'] ?? []), 'strlen')) ?: NULL)
        : (empty($first['target_id']) ? NULL : (string) $first['target_id']),
      'number' => !isset($first[$spec['key'] ?? 'value']) || $first[$spec['key'] ?? 'value'] === '' ? NULL : [
        'value' => empty($spec['precision'])
          ? (int) round((float) $first[$spec['key'] ?? 'value'] / (float) ($spec['divide'] ?? 1))
          : round((float) $first[$spec['key'] ?? 'value'] / (float) ($spec['divide'] ?? 1), (int) $spec['precision']),
      ],
      'link' => isset($spec['as'])
        ? (array_values(array_filter(array_map(fn ($value) => ($link = self::link($value)) ? [$spec['as'] => $link] + $this->linkClass($value, $spec, $item) : NULL, $field['items'] ?? []))) ?: NULL)
        : self::link($first),
      default => throw new \RuntimeException(sprintf('Unknown transform "%s".', $spec['transform'])),
    };
  }

  /**
   * A plain value, or the host's title where the legacy system fell back to it.
   */
  private function string(?array $first, array $spec, array $item): ?array {
    $value = $first;
    foreach (explode('.', (string) ($spec['key'] ?? 'value')) as $part) {
      $value = is_array($value) && array_key_exists($part, $value) ? $value[$part] : NULL;
    }
    $value = is_scalar($value) ? trim((string) $value) : '';
    if ($value !== '' && isset($spec['map'])) {
      if (!array_key_exists($value, $spec['map'])) {
        throw new \RuntimeException(sprintf('%s %d: %s is "%s", which the mapping does not map.', $item['bundle'], $item['id'], $spec['key'] ?? 'value', $value));
      }
      $value = trim((string) $spec['map'][$value]);
    }
    if ($value === '' && ($spec['fallback'] ?? NULL) === 'host_label') {
      $value = trim((string) ($item['@host']['label'] ?? ''));
    }
    return $value === '' ? NULL : ['value' => $value];
  }

  /**
   * One of the item's style options, or the definition's fallback.
   */
  private function modifier(array $spec, array $item): ?array {
    $value = $item['behavior']['modifiers'] ?? [];
    foreach (explode('.', (string) ($spec['key'] ?? '')) as $part) {
      $value = is_array($value) && array_key_exists($part, $value) ? $value[$part] : NULL;
    }
    if ($value === NULL || $value === '') {
      $value = $spec['default'] ?? NULL;
    }
    if ($value === NULL || $value === '') {
      return NULL;
    }
    $value = (string) $value;
    if (isset($spec['map'])) {
      if (!array_key_exists($value, $spec['map'])) {
        throw new \RuntimeException(sprintf('%s %d: modifier %s is "%s", which the mapping does not map.', $item['bundle'], $item['id'], $spec['key'] ?? '', $value));
      }
      $value = $spec['map'][$value];
    }
    return $value === NULL ? NULL : [$spec['property'] ?? 'value' => $value];
  }

  /**
   * Rich text, rewritten for the neo format.
   */
  private function markup(?array $first, ContentMapping $mapping, bool $breaks = FALSE): ?array {
    $rules = $mapping->markup();
    $html = (string) ($first['value'] ?? '');
    if ($breaks) {
      // The legacy template turned every line break of the stored HTML into
      // a <br>, so what showed was the breaks.
      $html = preg_replace('/\r\n|\r|\n/', '<br>', rtrim($html, " \t")) ?? $html;
    }
    $html = $this->markup->rewrite($html, $rules);
    return $html === '' ? NULL : ['value' => $html, 'format' => $rules['format']];
  }

  /**
   * Nested items as the entries of an array prop.
   */
  private function each(array $spec, array $children, ContentMapping $mapping): ?array {
    $entries = [];
    foreach ($children as $child) {
      if (!empty($child['missing']) || empty($child['status'])) {
        continue;
      }
      if (isset($spec['bundle']) && $child['bundle'] !== $spec['bundle']) {
        throw new \RuntimeException(sprintf('Expected nested %s items, found %s %d.', $spec['bundle'], $child['bundle'], $child['id']));
      }
      $used = $spec['ignore'] ?? [];
      $entry = [];
      foreach ($spec['props'] ?? [] as $name => $sub) {
        $used = array_merge($used, self::fields($sub));
        $value = $this->transform($sub, $child, $mapping);
        if ($value !== NULL) {
          $entry[$name] = $value;
        }
      }
      foreach ($child['fields'] as $fieldName => $field) {
        if ((!empty($field['items']) || !empty($field['children'])) && !in_array($fieldName, $used, TRUE)) {
          throw new \RuntimeException(sprintf('Nested %s %d: %s has a value that no prop takes.', $child['bundle'], $child['id'], $fieldName));
        }
      }
      // An entry with nothing in it (its only image's media was deleted, say)
      // showed nothing.
      if ($entry !== []) {
        $entries[] = $entry;
      }
    }
    return $entries ?: NULL;
  }

  /**
   * The legacy fields a mapping entry reads.
   *
   * @return list<string>
   */
  public static function fields(array $spec): array {
    if (($spec['from'] ?? NULL) === '@self') {
      $fields = [];
      foreach ($spec['props'] ?? [] as $sub) {
        $fields = array_merge($fields, self::fields($sub));
      }
      return array_merge($fields, $spec['ignore'] ?? []);
    }
    if (($spec['transform'] ?? NULL) === 'heading') {
      return array_values(array_filter(array_intersect_key($spec, array_flip(self::HEADING_PARTS))));
    }
    return isset($spec['from']) ? [$spec['from']] : [];
  }

  /**
   * A heading from one field per part; empty when every part is.
   */
  private function heading(array $spec, array $item): ?array {
    $value = [];
    foreach (self::HEADING_PARTS as $part) {
      $field = $spec[$part] ?? NULL;
      if ($field !== NULL && !isset($item['fields'][$field])) {
        throw new \RuntimeException(sprintf('%s has no field "%s".', $item['bundle'], $field));
      }
      $value[$part] = ['value' => $field ? trim((string) ($item['fields'][$field]['items'][0]['value'] ?? '')) : ''];
      if ($value[$part]['value'] === '' && ($spec['fallback'][$part] ?? NULL) === 'host_label') {
        $value[$part]['value'] = trim((string) ($item['@host']['label'] ?? ''));
      }
    }
    if (implode('', array_column($value, 'value')) === '') {
      return NULL;
    }
    if (is_array($spec['size'] ?? NULL)) {
      // The grade from a style option: `size: {transform: modifier, …}`.
      $size = $this->modifier($spec['size'], $item);
      if ($size !== NULL) {
        $value['size'] = $size;
      }
    }
    elseif (isset($spec['size'])) {
      $value['size'] = ['value' => (string) $spec['size']];
    }
    return $value;
  }

  /**
   * A link's class attribute as a row value, for `link` with `as` and `class`.
   *
   * A link prop keeps no attributes (neo_alchemist's link shape drops them),
   * so a legacy link class that styled the link (exo's `link_class_list`:
   * primary, secondary…) goes to a sibling key of each row instead, through
   * `class_map` when given. Without `class`, the row is the link alone.
   *
   * @return array<string, array{value: string}>
   */
  private function linkClass(array $value, array $spec, array $item): array {
    if (!isset($spec['class'])) {
      return [];
    }
    $classes = $value['options']['attributes']['class'] ?? [];
    $class = trim(implode(' ', is_array($classes) ? $classes : [(string) $classes]));
    if (isset($spec['class_map'])) {
      if (!array_key_exists($class, $spec['class_map'])) {
        throw new \RuntimeException(sprintf('%s %d: link class "%s" is not in the mapping\'s class_map.', $item['bundle'], $item['id'], $class));
      }
      $class = (string) $spec['class_map'][$class];
    }
    return $class === '' ? [] : [$spec['class'] => ['value' => $class]];
  }

  /**
   * A link field value: uri, title and options; NULL without a uri.
   */
  private static function link(?array $value): ?array {
    return empty($value['uri']) ? NULL : [
      'uri' => $value['uri'],
      'title' => (string) ($value['title'] ?? ''),
      'options' => is_array($value['options'] ?? NULL) ? $value['options'] : [],
    ];
  }

  /**
   * An image field value as a reference to an image media entity.
   */
  private function imageMedia(?array $first, ContentMapping $mapping, string $fieldType = 'image'): ?array {
    if (empty($first['target_id'])) {
      return NULL;
    }
    ['bundle' => $bundle, 'field' => $field] = $mapping->media('image');
    $storage = $this->entityTypeManager->getStorage('media');
    if ($fieldType === 'entity_reference') {
      $source = $storage->load($first['target_id']);
      if (!$source) {
        return NULL;
      }
      if ($source->bundle() === $bundle) {
        return ['target_id' => (string) $source->id()];
      }
      $sourceField = $source->getSource()->getConfiguration()['source_field'] ?? NULL;
      $image = $sourceField && $source->hasField($sourceField) ? $source->get($sourceField)->first() : NULL;
      if (!$image || $image->getFieldDefinition()->getType() !== 'image') {
        throw new \RuntimeException(sprintf('Media %s (%s) holds no image.', $source->id(), $source->bundle()));
      }
      $first = $image->getValue();
    }
    $alt = (string) ($first['alt'] ?? '');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('bundle', $bundle)
      ->condition("$field.target_id", $first['target_id'])
      ->condition("$field.alt", $alt)
      ->sort('mid')
      ->range(0, 1)
      ->execute();
    if ($ids) {
      return ['target_id' => (string) reset($ids)];
    }
    $file = $this->entityTypeManager->getStorage('file')->load($first['target_id']);
    if (!$file) {
      throw new \RuntimeException(sprintf('Image file %s does not exist.', $first['target_id']));
    }
    $media = $storage->create([
      'bundle' => $bundle,
      'name' => $alt !== '' ? $alt : $file->getFilename(),
      'uid' => $file->getOwnerId() ?: 1,
      'status' => TRUE,
      $field => [
        'target_id' => $file->id(),
        'alt' => $alt,
        'title' => (string) ($first['title'] ?? ''),
        'width' => $first['width'] ?? NULL,
        'height' => $first['height'] ?? NULL,
      ],
    ]);
    $media->save();
    return ['target_id' => (string) $media->id()];
  }

}
