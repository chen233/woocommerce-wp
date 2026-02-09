# WooCommerce Wishlist Export Plugin

This plugin adds export functionality to WPC Smart Wishlist plugin, allowing you to export wishlist products with product codes and names to CSV format.

## Features

- ✅ Export product codes (SKU)
- ✅ Export brand names (from attributes, taxonomies, or custom fields)
- ✅ Export product names
- ✅ Export template with empty Price, Note, and Inquiry Quantity columns for manual entry
- ✅ CSV export support
- ✅ Excel export with beautiful formatting and auto-width columns
- ✅ Responsive design for mobile devices
- ✅ Beautiful user interface

## Requirements

### Required Plugins
- WordPress 5.0+
- WooCommerce 3.0+
- WPC Smart Wishlist plugin

## Installation

### Basic Installation
1. Upload plugin folder to `/wp-content/plugins/` directory
2. Activate plugin in WordPress admin
3. Ensure WooCommerce and WPC Smart Wishlist plugins are installed and activated

### For Excel Export (Optional)
For enhanced Excel export with beautiful formatting, install PhpSpreadsheet:

1. Navigate to plugin directory:
   ```bash
   cd /wp-content/plugins/woo-wishlist-export/
   ```

2. Install dependencies using Composer:
   ```bash
   composer install
   ```

If PhpSpreadsheet is not available, the plugin will use HTML-based Excel export as fallback.

## Usage

1. Users visit wishlist page (usually `yoursite.com/?page_id=50&woosw_id=XXXXX`)
2. Export buttons will appear above the wishlist product list:
   - **Export CSV**: Generate CSV format file
   - **Export Excel**: Generate Excel format file with beautiful formatting
3. Click the button to download export file

## Export Content

The exported table contains the following columns:

| Column | Description |
|--------|-------------|
| Product Code | Product SKU, or "ID-ProductID" if no SKU |
| Brand Name | Product brand from attributes, taxonomies, or custom fields |
| Product Name | Product name |
| Price | Empty column for manual price entry |
| Note | Empty column for manual notes |
| Inquiry Quantity (Ctns) | Empty column for inquiry quantity in cartons |

## Technical Features

- Zero dependencies: Uses only PHP built-in functions
- Plug and play: No additional installation required
- Lightweight: Clean code, fast loading
- Compatibility: Works in any PHP environment

## Troubleshooting

### Export button not showing
1. Ensure WooCommerce and WPC Smart Wishlist plugins are activated
2. Ensure there are products in wishlist
3. Check browser console for JavaScript errors

### Downloaded file has garbled characters
- CSV files include UTF-8 BOM and should display correctly
- Recommend using Microsoft Excel or WPS Office to open

## Support

If you encounter issues, please check:
1. WordPress version 5.0+
2. WooCommerce version 3.0+
3. WPC Smart Wishlist plugin working properly
4. Browser console for JavaScript errors

## Changelog

### 1.0.0
- Initial release
- CSV export support
- Excel export support with beautiful formatting and auto-width columns
- Responsive design
- Multi-field export support including brand names
- Empty Price, Note, and Inquiry Quantity columns for manual entry

## License

This plugin is released under GPL v2 or later license.