# Woo WhatsApp Order Recovery

## Problem

Many shoppers do not trust card checkout, or want to ask about delivery first. They abandon the cart and the store loses the sale.

## Why existing plugins are not enough

WhatsApp plugins often need the paid WhatsApp Business API and send automated messages that can feel like spam. This plugin needs no API. The shopper taps the button and sends their own cart, so consent is clear and cost is zero.

## Features

- Button on cart and checkout pages, plus shortcode [whatsapp_order_button]
- Message includes items, quantities, line totals and cart total
- Store number and button text configurable
- Uses wa.me link, no API key, no monthly fee
- Settings page with capability check, nonce, sanitization and escaping
- Activation defaults and uninstall cleanup

## Install

1. Copy this folder into `wp-content/plugins/`.
2. Activate it in WordPress admin.
3. Open its settings page under WooCommerce (or Tools for the update checker) and configure it.

Requires WordPress 6.0+ and PHP 7.4+. WooCommerce plugins require WooCommerce 7.0+.

## Interview answer

Why WhatsApp instead of email recovery? In Pakistan and similar markets, WhatsApp reply rate is far higher than email, and the customer starts the chat, so it is not spam.

## Status

Smoke tested locally on 30 Dec 2026: PHP 8.3, WordPress 7.2, WooCommerce 11.4.2, SQLite database. Plugin activated cleanly, admin page rendered, and core hook tests passed (29 checks across the five plugins). Not yet tested on a live production store. No client names, results or metrics are claimed. This is original portfolio code by Muhammad Ibrahim.
