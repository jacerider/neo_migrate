# Changelog

## neo-migrate:teardown leaves only the tree on a host's default display

- While Layout Builder was on, the layout was the page and the display's own field list was never
  shown. Teardown turned Layout Builder off and left that list in place, so every field in it
  rendered, labels and all, above the tree: on the pages and in the RSS feed, which falls back to
  the default display. The tree field is now the default display's only component.

## Coexistence keeps exo's AJAX throbber off the Neo themes; verify reads media references

- exo attaches exo/throbber to every page; its Drupal.Ajax override calls Drupal.Exo, which a Neo
  theme does not load, so every AJAX request in a Neo theme (the Alchemist editor's) failed with
  "Cannot read properties of undefined (reading '$body')". Neo themes now drop it and its
  settings; they have neo_loader.
- An `each` entry's prop that came out empty (an image whose media no longer exists) is hidden;
  it rendered the prop's example. An entry with nothing in it at all is left out.
- `neo-migrate:verify` reads an `image_media` media reference as the converter does, resolves a
  heading size taken from a style option (and counts its key as read), skips nested items that
  hold nothing, and counts an empty style value as empty.

## Phase 1 installs neo_loader; legacy themes keep core's AJAX throbber

- neo_alchemist's editor library depends on `neo_loader/loader`. Phase 1 held neo_loader back, so
  every Alchemist editor page logged "The following theme is missing from the file system:
  neo_loader" and a `dirname()` deprecation. Phase 1 now enables it with the Neo suite.
- neo_loader replaces core's AJAX progress indicator with its overlay on every page.
  CoexistenceHooks drops its `core/drupal.ajax` dependency and its page loader in the legacy
  themes, which keep core's throbber until cutover.

## neo-migrate:content reads exo's locked sections and hidden listing picks

- exo_alchemist empties an override's locked sections when it saves the override and fills them
  from the display's default layout when it renders the page. The source adapter read the stored
  override, so a header or footer built from the node's fields (a locked section) was missing from
  every overridden page's tree. It now merges them as exo does; each page's copy of a locked block
  gets a uuid derived from the page and the block.
- `hidden: read` on a mapping entry uses a field's stored value although the editor hid it, for
  legacy component code that read the value regardless (picked items of a listing).
- `target` takes `join: '+'`: every id of a multi-value reference in one string, the format of a
  multi-value entity filter.

## neo-migrate:metatags keeps serialized tag values valid

- schema_metatag stores structured tags (an ImageObject, a Person) as serialized arrays. The token
  swap replaced text inside the serialized string, leaving each length prefix stale
  (`s:41:"[neo:image]"`), so the tag no longer unserialized after the cutover. Such values are now
  unserialized, their strings swapped and serialized again.
## neo-migrate:audit says when exo_icon package files are missing

- exo_icon reads a package's icons from its extracted files, which are not managed files. On a
  local copy without them every package looked empty and every stored icon was reported as "in no
  exo_icon package". The audit now warns, lists each enabled package without files as an
  `icon package` finding, and marks the icon findings unreliable until the files are pulled.

## neo-migrate:teardown clears an exo site's legacy content

- `drush neo-migrate:teardown [--dry-run]` turns Layout Builder off on the tree hosts' displays
  and strips exo_alchemist's and Layout Builder's settings from them, deletes the exo blocks, their
  types and exo's site settings, and purges the deleted fields, so the exo suite, Layout Builder and
  the legacy themes can be uninstalled.
- Without it uninstalling exo_alchemist deleted the host displays, and purging the Layout Builder
  overrides field hit a core bug ("Field layout_builder__layout is unknown"); the command empties
  that field's deleted rows first.
- The back theme no longer shows a second gap beside and above neo_toolbar while exo is installed.

## neo-migrate:derivatives writes image derivatives from the command line

- `drush neo-migrate:derivatives <url>...` writes the image style derivatives a page references
  (neo_image's AVIF styles and ordinary image styles), for the ones a web request cannot convert:
  on Pantheon the request converting a very large photo to AVIF can die part way.
- `--share-images` writes every page's share image (neo_social) first: neo builds it while
  rendering the page's head, so on Pantheon a photo too large for the request took the page itself
  down (a 502). Run it right after the cutover's config import.
- `cli.mjs capture --only` (or `--widths`) into a label that exists retakes those page views and
  keeps the rest; it used to replace the label's manifest with just them.
- `cli.mjs warm` counts an image answered as a page ("Image generation in progress") as failed,
  and ends by printing the `neo-migrate:derivatives` command for the derivatives still failing.

## neo-migrate:verify reads exo sites

- Items are read as the converter reads them: hidden fields empty, the host's
  title for page-title fallbacks.
- New checks: `media` (the same media entity, its file on disk), `icon`,
  `modifier` (the stored value against the style option, default and map),
  `link` with `as:`, heading `size` and `fallback`, `string` fallback.
- A fixed value on a style prop is compared as stored, not as its classes; an
  `internal:` link as the address it renders.
- Style options no `modifier` reads are a warning; list deliberate omissions
  under the entry's `ignore` (`_global.overlay`).
- A filter's entity type falls back to the legacy field's type (exo's webform
  field).

## Phase 3 on exo sites: the converter reads exo_alchemist components

- The mapping takes `components:` (exo_alchemist component ids) as well as
  `paragraphs:`; hidden fields read as empty.
- New transforms: `media`, `icon`, `modifier` (with `default`, `map` and
  `property`), `link` with `as:` for multi-value links; `heading` takes `size`
  and `fallback: {title: host_label}`, `string` takes `fallback: host_label`.
- The Neo front preview of a Layout Builder page runs full width with its title
  for screen readers only, as a real Alchemist page does (neo_front boxes the
  content region otherwise), and no longer sits in exo's page canvas
  (`#exo-body`, padded from a displacement exo keeps in localStorage).
- Parity `capture --urls=<file>` captures another URL list, for unpublished
  pages on a target that logs in.

## Phase 2 on exo sites: icons, bundle icons, site settings, tree field, metatags

- **`neo-migrate:icons`** imports exo_icon packages too: each package's
  directory (an unpacked IcoMoon export) is zipped into the neo_icon library it
  becomes. exo's Font Awesome packages are left out by default — neo_icon's
  stock libraries hold the same glyphs — and `--packages` picks others.
- **`neo-migrate:entity-icons`** copies exo_icon's bundle icons (content types,
  media types, vocabularies), mapped onto neo_icon's stock names.
- **`neo-migrate:site-settings-types` / `site-settings`** mirror
  exo_site_settings in neo_site_settings: missing fields are created like exo's
  (office hours included), `field_twitter` becomes `field_x`, and values are
  copied field by field on each environment.
- **`neo-migrate:tree-field`** leaves Layout Builder displays alone (adding a
  component there places a block in the default layout the legacy theme
  renders); the coexistence hook renders the tree in the layout's place in the
  Neo front theme until the cutover.
- The metatag map covers exo_alchemist's image height and width tokens.

## Each theme gets its own dialog framework

exo_modal and neo_modal both replace core's dialog libraries, and neo_modal kept
exo_modal's dependencies, so every page loaded both; in the back theme exo_modal
still opened core dialogs (its `hook_ajax_render_alter` rewrites every
`openDialog` into its own commands), and webform's dialog listeners threw on
exo's events. Library definitions are built per theme: a Neo theme now gets
neo_modal alone (plus the jQuery.once exo's remaining admin scripts need), and
its dialog commands are hidden from exo_modal's rewrite; a legacy theme gets
core's dialog libraries exactly as exo_modal altered them.

## Legacy and Neo themes keep to their own icons, tooltips and fonts

While exo and Neo are both installed, each suite reached into the other's
themes. exo_icon and neo_icon both register a Twig `icon()` function, and
neo_icon's won everywhere: legacy templates' exo icons rendered nothing.
**IconCoexistence** registers `icon()` after both and sends each theme to its
own system. neo_tooltip turned every form description into a tooltip, legacy
webforms included; inputs built for a legacy theme now opt out. Each icon
system attached its global fonts to every page, and their shared IcoMoon class
names (`icon-regular-*`) restyled each other's icons; legacy pages now carry no
neo_icon global fonts and Neo pages no exo_icon ones. **ThemeFamily** tells a
Neo theme (neo_base, neo_front, neo_back or one built on them) from a legacy one.

## exo_toolbar items carry over to neo_toolbar

**`drush neo-migrate:toolbar`** now reads exo_toolbar's items as well as
escort's (from active config, or the sync directory once exo_toolbar is gone).
exo's left rail becomes the start of neo's rail and its top bar the end; links,
dividers and the add-content item are created as `exo_<id>`, the rest is covered
by neo_toolbar's own items. Roles with `access exo toolbar` get
`access neo_toolbar`. exo icon ids (`regular-cog`, `brand-facebook`) resolve to
neo_icon's stock Font Awesome libraries, and a create item always sits under
Home, wherever the legacy toolbar had it.

## Parity holds still for scripts that react to resizing

**`prepare:`** in parity.yml lists expressions run in each page once it has
settled at the top, just before the shot. The full-page screenshot resizes the
viewport while it captures, and scripts that react to resizing change the page
mid-shot: on an exo site, exo_fixed re-measured the header at the transient
width and pinned it 1px wide in about half the shots, on either side. The skill
gives the two expressions that re-measure it and detach exo's resize callbacks.

The head comparison also ignores an image style's `itok` token, which Drupal
derives from the environment's hash salt: the same og:image derivative carries
a different token on every environment.

## exo_alchemist sites can be audited and inventoried

A site built with exo_alchemist — components placed as Layout Builder inline
blocks — is now read like a paragraphs site. **ExoAlchemistSource** reads each
overridable node's layout (or its display's default layout, marked `default`)
as a tree: items named by component id, fields by component field name,
sequences as nested children, modifiers as `behavior`, the editor's hidden
fields flagged `hidden`, and where each sits as `placement`. **SourceChain**
reads every source that applies as one, so the inventory, the converter, the
verifier and `tree-field` work on either kind of site.

The audit reports exo_alchemist components (live and nested counts, the
modifiers and hidden fields in use, default-layout hosts), exo_icon packages
and where their icons are stored, exo_toolbar items and exo_site_settings
bundles. The catalog knows the exo suite, eight more contrib modules that carry
over, and the exo_alchemist_smart tokens in metatag defaults. The default theme
chain now reads from the theme up (it listed a two-level chain out of order).

## A cut-over environment can be warmed before it is captured

**`cli.mjs warm --target=<name>`** loads every page once, one at a time, and
retries what fails. An environment that has just switched to the Neo theme
holds no image derivatives: the first request for a page converts every photo
it shows, and a large one outlasts the request — the server answers 502 and the
page is captured with grey boxes where the photos belong. Warming first leaves
the derivatives on disk.

## Content type and vocabulary icons carry over

**`drush neo-migrate:entity-icons`** copies the icon micon_content_type and
micon_vocabulary gave each content type and vocabulary into neo_icon's own
setting, mapping Font Awesome 4 names onto neo_icon's libraries where they can.
It reads micon's setting while the module is installed and the sync directory
once it is not. Uninstalling the micon modules at the cutover otherwise dropped
the icons silently.

## The toolbar keeps to the legacy rail, in the Neo order

**`neo-migrate:toolbar` orders the rail** as Neo sites have it — Home, then the
create menu, then the rest; at the end, everything else, then the user menu
last — instead of appending the imported items after neo_toolbar's own, which
put a legacy Settings link below the user menu. **neo_toolbar's default rail
links (Content, User Accounts) are removed**, since the legacy toolbar decides
which links the rail carries; the user menu's own links and anything a site
added stay. **`--except=<theme>`** shows the toolbar on every theme but the
legacy front theme, so editors have it on the Neo front theme in the preview
too.

## Hidden toolbars stop displacing captures

**A capture re-measures Drupal's displacement after hiding.** neo_toolbar marks
itself with `data-offset-*`, and Drupal turns that into
`--drupal-displace-offset-*`, which Neo themes apply as margins. The hide rules
arrive after the page loads, so a hidden toolbar still pushed the page down and
right; `Drupal.displace()` now runs again once they are in place.

## Legacy form styling stays out of the Neo themes

**The Neo themes' registries are rebuilt without the legacy theme layer.**
ux_form points core's fieldset template at its own and preprocesses every
fieldset and container in every theme, not only the legacy one, so while both
stacks were installed Neo's forms — the Alchemist component editor, webforms on
the Neo front — rendered ux_form's markup instead of Neo's. For the Neo themes
named in `neo_migrate.settings`, a template a `theme_layer` module (catalog) moved
into its own directory goes back where the theme had it, and those modules'
preprocess functions leave every hook they do not provide themselves. The legacy
themes keep both. Which theme a registry belongs to is read from its entries
(the theme paths they were discovered in), not from the active theme: a request
can build one theme's registry while another is active, and a first version that
trusted the active theme once stripped the legacy registry.

## Converted content can be verified

**`drush neo-migrate:verify`** checks every converted host, read-only, and
exits non-zero on any error. Against the inventory: the host still exists with
the same label, status, URL and other field values (a host edited since the
inventory reports these as warnings). Against its legacy tree: one component
per item, in order and with the same status, and each prop the mapping fills
reads back as the legacy field held it — text by its visible words, images by
file and alt text, links by text and address, webforms by id (which must
exist). Against the component: a content prop nothing fills, which would show
the component's example, is an error unless a value provider fills it. The
checks are written from the mapping, not with the converter, so a converter
bug surfaces instead of repeating. **Source adapters provide the tree
fingerprint** (`fingerprint()`) that conversion records and verification
compares.

## Captures wait out image derivatives on fresh environments

**Captures wait up to 20s for images, and retry broken ones:** each is
re-fetched until the derivative is served (a request that meets another's
generation lock gets a 503), then swapped in again. On a freshly converted
multidev, large photos otherwise showed as their alt text.

## Re-runs stay idempotent, and stand-alone items and coordinates convert

**The source fingerprint ignores revision ids.** Saving a host as a new
revision makes entity_reference_revisions save new revisions of its items, so
revision ids changed without any content changing and a page could be
rewritten on every run. **`each` takes `from: '@self'`** for a legacy item
that stood alone where the component expects a list, and **`number` takes a
`precision`** to keep decimals (coordinates).

## Embedded webforms convert, picked per instance

**A mapping entry can set component filters** (`filters:`, keyed by the
filter's title), so a component with an editable Webform entity filter feeding
an Entity slot gets the legacy item's webform: the zero-code path for embedded
forms. Read-back checks each filter's value. **New transforms:** `target`
(an entity reference's target id) and `wrap` (a plain value as rich text in
one tag, for a legacy heading item that becomes rich text).

## Numbers convert

**The `number` transform** reads a value from any key of the first field item,
divides and rounds it: `{transform: number, key: rating, divide: 20}` turns a
0–100 rating into 0–5 stars.

## Array entries keep their images, and bundles can carry fixed props

**Array props are written with each entry's "use the default" option off**
(`<array>~<prop>~<delta>`), and every other prop with its own: nested images
showed the component's placeholder otherwise. Read-back now compares nested
media references too, which is how this surfaced. **`image_media` with
`as: <key>`** turns a multi-value image field into array entries.
**`bundle_props:`** sets fixed props on every component converted on hosts of
a bundle, and a scalar fixed `value:` is wrapped as a field item.

## Nested items convert into array props

**The `each` transform turns nested items** — a paragraphs field inside a
paragraph — **into an array prop**, one entry per published item, each built
from its own `props:` mapping and held to the same rule: a filled field no
prop takes stops the page. Read-back compares each entry's text.

## Headings and links convert, and empty fields stay empty

**New transforms:** `heading` builds a heading prop from one legacy field per
part (supertitle, title, subtitle), with each part's example fallback
switched off, and `link` carries a link field's uri, title and options.
**A mapped prop whose legacy field is empty is written hidden** (the editor's
"Hide") instead of left unset, which rendered the component's example — a
button the legacy item never had. Read-back checks link titles and heading
parts, and that a hidden prop renders nothing.

## Images convert to media, and nothing is dropped silently

**New transforms:** `image_media` turns an image field's file into an image
media entity, reusing one that already holds the same file with the same alt
text, and `flag` turns a value into a boolean prop. Media props are written
with their "use the default" option off, so the converted image is the one
shown.

**A filled legacy field that no prop takes stops the page**, unless the
mapping lists it under the item's `ignore:`. **`--skip-unmapped` previews a
page without the item types not built yet**; the full run replaces the tree.
**Dry runs roll back** everything they did, media included. The converter now
validates only the tree field, leaves a tree with nothing in it empty, and
reads back booleans, numbers and media props by value.

## Parity pairs repeated sections by what they say

**Compare matches content sections by their text, in order**, instead of by
their position: a section present on one side only — an item type not built
yet, a legacy item left out — is reported as missing and the rest still pair
with themselves.

## Content converts into component trees, one item type at a time

**`drush neo-migrate:content` converts each host's legacy tree into its
component tree field**, following the site's `migration/neo_migrate.yml`:
which component each paragraph type becomes, where each prop comes from, how
rich text is rewritten (legacy button classes to neo `btn` classes, paste
leftovers unwrapped), and components to prepend on particular pages. An
unmapped type stops that page and says why, so pages convert as their
components are built. Every prop is read back through the component before the
save, and the host validated; a save is a new revision that keeps the changed
time and the alias. Re-runs report `unchanged`, and a tree edited since its
conversion is a `conflict` until `--overwrite`.

**A phase 3 reference** documents the component loop, the mapping file and the
comparison of Neo sections with legacy ones.

## Parity compares margin-spaced legacy items with padding-spaced Neo sections

**`box: painted` measures what a section paints** instead of its layout box —
its own background or border, else the text, images and painted boxes inside
it — so legacy paragraphs spaced by margins compare with Neo sections spaced
by padding. The change in space above each section is reported on its own,
and `compare --list` prints every section's result. Captures also disable
smooth scrolling, number sections by what is shown, and leave content parked
off-screen, visually hidden content and empty clearfix pseudo-elements out of
the boxes.

## The theme preview works on Pantheon

**The preview cookie is now `STYXKEY_neo_migrate_preview`.** Pantheon's CDN
strips every request cookie except a few prefixes, so `neo_migrate_preview`
never reached Drupal on a multidev: the preview route set it, the browser kept
it, and every page still rendered the legacy theme. `STYXKEY` cookies pass
through and vary the edge cache. **Parity now proves the preview took** by
finding the preview banner on a page, which Drupal prints only when it sees
the cookie, instead of checking the browser's cookie jar.

## Social links keep their legacy icons

**`neo-migrate:site-settings-types` sets each social link's icon** on its
neo_link formatter from the new `link_icons` map: the legacy module drew every
social link as micon's `fa-<network>`, so the footer keeps the same glyph.
**`cli.mjs probe` also prints colours, borders, opacity and `::before` /
`::after` content**, which legacy themes use for decoration.

## Parity captures the Neo theme behind its preview, and probes offsets

**A parity target can log in and preview the Neo themes.** A target may be an
object with a `login` command (anything that prints a one-time login link, such
as `ddev drush uli --no-browser`), a `preview` mode and extra `hide` selectors.
The tool logs in once, switches the preview on, checks the cookie took, and
reuses the session for every page, so the Neo front theme can be compared
against the production baseline before the cutover.

**`cli.mjs probe` prints unrounded boxes and styles** for a selector and its
descendants on any target, for chasing sub-pixel offsets a section diff shows.

## Multi-name icon glyphs resolve by their first name

**The icon importer renames each IcoMoon glyph that has several names**
("bars, navicon, reorder") to its first name before import. neo_icon keyed
such glyphs by the joined string, so `fa-bars`, `fa-close` and 90 others found
nothing; the stylesheet already had a class per name, so only the lookup
changes.

## A legacy brand colour becomes a neo pallet in one command

**`drush neo-migrate:pallet <id> <hex>` sets a neo_color pallet from a single
colour.** `PalletGenerator` ports neo_color's own generator: each shade mixes
the colour toward white or black on `chroma.scale(['#fff', colour, '#000'])`
at the pallet form's fixed points, and a shade is marked for dark content when
its CIEDE2000 distance from white is 35 or less. Checked against a pallet the
form generated: all 11 shades and flags match.

## The favicon and metatag conversions are ready for the cutover

**`drush neo-migrate:favicon` moves the real_favicon package into
neo_favicon**: the package serving the default theme is decoded from its
config, registered as neo_favicon's config file (which unpacks it into
`public://neo-favicon`), and its tags copied into `neo_favicon.settings`.
**`drush neo-migrate:metatags` swaps legacy tokens for Neo tokens** in every
metatag default, from the new `token_map` in `neo_migrate.legacy.yml`, and
reports any legacy token left. Both wait for the cutover: the two favicon
modules write the same head tags, and the Neo tokens read the component tree.

**The skill has a phase 2 reference**: what converts now, what waits, and the
checks for gate G2.

## Site settings and icon fields move to neo, in two halves

**Structure is config, values are content.** `neo-migrate:site-settings-types`
creates the neo_site_settings bundles the legacy values need (an `hours` bundle
with a field per day) and `neo-migrate:site-settings` copies the values: the
address lines joined so neo's address tokens parse them, the phone, the social
links as links, the hours, and the site name. The legacy values sit in config
excluded from sync, so the copy runs on each environment against its own.
What maps where is the `site_settings` section of `neo_migrate.legacy.yml`.

**`neo-migrate:icon-field` gives a micon icon field a `neo_icon` twin**, hidden
on the edit form until the cutover, and `neo-migrate:icon-field-values` copies
the stored names across. The copy is repeatable, keeps each entity's changed
time, writes no revision, and stops Pathauto regenerating the alias.

**Content commands have their own class**, `NeoMigrateContentCommands`, apart
from the commands that create config.

## The component tree field is added beside the legacy body

**`drush neo-migrate:tree-field` adds the field converted content goes
into**: one `neo_component_tree` field (`field_full` by default) on every
bundle hosting paragraphs, custom trees allowed, hidden on the edit form and
rendered wherever the legacy body field is. **While both exist, each stack
renders only its own**: a view hook hides the tree in the legacy front theme
and the old body in the Neo front theme, using the field names recorded in
`neo_migrate.settings`.

## micon's icon packages can be carried into neo_icon unchanged

**`drush neo-migrate:icons` imports each micon package as a neo_icon
library.** The library takes the package's machine name and is marked
unique, so its icons are named `<library>-<name>` — the same strings micon
stored in fields, menus and templates. The package's own IcoMoon zip is
reused: written to `public://neo-file/<id>.zip`, registered as a config file
whose parent is the library, and saved, which unpacks it. The libraries are
not global unless `--global` is given, so they load only where a neo icon
renders and the legacy theme keeps drawing micon's icons until the cutover.
A glyph with several names ("close, remove, times") is known to neo_icon only
by the joined name, so micon's alias selectors for it do not resolve.

## Escort's toolbar can be rebuilt in neo_toolbar

**`drush neo-migrate:toolbar` turns escort's items into neo_toolbar items.**
Links stay links; "manage" items become links to the content list filtered by
their bundle; "add" becomes neo_toolbar's create item for the node types that
still exist. Items neo_toolbar already ships — the user menu, local tasks and
actions, the home link — are reported as covered instead of duplicated.
Created items are named `escort_<id>`, so running it again updates them.
Escort's right-hand regions land at the end of the rail. Every role that had
`access escort` gets `access neo_toolbar`. Escort's items and roles are read
from active config while escort is installed and from the sync directory once
it is not. `--theme=<theme>` shows the toolbar only on one theme, for the time
the admin has moved and the public site has not.

**Font Awesome 4 icon names resolve to neo_icon names**: tried as they are,
through the `icon_aliases` in `neo_migrate.legacy.yml`, then without an "-o"
suffix.

**The phase 1 reference covers moving the admin first**, because neo_modal
takes over core's dialogs in every theme.

## An admin can preview the Neo themes while visitors still see the legacy site

**`/neo-migrate/preview/neo` sets a cookie that serves the Neo themes to one
browser**: `front` on site pages and `back` on admin pages, through a theme
negotiator that also checks the `preview neo migration` permission on every
request. `/neo-migrate/preview/legacy` does the reverse once the Neo themes
are the defaults, and `/neo-migrate/preview/off` stops it. A banner shows
while a preview is on. The negotiator runs below core's AJAX base-page
negotiator, so an AJAX request keeps the theme of the page that made it. The
theme pairs live in `neo_migrate.settings`; the legacy pair is recorded from
`system.theme` when the module is installed.

**The skill has a phase 1 reference**: installing Neo beside the legacy stack,
with what core and the Neo modules do on the way in (block copies into new
themes, extra config in the export, neo_modal taking over dialogs in the
legacy admin theme).

## A legacy site can be measured before anything changes

**`drush neo-migrate:audit`** finds every legacy module, theme, paragraph
type, icon, toolbar item, favicon, metatag token and site-code reference, and
marks each mechanical, judgment, remove, skip or unclassified. It also runs
core's own dependency calculation as a dry run, so the config that
uninstalling the legacy stack would delete is known up front. Icons that no
package defines are reported with whether live content still uses them.

**`drush neo-migrate:inventory`** records every entity holding a paragraph
tree — URL, field values and the ordered tree, read from the revision each
reference points at — as the record later verification compares against.

**`drush neo-migrate:urls`** lists the public URLs to compare: nodes, open
webform pages, views pages, the login and 404 pages for screenshots, and
redirects and term pages for status checks.

**`drush neo-migrate:metric`** logs effort to `metrics.jsonl`, keeping work on
this module (`build`) apart from work on the site (`migrate`).

**The parity tool** (`tools/parity`) screenshots every public page at several
widths and compares two captures section by section, with missing-word, head
and status checks and an HTML report. Sections are cropped from one full-page
shot, so a fixed header cannot overlay them.

**The `neo-migrate` skill** carries the phases, gates and phase 0 reference.
