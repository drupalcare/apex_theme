# APEX SVG icon library

One folder of SVG icons for every APEX site (owner 2026-10-31: "all svg icons I used in all five sites to be stored in one folder
in apex theme"). Paragraphs Bundles' icon paragraph shows `<folder>/<Icon Name>.svg` when its "SVG icon folder" field points
here (`themes/contrib/apex_theme/images/icons/svg`, or wherever apex_theme is installed); an uploaded image icon still wins, and
with no matching file the Google font icon is shown as before. A custom theme can hold its own folder with the same file names
and point the field at it.

Names are Google Material Symbols names (`school.svg` for the icon named `school`), so existing Icon Name values work as they are.

Package: `@material-symbols/svg-500` (outlined, weight 500), exact version `0.47.6`, from
`https://cdn.jsdelivr.net/npm/@material-symbols/svg-500@0.47.6/outlined/<name>.svg`; taken from the official copies already in our themes (apex_demo/500 first, then ah_apex, dc_apex, fwc_apex, wda_apex), or
fetched from the package where only a weight-400 copy existed. Cleaning, the only changes: width/height attributes removed (CSS sets
the size) and the viewBox trimmed to the drawing (`docs/mockups/tools/trim-svg.py`, site build rule 13); path data unchanged.
Two names differ from the package: `star_fill` is the package's `star-fill.svg`; `expand_more` is not in the package, so it is the
same chevron published as `keyboard_arrow_down.svg`.

License: Apache License 2.0, copyright Google LLC (Material Symbols). Full text in `LICENSE-material-symbols.txt` (same package
version). drupal.org allows these icons as non-code assets distributed in aggregate, with provenance, license and source documented
(https://www.drupal.org/docs/develop/git/setting-up-git-for-drupal/drupal-git-usage-policies/policy-on-3rd-party-assets-on).

Status 2026-10-31: the full set, 187 icons: every icon used on the five sites (apex_sites
docs/mockups/icon-library/CENSUS-2026-10-31.md). Add an icon with the same cleaning and a row here.

| name | source | sha256 (saved file) |
|---|---|---|
| accessibility_new | apex_demo/500 | d295ce8d452b99f0bfbf13048ef4c49a6ac5d8487f3b9a61a0eb2ce8a97f2435 |
| account_balance | apex_demo/500 | 70da975d7ba63d67a675a485d13da1856c4771b555a65dcda2d27c4d171dc0a6 |
| account_tree | apex_demo/500 | a18a8c0f739742b9da1bd4fcb573febbb3a5fc53164e10c0c191c5d2b47525f2 |
| admin_panel_settings | fwc_apex | 947e984c6c431d8e59afb38f400caaa4779a5f3b6de1c413639d9e37ceb51002 |
| analytics | ah_apex | ed9b649959a27c554176b872c57661a8b71682ebd0a37fe7db1c364ae70f3058 |
| animation | apex_demo/500 | 44f0e7f8ea3aae749ea5419dad4994e5480157a81eff094f85265011fc28f7e5 |
| api | fwc_apex | f840fd0aec66560540f405d706314aa614c878bb09408fc8d4ca595925dcd28c |
| apps | apex_demo/500 | cfd03ae4060d002445dc69345486d509dd6c0ba3d5da4baf6df74fc9d8b6fb26 |
| arrow_back | apex_demo/500 | d33dbd0362552f432183d6a44b9cb9da10dc90a807fe0ba01a2b86b8aa3df0f7 |
| arrow_back_ios_new | fetched svg-500@0.47.6 | 89a815097f3a7881e17989b013d79ff28588cba06a132b1461c9883e606f059b |
| arrow_forward | apex_demo/500 | b2db7c10dd230497b3d7e5a63d20e2d9eb7a975238759108ba67a16e5f8a8473 |
| arrow_forward_ios | fetched svg-500@0.47.6 | e82948a7ca28b0540064eaf327ac3234e4318e184db4acfa4cc5fcc94fed7213 |
| article | ah_apex | ac9ac6080c7f87df7a30a585e89aeef59a7c390449272c48eed33a4872c5662c |
| auto_stories | fwc_apex | 1847b55b25e9cfef1c853304a17d629cd61f3a6a2701a6d2d53f975d6b538ae1 |
| autorenew | dc_apex | 6e68c730f6b416820d070878a1ca4bed5aee6ef6e18a286dc4d8eed11e276a0b |
| backup | dc_apex | 844d4c742c698036b81e978ff90d99b639b64dfed0d6e27ae93cdc7d9cebf819 |
| badge | ah_apex | 521511295c597b3f9196f3bae16abf7a8d0b7509f87b12c39d9f84b12f9e4ecb |
| bar_chart | dc_apex | 9fb570a83f8acfd708919d7455124d8810f7f3660cd54a752b70c264324948f3 |
| block | apex_demo/500 | 24627362163afaa2e72099ea3e2cd3006ac6d74692752551354f1e684b87cdb1 |
| bolt | dc_apex | ca38cc8549aad5ddc5f47d8f5a994f43820996ff3638745256a1446ef448fc88 |
| brush | fwc_apex | a1d361a274ad347054f91250de2a1feb82b38be17b12f6302af260d9ebb4b748 |
| bug_report | dc_apex | 031e729ce4febc28904818458392d085f708a91e99ba64606a1e14d58d7d9cc6 |
| build | apex_demo/500 | 6de875c6c473a51cd08eb086c0c63afd28026e9281ee1e11f9058684b772f595 |
| business_center | apex_demo/500 | 30579004fb3373a9a6b2d213be90b6076cfadcea4f7df2aa9e33140d56be5a92 |
| calendar_month | fetched svg-500@0.47.6 | dc8fde440fd4e940e7abb2d7c9334df55859bbe3d8ce0761647261065bc6f36e |
| call | apex_demo/500 | c516d9999a738710818ad60442c102da795c9af410f92155323e36797a019c8b |
| campaign | apex_demo/500 | 12a9418adc750e3912d199ec0c33fea59db6ab561dfc7fe14c9f07a543e32ae5 |
| category | apex_demo/500 | 2d0c8b5c23de9425060a88274be5df14bb29f1627dfdc76bd453362a1ba0bea8 |
| chat | fwc_apex | 84ec580f487b2ad9023c65689be44b9ccbae17d0c5f514921f4c2c4a793561c6 |
| check | apex_demo/500 | c16dd9aa555fafa5cd33195be078e0927e431e0f14d2ac856ae3396382f43bdb |
| check_circle | apex_demo/500 | ccc9f25d1acaadf71aa1f0614cd36e1e923a4c79227bf039e044bb6a875490ef |
| checklist | ah_apex | 9f405360be8935168ef98c61517a3e14abed5232b82932d3d347b5d2d2e81ab5 |
| chevron_left | fetched svg-500@0.47.6 | 06d11255a700529aa39696835e047fe761ee7e7dd4b00c094654e68058385752 |
| chevron_right | apex_demo/500 | 4f2f5076597102b7e8a71a49aef24112507d4defbe6a923f44c2b3abc1922c9b |
| close | apex_demo/500 | 3825a31578e52af962a444103eef0d40dbc03882af19c0131e57d55b9736f775 |
| cloud | ah_apex | 608c79ed1bf4c255fca87b2772e7be141002045893525b81959fea329c500386 |
| code | apex_demo/500 | 2e709d5a1b7230fe572ad94fea9133cb1b3fa29ddbe3af50fb8ce8c45afa4954 |
| code_blocks | dc_apex | 1d073afcf32ff93f116b3dac3a9c78155c038417bbec9e5a8151e385cd80c445 |
| construction | ah_apex | f340dadcd726edd8ce8766f1faaf2bff59c7495ad6fad149222a9ce231245493 |
| content_copy | apex_demo/500 | 4086086c64616bc53c096fc615f82af74c2a93fc0a4600a612cf3c531a2705d1 |
| contract | wda_apex | 76a32d64b8fdef7f71f8d5277aac164102cdd20f732bad391df7023c1474827d |
| contrast | apex_demo/500 | 7980ef0205ca639cfdd9d7ca747b3b5b34578996f0b86db2aadff49d281aa95b |
| cookie | apex_demo/500 | caf302a74c23f913f68b66f8f8b708e617866039a4cd09be91160a6147b0ff8f |
| copyright | ah_apex | be94191dfa7ff79ea068068bfea584d842e67075741d5fbb81964e0a502489d9 |
| corporate_fare | fwc_apex | 5c15ad9cd27ce93d513a733b96573ecbf68d3bb4f5532113b38c5606b3522d3b |
| credit_card | dc_apex | 1f85f1e0e0d8b5fc3a74a2f93736aeaa303818c373d8b856af2982e10d3cbfc8 |
| currency_exchange | dc_apex | c700da534d95fe805d7802ea267252fa8e4d4c3101793a86d311ef403cb933b3 |
| dashboard | apex_demo/500 | 69c2093c23ed9e1cec77b5a44184c99cadab723a0edeba9d86b73cfb71733beb |
| dashboard_customize | apex_demo/500 | 2eb74b50f811e70883888a146681272b8adb08d8ffc388db228c4b0b8acadd97 |
| data_usage | dc_apex | 9dd989a09c0017cfe25494d7a56b37e9b550c1a0af4c42366e58faeae89c4e75 |
| database | apex_demo/500 | 836d8c2b3355e764aba619d0e51a5526ccd0a5ee166ecceecc8783eb63f167d5 |
| delete | dc_apex | 08b5af19b4919bc9d000005bd0dee6c7ff8003a40666556636a34fcaf63db2f1 |
| deployed_code | apex_demo/500 | 9ee0143b4beed3379462d76186e9dd602729c65e87403bb7f07ee37bde5b8fd4 |
| description | apex_demo/500 | 037d9b92c306e84607bf5501c2e3d1f59538d89689c5615a4ed73357673e70e8 |
| design_services | fwc_apex | e51af523146d4d996a1ff5436e8cc191748d406e87fd8bae8f0f4ccc732961e4 |
| devices | fwc_apex | 37784b4bc1f8cabceab23638b696a81cf6b21e1c95e883c0cc51d93af311948f |
| dns | dc_apex | f3f75940ae534cf3dffe52045faddc85057a6a6a0f4c436c56e6482fceb7842d |
| do_not_disturb_on | dc_apex | dd038adce57289296f78cfa151ae942ed47340bc2cafd7e3ff55e4e7bb61f904 |
| download | apex_demo/500 | 8476667d13180cb8001f5c5f5c006a1dfc1564d5968ba1b41be415c64dda712f |
| drive_file_move | fwc_apex | 50231d08df2c560737ac1e0ee3a1a4a315aaa3a885d0eee40767f06b386ba04f |
| east | wda_apex | 234918d4d241219fcd68b8d816833b52dbaf3ad33662efa55e83daa501a04f14 |
| edit_note | ah_apex | da9b8c5ec50926aac15dcf6944646ded96c7485c6a9db99be8e60640355aa401 |
| encrypted | dc_apex | fd363ed225e06ba72f46bb97562e00393bd4cbd412861beb50e0e77c55bab6b1 |
| error | fwc_apex | e273dbb12d35fc3f4545656afedb9f0e3d4fac442e736d0960521a78a64e4c45 |
| event_available | dc_apex | 26b3bb406d056d6b0c0df67c987212fdde32167abccecbfe87fab0fb8abf60f6 |
| event_busy | dc_apex | fafa05b594aed550b324dcc5ce43813d2a9ec69771c07201ac7e0e32c0323451 |
| expand_more | fetched svg-500@0.47.6 outlined/keyboard_arrow_down.svg (expand_more is not in the package; same chevron) | 74771342ac481f4f4fb7bf7dff079636758ac8dc4c2167d2206cc3dc49d49682 |
| explore | apex_demo/500 | c7d7cf35ab4964574e8fa40463919c9cc1e15ac417ea6f6ff1c3e7596726c9aa |
| extension | apex_demo/500 | 31f9095db3b230bad3cba3dfe4d052e98df19063c5d2fc14a81de4141580e7df |
| fact_check | apex_demo/500 | d87d5a0db67fc03cd82b8fe6dbf4dd979d71014067ab9e7b12bc2970d3b79b16 |
| fax | fetched svg-500@0.47.6 | 5e555ffa8cd3771a1abc85ff56ce727983343c8d5ec99b937a40060efa356566 |
| flag | apex_demo/500 | d58cfe4242fcf847e95a8fb9f0e337cd8a7520cd17e4a957206af86ad1bb6720 |
| font_download | apex_demo/500 | aa788e27a33039c3af12cd5c34b6981bb6116f2533c200c25a0cc7d7618699d1 |
| format_paint | apex_demo/500 | ac6c432d45043d27841aba7964f5552ddbc849ad4761f0dd36c8a6a00d4040b0 |
| format_quote | apex_demo/500 | ae79829d4238d1b7b7e77f049ba0131794421a0aa567cd49fbdc6dad37e715fe |
| forum | ah_apex | 32f39e9cbd445ec8f38254adccb9b8a6167b5195a5eb1bf492294d64a3409051 |
| foundation | apex_demo/500 | e8c33cdfb6f86473a4089438071a530fab6e293979556cfa30ac77ee1b3da593 |
| gavel | apex_demo/500 | 251c2e3debd92d3cb530418e2fac7a34dfec2093166d9e07ed156d59f5b18763 |
| grid_view | apex_demo/500 | a5dd3ed00c2811d759a8315a211ab922106bac932905fc3062a04f92805319e4 |
| group | fetched svg-500@0.47.6 | d7e105b9e4634a9b85f1f43eac4016979278be44eb8b85f66cc28d9deb476c28 |
| groups | apex_demo/500 | b501063571035edb60d727df7dd3984c49c2e8f630a5542eec435ddc3efd0eb3 |
| handshake | ah_apex | c4440dc2110df6b46904987fe6f3f6760a14da19e2a89d3552501a5e30f59b34 |
| handyman | fwc_apex | 566c74dbf204abc5e36f278d64d82c255437d30ed41dbd54c1125adf2e6bb0fa |
| hard_drive | dc_apex | f88c0c3c11c04ba97a48b5248ee594b41942623d6e3e8d44e9a43fa756bfe168 |
| help | apex_demo/500 | 24a0dcb0e16b84d20d01de756a58537e9b368a25fdfa2ae5c467fc3097046229 |
| history | fwc_apex | a3ad34bec39d0fbce3acd60182f55f3da7df4a0fc7b34af104d7369d0f5fdd34 |
| history_edu | apex_demo/500 | a228f1b3bd05a827e4e9004191d2a6a3ad778b29187b84fc0532881b672156a8 |
| home | apex_demo/500 | fc0fc2b92347a1779d5b75cbd7dc1e43e0b3f6ad48fcbdcfd4fd7994392f526a |
| hub | apex_demo/500 | a59ca3fbf080148595373be688efc6b5f2aa8cedba318757fbc7f3cda5f8d505 |
| info | apex_demo/500 | 4285a0a68d07a55804fc92a9c81273cc049fcde0bf6d838b60dc8394eb599f8c |
| inventory_2 | apex_demo/500 | 3bd15cc54f9992f3a5be754ff1243cd7fd310c733fdb219a264d8aa2db935b54 |
| JavaScript | apex_demo/500 | 686bf73cb3001992f7f87f2cb0ebcdb6f8f6633e64e6477a488faf7adbdb1760 |
| keyboard_arrow_down | apex_demo/500 | 74771342ac481f4f4fb7bf7dff079636758ac8dc4c2167d2206cc3dc49d49682 |
| keyboard_arrow_up | fetched svg-500@0.47.6 | b8ca0b6086d59fcc01678ba8e903ca2bb3faa44160f079645c7f99308a212106 |
| language | dc_apex | 8f8cb16c21a3f8533b6a8e0d68857fdf2d4778c4957b84372b3ad7bee8543b53 |
| layers | apex_demo/500 | 7e5c21a785129be0f6cd213a91ff9d7d9a5a0f0b51feb650533fa798f31decd3 |
| license | apex_demo/500 | 2a851d841a58f0125894b7e2a997ab2342e483f56936e985dd35d85e962e8904 |
| lightbulb | ah_apex | 89c325b9c8bcf5b6a6ee6aeff87e59c929615d0b5889f4d1d63c7e8aa09e3258 |
| link | apex_demo/500 | 39a02bea2588b2845eb50ced0287ceaddbc8f596a1d57e21859b95eb96702e0c |
| link_off | ah_apex | 0494d9fc63a770651e0c20ac744658cacb47c0a9ed58ddc4a47eaa298563f4c8 |
| list_alt | apex_demo/500 | a5b41e103287b7eddaf4ecc965f0362e23953961599fe7600f5805a241e42361 |
| local_parking | fetched svg-500@0.47.6 | 8c27bd81f6225d00bb3ce6beb963c91d8a028348198c7e21e12f7038eb9ea2d0 |
| location_on | apex_demo/500 | df70f48dc0cf474e8bbcafdc476e4aab3460a76b79ca3369da291451bf104291 |
| lock | ah_apex | 70260e54b1bc1b6c2bfde0c59b9da1783245aebadf3f0e2918b2dd9ec96b1f7f |
| login | apex_demo/500 | b8d590adb026f8b52383bbd31026343ec5e8726e0c90d52fda626af8bab9e9f6 |
| looks_3 | apex_demo/500 | f3963cd43adc56d145625b6c91d44dd18d486f759f17f9be002f3680fce02069 |
| looks_one | apex_demo/500 | 24d6a1fab294ab3c49f1435b09b1e2a5f2336a67aabc11c097ef5ebc26d2481b |
| looks_two | apex_demo/500 | c7c7d657324700eef0b634fe2e3bc1928b5c844839527238deaf2ea8b4ed2e9e |
| mail | apex_demo/500 | 037fef8a1314561cceaf26022b3ba8d01d06902753a1cf40b739ac2a587b9271 |
| manage_accounts | dc_apex | d0daaea8f68af75a47f75b21a2364d7ac12704fbf3d2c813d34b39e2495e920a |
| manage_search | fwc_apex | 7998e178d669f77fc8297288d2691013827b2a1ebe8316b5587df1f4e5bca25b |
| memory | dc_apex | cc6bf5ef2d06b30e997e33590224a806bc1e37caa19d3c7bba80288fc58a9f59 |
| menu | apex_demo/500 | 87dc8a84aaa0762d48940f59a5f191f90becdbb4a78476a06e74e7316fe802d5 |
| menu_book | apex_demo/500 | 4f31f44a67dbdad81d16379e297b5c68ff12d01984dcbecda9bee9c5afc1a804 |
| merge | dc_apex | aa5b5830ac879c024da3fe34bbfde0f7810697cb3f2532c72cd041544bf9115e |
| monitor_heart | dc_apex | f895fe047291c619aef7b3cf8b21de3da775c5f3b19d9617d5fd3bfc4c7269cc |
| monitoring | fwc_apex | e9f711ed2a71a2c09782f68f6134ae10d9836e934a6ac9fdc05ef9ff094c9151 |
| north_east | wda_apex | dd2469705e1bb4a104d19c845f66aaf664d03df3634b267aea213788ce535551 |
| open_in_new | apex_demo/500 | 04ab0090f2834a603a4c84734968d523ab48e8aeb659b4e378ae18906cae7298 |
| package_2 | fwc_apex | f8440c9a3e6e8fbaff87a3674537d396f54b5a13d55c9d5a6f511e726eba2c12 |
| palette | apex_demo/500 | 4613e94c4cb5b218cfcbcdaa035ab65d82ca343db69ac0a89b64fc52be15c5ce |
| pause | fetched svg-500@0.47.6 | b029b85f42a5e86257f7a9ce99f63826eee98ebb53d30a19372eee0ddacfcc5f |
| payments | dc_apex | aeec35b9ae2c270ef5f84ddd6993a39aaa633b5ccd3c1e5eb65ef7f102a70e07 |
| person | ah_apex | 698fa585e56993395320551bc2fae978199966d7be6fbb6296ed36a1d2f2ced6 |
| person_search | dc_apex | 669fe61b61389709b8c0380ff75fb95c0e9c2b20c5902813ea9252cfc9790e4a |
| photo_camera | fetched svg-500@0.47.6 | f7808a10e94f4056f5dc9592dbb65a56dbfe4a0103b246f17f980f448c55dc47 |
| play_arrow | wda_apex | e03f5b12764756c26a89e7f1dfe8bc546b88e002f389f5ee67bdc107be1dd4bc |
| play_circle | ah_apex | 36d467126a410b8f7c1cac5c468bca2083c3237f9dd6b53b99d7881b0b330919 |
| policy | ah_apex | 9dfafddf782a87a924318ec231f104bcfad0704943c76a3cc72f8e1be8a677e7 |
| privacy_tip | apex_demo/500 | c48d0f96f296c9068ba2437ccac1bfbc04e8a644f412b1d649954b71d5c55273 |
| public | apex_demo/500 | fad4bfd0801347a411c2ac523fdf423f03b1837ad98db2fe6442a7a0b3a7ae8a |
| published_with_changes | fwc_apex | 652c563921f2faa472aada1843cc3c57dc51200ab34aa56d7e28697a1fb60893 |
| rate_review | ah_apex | bd3553e3f5f3e4f0655d35c62d9281b391ab3140c1a2572f482ae3fae1d2eb5c |
| reply | dc_apex | a8a4fcfc2ecb09a31c5a141b0cc6f409b49a6c191c1c032f7a86b8e153257f5e |
| report | dc_apex | 661bed6252a82997670a340c193b66085a9033e0e29445b5a56bb8c247ec78e4 |
| request_quote | ah_apex | 90ffe5b40bc7035b32167069dfb06b5b15f384ba7fa6f0eb30c641a8a06d7c40 |
| rocket_launch | apex_demo/500 | 3569bf47a4348124069ff66239a26393b7c3cb1056e835fb4ee9db1b13bb758c |
| route | fwc_apex | fc08dca6a7c88b26101b88ec125c6363261bc8862592d71a8c10170381a32f8a |
| rule | fwc_apex | 9a37b75d1b60b84f7ba74f509d02156a31134179de4dd9c8109e37a587695365 |
| savings | dc_apex | ef70f4eca6d14af6d0668a4d304841d9ec3275c9f50e1c132344fd392ee17ad4 |
| schedule | apex_demo/500 | 8e60033969aca5fdd0db78dfae32fb8857eadd497b5716bb4c296b6834f35e91 |
| school | ah_apex | 4a5cc6db06568a857f0f33cc5f4dff3acae9599ec5b89ec1f845325cfa3722b4 |
| search | apex_demo/500 | b98df3a5d6c41bb560714ca8ccfffefc42bc1e8dabe382583a952bfe1bfba40a |
| search_off | apex_demo/500 | dfa0ea86b6743f32a36b8435c5f6591711e53478441c3f4006e77216f3be1918 |
| security | fwc_apex | 0fe93cce0e311112961e5ef500124629649b7a582ffe9f7e99d7773a86b08fc2 |
| sell | dc_apex | 2f94d42ced7d79f5eee0c45c8fb884fcb94e57ffc4b205fd50651f0003390206 |
| settings | apex_demo/500 | 1eee9c57bffcdc2fcaeb1c5dc9c8d48898e356729e7b25e85919a25331dda3ec |
| settings_applications | apex_demo/500 | cd2823b144918364803a2eaeb7e13c1bc3129b51ce0a9c35736092627b78d6bb |
| share | apex_demo/500 | a52d0b75452ecae09101af03d9d9d27e2b829e4d927e2d69b0476d03793f6ad1 |
| shield | ah_apex | ffc05f6f808d6d0cdbbdf7b8fd41659263ba3dfd05c2645584bb0cf28155b460 |
| shield_lock | dc_apex | 52293bdc8f326bda1a7303cf853ab7e6eb899a09fd31575464865e325ae3cd17 |
| smart_display | dc_apex | 06927fd5ccb832515b90704b1a2e79d30063d2ac1c29064c404b298a194f9044 |
| south | fetched svg-500@0.47.6 | c499f9bb0084836545e044192f099f8d6a8030c26110b8b441b2ff7bb3e73750 |
| speed | apex_demo/500 | e4e7aa3edd0133d3538912b88b3a218f9b86a83739c9c01166acdbff198ca837 |
| splitscreen_left | apex_demo/500 | 0ed82d1be61868ceeba68feec70fa3037dfad65cedacbe3f2897896b7679278c |
| splitscreen_right | apex_demo/500 | f6fe60dcd905ed8933d5989dab8ff4604d510353008fc2e76c7bd55f030d4f3e |
| stadia_controller | apex_demo/500 | 16eebd64e4cda05a3a6bfaab5aa1afa8371d283b873ca927430160853fd6d772 |
| star | apex_demo/500 | 1cf1712d1268706bc5cc547538305c1004e6c98ff167f4fdcf46da1ea2689e80 |
| star_fill | fetched svg-500@0.47.6 outlined/star-fill.svg (the filled star) | 88ddf893f3200b263706880814d1602dba013ccf8e3bf76ca36a43620e94559c |
| storage | dc_apex | 903ae5bec352197abb699a0bf5e5b4e6506b2642a98f964d5f3d45d9bad73b6e |
| storefront | fwc_apex | 3527ab3ed79b9a1efe7f8022ecbd4e5e1f1ee89a94b0597ad5a9e3241db774b7 |
| style | apex_demo/500 | 962ac5d5be4ed39baf9d05cf14274b80165d92b247cea136ef2b228214441a3c |
| support | apex_demo/500 | a4222fb5f6f15fdf370b0601c7a180f3bd59bd0778892b1915624e3c254ac2d8 |
| support_agent | ah_apex | 5e2c05190b2a2abf21a338bb31e92272646dbee0da0a31d3ba4fed1a792c6267 |
| terminal | ah_apex | ac6ae496daf8fa6e0fa8c37c04075818bc51cee54861b8e3bbde20779ec69dec |
| text_fields | apex_demo/500 | 64776c10a96a5dccd8769287faf8ed942cb97ea7adf5b4e6d8cd229788188b98 |
| touch_app | fwc_apex | cabd53d92436f1592984216a0374662c235a849720e86e88ebd94f661f2f06b3 |
| trending_up | fwc_apex | dae57ba4f83dfbb842a5f51fbdce94770531e3a31e84af65a964fc5690817c01 |
| tune | apex_demo/500 | ce418b12cfa88c1f0382787c22d0812f729d1484b3236de21f28a546a5e52a6f |
| undo | fwc_apex | 3b2cf375e168d7503f27c0d6d4428e7c73f1c40aa739209071f57acff3040391 |
| unfold_less | fetched svg-500@0.47.6 | 53f6ff7295f9ec6220b816d9d14893fb3da35d7c408f2c665836ccad914f5187 |
| unfold_more | fetched svg-500@0.47.6 | 7acd48f24faf84c33d2626cf6a1c176b7f31f0782a7da23cfb253d6221842981 |
| update | fwc_apex | 1f7ae452e845855b227f465baeea40f1e10b24c942a524e21cca7706c9c158eb |
| upgrade | apex_demo/500 | 5b2822d0cee60e4f5a91eb9ac91143e7c8008012e5d0006141397f39b0127bcc |
| verified | apex_demo/500 | 9be8d391bdc0dfdc89a36e6b62ccc3f75f2857851d890989da7e1f207d73fb92 |
| verified_user | dc_apex | 2231cefbfc694bf03db63cefe708243f002b16ac42d6c7160cecf337fbedccf0 |
| view_agenda | apex_demo/500 | ff0d7dad8a76a5181baa782abd6fd97fd4c56f74ac2e5cf113f159d3dd778eee |
| view_list | apex_demo/500 | af2b95813f9c38740f77dfc7af75e3d376a6da16cae202ac747be34b4ebad861 |
| view_quilt | apex_demo/500 | 02c0c235916b48e5d915b4417cc016835afcb306604bcdb3022a4d63e8ccfdf9 |
| volunteer_activism | fwc_apex | 2349b6e00411b07091d59ba32f2f34480ffe6f4b1f4141194aa513f610715364 |
| warning | fetched svg-500@0.47.6 | 955e173b2d289c9a907da7f454c892c6d043f5c44c4daaeba2484ceb149bc09c |
| web | ah_apex | d5603eafac0fb39ade69b07b40c8d27355b37fc92169faa1694c53b25cab0f1a |
| west | fetched svg-500@0.47.6 | e76dec8ffd53a6e98e34ec984b0d9cc5adcc75c386857a56e5fbc79c0cf6062c |
| widgets | apex_demo/500 | 74e2b99332d84ebca2ce968620db8681c82a39ae8676f4c9c7ce37938e674c98 |
| width_normal | apex_demo/500 | b0763f00c2416d7a6ce7f0c392cd31f3a536d966ce67a0f22234b4b6f3785f17 |
| work_history | dc_apex | 0ccb985c57c829bb1ebb30fe3cff41c9fba1c4107184528dc03ea0bde9277d28 |
| zoom_in | apex_demo/500 | b4b836bb52eac3f210b22b9f3a8cfb942c80b8109f7b152ce4579146e32d5cad |
