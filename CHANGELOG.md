# Changelog

All notable changes to this project are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.5.0] - 2026-12-29

### Fixed

- `URLComponents` keeps port 0 apart from the host. `http://localhost:0/a` came back as `http://localhost0/a`, which is another host, and so did a `URL` created from it.
- `URLComponents::$queryItems` can be read and written back without changing the query. Writing it lost every repeated name but the last and every item without a value, and reading it left the names encoded, so they were encoded twice. An empty query now gives an empty list, as documented, instead of `null`.

### Changed

- **Breaking.** `URLComponents::$queryItems` no longer escapes the values for HTML: `O'Brien` was read as `O&#039;Brien`, and a search for it found nothing. Code that prints a value in a page has to escape it, as with any other.

### Removed

- The requirement of the `gettext` extension. Since 1.4.1 `localized_string()` reads the catalogs itself, so nothing uses it. Extracting them still runs the `xgettext` and `msgfmt` commands.

## [1.4.2] - 2026-12-24

### Fixed

- `LocalizationExtractor` declares UTF-8 in the catalogs it creates. `xgettext` left the placeholder `CHARSET` in them, and the first translation with an accent made the next extraction fail. A catalog that already carries the placeholder is repaired.

## [1.4.1] - 2026-12-24

### Fixed

- `localized_string()` answers in the language of `Locale::getDefault()`. The `gettext` extension took it from the environment of the process, so an application that set its locale still got every message in English unless the server happened to run in its language. A string missing from a regional catalog, such as `es_MX`, is looked for in the one of its language. The messages of the framework itself are now translated too.
- `localized_string()` finds the catalog of the project that calls it from any folder of its `src`. Only files directly in `src` were recognized, and the rest got the catalog of a framework, so an application could not translate its own strings.
- Five Spanish translations said something else, such as "Extraviado" for "Not found".

## [1.4.0] - 2026-12-24

### Added

- `LocalizationExtractor::extract()` returns a `LocalizationExtraction`: for each language, the strings it added to the catalog and the ones still without a translation, and the files that call `localized_string()` but that `xgettext` could not read in full, whose strings may be missing. Those were lost without notice, because `xgettext` ends successfully. Its warnings go to the error log.

## [1.3.3] - 2026-12-22

### Changed

- `Bundle` remembers that its `Info.plist` or one of its standard directories is missing, as it already remembered the ones it found. Every read of `infoDictionary`, `resourceURL`, `vendorURL` and the other directory URLs looked for a missing item on disk again. One created after the first read is no longer picked up by the same `Bundle` instance.

## [1.3.2] - 2026-12-08

### Fixed

- `Dictionary::grouping` declares its values as `Sequence<int, T>`, so Psalm accepts an `ArrayClass` or a `Set`. The previous `Sequence<array-key, T>` rejected both, because Psalm holds template parameters invariant and the two are `Sequence<int, …>`.

## [1.3.1] - 2026-12-08

### Changed

- `URLRequest::$httpMethod` accepts any method again, as before 1.3.0. Rejecting the ones outside `HTTPRequestMethod` made a server-side request carrying an unrecognized method, such as `PROPFIND`, fail while it was being built.

## [1.3.0] - 2026-12-07

### Changed

- `URLRequest::$httpMethod` accepts only the `HTTPRequestMethod` constants; any other value stops with a fatal error naming it.
- `URLFileTypeMappings` knows the audio types browsers report. `audio/webm` also lists `webm`, after the preferred `weba`, and `audio/wav` and `audio/flac` map to `wav` and `flac` alongside `audio/x-wav` and `audio/x-flac`. Reverse lookups are unchanged: `mimeType("webm")`, `mimeType("wav")` and `mimeType("flac")` still answer `video/webm`, `audio/x-wav` and `audio/x-flac`.

## [1.2.2] - 2026-11-06

### Added

- `FileProtectionType` names the values of `FileAttributeKey::protectionKey`: `complete`, for a file stored encrypted at rest, and `none`.

## [1.2.1] - 2026-10-07

### Changed

- `Set::indexOf()`, and the `update()` and `remove()` built on it, locate a member through the hash index when the element has a key. It found the member in its bucket and then compared it with every element again to learn its position, so updating or removing in a set of hashable elements stayed linear.

## [1.2.0] - 2026-10-05

### Added

- `Hashable`, for a type whose equality can be summarized in a `hashValue` that equal instances share. It is unrelated to `$hash`, which stays the instance identity. A type whose hash value can change declares it through `keyPathsForValuesAffectingHashValue()` and announces it through key-value observing, and a `Set` holding the instance moves it to its new key.
- `hash_key()`, the key under which a hash table can file a value: shared by any two values `is_equal()` considers equal, and null for a value whose equality it cannot know without asking it, such as a `Number` or an array.
- `UUID` adopts `Hashable` through its normalized `uuidString`, so a `Set` of UUIDs searches its index instead of comparing every member.

