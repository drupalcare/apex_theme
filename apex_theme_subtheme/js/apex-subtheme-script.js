/**
 * @file
 * Custom JavaScript for the APEX sub-theme.
 *
 * @param {Drupal} Drupal
 *   The Drupal global object.
 * @param {drupalSettings} drupalSettings
 *   The page's Drupal settings.
 * @param {Function} once
 *   Core's once() helper, so each element is set up one time.
 *
 * @license   SPDX-License-Identifier: GPL-2.0-or-later
 */

// The arguments are passed in for the sub-theme author, who uses them in
// attach().
// eslint-disable-next-line no-unused-vars
((Drupal, drupalSettings, once) => {
  Drupal.behaviors.apexThemeSubtheme = {
    // eslint-disable-next-line no-unused-vars
    attach: (context, settings) => {
      // Add site-specific JS here. Use once() to guarantee single
      // binding: once('apex-subtheme-x', '.selector', context).forEach(...)
    },
  };
})(Drupal, drupalSettings, once);
