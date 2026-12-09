/**
 * @file
 * Custom JavaScript for the APEX sub-theme.
 *
 * @license   SPDX-License-Identifier: GPL-2.0-or-later
 */

((Drupal, drupalSettings, once) => {
  Drupal.behaviors.apexThemeSubtheme = {
    attach: (context, settings) => {
      // Add site-specific JS here. Use once() to guarantee single
      // binding: once('apex-subtheme-x', '.selector', context).forEach(...)
    },
  };
})(Drupal, drupalSettings, once);
