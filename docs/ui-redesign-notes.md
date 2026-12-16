# Design system: Jamun & Champagne

A classic saree shop with modern manners: white pages, deep plum, a little champagne gold, small well-set text and large clear photos. The owner rejected earlier versions for being bulky, for oversized lettering that looked like a streetwear site, and for loud colours. So: **compact, quiet type, the saree is the biggest thing on the screen**, with calm professional movement throughout. The store's name is never written in the code: use `store_name()`.

## Colour (`assets/css/main.css`, `:root`)

The variable names are older than the palette, so read them by role.

| Variable | Value | Role |
|---|---|---|
| `--maroon` / `--maroon-dark` | `#4A1E40` / `#2F1129` | Plum (jamun): buttons, links, active items, top bar, trunk, footer |
| `--rose-gold` | `#9C2C4B` | Madder: sale text, hearts, counts. Never a button |
| `--gold` / `--gold-soft` / `--rose-gold-soft` | `#B58A4B` / `#E6CFA4` / `#D9B678` | Champagne gold: the mark, stars, fine lines, the button on plum. Never small text on white |
| `--gold-ink` | `#7A5622` | Small text that has to look gold |
| `--champagne` | `#F8F1E5` | Offer strip, empty photo places |
| `--cream` | `#FFFFFF` | Page background |
| `--cream-2` / `--soft-pink` / `--blush` | `#F8F6F6` / `#F8F3F4` / `#F0E6E9` | Quiet fills, page title strip, the cover on photos |
| `--ink` / `--muted` | `#2B1F28` / `#71666E` | Text / secondary text |
| `--beige` / `--line` | `#E6DCE1` / `#E9E2E6` | Hairlines |

Green, red, amber and blue appear as order/stock status only.

## Type

**Gilda Display** (one weight, 400) for names and titles; **Figtree** (400–700) for everything else, prices and numbers included.

| What | Size |
|---|---|
| Body text | 14px |
| Section title | 20px, 24px on a computer |
| Page title | 22px, 28px on a computer |
| Saree name on a card / price | 13–14px |
| Saree page: name / price | 20–28px / 22px |

Don't go larger. No tracked capitals, no small line above a heading, no bold display type.

## Shape

- Corners 4 / 6 / 8px. Buttons are 4px rectangles about 40px high; only heart, bag and arrow buttons are round.
- The one special shape is the **arch**, a cusped palace doorway (`--arch` as a CSS mask, `lx_arch_path()` / `lx_arch_line()` for its gold outline, 300 × 410): category tiles and the sign-in photo. Keep it to those.
- The one special ornament is the **woven border** (`--zari`, a 24 × 12 gold tile of temple triangles): the edges of the trunk, the foot of the page title strip and the top of the footer.
- A section title sits on a hairline whose first part is gold.
- Product grid: 5 across on a computer, 4 / 3 on tablets, 2 on phones; photos 3:4. Pages load 20 sarees at a time (`PRODUCTS_PER_PAGE`) so rows of 5 fill up.
- Phones have a plain white bottom bar with five items and a thin line over the active one.
- The mark is a fan of saree pleats: `lx_lotus()` small, `lx_mandala()` large and thin.

## Motion

Files: `assets/css/motion.css` (last stylesheet), `assets/js/motion.js`, `assets/js/silk.js`; on the homepage also `cloth.js` (the hero saree), `pleats.js` (photos that fold) and `home.js` (the ring of sarees, occasion photos, rails, videos). Curves: `--out` for almost everything, `--cloth` for covers and wipes. The manner is cloth being unfolded: nothing bounces, nothing tilts.