### Changed

- `Set` searches through a hash index instead of comparing against every element, so building a set, `insert()`, `containsElement()`, `member()` and the set algebra built on them take linear rather than quadratic time: two sets of 2,000 integers are built and compared in about 15 ms instead of 22 seconds. Results are unchanged. A set holding an element without a hash key — a `Number`, an array, any type with its own `isEqual()` that does not adopt `Hashable` — still compares element by element. A subclass that stores one representation and answers another through `offsetGet()` or `current()` must search with the stored one.

### Fixed

- `uuid_validate()` rejects a UUID followed by a newline, and so do `new UUID()` and unserialization. It used to accept it, and the UUID kept the newline in a 37-character `uuidString` that was not equal to the same UUID without it.

- `Set::insert(null)` on a set already holding null reports that nothing was inserted, instead of reporting an insertion it did not make.

- `Number::compare()` and `isEqual()` compare the number's value instead of first converting it to the operand's type. Against an integer the value was truncated, so `Number(1.5)` was equal to `1` and to `Number(1)` while `Number(1)` was not equal to `Number(1.5)`, and a `Set` of numbers kept or dropped members depending on the order they were inserted in. A large integer compared against a numeric string no longer loses precision through float. Comparing against a Boolean still asks only whether the number is non-zero.

## [1.1.2] - 2026-10-03

### Fixed

- `didChangeValueForKey()` reports the inserted or removed members as the new value of a collection mutation, as `KeyValueObservedChange` documents, instead of reading the whole collection back through `valueForKey()`. Reading it back made every insertion notification load the entire relationship it was announcing, and in Core Data it re-fired a to-one that had just been cleared, which brought back the value it had been cleared from.

## [1.1.1] - 2026-09-25

### Fixed

- String comparison and search with `diacriticInsensitive` or `normalized` leave a string that is not valid UTF-8 untouched and compare it byte by byte, instead of ending the process with a fatal error when the transliterator rejects it.

## [1.1.0] - 2026-09-25

### Added

- `VERSIONING.md`, the versioning policy for the whole stack, and `Tools/verify-release.sh`, which installs a published package the way a consumer would and reports what they would actually get. The script now also checks that `Info.plist` claims the version Packagist serves, because nothing derives one from the other.

### Changed

- `Error`'s localized properties consult the registered user info provider for their domain when the user info dictionary has no value for the key. A domain that registers a provider no longer needs to populate every error it creates.

### Fixed

- `string_compare()` and `string_is_equal()` compare byte by byte a string the collator cannot read, such as invalid UTF-8, instead of throwing a `TypeError`. The collator answers `false` for such a string, and any option other than `none` reached it — including wrapping a client-supplied string in a `Value`.
- A language passed to a bundle resource lookup is no longer typed by the empty default the lookup falls back to, which made the localized path branch read as unreachable under a parallel analysis.

## [1.0.0] - 2026-09-18

First public release. The framework itself has been in use in private projects since 2022; the entries below record the work done to make it publishable, and are grouped by the area they touched rather than listed chronologically.

### Added

