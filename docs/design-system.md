# Design system

All values live in `wp-content/themes/lucena-city/theme.json`. Use them; don't add one-off colours or spacing.

**Colour.** Seal navy `#0C1670` (headings, banners), deep navy `#03081F` (hero, footer), action blue `#0A5CFE` (links and buttons, on white or mist only), seal cream `#FFFDBD` (announcements, accents on navy), soft cream `#FBFAEC` and mist `#F1F4FC` (section backgrounds), text `#1B2140`, muted text `#525A7A`. Dashed amber is reserved for "content needed" labels.

**Type.** Poppins 400, 500, 600 and 700, served from the theme. Body 16px, smallest text 12px (11px for bottom bar labels on phones under 360px wide). Headings scale with the screen.

**Spacing.** 4, 8, 12, 16, 24, 32 and 48px, plus one fluid section space of 56 to 96px. Content is at most 1240px wide, articles 760px.

**Shape.** Corners 8, 14 or 24px; buttons are fully rounded. Two shadows: card and lifted.

**Motion.** 200ms for hover, 280ms for menus and dialogs, 560ms for sections. Cards slide in from the side, headings and stories rise, panels scale, lists fade. Only items below the screen are animated. Reduced-motion settings turn all of it off, including the seal loader.

**Seal loader.** Homepage only, once per visit. Stays about 0.9 seconds and never more than 2.5.

**Navigation.** Full menu from 1240px wide. Below that, a five-item bottom bar with a More panel.

**Controls.** Buttons and fields are at least 44px tall. Focus is a 3px outline, blue on light and cream on navy.
