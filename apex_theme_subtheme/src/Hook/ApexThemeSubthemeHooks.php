<?php

namespace Drupal\apex_theme_subtheme\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for apex_theme_subtheme.
 */
class ApexThemeSubthemeHooks {

  /**
   * Implements hook_theme_suggestions_HOOK_alter().
   *
   * Remaps parent-theme template suggestions so this sub-theme can
   * provide its own overrides without redefining every template.
   *
   * Value types use the analyzer-only tag below: Drupal's standard forbids
   * duplicating a hook's parameter docs, while PHPStan level 6 needs the types.
   *
   * @phpstan-param list<string> $suggestions
   * @phpstan-param array<string, mixed> $variables
   */
  #[Hook('theme_suggestions_block_alter')]
  public function themeSuggestionsBlockAlter(array &$suggestions, array $variables): void {
    foreach ($suggestions as &$suggestion) {
      $suggestion = str_replace('apex_theme_', 'apex_theme_subtheme_', (string) $suggestion);
    }
    unset($suggestion);
  }

}
