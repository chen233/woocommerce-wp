# Installation Guide

## Quick Installation

1. Activate `woo-wishlist-export.php` file
2. Ensure WooCommerce and WPC Smart Wishlist plugins are installed
3. Visit wishlist page to see export button

## Usage

1. Visit wishlist page: `http://localhost:8080/?page_id=50&woosw_id=XHUPNB`
2. Export button will appear above product list
3. Click button to download file

## Export Format

- **CSV Format**: Best compatibility, can be opened by all spreadsheet software
- **Excel Format**: Native Excel format with beautiful formatting, auto-width columns, and styled headers

## Export Content

- Product Code (SKU)
- Brand Name (from attributes, taxonomies, or custom fields)
- Product Name
- Price (empty column for manual entry)
- Note (empty column for manual notes)
- Inquiry Quantity (Ctns) (empty column for quantity in cartons)

## Technical Features

- Zero dependencies: Uses only PHP built-in functions
- Plug and play: No additional installation required
- Lightweight: Clean code, fast loading
- Compatibility: Works in any PHP environment