# MyATX themes

Each theme lives in its own lowercase folder and needs two files:

- `theme.json` describes the theme.
- `theme.css` defines its visual variables and any optional CSS overrides.
- `images/` stores optional backgrounds, textures, and other theme artwork.

Example `theme.json`:

```json
{
  "name": "Ocean Blue",
  "description": "A calm blue gallery palette",
  "author": "Your name"
}
```

Example `theme.css`:

```css
:root,[data-theme="ocean-blue"] {
  --bg: #eaf3f7;
  --surface: #f8fcfd;
  --ink: #173240;
  --muted: #657d88;
  --line: #c7dbe3;
  --accent: #176f8f;
  --shadow: 0 18px 50px rgba(23, 50, 64, .1);
}
```

Theme CSS can reference an image relative to itself:

```css
.hero {
  background-image: url("images/hero-background.webp");
}
```

After adding the folder, enable the theme under **Admin → Themes**.

For a fully commented starter, copy `sample-theme/`. Its stylesheet explains which gallery elements are changed by every color variable.

## ZIP packages

A ZIP theme package may contain:

```text
theme.json
theme.css
images/
  background.webp
  texture.png
```

Keep `theme.json` and `theme.css` at the top level of the ZIP. Image files may be placed anywhere under `images/`. ZIP packages can be uploaded from **Admin → Themes**.
