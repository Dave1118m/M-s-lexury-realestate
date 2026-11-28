# Hawassa Luxury Real Estate Portal
## System Architecture & Technical Specifications
**Document Version:** 2.0 (Production Release)  
**Classification:** Technical Documentation & Architectural Blueprint  
**Author:** DeepMind Agent Engineering Team  
**Date:** November 29, 2026

---

## 1. Architectural Architecture Diagram

The system adheres to a modular, decoupled Multi-Tier Architecture optimized for low-latency web delivery, strict data consistency, and high availability.

```mermaid
flowchart TD
    subgraph Client_Tier["Client Presentation Tier"]
        UI_Home["Modern Luxury Landing Page"]
        UI_Search["Split-Map Search & Filter UI (Leaflet)"]
        UI_Detail["Interactive Property Detail (Carousel + Tours)"]
        UI_Admin["Admin & Agent Management Dashboard"]
        UI_Checkout["Reservation Checkout & Slip Uploader"]
    end

    subgraph Gateway_Tier["Routing & Security Gateway"]
        HTAccess[".htaccess / WAF Rules Engine"]
        CSRF_Shield["CSRF Verification Token Validator"]
        Auth_RBAC["Session & RBAC Authorization Controller"]
        Cache_Ctrl["Browser Cache & Header Optimizer"]
    end

    subgraph Service_Tier["Application & API Service Tier"]
        API_Search["api/search.php (Server Pagination & Bounding Box)"]
        API_Payment["api/process_payment.php (2% Hold Deposit)"]
        API_Chapa["api/webhook_chapa.php (HMAC Signature Verifier)"]
        API_Image["api/image.php (Direct ETag / 304 Streamer)"]
        API_Health["api/health.php (System Diagnostic & Latency Monitor)"]
        Cron_Engine["scripts/expire_reservations.php (48h Expiry)"]
        Backup_Engine["scripts/backup_database.php (7-Day Rolling Rotation)"]
    end

    subgraph Data_Tier["Persistence & Storage Tier"]
        MySQL_DB[("MySQL 8.0 Engine (InnoDB)")]
        Local_Media[("Encrypted Slip & Media Uploads Vault")]
        Backup_Vault[("Protected Compressed Backup Archive (.sql.gz)")]
    end

    Client_Tier --> Gateway_Tier
    Gateway_Tier --> Service_Tier
    Service_Tier --> Data_Tier
```

---

## 2. Database Schema & Entity Relationship Model

The database (`bhs_clone` / `hawassa_realestate`) is structured using normalized relational schemas under MySQL 8.0 InnoDB with foreign key integrity.

```mermaid
erDiagram
    USERS ||--o{ PROPERTIES : "lists / manages"
    USERS ||--o{ INQUIRIES : "assigned_to"
    USERS ||--o{ RESERVATIONS : "submits"
    CATEGORIES ||--o{ PROPERTIES : "categorizes"
    PROPERTIES ||--o{ PROPERTY_IMAGES : "has_many"
    PROPERTIES ||--o{ PROPERTY_FEATURES : "has_many"
    PROPERTIES ||--o{ INQUIRIES : "receives"
    PROPERTIES ||--o{ TOUR_SCHEDULES : "scheduled_for"
    PROPERTIES ||--o{ RESERVATIONS : "reserved_by"

    USERS {
        int id PK
        string name
        string email
        string password_hash
        enum role "admin, agent, user"
        string phone
        string avatar
        datetime created_at
    }

    PROPERTIES {
        int id PK
        string title
        string slug UK
        text description
        decimal price "ETB authoritative"
        enum type "sale, rent"
        string property_type "villa, penthouse, apartment, etc."
        int bedrooms
        decimal bathrooms
        decimal area_sqft "Converted to sqm on display"
        string address
        string city
        string state
        string zip
        decimal latitude
        decimal longitude
        int category_id FK
        int agent_id FK
        tinyint featured
        enum status "active, pending, reserved, sold"
        string image_main
        string virtual_tour_url
        string video_url
        string floor_plan_image
        datetime created_at
    }

    PROPERTY_IMAGES {
        int id PK
        int property_id FK
        string image_path
        string caption
        int sort_order
        tinyint is_primary
        timestamp created_at
    }

    PROPERTY_FEATURES {
        int id PK
        int property_id FK
        string feature_name
    }

    RESERVATIONS {
        int id PK
        int property_id FK
        int user_id FK
        decimal hold_deposit
        decimal balance_due
        decimal total_price
        enum payment_method "bank_wire, telebirr, chapa, card"
        string transaction_ref
        string deposit_slip_path
        enum status "pending_verification, confirmed, cancelled, expired"
        datetime expires_at "48h window"
        timestamp created_at
    }

    TOUR_SCHEDULES {
        int id PK
        int property_id FK
        int user_id FK
        int agent_id FK
        date tour_date
        string tour_time
        enum tour_type "in_person, video_tour"
        string client_name
        string client_email
        string client_phone
        enum status "pending, confirmed, cancelled, completed"
    }
```

