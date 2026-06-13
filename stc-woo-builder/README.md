# Ganexa Woo Builder

A complete WooCommerce visual builder for Elementor. Design product grids, carousels, categories, AJAX search & filtering, quick view, and a powerful product enquiry system — all from the Elementor editor, with no template editing required.

* **Version:** 1.0.0
* **Text Domain:** `stc-woo-builder`
* **Author:** Ganexa

---

## Requirements

| Software       | Minimum version |
|----------------|-----------------|
| WordPress      | 6.8             |
| WooCommerce    | 10.0            |
| Elementor Free | 3.5             |
| PHP            | 8.1             |
| MySQL          | 8.0             |

Elementor Pro is supported but **not** required. The plugin does **not** depend on Essential Addons, Premium Addons, Crocoblock, JetWooBuilder, ShopEngine, or any other third-party builder.

---

## Installation

### From the WordPress admin (recommended)

1. Build the ZIP (see **Packaging** below) or download `stc-woo-builder.zip`.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**.
3. Choose `stc-woo-builder.zip` and click **Install Now**.
4. Click **Activate**.
5. Ensure **WooCommerce** and **Elementor** are installed and active.

### Manual install (FTP)

1. Unzip `stc-woo-builder.zip`.
2. Upload the `stc-woo-builder` folder to `wp-content/plugins/`.
3. Activate **Ganexa Woo Builder** from the **Plugins** screen.

On activation the plugin creates the `wp_stc_enquiries` database table and seeds default settings.

---

## Getting started

1. Go to **Ganexa Woo Builder → Settings** to configure the enquiry email, popup text, theme colors and (optionally) SMTP.
2. Edit any page with **Elementor**.
3. In the widget panel, open the **Ganexa Woo Builder** category and drag in any widget.

---

## Widgets

| Widget | What it does |
|--------|--------------|
| **STC Product Grid** | Queryable product grid (latest, featured, best-selling, related, manual, by category/tag/brand/SKU/custom taxonomy). 8 layout presets, per-element show/hide, drag-to-reorder, responsive columns, pagination / load more / infinite scroll. |
| **STC Product Carousel** | Responsive Swiper carousel with autoplay, loop, arrows, dots, touch and RTL support. |
| **STC Product Categories** | Categories as grid, masonry or carousel, with category images and counts. |
| **STC Product Search** | AJAX live search across name, SKU, brand and category — no page reload. |
| **STC Product Filter** | AJAX filtering by category, brand, tags, custom taxonomy and price. Drives any Product Grid. |
| **STC Product Quick View** | AJAX popup preview with image, description, features and the enquiry button. |
| **STC Product Enquiry** | The “Enquire Now” button that replaces Add To Cart and opens the enquiry popup. |

---

## The enquiry system

* Clicking **Enquire Now** opens a popup capturing **Name** (required) and **Mobile Number** (required), plus optional email and message. Hidden fields carry the **product ID, name, SKU and URL**.
* Submissions are stored in `wp_stc_enquiries` and emailed to the admin (subject: `New Product Enquiry - {Product Name}`).
* Manage everything under **Ganexa Woo Builder → Product Enquiries**: search, filter by status, view detail, update status, delete, bulk delete and **export to CSV**.
* SMTP delivery is supported via the **Settings → SMTP** section.

---

## Performance & security

* Built for **10,000+ products**: lean `WP_Query` usage, AJAX pagination, native lazy-loaded images, and object-cache-friendly queries with no N+1 fan-out.
* All database access uses `$wpdb->prepare()` with placeholders.
* AJAX requests are nonce-verified; admin actions use capability checks (`manage_woocommerce`) and per-action nonces.
* Output is escaped; input is sanitized. A honeypot field guards the enquiry form against bots.
* HPOS (High-Performance Order Storage) compatible.

---

## Packaging (build the installable ZIP)

From the directory that contains the `stc-woo-builder` folder:

```bash
zip -r stc-woo-builder.zip stc-woo-builder \
  -x "*.DS_Store" -x "*/.git/*" -x "*/node_modules/*"
```

The resulting `stc-woo-builder.zip` is ready to upload via **Plugins → Add New → Upload Plugin**.

---

## Uninstall

By default, enquiry data is **kept** when the plugin is deleted (to prevent accidental loss). To remove the table and all options on delete, set the option `stcwb_delete_data_on_uninstall` to `yes`.

---

## File structure

```
stc-woo-builder/
├── stc-woo-builder.php          # Bootstrap, constants, autoloader
├── uninstall.php
├── README.md
├── assets/
│   ├── css/ (frontend.css, admin.css)
│   ├── js/  (frontend.js, admin.js)
│   └── images/
├── includes/
│   ├── core/         (Plugin, Activator, Settings, Helpers, Product_Query, Mailer)
│   ├── database/     (Schema, Enquiry_Repository)
│   ├── integrations/ (Elementor_Integration, Woo_Integration)
│   ├── widgets/      (Base_Widget + 7 widgets)
│   ├── templates/    (Card_Renderer)
│   ├── frontend/     (Assets, Frontend)
│   ├── ajax/         (Ajax_Handler)
│   └── admin/        (Admin, Enquiries_List_Table, views/)
└── languages/        (stc-woo-builder.pot)
```

---

## Changelog

### 1.1.0
* Renamed plugin to **Ganexa Woo Builder**.
* Fixed the enquiry popup close button overlapping the title.
* Added **Settings → Enquiry Form Fields**: custom labels, show/require Email & Message, GDPR consent checkbox, and a product-summary toggle.
* Security hardening: per-IP rate limiting, bot timing check, and stricter server-side validation.

### 1.0.0
* Initial release.
