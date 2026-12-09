# Material Symbols source for the status-message icons

License: Apache License 2.0, copyright Google LLC (Material Symbols). The full text is in `LICENSE-material-symbols.txt` in this folder, copied unchanged from the same package version (https://cdn.jsdelivr.net/npm/@material-symbols/svg-500@0.47.6/LICENSE). drupal.org allows these icons as non-code assets distributed in aggregate, with provenance, license and source documented here (https://www.drupal.org/docs/develop/git/setting-up-git-for-drupal/drupal-git-usage-policies/policy-on-3rd-party-assets-on).

Package: `@material-symbols/svg-400` (outlined), exact version `0.47.6` (the same package and version as
`themes/apex_demo/images/icons/material/SOURCE.md`). Fetched 2026-10-26 from
`https://cdn.jsdelivr.net/npm/@material-symbols/svg-400@0.47.6/outlined/<name>.svg`.
Cleaning (the only change): the `width="48" height="48"` attributes are removed. The upstream files carry no
title, desc or spacer path. Never edit by hand; never add an icon from anywhere else.

Used by `css/components/messages.css` (the shared messages base) as `mask-image: url(...)` on
`.messages__icon::before` (per type) and `.messages__close::before`, painted with `currentColor`. Weight 400:
every message icon is 28px or smaller.

| name | used for | upstream sha256 | saved sha256 |
|---|---|---|---|
| check_circle | status message | 2e67802cdc562f318a7359783a235ea0b8e459dcbc12f514f26c45baef9b6bdc | fdfb2d2201f1174adee878b07222696f1fe74bf84c86c62017c10b891ef4b0c1 |
| warning | warning message | 086b9b4f9f3373685db8b9c96805e0eecc6032813f71ee8aa51d7fe93234bc9f | ece0e382a42271cbaf60d577f879656cb0614006b39451858dc969ec2545acce |
| error | error message | 91759d1a118b32fc192fb4837c92ea7db14a93f5d1d537fefde5605b6cb538c7 | 9b507a1c07aab82ff232d648ecad6b0fd7c84c4a2f944cab12a86066ba858ac6 |
| info | info message | 5e398f5f1271d1112fa68c7775a8408cbb974d1d83bc0bd120c1cc1cc319fcdb | 7c76d07b94f7383b91bd7578418178b18523c9ad0ae5d34bba6bfed9e44a96d4 |
| close | message close button | d88c325b4459ccde7e44ae1043595acdc44ad7710c4089531c58a1cbc1a1670f | badf3914e1751466051ed574de9dea34321eba3d6e5d557308814ea170c7e7f1 |
