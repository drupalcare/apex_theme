<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Functional;

use Drupal\Tests\apex\Functional\ApexThemeBrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The branding block's front-page h1 and inline logo, as rendered.
 *
 * Two defects this pins:
 * - the site name became the h1 in EVERY branding block on the front page, so
 *   a footer copy printed a second h1. Only the header block may.
 * - the branding helpers ran from `preprocess_block__system_branding_block`,
 *   which a sub-theme template named after a block id
 *   (`block--<id>.html.twig`, hook `block__<id>`) does not inherit, so that
 *   block lost its inline SVG logo and heading.
 *
 * The test theme `apex_branding_probe` ships such a template for the header
 * block `brandprobe_header`. The footer block `brandprobe_footer` uses the
 * base template.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
#[Group('apex_theme')]
#[RunTestsInSeparateProcesses]
final class BrandingBlockHeadingAndLogoTest extends ApexThemeBrowserTestBase {

  /**
   * {@inheritdoc}
   *
   * @var list<string>
   */
  protected static $modules = ['block'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->container->get('theme_installer')->install(['apex_branding_probe']);
    $this->config('system.theme')->set('default', 'apex_branding_probe')->save();
    $this->rebuildAll();

    foreach (['brandprobe_header' => 'header', 'brandprobe_footer' => 'footer_first'] as $id => $region) {
      $this->drupalPlaceBlock('system_branding_block', [
        'id' => $id,
        'region' => $region,
        'theme' => 'apex_branding_probe',
      ]);
    }
  }

  /**
   * The front page has the h1 in the header block and none in the footer one.
   */
  public function testOnlyTheHeaderBrandingBlockIsTheFrontPageH1(): void {
    $this->drupalGet('<front>');
    $this->assertSession()->statusCodeEquals(200);

    // Control: both blocks rendered.
    $this->assertSession()->elementExists('css', '#block-brandprobe-header');
    $this->assertSession()->elementExists('css', '#block-brandprobe-footer .site-name');

    $this->assertSession()->elementExists('css', '#block-brandprobe-header h1.site-name');
    $this->assertSession()->elementNotExists('css', '#block-brandprobe-footer h1');
    $this->assertSession()->elementExists('css', '#block-brandprobe-footer div.site-name');
  }

  /**
   * A block-id template still gets the helpers: inline SVG, alt text, h1.
   */
  public function testBlockIdTemplateKeepsTheBrandingHelpers(): void {
    $this->drupalGet('<front>');

    $this->assertSession()->elementExists('css', '#block-brandprobe-header .apex-branding__logo-svg svg');
    $this->assertSession()->elementExists('css', '#block-brandprobe-header a.site-logo[aria-label="Home"]');
    $this->assertSession()->elementExists('css', '#block-brandprobe-header h1.site-name');
    // Control: the plugin-id path still works.
    $this->assertSession()->elementExists('css', '#block-brandprobe-footer .apex-branding__logo-svg svg');
  }

}
