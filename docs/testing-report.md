# TZEET COLLECTION – Inventory Module Testing Report

## 1. Introduction
This document records the functional tests conducted on the custom TZEET Inventory Manager WordPress plugin.

## 2. Testing Environment
- Platform: WordPress
- Database: MySQL
- Programming language: PHP
- Environment: TZEET COLLECTION staging website

## 3. Test Cases

| Test | Expected Result |
|---|---|
| Open inventory dashboard | Inventory page loads |
| Add a product | Product is saved |
| Select a product category | Correct category is associated |
| Enter product price and quantity | Values are stored |
| Edit a product | Updated information is displayed |
| Delete a product | Product is removed |
| Set stock to zero | Out-of-stock status is displayed |
| Check low-stock quantity | Low-stock status is displayed |

## 4. Security Checks
The plugin includes administrator permission checks, nonce verification, input validation and prepared database queries.

## 5. Conclusion
The inventory module was activated and tested on the staging website. The tests covered product creation, editing, deletion, category association and stock monitoring.
