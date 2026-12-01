# AIS Professional Upgrade V2

This pass continues from the professional AIS build and applies the latest UI direction requested for the final-year-project/client-ready version.

## Sidebar / Management
- Moved **Agents** from MAIN into the **MANAGEMENT** section for Admin.
- Moved **Agents** into a MANAGEMENT section for Staff as well.
- Added individual colour-coded icon tiles to sidebar navigation items, inspired by the approved dashboard mockup.
- Preserved all existing route names, permissions, session/auth behaviour and active-route highlighting.
- Kept the responsive desktop collapse and mobile drawer behaviour.

## Products
The product experience now combines the operational AIS product management features with the visual catalogue direction from the supplied `ImperiaAsia_v1_LiquidGlass_PREMIUM_v3_STABLE` reference.

- Redesigned Admin/Staff Products as premium poster-style catalogue cards.
- Preserved live AIS fields: SKU, product name, category, price, stock, status, image, description, edit and delete.
- Added catalogue summary cards: total products, active products, low-stock products and total inventory value.
- Added category filtering in addition to search and status filtering.
- Redesigned the Agent product catalogue to use the same visual language while preserving favourites, cart quantity and Add to Cart flow.
- Redesigned Add/Edit Product with a live catalogue-card preview while preserving the existing database model and upload validation.
- No product prices or stock quantities from the website reference were invented or imported; AIS remains the source of truth for operational inventory data.

## Deployment note
Before client deployment, verify product descriptions, prices, stock, images, approved marketing copy and user accounts with the client. Run final browser testing on the actual Laragon/production PHP environment.
