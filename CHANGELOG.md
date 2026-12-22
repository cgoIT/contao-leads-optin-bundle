# Changelog

## [4.2.0](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v4.1.3...v4.2.0) (2026-12-22)


### Features

* require PHP 8.3 and Contao 5.7, add test suite ([0c4dcda](https://github.com/cgoIT/contao-leads-optin-bundle/commit/0c4dcdace8273f298393a668cf9091f6cc320faf))
* require PHP 8.3 and Contao 5.7, add tests and fix opt-in bugs ([ff2d6fd](https://github.com/cgoIT/contao-leads-optin-bundle/commit/ff2d6fd288535edaca97bd856b55309a00b4bd68))


### Bug Fixes

* add alt text to the opt-in state icon ([56a1472](https://github.com/cgoIT/contao-leads-optin-bundle/commit/56a1472ababd2874a132f25e68c639b216b67a51))
* assign opt-in leads without the internal leads-opt-in-id field ([c90b0f0](https://github.com/cgoIT/contao-leads-optin-bundle/commit/c90b0f03bf7bd337db48637d2ae5eed449cd500d))
* attach and list all files of multiple uploads ([7d45361](https://github.com/cgoIT/contao-leads-optin-bundle/commit/7d453617ce0ab0c10925299013d9f8aebe6997af))
* delete the files of purged uploads ([4a8b02f](https://github.com/cgoIT/contao-leads-optin-bundle/commit/4a8b02fd151798237c3b4dbd7698a16565d925cf))
* do not store the opt-in ID in the target table of a form ([05f67e3](https://github.com/cgoIT/contao-leads-optin-bundle/commit/05f67e34e979b44201e90771ffb36d0ee1a1747f))
* fall back to the current page if the opt-in target page was deleted ([27e4dc0](https://github.com/cgoIT/contao-leads-optin-bundle/commit/27e4dc050b3283155ad181f1f421171e7be6ca1b))
* generate opt-in tokens with random_bytes ([93ccc93](https://github.com/cgoIT/contao-leads-optin-bundle/commit/93ccc9382ba69bf2fc1da6e4df33bf5dcfd61bbe))
* keep order, names and settings of the opt-in export columns ([00ed3e4](https://github.com/cgoIT/contao-leads-optin-bundle/commit/00ed3e4639e1a14c4667d37a8da1b3f5ac9d008a))
* never cache the opt-in module and reject array tokens ([c589e72](https://github.com/cgoIT/contao-leads-optin-bundle/commit/c589e7251dd822003886a8e28f328d3cbbc3bd89))
* offer the opt-in columns in the export of contao-leads 3.4 ([82b94a9](https://github.com/cgoIT/contao-leads-optin-bundle/commit/82b94a982af5a7855079aeb63a605f75eb4c1c3d))
* purge the files of multiple uploads without deleting shared files ([cce2fbc](https://github.com/cgoIT/contao-leads-optin-bundle/commit/cce2fbc2d0f19128d9799a490c63b9b370f30879))
* show the opt-in state icon in the lead list again ([6a17e55](https://github.com/cgoIT/contao-leads-optin-bundle/commit/6a17e55beb5448d96d610a42314fe8bc3b4078c2))
* skip missing upload files when sending notifications ([7d4efb6](https://github.com/cgoIT/contao-leads-optin-bundle/commit/7d4efb6fafca888befa5729196bd54f85a5d8e9b))
* store the files of multiple upload fields in the lead ([c95656e](https://github.com/cgoIT/contao-leads-optin-bundle/commit/c95656ebacf27b874696ec36a0e1f3e171d929d8))
* use the Contao 5.7 disabled member icon for unconfirmed requests ([f7c8b2b](https://github.com/cgoIT/contao-leads-optin-bundle/commit/f7c8b2b524fbd7ddfee0120ceb076014605cabbd))


### Miscellaneous Chores

* remove the unused legacy module template ([b35e29d](https://github.com/cgoIT/contao-leads-optin-bundle/commit/b35e29d5bde4f47e0e561dbc36ac3cb6cc11ef93))

## [4.1.3](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v4.1.2...v4.1.3) (2026-12-22)


### Bug Fixes

* skip missing tables in UpdateModuleType migration ([ec569dc](https://github.com/cgoIT/contao-leads-optin-bundle/commit/ec569dc6d6df286c94e66a32fa0323442d4015e8))

## [4.1.2](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v4.1.1...v4.1.2) (2026-03-27)


### Miscellaneous Chores

* add [@twig-cs-fixer](https://github.com/twig-cs-fixer) ([00e81bd](https://github.com/cgoIT/contao-leads-optin-bundle/commit/00e81bde31931cd6c77dc5d270d81093cb06d9cc))
* integrate twig-cs-fixer ([6bd2a12](https://github.com/cgoIT/contao-leads-optin-bundle/commit/6bd2a12eda69bc7b2001f09b609691d42c7452f0))
* update copyright header ([93090a0](https://github.com/cgoIT/contao-leads-optin-bundle/commit/93090a078d41e7eedaf1a19e6b87792d0c8e04b6))

## [4.1.1](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v4.1.0...v4.1.1) (2025-11-20)


### Bug Fixes

* show filter expression in leads export also for optin csv export ([374292b](https://github.com/cgoIT/contao-leads-optin-bundle/commit/374292b2ebddc2e6d1340034c41813d11f9da4c2))

## [4.1.0](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v4.0.1...v4.1.0) (2025-11-19)


### Features

* add option to filter leads by _optin_tstamp ([d481b65](https://github.com/cgoIT/contao-leads-optin-bundle/commit/d481b65c0a6e396c1d875b54361bb5900475e051))
* option to configure which optin fields should be included in export ([24d7cf6](https://github.com/cgoIT/contao-leads-optin-bundle/commit/24d7cf63b7f9764e1d1b91e7c3ebaa6547778ee7))


### Miscellaneous Chores

* fix file headers ([868131e](https://github.com/cgoIT/contao-leads-optin-bundle/commit/868131e53f28c1c6af0ed00f458928390b111fba))
* fix phpstan errors ([7e4f4b5](https://github.com/cgoIT/contao-leads-optin-bundle/commit/7e4f4b5e91746dcf3417ac5f918a21b7df7bd552))
* rector changes ([c050289](https://github.com/cgoIT/contao-leads-optin-bundle/commit/c0502897f7666c3703b2b8e92a7538d32e660220))

## [4.0.1](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v4.0.0...v4.0.1) (2025-08-19)


### Miscellaneous Chores

* update version contraints ([af1ebd8](https://github.com/cgoIT/contao-leads-optin-bundle/commit/af1ebd8216015b8c7abcfe82ad93483a1d042110))

## [4.0.0](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.2.0...v4.0.0) (2025-06-13)


### ⚠ BREAKING CHANGES

* use twig templates

### Features

* use twig templates ([92273f4](https://github.com/cgoIT/contao-leads-optin-bundle/commit/92273f4478177de7029bed408a017730962dbeb8))

## [3.2.0](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.1.6...v3.2.0) (2025-03-18)


### Features

* since contao 4.13 is eol the extension only support contao 5 from now on ([5adb0ac](https://github.com/cgoIT/contao-leads-optin-bundle/commit/5adb0acf9673ba039d9920c0d489c1f8c4364896))

## [3.1.6](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.1.5...v3.1.6) (2025-03-13)


### Miscellaneous Chores

* fix build-tools errors ([574b79b](https://github.com/cgoIT/contao-leads-optin-bundle/commit/574b79b43643f9b59a9e9c581f5f67d760071bf6))

## [3.1.5](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.1.4...v3.1.5) (2025-02-11)


### Miscellaneous Chores

* fix dependency ([55ee5bd](https://github.com/cgoIT/contao-leads-optin-bundle/commit/55ee5bd8c75d4ffdbf2a16bdf67bcc9b21c5197b))

## [3.1.4](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.1.3...v3.1.4) (2025-02-11)


### Miscellaneous Chores

* fix copyright ([eb9c086](https://github.com/cgoIT/contao-leads-optin-bundle/commit/eb9c086fdf37e80cd559716719e28b6c57ff969c))

## [3.1.3](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.1.2...v3.1.3) (2024-12-03)


### Bug Fixes

* fix dependencies ([d0a959c](https://github.com/cgoIT/contao-leads-optin-bundle/commit/d0a959cbac3381cbe92e3db9d8048820444a9f63))
* use Doctrine Schema Representation for db columns ([2c0c260](https://github.com/cgoIT/contao-leads-optin-bundle/commit/2c0c26082187e8ccb967c53585a0538978d8f913))

## [3.1.2](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.1.1...v3.1.2) (2024-10-21)


### Bug Fixes

* Added missing handling for multiple url parameters and fixed code ([8897286](https://github.com/cgoIT/contao-leads-optin-bundle/commit/8897286fd2961e1cb5a98de9a9176260c7844a8e))
* fixed code style ([ecf13ae](https://github.com/cgoIT/contao-leads-optin-bundle/commit/ecf13aecfcb90093634bde5a4dac897cddb20ff6))
* Handle RouteParametersException on e.g. news detail pages ([76225d6](https://github.com/cgoIT/contao-leads-optin-bundle/commit/76225d6773581fffc5e43879604f8834a8327f4f))
* removed leading whitespaces to pass code style check ([c8c6a19](https://github.com/cgoIT/contao-leads-optin-bundle/commit/c8c6a19fdae2d51ac35fd02948a6467f869b22fb))
* removed use Exception ([92ddcb1](https://github.com/cgoIT/contao-leads-optin-bundle/commit/92ddcb154220e1a2ce5a2c8ffbb5971a50454fb2))

## [3.1.1](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.1.0...v3.1.1) (2024-10-16)


### Bug Fixes

* fix notification check in LeadsOptInModule ([1ac991d](https://github.com/cgoIT/contao-leads-optin-bundle/commit/1ac991d92660b02a5b87c1d8b9c0a9beb92dabc7))

## [3.1.0](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.8...v3.1.0) (2024-09-16)


### Features

* added bot detection to prevent token confirmation by mistake ([b5f7abb](https://github.com/cgoIT/contao-leads-optin-bundle/commit/b5f7abb85b75cc3efaa452fe7e0e6e3ef491011d))

## [3.0.8](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.7...v3.0.8) (2024-06-25)


### Bug Fixes

* fix ecs findings ([1c1c85c](https://github.com/cgoIT/contao-leads-optin-bundle/commit/1c1c85cfb66c318a5891e75f0769da5101644af6))
* fix some bugs in handling uploaded files ([b02df77](https://github.com/cgoIT/contao-leads-optin-bundle/commit/b02df7704e667854025de1e9577e47c76e31bd91))

## [3.0.7](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.6...v3.0.7) (2024-06-16)


### Bug Fixes

* add shadow dependencies ([25b8bda](https://github.com/cgoIT/contao-leads-optin-bundle/commit/25b8bda0641f2971179ecb43364e1540474134a1))
* fix handling of uploaded files ([e252fcb](https://github.com/cgoIT/contao-leads-optin-bundle/commit/e252fcb0243c43934e9f21448aa42aec3d94b6e0))
* fix handling of uploaded files ([c581c70](https://github.com/cgoIT/contao-leads-optin-bundle/commit/c581c70794f02c05612e9f4c2c8ad235452fe370))

## [3.0.6](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.5...v3.0.6) (2024-04-10)


### Bug Fixes

* fix errors if $arrFiles is null ([678316c](https://github.com/cgoIT/contao-leads-optin-bundle/commit/678316cada121803f08a427bb37ff7b419bb18bd))

## [3.0.5](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.4...v3.0.5) (2024-04-04)


### Bug Fixes

* change column types to prevent "row to large" errors ([d70cbb2](https://github.com/cgoIT/contao-leads-optin-bundle/commit/d70cbb251179ac61d93e60e8ee58b36a71ff00c0))

## [3.0.4](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.3...v3.0.4) (2024-03-28)


### Bug Fixes

* simplification with file handling ([d04781c](https://github.com/cgoIT/contao-leads-optin-bundle/commit/d04781c4bd16aaf0349ac0f6989baa8755504052))

## [3.0.3](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.2...v3.0.3) (2024-03-22)


### Miscellaneous Chores

* fix ecs errors ([0accf97](https://github.com/cgoIT/contao-leads-optin-bundle/commit/0accf970e952aba49750807a19cadf725c068a03))

## [3.0.2](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.1...v3.0.2) (2024-03-22)


### Bug Fixes

* remove obsolete services from di.yml ([7b0768d](https://github.com/cgoIT/contao-leads-optin-bundle/commit/7b0768d3b5dd6d8802ba81337f31a058ea6efff0))

## [3.0.1](https://github.com/cgoIT/contao-leads-optin-bundle/compare/v3.0.0...v3.0.1) (2024-03-22)


### Bug Fixes

* correct composer.json ([0ea965c](https://github.com/cgoIT/contao-leads-optin-bundle/commit/0ea965c6a1f92e372a2d736ca7ad1b0292f071c3))

## 3.0.0 (2024-03-22)


### ⚠ BREAKING CHANGES

* change namespace to Cgoit\LeadsOptinBundle

### Features

* add cron job to delete leads with expired tokens ([2f1a78b](https://github.com/cgoIT/contao-leads-optin-bundle/commit/2f1a78b682a269542350e80eae4c9d1ae1965911))
* add exporters for optin leads data ([f9b27fb](https://github.com/cgoIT/contao-leads-optin-bundle/commit/f9b27fbb0e48a8a3ee3d33711ee9e9e341602c8e))
* adjustments for notification center 2 ([de5db4a](https://github.com/cgoIT/contao-leads-optin-bundle/commit/de5db4ab504fc85f3cb71eb59d3181e0be8dcec2))
* change namespace to Cgoit\LeadsOptinBundle ([47d7fff](https://github.com/cgoIT/contao-leads-optin-bundle/commit/47d7fff754f21eeeb8b7aa66137a1e6b598166f5))
* compatibility with leads 3.x ([489d941](https://github.com/cgoIT/contao-leads-optin-bundle/commit/489d941f6345127cc35b2b747cd148a68fd2236c))
* migrate to notification center 2.x ([ccb7623](https://github.com/cgoIT/contao-leads-optin-bundle/commit/ccb7623ebacc1840f8a2ebb5704317a3f02b4a7d))
* upgrade dependencies haste and leads ([d05c6df](https://github.com/cgoIT/contao-leads-optin-bundle/commit/d05c6df224c4e0aaf907cfec92820c3cc760619a))


### Bug Fixes

* 4 ([9d20c4d](https://github.com/cgoIT/contao-leads-optin-bundle/commit/9d20c4d2065eec50eb4c8084ecaafc1276a084f5))
* add index on tl_lead.post_data for better performance ([797e005](https://github.com/cgoIT/contao-leads-optin-bundle/commit/797e005345d25326c3b28c3538f33ff9be2f26cf))
* add optin_tstamp and optin_ip to tokens on success notification ([630507f](https://github.com/cgoIT/contao-leads-optin-bundle/commit/630507fe418893b6f37a46ca07bc499a86f72868))
* change default separator for arrays ([c1571a5](https://github.com/cgoIT/contao-leads-optin-bundle/commit/c1571a5f3b84d54dcfeed61645ea3d6d1a602524))
* don't use TL_MODE ([3c89632](https://github.com/cgoIT/contao-leads-optin-bundle/commit/3c89632cb9dd8ee230d5b767b9d05d25aecc4a12))
* fix error with wrong data type in TokenTrait ([ccfcff8](https://github.com/cgoIT/contao-leads-optin-bundle/commit/ccfcff8078014b12efecb890759f5f21357d8f6a))
* only show optin icon if optin is enabled for form ([69a7473](https://github.com/cgoIT/contao-leads-optin-bundle/commit/69a7473cc536b06af8c2d086eb5a44bee677597e))
* set tokens ins hook correctly ([19169b3](https://github.com/cgoIT/contao-leads-optin-bundle/commit/19169b3874763edbf67f236f52370ffc005f8fa6))


### Miscellaneous Chores

* code cleanup ([0078102](https://github.com/cgoIT/contao-leads-optin-bundle/commit/00781022d548c3be6b78da772ac262d11e1532ab))
* rename repo to cgoit/contao-leads-optin-bundle ([411ed63](https://github.com/cgoIT/contao-leads-optin-bundle/commit/411ed63d79717341ac6b403d344bc3dbac3b50b0))
* update README.md and change dependency injection ([169dc34](https://github.com/cgoIT/contao-leads-optin-bundle/commit/169dc34288753b74581d43b17596b7d7d10fcfd3))
