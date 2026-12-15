# Port Douglas Wellness

Website for Port Douglas Wellness: a live "what's on" and directory for wellness classes, practitioners and retreats across the Douglas Shire.

- `wp-content/themes/pdw/`: the WordPress block theme (stone ground, charcoal ink, Alegreya Sans and Jost, hairline rules, outlined buttons). Zip the `pdw` folder and upload it under Appearance, then Themes, then Add New Theme.
- `prototype/`: the clickable HTML prototype used for practitioner conversations (sample data).
- `BUILD-PLAN.md`: the build steps and who does what.

## Core plugin

`wp-content/plugins/pdw-core` adds practitioner fields to The Events Calendar's Organizers (category, town, booking link, calendar feed, tier, last confirmed), Featured placement, freshness labels (flag at 30 days, hide at 60), the `[pdw_directory]` and `[pdw_report_change]` shortcodes, and a weekly Monday check-in email with a one-tap "still correct" link. Needs The Events Calendar active.
