# Flexicell Database ER Diagram

> Visual image: `docs/flexicell-database-er-diagram.png` (copy from generated assets if needed)

## Core business flow

```mermaid
erDiagram
    suppliers ||--o{ supplier_purchases : places
    users ||--o{ supplier_purchases : records
    supplier_purchases ||--|{ supplier_purchase_items : contains
    supplier_purchase_items }o--|| product_variants : orders

    brands ||--o{ phone_models : has
    categories ||--o{ phone_models : classifies
    phone_models ||--o{ products : lists
    products ||--|{ product_variants : has
    ram_options ||--o{ product_variants : ""
    storage_options ||--o{ product_variants : ""
    color_options ||--o{ product_variants : ""

    product_variants ||--o{ devices : stock
    supplier_purchases ||--o{ devices : sources
    supplier_purchase_items ||--o{ devices : line
    second_phone_purchases ||--o{ devices : trade_in
    warranties ||--o{ devices : ""

    customers ||--o{ orders : buys
    users ||--o{ orders : sells
    orders ||--|{ order_items : contains
    order_items }o--|| product_variants : ""
    order_items }o--o| devices : serial
    orders ||--o{ payments : ""
    orders ||--o| installments : ""
    installment_rates ||--o{ installments : ""
    installments ||--o{ installment_payments : ""

    orders ||--o{ order_trade_ins : ""
    order_trade_ins }o--|| second_phone_purchases : credits

    customers ||--o{ warranty_details : ""
    devices ||--o{ warranty_details : ""
    warranties ||--o{ warranty_details : ""

    suppliers {
        bigint id PK
        string company_name
        decimal debt_total
    }

    supplier_purchases {
        bigint id PK
        bigint supplier_id FK
        ulid user_id FK
        string invoice_number UK
        decimal grand_total
        decimal credit_amount
        tinyint status
        datetime purchase_at
        timestamp received_at
    }

    supplier_purchase_items {
        bigint id PK
        bigint purchase_id FK
        bigint product_variant_id FK
        int quantity
        int received_quantity
        decimal unit_cost
    }

    phone_models {
        bigint id PK
        bigint brand_id FK
        bigint category_id FK
        string model_name
    }

    products {
        bigint id PK
        bigint phone_model_id FK
        string product_type
    }

    product_variants {
        bigint id PK
        bigint product_id FK
        bigint ram_option_id FK
        bigint storage_option_id FK
        bigint color_option_id FK
        int stock
        decimal price
    }

    devices {
        bigint id PK
        bigint product_variant_id FK
        bigint supplier_purchase_id FK
        bigint supplier_purchase_item_id FK
        bigint order_id FK
        bigint second_purchase_id FK
        string imei UK
        string status
        decimal purchase_price
        decimal selling_price
    }

    customers {
        bigint id PK
        ulid user_id FK
        string name
        string phone
    }

    orders {
        bigint id PK
        ulid user_id FK
        bigint customer_id FK
        decimal grand_total
        string order_status
        datetime order_date
    }

    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_variant_id FK
        bigint device_id FK
        int quantity
        decimal unit_price
    }

    second_phone_purchases {
        bigint id PK
        ulid user_id FK
        bigint phone_model_id FK
        string imei UK
        decimal buy_price
    }
```

## Auth & CMS (simplified)

- `users` (ULID PK) → `roles`, Spatie `permissions` / `model_has_roles`
- `blogs` → `blog_contents` → `blog_images`
- Legacy / unused in main flow: `trade_ins`, `tradein_estimations`
