# GateMart — Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    ORDERS ||--|{ ORDER_ITEMS : contains
    CATEGORIES ||--o{ PRODUCTS : groups
    PRODUCTS ||--o{ ORDER_ITEMS : "appears in"

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role "resident | admin"
        varchar unit_number
        varchar phone
        timestamp created_at
    }

    CATEGORIES {
        int id PK
        varchar name
        varchar slug UK
    }

    PRODUCTS {
        int id PK
        int category_id FK
        varchar name
        text description
        decimal price
        int stock_qty
        varchar image_filename
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }

    ORDERS {
        int id PK
        int user_id FK
        enum status "pending | confirmed | packed | out_for_delivery | delivered | cancelled"
        varchar delivery_unit
        varchar delivery_notes
        decimal total_amount
        timestamp created_at
        timestamp updated_at
    }

    ORDER_ITEMS {
        int id PK
        int order_id FK
        int product_id FK
        int quantity
        decimal unit_price "price snapshot at purchase"
        decimal line_total
    }
```

**Relationships**

| Relationship | Cardinality | Meaning |
|---|---|---|
| users → orders | 1 to many | a resident places many orders; every order has one owner |
| orders → order_items | 1 to many | an order holds one line per product |
| categories → products | 1 to many | each product belongs to one category |
| products → order_items | 1 to many | a product can appear in many orders; `unit_price` is snapshotted so later price changes never alter past orders |
