# Hawassa Luxury Real Estate Portal
## Administrator & Managing Broker Operating Manual
**Document Version:** 2.0 (Production Release)  
**Effective Date:** November 29, 2026  
**Audience:** Managing Broker, Licensed Real Estate Agents, Compliance & Accounting Desk

---

## 1. Executive Summary & Portal Architecture

The Hawassa Luxury Real Estate web platform is an enterprise-grade digital brokerage portal built specifically for marketing and transacting prime real estate in Hawassa, Addis Ababa, and premier destinations across Ethiopia.

### Key Operational Capabilities
- **Verified Listing Registry:** Complete management of multi-unit estates, luxury villas, and high-rise condominiums with metric area measurements ($m^2$ / Kare) and authentic Ethiopian geographic coordinates.
- **Lead & Tour Management Desk:** Automated routing of buyer inquiries, scheduling of in-person and live virtual walkthroughs, and calendar invite dispatches.
- **Financial Escrow & Deposit Audit Desk:** Rigorous verification of incoming hold deposit wires (Commercial Bank of Ethiopia, Awash Bank, Dashen Bank, Telebirr) with bank deposit slip inspections.
- **Serialized Agreement Vouchers:** Generating printable luxury reservation receipts with unique verification QR codes.
- **Market Insights Publisher:** Full-featured editorial blog engine for distributing quarterly market reports and neighborhood investment guides.

---

## 2. Authentication & Security Best Practices

### Accessing the Control Center
- **Production URL:** `https://your-domain.com/pages/login.php` (or local: `http://localhost/realstate/pages/login.php`)
- **Role Permissions:**
  - `admin`: Full administrative control, user role management, system settings, escrow approvals, and full listing authority.
  - `agent`: Listing management for assigned inventory, assigned lead inquiries, and scheduled tour bookings.
  - `user`: Public buyer account with saved properties and reservation history.

### Password Security & Recovery
- Passwords must meet modern cryptographic complexity requirements.
- Forgotten passwords can be reset via the **Forgot Password** portal (`pages/forgot_password.php`), which delivers an HMAC-signed, single-use, 15-minute expiration link.
- Multi-factor session safety: All administrative logins enforce session regeneration and strict cookie isolation (`HttpOnly`, `SameSite=Lax`).

---

## 3. Managing Luxury Property Listings

### Creating or Editing a Listing (`admin/property_form.php`)
1. **Title & Identity:** Enter a distinct, prestigious property name (e.g., *Hawassa Lakefront Presidential Villa*, *Bole Medhanialem Sky Residence*). The portal generates search-engine-optimized URL slugs automatically.
2. **Pricing Engine:** Enter the authoritative acquisition price in **Ethiopian Birr (ETB)**. The portal dynamically calculates indicative diaspora foreign exchange conversions ($ USD) using the administrative reference rate configured in `.env`.
3. **Property Specifications:**
   - **Property Type:** Select Villa, Penthouse, Luxury Apartment, Waterfront Estate, or Commercial Compound.
   - **Transaction Class:** For Sale or For Rent.
   - **Living Area:** Enter dimensions in square feet; the portal automatically converts and displays **Square Meters ($m^2$ / Kare)** as the primary unit across all public cards and vouchers.
   - **Bedrooms & Bathrooms:** Enter exact room counts.
4. **Location & Coordinates:**
   - Select the target region (Hawassa, Addis Ababa, Bishoftu, Bahir Dar, Langano, Arba Minch).
   - Enter exact GPS latitude and longitude (e.g., `7.0542, 38.4682`) to anchor the property pin on the interactive Leaflet split-view search map.
5. **Multi-Photo Drag-and-Drop Gallery:**
   - Upload high-resolution JPEG, PNG, or WebP photographs.
   - Designate a **Cover Image** (primary thumbnail).
   - The server automatically optimizes image sizes, strips camera GPS metadata, and generates responsive sizes.

---

## 4. Financial Reservation & Escrow Audit Desk

To protect buyers and ensure legitimate property transactions, all property reservations undergo an escrow auditing workflow:

```mermaid
flowchart TD
    A["Buyer reserves listing (2% Hold Deposit)"] --> B{"Payment Gateway"}
    B -->|"Bank Wire Transfer"| C["Uploads CBE / Awash Deposit Slip"]
    B -->|"Chapa / Mobile Money"| D["Instant Webhook Settlement"]
    C --> E["Status: pending_verification"]
    E --> F["Admin Audits Slip & Bank Reference"]
    F -->|"Valid Wire Received"| G["Approve Reservation -> Status: confirmed"]
    F -->|"Invalid or Fraudulent"| H["Reject Reservation -> Property Auto-Restored to active"]
    G --> I["Buyer Downloads Serialized Agreement Voucher"]
```

### Auditing Bank Wire Deposit Slips (`admin/reservations.php`)
1. Navigate to **Reservations Desk** in the navigation menu.
2. Filter reservations by status: `Pending Verification`, `Confirmed`, `Cancelled`, or `Expired`.
3. Click **Inspect Slip** on any pending reservation to view the uploaded high-resolution bank receipt in the modal inspector.
4. Verify the following on the corporate bank statement:
   - Matching remitting account name or depositor reference.
   - Correct hold amount (strictly 2% of listing price + flat legal fee).
   - Verified deposit into official corporate escrow accounts (CBE, Awash, or Dashen).
5. **Approval Action:**
   - Click **Approve Reservation**. The property status transitions to `reserved` (locked against third-party buyers), and an automated confirmation notification is issued.
6. **Rejection Action:**
   - If the deposit slip is unverified, forged, or duplicate, click **Reject Reservation** and supply a brief justification.
   - The reservation status immediately flips to `cancelled`, and the property is atomically restored to `active` inventory.

---

## 5. Automated 48-Hour Reservation Expiry Protocol

- Reservations submitted via manual bank wire transfer remain in `pending_verification` status for up to 48 hours.
- The automated background engine (`scripts/expire_reservations.php`) automatically releases unverified reservations after 48 hours, returning the property to the public marketplace.

---

## 6. Leads, Client Inquiries & Tour Bookings

### Property Inquiry Follow-up
- All buyer inquiries submitted through property detail pages or contact forms are logged in the **Leads & Inquiries** console.
- Inquiries record the buyer's full name, telephone, diaspora residence country, preferred contact time, and specific property reference.
- Agents receive instant email dispatch containing buyer contact cards.

### Private Tour Scheduling
- Prospective buyers can book **In-Person Walkthroughs** or **Live Video Tours** (WhatsApp / Google Meet).
- Bookings automatically generate `.ics` calendar appointments dispatches.
- Agents can mark tour appointments as *Confirmed*, *Rescheduled*, or *Completed*.

---

## 7. Editorial Blog & Market Intelligence

- Publish quarterly market analyses, municipal zoning announcements, and neighborhood spotlights via `admin/blog.php`.
- Each article includes:
  - Featured cover image
  - Formatted luxury editorial copy
  - Category assignment (Market Report, Neighborhood Guide, Architecture & Design, Company News)
  - Automatic indexing into `sitemap.xml` for Google discovery.

---

*Manual maintained by Hawassa Luxury Real Estate PLC &bull; Technology & Legal Operations Desk.*
