# Port Douglas Wellness: build plan

Goal: a working site by late January 2027, ready for a soft launch to locals in March and visitors from May.

## Approach

Keep the moving parts few, so one person can run it in a couple of hours a week.

- **WordPress on managed hosting**, with the custom `pdw` block theme from this repository. It carries the look of the prototype: stone background, charcoal ink, Alegreya Sans and Jost fonts, hairline rules and outlined buttons.
- **The Events Calendar** runs the "What's on" pages. Its paid add-ons supply recurring classes (Events Calendar Pro), automatic imports of practitioners' iCal and Google calendars (Event Aggregator), and a form for practitioners to submit their own events (Community).
- **Practitioners are The Events Calendar's "Organizers".** Each organizer already gets its own page listing its upcoming classes, so that page works as the directory listing, with no separate directory plugin needed. We add a few fields (category, town, booking link, tier, last confirmed) with a small custom plugin.
- **Payments start simple:** Stripe Payment Links for the Featured and Partner tiers, with the tier set by hand on the listing. Move to automatic membership billing once there are more than about 30 paying listings.
- **Mailchimp** sends the weekly "This week in wellness" email, built automatically from the calendar's RSS feed.

## Steps

| # | Step | Who | When |
|---|------|-----|------|
| 1 | Register the domain (done: portdouglaswellness.com.au); sign up for VentraIP WordPress hosting (Sydney); install WordPress | Jayne | Dec |
| 2 | Upload and activate the `pdw` theme (`pdw-theme.zip`) | Jayne, with steps from Claude | Dec |
| 3 | Install The Events Calendar and the Pro, Event Aggregator and Community add-ons | Jayne (purchase), Claude (settings) | Jan wk 1 |
| 4 | Custom plugin `pdw-core`: practitioner fields, Featured placement, freshness labels, "Report a change" form | Claude | Jan wk 1–2 |
| 5 | Pages: What's on, Directory, List your business, For accommodation, Journal, About, Terms, Privacy | Claude drafts, Jayne approves | Jan wk 2 |
| 6 | Load the first practitioners and classes from the audit sheet; connect calendar feeds | Jayne and Claude | Jan wk 2–3 |
| 7 | Weekly "still correct?" email and 30/60-day freshness rules | Claude | Jan wk 3 |
| 8 | Stripe Payment Links, Mailchimp newsletter, guest feed for accommodation | Jayne (accounts), Claude (setup) | Jan wk 3–4 |
| 9 | Test on phones, fix, soft launch to locals | Both | Feb |

## What Claude can and can't do

Claude writes the theme, plugin and page content in this repository, and gives step-by-step setup instructions. Claude cannot log in to WordPress, hosting, Stripe or Mailchimp for you, and won't enter passwords or payment details. Those steps stay with you.

## Theme install (step 2)

1. In WordPress go to Appearance, then Themes, then Add New Theme, then Upload Theme.
2. Choose `pdw-theme.zip` and click Install Now, then Activate.
3. Go to Settings, then Reading, and set "Your homepage displays" to a static page once the pages exist.
