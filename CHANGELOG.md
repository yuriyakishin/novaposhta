# Changelog

## [2.0.5]

### Fixed
- Storefronts that store the choice first (GraphQL, REST): after the customer changed the address city, picking the
  shipping method restored the old city and point, and an order could be placed with the new city and the old point.
  Both now ask the customer to choose the delivery again.

## [2.0.4]

### Changed
- Quick-pick cities on the checkout are small dotted links instead of buttons.
- Checkout rate requests wait at most 1 s for a connection to Nova Poshta and retry once at once, instead of
  waiting 3 s and showing the fallback price; the whole answer is awaited at most 3 s instead of 5 s.
- Requires `yu-dev/nova-poshta-api` 1.0.2, which sends all requests of a page over one connection.

## [2.0.3]

### Added
- Ukrainian names of Ukraine's regions for the uk_UA locale (Magento ships them in English only).

## [2.0.2]

### Changed
- "Quick-Pick Cities" setting lists towns only, without villages and other settlements.

### Fixed
- City names that already include the region no longer show it twice in the settings.

## [2.0.1]

### Added
- Nova Poshta block on the admin shipment page: the shipment's waybills with print, status update and delete.

### Changed
- The Nova Poshta block on the admin order page is shown first, above "Order & Account Information".

## [2.0.0]

Rewrite of the module for Magento 2.4.6+ and PHP 8.1+. See UPGRADE.md.

### Added
- Parcel locker delivery method.
- Local directory of cities and points with a nightly import, its status and an "Update now" button in the settings.
- Rate rules per method: free shipping from an amount, fixed price, Nova Poshta tariff, fallback price; estimated delivery date.
- Checkout with city, point and street suggestions and quick city buttons; points the parcel does not fit are hidden.
- "Cash on Delivery (Nova Poshta)" payment method: the delivery is paid to Nova Poshta on pickup.
- Waybills from the admin (single and mass), shipment with the tracking number, waybill and label printing, deletion.
- Tracking by cron, order comment on delivery, status in the customer account, `yu_novaposhta_tracking_status_changed` event.
- REST for the customer's choice and the choice in orders; GraphQL in the separate package `yu-dev/module-nova-poshta-graph-ql`.
- Ukrainian and Russian translations.

### Changed
- Package name `yu-dev/module-nova-poshta`; Nova Poshta API calls go through the `yu-dev/nova-poshta-api` library.
- The API key is stored encrypted.
- City and point names follow the store locale, with a setting to force Ukrainian or Russian.

### Removed
- 1.x tables, `quote_address` columns and REST routes, see UPGRADE.md.