---

## 3. Security Threat Model & Defense Mechanisms

| OWASP Threat Category | Vulnerability Surface | Defense Mechanism in Platform |
| :--- | :--- | :--- |
| **SQL Injection (SQLi)** | Search queries, form posts, authentication | 100% prepared parameterized PDO statements (`db()->prepare(...)`) throughout all public and admin endpoints. Emulated prepares disabled (`PDO::ATTR_EMULATE_PREPARES => false`). |
| **Cross-Site Request Forgery (CSRF)** | Financial checkouts, user role updates, property modifications | Cryptographic session tokens (`X-CSRF-Token` headers and hidden input tokens) verified via `includes/csrf.php`. |
| **Cross-Site Scripting (XSS)** | Public comments, inquiries, search query echoes | Strict `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` escaping on all frontend views and DOM-based escaping in JavaScript (`escapeHtml()`). |
| **Remote Code Execution (RCE)** | Bank deposit slip and photo uploads | Multi-layer file security: `finfo_file()` MIME validation (strictly `image/jpeg`, `image/png`, `image/webp`, `application/pdf`), randomized SHA-256 filenames, execution disabled in upload folders via Apache `.htaccess` (`Deny from all` on scripts). |
| **Price Tampering / Parameter Manipulation** | Client checkout deposit amounts | Client-submitted amounts are completely rejected. The server calculates the exact 2% hold deposit and flat fee from verified database records. |
| **OAuth CSRF** | Google login authorization flow | Cryptographically random `oauth_state` session tokens verified on callback. |

---

## 4. Dual-Currency Engine & Metric Area Formula

### Currency Conversion Formula
Prices are anchored exclusively in **Ethiopian Birr (ETB)** within the persistence layer.
Diaspora conversions to **United States Dollars (USD)** are computed at runtime:

$$\text{Price}_{\text{USD}} = \frac{\text{Price}_{\text{ETB}}}{\text{ExchangeRate}_{\text{ETB/USD}}}$$

Where $\text{ExchangeRate}_{\text{ETB/USD}}$ defaults to $125.0$ and is configurable via `.env`.

### Metric Area Calculation
In accordance with Ethiopian commercial standards, property area is expressed primarily in **Square Meters ($m^2$ / Kare)**:

$$\text{Area}_{m^2} = \text{round}(\text{Area}_{\text{sqft}} \times 0.092903)$$

---

## 5. REST API Catalog

### 1. `GET /api/search.php`
- **Parameters:** `keyword`, `city`, `type`, `category`, `min_price`, `max_price`, `min_area`, `max_area`, `bedrooms`, `bathrooms`, `features[]`, `page`, `limit`, `sort`, `north`, `south`, `east`, `west`.
- **Response:**
  ```json
  {
    "page": 1,
    "limit": 12,
    "total_records": 23,
    "total_pages": 2,
    "properties": [...]
  }
  ```

### 2. `POST /api/process_payment.php`
- **Headers:** `X-CSRF-Token: <token>`
- **Payload:** Multipart form data (`property_id`, `payment_method`, `transaction_ref`, `deposit_slip` file).
- **Response:**
  ```json
  {
    "success": true,
    "reservation_id": 48,
    "status": "pending_verification",
    "receipt_url": "http://.../pages/receipt.php?reservation_id=48"
  }
  ```

### 3. `GET /api/health.php`
- **Response:** Subsystem status, database latency, disk space percentage, and fresh backup verification.

---

*Architectural documentation finalized & verified.*
