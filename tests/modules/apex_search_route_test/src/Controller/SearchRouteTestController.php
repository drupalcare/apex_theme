<?php

declare(strict_types=1);

namespace Drupal\apex_search_route_test\Controller;

/**
 * Serves a stand-in page at /search for sub-theme finder tests.
 *
 * Three verticals render a search form whose action is resolved through the
 * router: routed means the form posts there, unrouted means no form. Proving
 * the positive half needs something at `/search`, and a theme test may assume
 * neither core Search (moving to contrib, #3476883) nor Search API's View. The
 * assertion is about the resolution, not whichever engine answers.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 */
final class SearchRouteTestController {

  /**
   * Renders the stand-in search page.
   *
   * @return array{'#markup': string}
   *   A render array. The content is irrelevant; only the route matters.
   */
  public function page(): array {
    return ['#markup' => 'APEX search route test.'];
  }

}
