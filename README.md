# woo-builder

This repository contains **Ganexa WooCommerce Builder** (`stc-woo-builder`) — a complete WooCommerce visual builder for Elementor.

The installable plugin lives in [`stc-woo-builder/`](./stc-woo-builder).

## Quick links

- Plugin source: [`stc-woo-builder/`](./stc-woo-builder)
- Plugin docs & installation: [`stc-woo-builder/README.md`](./stc-woo-builder/README.md)

## Highlights

- 7 custom Elementor widgets: Product Grid, Carousel, Categories, Search, Filter, Quick View, Enquiry
- 8 card layout presets with per-element show/hide, drag-to-reorder and full responsive styling controls
- AJAX search, filtering, quick view, load more and infinite scroll — built for 10,000+ products
- Product enquiry system ("Enquire Now") with a database table, admin dashboard, CSV export and SMTP email
- No dependency on Essential Addons, Premium Addons, Crocoblock, JetWooBuilder or ShopEngine

## Requirements

| Software       | Minimum |
|----------------|---------|
| WordPress      | 6.8     |
| WooCommerce    | 10.0    |
| Elementor Free | 3.5     |
| PHP            | 8.1     |
| MySQL          | 8.0     |

## Packaging the installable ZIP

```bash
zip -r stc-woo-builder.zip stc-woo-builder -x "*.DS_Store" -x "*/.git/*"
```

Upload the resulting ZIP via **Plugins → Add New → Upload Plugin**.
