<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * Shared Kernel harness for the APEX sub-themes.
 *
 * Installing any sub-theme pulls apex_theme in as its base, whose settings file
 * ships default keys belonging to many apex_* modules. Their config schema
 * fragments must be present before the base theme installs, so the module list
 * is long and declared once here.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
abstract class SubThemeKernelTestBase extends KernelTestBase {

  /**
   * {@inheritdoc}
   *
   * These tests validate SDC components, not config schema (the latter is
   * covered by the per-module *ConfigSchemaTest tests). Strict schema is
   * disabled because the local dual-core test harness does not resolve core's
   * block.settings.* / block.block.* fallback for the block placements
   * apex_theme creates on install — a harness artifact, not an APEX defect.
   */
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   *
   * The apex_theme module dependency set — the sub-themes' base theme requires
   * these before it (and therefore the sub-themes) can be installed.
   *
   * @var list<string>
   */
  protected static $modules = [
    'apex',
    'apex_theme_settings',
    'apex_layout',
    'apex_width',
    'apex_typography',
    'apex_color',
    'apex_color_editor',
    'apex_font',
    'apex_schemes',
    'apex_style',
    'apex_form',
    'apex_menu',
    'apex_display',
    'apex_a11y',
    'apex_breadcrumb',
    'apex_off_canvas',
    'apex_overlay_search',
    'apex_overlay_login',
    'apex_copyright',
    'apex_social',
    'apex_back_to_top',
    // Not apex_theme dependencies, but apex_theme.settings ships their default
    // keys, so their schema fragments must be present when the base installs.
    'apex_animation',
    'apex_block',
    'apex_comment',
    'apex_injector',
    'apex_share',
    'comment',
  ];

  /**
   * The 12 APEX sub-themes.
   *
   * @var list<string>
   */
  protected const SUB_THEMES = [
    'apex_studio',
    'apex_publication',
    'apex_university',
    'apex_government',
    'apex_healthcare',
    'apex_nonprofit',
    'apex_corporate',
    'apex_saas',
    'apex_cultural',
    'apex_creative',
    'apex_events',
    'apex_associations',
  ];

}