- `PREDICATES.md`, a full reference for the predicate format-string grammar: comparison and string operators, case and diacritic modifiers, aggregate operators, expressions, the function library, evaluation tracing, and the points where the language stops.
- `CONTRIBUTING.md` and this changelog.
- An evaluation trace for predicates. `Predicate::$debugDefault` turns it on; `Predicate::$debugHandler` redirects it, so a host application can route it into its own log. Nested evaluations are indented to the depth they were reached at.
- `KeyValueObservingOptions::initial`, which previously did nothing — registering an observer with it sent no notification, so an observer could not prime itself through the same path that handles later changes.
- An in-memory `FileHandle`, and `is_directory_junction()` for Windows junction points.
- Test coverage for the predicate engine, key-value observing, property list serialization, `NotificationCenter`, `UndoManager`, `Scanner` and `UserDefaults`, taking the suite from 17 files to 34 and to 700 tests. The predicate comparison operators are additionally pinned against MariaDB, since the same predicate has to answer identically whether it is evaluated in memory or lowered to SQL by a store.
- Coverage for the rest of the framework, taking the suite to 96 files and 1524 tests, and the measured line coverage from 69% to 80%. Most of it is the surface the earlier suites skipped: the collection stack the concrete types inherit rather than declare (`Set`, `IndexPath`, `Dictionary` and `CollectionDifference` each cover their algebra or their semantics but not the container underneath), the predicate expression nodes and the selector-to-operator mapping, `ObjectClass`'s introspection and key-value machinery, and the networking types that carry no transport of their own. `HTTPURLProtocolServerTest` drives a real PHP development server for the redirect chain and the upload path, on a port derived from the process id so it never collides with `URLSessionTest`. What remains uncovered is either unreachable from a test — the POSIX branches of the user lookups, the symbolic-link operations on a Windows host, `is_hidden()`'s shell probe behind the `USE_UNSAFE_FUNCTIONS` constant — or needs a live transfer, an FTP server or a WebSocket server to reach; the suites that touch those say so in their docblocks rather than leaving the gap unexplained.
- `ext-gd` and `ext-simplexml` moved from `require` to `suggest`. Neither is needed to use the framework: `gd` is reached only by `Bundle::image()`, whose test already skips itself when the extension is absent, and `simplexml` appears in exactly one place in `src/` — the signature Psalm requires of the bundled plugin — so it is a development dependency that had been declared as a runtime one. Property lists are unaffected; they serialize through `ext-dom`, which stays required. The cost of the old declaration was borne by every consumer: a slim container without `gd` could not install the package even to use the collections.
- An `$allowedClasses` argument on `KeyedUnarchiver::unarchiveTopLevelObjectWithData()`, restricting which classes an archive may name. This is what secure coding is in PHP: `unserialize()` checks the list before it constructs anything, so a class outside it decodes to `__PHP_Incomplete_Class` and its constructor, `__wakeup()` and `__destruct()` never run. The framework this ports declares the guarantee per class through a marker protocol and states the expected class when decoding; PHP needs no equivalent, because the engine applies the restriction for the whole stream at the one point where decoding happens. The argument is optional and defaults to no restriction, since a caller reading back what it wrote itself is the common case — and because `CachedURLResponse::$userInfo` carries whatever the application put there, so a fixed list at that layer would silently decode an application's own class to an incomplete object. Pass a list when the data could have been written by anything other than this process.
- `CONVENTIONS.md`, a checklist of the mechanical conventions with the search that finds each violation — file layout, class and property rules, the collection idioms, when a comment earns its place, and what public API has to document. `CONTRIBUTING.md` and the README both link to it, since the analysers catch almost none of what it lists and a contributor who runs Psalm and PHPUnit and stops there has checked the smaller half. The rest of the stack points at the same document rather than copying it.

### Fixed

**Predicates**

- `AND` now binds tighter than `OR`. `a OR b AND c` parsed as `(a OR b) AND c`, inverting the meaning of every mixed compound predicate.
- `SOME` is a synonym for `ANY`, as documented. It was implemented as `ALL` negated, which is a different question.
- `!=` and `<>` are matched before the single-character `<` and `>`, so a two-character operator is no longer read as a comparison followed by garbage.
- `LIKE` compares literally. It inherited `MATCHES`' handling, which forced `CompareOptions::quoted` and so skipped `preg_quote()`: regex metacharacters expanded in memory while a SQL store compared them literally, and a bare `*` reached the regex engine as a quantifier with nothing to repeat. No wildcard syntax expands in `LIKE` — neither `*`/`?` nor `%`/`_` — which is what makes an exact match on a value containing a literal `%` work.
- `IN` accepts numeric collections. Its comparison closure was typed `string`, so `n IN {1,5,9}` raised a `TypeError`; only collections of strings worked.
- `BETWEEN` is inclusive at both ends and accepts a single-point range. It evaluated through `in_range()`, which is half-open by design, so it rejected its own upper bound.
- A comparison operator's options survive `predicateFormat`. `s ==[cd] "JOSE"` read back as `s = 'JOSE'` — case-sensitive to the eye while still matching `josé`, and no longer round-trippable.
- A key path resolves its collection operator through `valueForKeyPath`, so `nums.@count == 3` and `employees.@unionOfObjects.salary.@sum` evaluate inside a predicate.
- A key path carrying a second collection operator now reports what it received and why, instead of failing as an assertion or as `Call to undefined method`.
- `dateDiff` reports elapsed totals, matching SQL's `TIMESTAMPDIFF` rather than a calendar-component difference.
- `stddev` centres on the signed mean; it took the absolute value of the mean first.
- `concat` is variadic and skips nulls, like `CONCAT_WS`.
- Fifteen string functions and six bitwise functions accept the numeric types the expression engine actually produces. Their signatures required `string` or `int`, and the dispatch is dynamic, so no static analyser could see the mismatch.
- Every operator function is `static`. `dateAdd` and `dateSub` were instance methods, which the dynamic dispatch could not call.

**Key-value observing**

- A change sends one notification. `willChangeValueForKey()` notified every observer registered for the key rather than only those that asked for the pre-change notification with `KeyValueObservingOptions::prior`, so a single change arrived twice.
- `didChangeValueForKey()` reports the replaced value as `oldValue`. It reported the value that had just replaced it.
- Announcing a change on a declared but uninitialised typed property no longer raises.
- A plain assignment reports `KeyValueChange::setting`, not `replacement`.

