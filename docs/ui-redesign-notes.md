# Design system

The look is taken from how a saree is made and kept: stepped temple borders, woven butas, cloth folded on a shelf, strips of fabric that part. Everything is flat and square. The store's name is never written in the code: use `store_name()`.

## Colour (`assets/css/main.css`, `:root`)

The variable names are older than the palette, so read them by role.

| Variable | Value | Role |
|---|---|---|
| `--maroon` / `--maroon-dark` | `#0E3B2E` / `#082A20` | Bottle green: primary buttons, headings, bands |
| `--rose-gold` / `--rose-gold-soft` | `#C8195F` / `#E0558C` | Rani pink: links, badges, calls to action |
| `--gold` / `--gold-soft` | `#D9A441` / `#EBC877` | Zari: stars, the offer ticket, small accents only |
| `--cream` / `--cream-2` / `--beige` | `#F3F7F4` / `#E6EEE9` / `#D3E0D9` | Page and panel backgrounds |
| `--soft-pink` / `--blush` | `#FBE8F0` / `#F4CBDC` | Pink tints |
| `--ink` / `--muted` / `--line` | `#14231D` / `#55675F` / `#D5E0DA` | Text and hairlines |

Also used: `#B01454` (wedding trunk band) and `#F2CF7E` (offer ticket).

## Type

- **Rozha One** (`--font-display`), weight 400 only, for h1, h2 and large text from about 23px up.
- **Anek Latin** (`--font-body`) for everything else, including h3, prices and product names.
- No tracked capitals, no small line above a heading, no italics. An `<em>` in a heading changes colour only.

## Shape and motif

- Corners 3px, hairline borders, no drop shadows on panels, no gradients as decoration.
- **Temple border:** a row of triangles made with `conic-gradient(from 152deg at 50% 0, COLOUR 56deg, transparent 0) 0 0 / 14px 13px repeat-x` (points up). For points down use `from -28deg at 50% 100%`.
- **Buta:** stepped rhombus drawn by `woven_diamond()`. `lx_lotus()` is the small mark next to the store name, `lx_mandala()` the large one on bands.

## Motion

| What | How |
|---|---|
| Welcome screen, large photos (`data-curtain="N"`) | N strips of cloth (`.wv i`) slide up and down alternately |
| Headings (`data-split-reveal`) | Words slide in from alternating sides |
| Product cards (`.reveal`) | Odd cards from below, even cards from above |
| Other blocks (`.lx-rv`) | From the side |
| Buttons | Colour fills across on hover |
| Add to bag | The photo folds into a small square and goes to the bag |
| Wishlist | A burst of threads |
| Built-in hero | Three columns of photos drifting in opposite directions |

Only `transform` and `opacity` move while scrolling. Reduced motion switches everything off.

## Homepage, top to bottom

1. Hero: admin banners, or the built-in one with drifting saree photos
2. Four store promises
3. **Just Unfolded**: newest sarees, the first one large
4. **Find your kind of saree**: categories side by side like folded sarees; the pointed one opens
5. **Where are you wearing it?**: a list of occasions with a photo that changes
6. Moving strip of weaves
7. **House Favourites**: stepped rows
8. **The Wedding Trunk** (heading on the page: "Packed for the big day"): three photos that fan out
9. Offer ticket with a tear line and the newest promo code
10. **Watch it move**: saree videos
11. **How it reaches you**
12. **What they wore, what they said**: one review at a time
13. **Still thinking about these?**: recently viewed
14. **Letters from {store name}**: newsletter

## Admin

White sidebar under a green name block, square panels, the same two typefaces. The shared frame is the "Woven layer" at the end of `assets/css/admin.css`.