| What | How |
|---|---|
| Hero saree | A real 3D length of saree (folds, silk light, woven gold border, small motifs) unrolls across the page behind the photos, then keeps drifting; it ripples under the pointer. On phones it drapes along the top, so the sarees seem to hang from it |
| Hero ring | Up to six whole saree photos on a curve: the front one largest, the others turned away and paler. They fan out from behind the first, ride gently up and down, and the ring turns one place when the gold line under the name fills (4.6s); the new saree's colour runs along the cloth. Drag, swipe, the arrows or a tap on a side photo turn it; pointing at a photo holds it |
| Leaving the hero | On a computer the ring lingers and the cloth lifts away as you scroll |
| Category doorways | Two shutters part, then the gold outline draws itself; the photo inside moves a little with the scroll |
| Just Unfolded | Cards open one after another from their left edge, like a saree being unfolded |
| Woven borders | The gold border is woven from one side to the other when it comes into view |
| Product photos | A pale cover with a gold thread at its hem slides off like a fold of cloth while the photo settles, card after card |
| Card on hover | A soft band of light crosses the photo, the second photo fades in with a slow zoom, the name is underlined, "Add to bag" and quick view slide in |
| Section titles | The words rise one after another from behind the hairline, then its gold part draws in |
| Page to page | Short cross-fade (View Transitions); a saree's photo grows from its card into its page |
| Occasion list | The photo folds into pleats and opens as the next one; it moves on by itself until you point at a row |
| Names strip | A slim line of weave names runs slowly, pauses on hover |
| Wedding Trunk | Silk light moves over the plum, and three stacked sarees spread out as you scroll |
| Steps | The joining line draws itself with the scroll |
| Buttons | A darker cloth slides over from the left |
| Menu | One line glides between the names; the wide Sarees menu opens column by column |
| Top bar | Its line of text changes every few seconds |
| Add to bag / wishlist | A small round photo of the saree goes to the bag; the heart fills with one ring |

Silk: `<canvas class="silk" data-silk="jamun">` (WebGL, about 30fps, only while on screen) is used in the trunk and the sign-in panel only, and is created shortly before it comes on screen.

Cloth: `<canvas class="cloth" data-cloth="#4A1E40">` in the hero only. Its colour comes from the saree's Colour field through `saree_tone()` (`includes/home-sections.php`); send the canvas a `dye` event to change it. Pleats: `AGPleats(box, fromImg, toImg, {ms}, done)` returns false when it can't run, and the caller then uses its plain CSS fade or wipe. Shaders are compiled in the background with `AGProgram()` from `silk.js`; don't compile them directly, it freezes the page for up to half a second on opening.

Rules: animate only `transform`, `translate`, `scale` and `opacity` while scrolling; scroll-linked effects use CSS scroll timelines (browsers without them show the finished layout); nothing loops off screen; the sticky header never changes height; `.nav-inner` must not be a positioned element (the wide Sarees menu is placed against the header). Under reduced motion everything is in place and still, and the silk and the hero saree are single drawn frames (also with data saver). Without WebGL the silk's block shows its background colour and the hero keeps the doorway without the cloth.

## Homepage, top to bottom

1. Hero: the flowing saree behind a ring of saree photos, or the admin's hero banners (photo with a white text card) once any is live. With fewer than three saree photos the cloth flows beside the words on its own
2. Four store promises
3. **Find your kind of saree**: category photos in palace doorways, 3:4
4. **Just Unfolded**: a sideways row of the newest sarees with arrows
5. **Where are you wearing it?**: occasion names beside two photos
6. A slim running line of weave names
7. **House Favourites**
8. **The Wedding Trunk** (heading on the page: "Packed for the big day"): plum silk band with three sarees
9. Offer strip with the newest promo code to copy
10. **Watch it move**: saree videos
11. **How it reaches you**: steps joined by a line
12. **What they wore, what they said**: reviews
13. **Still thinking about these?**: recently viewed
14. **Letters from {store name}**: newsletter

## Admin

Same plum, type and small corners: white sidebar and top bar, white panels on a pale grey. Page titles in Gilda Display, everything else in Figtree. Pages cross-fade, panels rise in one after another and the menu highlight glides (end of `assets/css/admin.css`). Kept calmer than the store because people work here all day.
