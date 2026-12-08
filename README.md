# Curly Testimonials

Custom **`testimonial`** post type for Curly Sprout sites. The post title is the
name the quote is attributed to; the editor holds the quote itself. Ships a
group taxonomy and a `[curly_testimonials]` shortcode; display order comes from
**Post Types Order** (`menu_order`).

Built for Oxygen 6 Post Loops (including the loop's **Slider** layout), so a
client can add, edit, reorder and retire testimonials in wp-admin without
opening the builder.

Repo: `Curly-Sprout-Creative/curly-testimonials` (public). Updates flow
GitHub Release → plugin-update-checker → wp-admin, the same pipeline as
`curly-events` / `curly-projects` / `curly-site-tools`.

## Post type

`testimonial` — **not public**: no single pages, no archive, no feed, and
excluded from search and the sitemap. Loops and `WP_Query` still find it by
post type, and `show_in_rest` keeps it available to Oxygen 6 dynamic data and
the MCP agent.

- **Title** = the name (`Jane Kolias`, `Arta and Jerry`).
- **Editor** = the quote. Leave the quotation marks off unless the design shows
  them as part of the copy: **Testimonials → Settings → Quote marks** wraps every
  quote in typographic “ ” on the front end without storing them.
- **Excerpt** = optional attribution line under the name (`Brightwater Tools`,
  `Cotton Design`). Leave it empty when the site shows the name only. Bind it
  with the `post_excerpt` dynamic field.
- **Order** = `menu_order`, written by **Post Types Order** when testimonials are
  dragged into place. This plugin ships no ordering UI of its own; the CPT is
  enabled in Post Types Order's settings (`edit.php?post_type=testimonial`) and
  loops read `menu_order` explicitly, so no auto-sort behaviour is needed.

## Groups

`testimonial_group` — a hierarchical, admin-only taxonomy (`Home`, `Qigong`,
`Tuina`, `About`). One testimonial can belong to several groups, so a quote can
appear on more than one page without being duplicated. No term archives; the
terms exist for tagging and for loop queries (`&testimonial_group=home`).

Create groups under **Testimonials → Groups** as each site needs them; the
plugin seeds nothing, because group names are site-specific.

## Ordering

Ordering is handled by **Post Types Order**: enable `Testimonials` on its
settings screen, then drag rows on the Testimonials list. It writes
`menu_order`, which is what loops sort on.

Keep Post Types Order's **Auto Sort** option off for this post type's sake — it
applies `menu_order` to *every* front-end query, which is unnecessary here
because each loop already names its own `orderby=menu_order`, and it adds
database work to unrelated queries. (It can also push a resource-limited
account over its CPU limit on loop-heavy pages.)

The block editor shows no Order field on purpose: ordering should happen in one
place.

## Editors and Site Admins

The post type uses the standard `post` capabilities, so anyone who can edit
posts (Editor, Site Admin) can add, edit, reorder and delete testimonials —
no Oxygen builder access required. That is the point of the plugin: content
editing stays in wp-admin, layout stays in the builder.

## Display settings

**Testimonials → Settings** (`manage_options`) controls how every testimonial
slider on the site behaves, so these never need a trip into the builder:

| Setting | Default | Effect |
|---|---|---|
| Autoplay | on | Swiper advances on its own; pauses on hover and stops on interaction. |
| Transition time | `500` ms | Slide animation duration. |
| Dots | on | Show pagination dots. |
| Maximum number of dots | `16` | Above this many testimonials the dots are hidden and only the arrows show. |
| Quote marks | off | Wrap every quote in typographic “ ” on the front end. |

The plugin reads them in PHP and hands them to a ~1 KB front-end script, which
adjusts the Swiper instance Oxygen already built for the loop (speed, autoplay,
`ct-no-dots` on the wrapper). Nothing is duplicated in the element, so the
builder stays the single source of truth for layout.

**Quote marks** is server-side, because the marks are generated CSS content,
not something the slider script can add. When it is on, the plugin prints one
inline rule set that draws `open-quote` / `close-quote` around the quote text of
anything carrying the `curly-testimonial__quote` class (the shortcode's default
quote class), so the marks sit inside the paragraph next to the words and stay
out of the saved content. Ticking it again is all that is needed to undo it —
the text was never touched — so keep your quotes free of their own marks, or
you get both. In an Oxygen loop, add `curly-testimonial__quote` as an extra
class on the blockquote that holds the quote text; with the setting off the
class does nothing.

## Caching

A testimonial is never a public URL — it only appears inside loops on other
pages — so a page cache has nothing of its own to expire when one is edited.
The plugin therefore purges the page cache once per request when a testimonial
is saved, deleted, or moved between groups, and again when the display settings
change:

- LiteSpeed: `\LiteSpeed\Purge::purge_all()` (falls back to the
  `litespeed_purge_all` action).
- Other caches: hook `curly_testimonials_caches_purged`.
- Opt out entirely with the `curly_testimonials_purge_caches` filter.

Reordering is already covered: Post Types Order runs its own full purge after
a drag (it calls LiteSpeed's `purge_all()` itself).

## Oxygen 6 loop (the usual integration)

1. **Build the card once** as a reusable Component (e.g. "Testimonial Card"):
   quote text bound to *Post Content*, name bound to *Post Title*. Give the
   blockquote holding the quote the `curly-testimonial__quote` class if
   **Quote marks** is on (see Display settings).
2. Add a **Post Loop** element to the page.
3. Query → **Text** mode:
   ```
   post_type=testimonial&posts_per_page=12&orderby=menu_order&order=ASC
   ```
   Add `&testimonial_group=home` to restrict to one group.
4. Repeating item → the Component.
5. Design → Post → **Padding 0** on all sides (the loop's item wrapper ships a
   20px padding the card does not want).
6. For a slider: Design → List → **Layout: Slider**. The loop loads Swiper and
   emits `.swiper-wrapper` / `.swiper-slide` itself, with pagination and arrow
   controls under Design → List → Slider.

Do **not** build this loop with `bd-loop` in `html-to-page`: that produces a
raw-mode loop, and raw mode disables the loop's own slider layout.

## Shortcode

For non-Oxygen templates or one-off placements:

```
[curly_testimonials]
[curly_testimonials group="home" limit="4"]
[curly_testimonials orderby="rand" limit="1" class="quote-band"]
```

Renders:

```html
<div class="curly-testimonials">
  <figure class="curly-testimonial">
    <blockquote class="curly-testimonial__quote"><p>…</p></blockquote>
    <figcaption class="curly-testimonial__name">Jane Kolias</figcaption>
  </figure>
</div>
```

| Attribute | Default | Notes |
|---|---|---|
| `group` | (all) | Comma-separated group slugs. |
| `limit` | `0` | Maximum results; `0` = all. |
| `offset` | `0` | Results to skip. |
| `orderby` | `menu_order` | Any `WP_Query` orderby (`date`, `title`, `rand`, …). |
| `order` | `ASC` | `ASC` or `DESC`. |
| `class` | `curly-testimonials` | Container class (space-separated allowed). |
| `item_class` | `curly-testimonial` | Per-item class. |
| `quote_class` | `curly-testimonial__quote` | Blockquote class. |
| `name_class` | `curly-testimonial__name` | Name element class. |
| `show_name` | `yes` | `no` hides the attribution. |
| `name_tag` | `figcaption` | `figcaption`, `cite`, `p`, `span` or `div`. |

The shortcode prints no CSS. Style the classes in the theme/site stylesheet.

## Filters

| Filter | Purpose |
|---|---|
| `curly_testimonials_post_type` | Rename the post type key if it collides with another plugin. |
| `curly_testimonials_post_type_args` | Adjust `register_post_type()` arguments. |
| `curly_testimonials_taxonomy` | Rename the group taxonomy. |
| `curly_testimonials_taxonomy_args` | Adjust `register_taxonomy()` arguments. |
| `curly_testimonials_query_args` | Change the shortcode's `WP_Query` arguments. |
| `curly_testimonials_shortcode_html` | Replace the rendered markup. |
| `curly_testimonials_purge_caches` | Return false to skip the cache purge on testimonial changes. |
| `curly_testimonials_caches_purged` | Action fired after a purge, for other cache plugins. |

## Release

Main file `Version:` must match the git tag (`0.2.0` ↔ `v0.2.0`). Then:

```bash
git tag v0.2.0 && git push origin v0.2.0
```

The Action builds `curly-testimonials.zip` and attaches it to the GitHub
Release; installed sites see the update through plugin-update-checker.

## Uninstall

Non-destructive by design: testimonials, groups, meta and the display settings
option stay in the database so re-installing restores everything.
