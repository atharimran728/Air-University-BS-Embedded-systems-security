# PARFUMANTO — Entity-Relationship Diagram (`group6_store`)

```mermaid
erDiagram
    users ||--o{ orders : places
    users ||--o| password_recovery : has_recovery_code
    users ||--o{ wishlist : saves
    users ||--o{ reviews : writes
    categories ||--o{ products : contains
    products ||--o{ order_items : included_in
    products ||--o{ wishlist : wishlisted_in
    products ||--o{ reviews : receives
    orders ||--o{ order_items : contains
    orders ||--o{ order_tracking : tracks
    orders ||--o{ payments : has_payment

    users {
        int user_id PK
        varchar name
        varchar email UK
        varchar password
        varchar phone
        text address
        enum role
        datetime created_at
    }
    password_recovery {
        int user_id PK, FK
        char code_hash
        datetime created_at
    }
    categories {
        int category_id PK
        varchar name UK
    }
    products {
        int product_id PK
        varchar name
        varchar brand
        text description
        varchar fragrance_type
        text notes
        decimal price
        int stock
        varchar image
        int category_id FK
        tinyint featured
        datetime created_at
    }
    orders {
        int order_id PK
        int user_id FK
        datetime order_date
        decimal total_amount
        text address
        varchar payment_method
        varchar payment_status
        varchar status
    }
    order_items {
        int item_id PK
        int order_id FK
        int product_id FK
        int quantity
        decimal price
    }
    order_tracking {
        int tracking_id PK
        int order_id FK
        varchar status
        datetime updated_at
    }
    payments {
        int payment_id PK
        int order_id FK
        varchar method
        varchar receipt_image
        varchar status
        varchar reference
    }
    wishlist {
        int wishlist_id PK
        int user_id FK
        int product_id FK
        datetime added_at
    }
    reviews {
        int review_id PK
        int product_id FK
        int user_id FK
        int rating
        text comment
        datetime created_at
    }
    posts {
        int post_id PK
        varchar title
        text description
        varchar image
        datetime post_date
    }
    messages {
        int message_id PK
        varchar name
        varchar email
        varchar phone
        varchar subject
        text message
        datetime sent_at
    }
    newsletter {
        int subscriber_id PK
        varchar email UK
        datetime subscribed_at
    }
```

The SQL makes the pair `(user_id, product_id)` unique in `wishlist`. Successful checkout creates at least one order item, one initial tracking event and one payment record.