**Networking**

- The WebSocket handshake completes. `EasyHandle::connect()` read the response through the delegate's `fill()`, whose granularity belongs to whatever the delegate needs for its own uploads: FTP support switched it from `fgets()` to `fread()`, so it began answering with a whole block. The header parser recognizes the end of a header by receiving the blank line on its own, and a block is the one shape it cannot consume, so the header never completed and the task was cancelled before opening. `connect()` now reads the socket itself and feeds the parser one line at a time, the way `CURLOPT_HEADERFUNCTION` feeds the HTTP path.
- A pathless WebSocket URL such as `wss://host` built the request line `GET  HTTP/1.1`, which is malformed. The target falls back to `/`.
- `EasyHandle::supportsWebSockets()` tested for a transport named `tpc`. The typo was latent because the `ssl` branch answered true anyway, but a build without OpenSSL would have refused WebSockets while holding a usable TCP transport.

**Other**

- `Number::compare()` stays numeric whatever the operand is spelled as. Against a string it compared the two as text, so `Number(42)` reported itself as *less* than `"9"` and a collection holding both ordered by spelling rather than by value. A class whose whole purpose is to be a number has no business answering as something else for one operand type — and it already reads `"1,234"` as a number in its own constructor. Equality is unaffected: `Number(42)` still equals `"42"`. A string that is not numeric now falls through to the parent, which answers a stable order rather than a meaningless textual one.
- `isKind()` and `isMember()` answer different questions again, as in Cocoa: the first accepts any class in the ancestry, the second only the exact class. `isMember()` delegated to `isKind()`, which collapsed the distinction that is the only reason both exist and contradicted `ObjectProtocol`, whose docblock for it deliberately omits the inheritance clause the other one carries.
- The key-value observing customization hooks are found. Both dispatched to a selector no method could match — `keyPathsForValuesAffectingValueFor<Key>` and `automaticallyNotifiesObserversFor<Key>`, where `KeyValueObserving` documents `keyPathsForValuesAffecting<Key>` and `automaticallyNotifiesObserversOf<Key>` — so a method written against the documentation was never called and the whole feature was inert.
- A dependent key is notified when one of its ingredients changes. Nothing consulted `keyPathsForValuesAffectingValueForKey()`, so declaring `full` as derived from `first` and `last` bought nothing: observing `full` reported no change when either moved. A declared dependency cycle settles instead of recursing until the stack overflows.
- `removeAll()` with a predicate no longer raises `Cannot access protected property`. The algorithm read the filtered collection's own storage, which holds only while `filter()` answers with the same class — `CollectionDifference::filter()` returns an `ArrayClass`, and protected access is per class, not per hierarchy. It reads through the public array now, which works for any collection whose `filter()` changes type.
- Property list values are escaped as text rather than parsed as markup, so a value containing `<` or `&` no longer corrupts the document or silently disappears.
- `NotificationCenter::removeObserver()` unregisters an observer wholesale, matching on the observer, the notification name and the observed object, and accepting either a registered object or an opaque block token.
- `UndoManager` tracks its grouping level, marks itself as undoing while it undoes a nested group, and treats `levelsOfUndo = 0` as unlimited. Its menu titles were crossed.
- `UserDefaults::doble()` is spelled `double()`.
- `Dictionary` keys stay strings. PHP converts a numeric-string array key to an integer internally, contradicting the declared key type on iteration and on the `keys` property.
- `IndexPath` loads. It aliased a trait's `compare()` to a private name, and PHP carries the `#[Override]` attribute onto the renamed copy, where no parent method of that name exists — a fatal error at class-load time.
- FTP uploads stream through `php://temp`, and a false-positive `fwrite()` check in `FTPURLProtocol` is corrected.
- `FileHandle` factories handle `fopen` failures, and `FileManager` guards directory contents.

### Removed

- Configuration for tools that were not run: a PHPStan config, two style configs, and a `phpcs` entry point.
- Four Psalm suppressions that no longer suppressed anything. `ArgumentTypeCoercion` was declared twice with different file lists, and Psalm honours the last handler for an issue type, so the first block had never taken effect — nor had its entry for `Slice.php`, the one file it listed that the second did not. The other three (`HTTPCookieStorage.php` and `PredicateScanner.php` under `InvalidArgument`, `StandardAdditions.php` under `RedundantCondition`) covered code that has since been made type-safe. All 34 entries were checked by removing each one and re-running; the remaining 31 are still doing work.
- Development apparatus is excluded from the distributed package via `export-ignore`, so installing this does not put `tests/`, `psalm.xml` or the editor configuration into an application's vendor directory.
