<?php

declare(strict_types=1);

namespace Drupal\Tests\apex_theme\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The settings ledger lists every shipped key, exactly once, with a verdict.
 *
 * The ledger (a development record kept outside this package, so the test
 * skips where it is absent) owns the numerator, one row per key, and this
 * test pins it to the file that owns the denominator: `config/install/apex_theme.settings.yml`. A count with no
 * per-key record cannot be re-derived.
 *
 * A `HAS-READER` verdict means the key is wired, not that anyone watched it
 * change a page; only `PROVED-LIVE` means that.
 */
#[Group('apex_theme')]
final class SettingsLedgerDriftTest extends TestCase {

  /**
   * The shipped settings file: the denominator's owner.
   */
  private const SHIPPED = __DIR__ . '/../../../config/install/apex_theme.settings.yml';

  /**
   * The ledger: the numerator's owner.
   */
  private const LEDGER = __DIR__ . '/../../../../../docs/planning/stage1/apex_theme-settings-ledger.md';

  /**
   * Every top-level key the theme ships.
   *
   * @return list<string>
   *   The shipped setting keys.
   */
  private function shippedKeys(): array {
    $raw = @file_get_contents(self::SHIPPED);
    self::assertIsString($raw, 'The shipped settings file could not be read.');

    preg_match_all('/^([a-z_][a-z0-9_]*):/m', $raw, $m);

    return $m[1];
  }

  /**
   * Every key the ledger records, mapped to its verdict.
   *
   * @return array<string, string>
   *   Key mapped to verdict.
   */
  private function ledgerRows(): array {
    if (!is_file(self::LEDGER)) {
      $this->markTestSkipped('The settings ledger is a monorepo record and is not present in this checkout.');
    }
    $raw = file_get_contents(self::LEDGER);
    self::assertIsString($raw, 'The ledger could not be read.');

    preg_match_all('/^\| `([a-z0-9_]+)` \| ([A-Z-]+) \|$/m', $raw, $m, PREG_SET_ORDER);

    $rows = [];
    foreach ($m as $row) {
      $rows[$row[1]] = $row[2];
    }

    return $rows;
  }

  /**
   * The control: both files parse to a populated list.
   *
   * Otherwise every comparison below is true of two empty sets.
   */
  public function testBothSidesParse(): void {
    self::assertGreaterThan(150, count($this->shippedKeys()), 'The shipped-key parse returned almost nothing.');
    self::assertGreaterThan(150, count($this->ledgerRows()), 'The ledger parse returned almost nothing.');
  }

  /**
   * The ledger covers every shipped key and invents none.
   */
  public function testLedgerMatchesTheShippedKeysExactly(): void {
    $shipped = $this->shippedKeys();
    $ledger = array_keys($this->ledgerRows());

    sort($shipped);
    sort($ledger);

    $missing = array_values(array_diff($shipped, $ledger));
    $extra = array_values(array_diff($ledger, $shipped));

    self::assertSame([], $missing, sprintf(
      "%d shipped setting(s) have no row in the ledger:\n  %s\n\n"
      . 'Add a row with a verdict. An unrecorded key is why the old running '
      . 'total could not be rebuilt.',
      count($missing),
      implode("\n  ", $missing),
    ));

    self::assertSame([], $extra, sprintf(
      "%d ledger row(s) name a key the theme does not ship:\n  %s",
      count($extra),
      implode("\n  ", $extra),
    ));
  }

  /**
   * Every verdict is one of the three defined values.
   */
  public function testEveryVerdictIsDefined(): void {
    $allowed = ['PROVED-LIVE', 'HAS-READER', 'HAS-READER-DYNAMIC', 'WIRED-NO-VISIBLE-CHANGE', 'RETIRED', 'STRUCTURAL'];
    $bad = [];

    foreach ($this->ledgerRows() as $key => $verdict) {
      if (!in_array($verdict, $allowed, TRUE)) {
        $bad[] = $key . ' => ' . $verdict;
      }
    }

    self::assertSame([], $bad, sprintf(
      "%d row(s) carry a verdict outside the defined set (%s):\n  %s",
      count($bad),
      implode(', ', $allowed),
      implode("\n  ", $bad),
    ));
  }

  /**
   * The ledger's own stated total equals the number of rows it carries.
   *
   * The header table is prose; the rows are the data. When a future edit adds a
   * key and forgets the summary, this is what says so.
   */
  public function testTheStatedTotalMatchesTheRows(): void {
    $raw = (string) @file_get_contents(self::LEDGER);
    $rows = count($this->ledgerRows());

    self::assertSame(1, preg_match('/\| \*\*TOTAL\*\* \| \*\*(\d+)\*\* \|/', $raw, $m), 'The ledger has no TOTAL row.');
    self::assertSame($rows, (int) $m[1], sprintf(
      'The ledger says TOTAL %d but carries %d rows.',
      (int) $m[1],
      $rows,
    ));
  }

}
