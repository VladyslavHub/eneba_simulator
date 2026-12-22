# Data model

Planned, except `USER`, which already exists. Only the important fields are shown.

```mermaid
erDiagram
    PRODUCT ||--o{ OFFER : "is sold through"
    SELLER ||--o{ OFFER : makes
    OFFER ||--o{ DIGITAL_KEY : "has in stock"
    USER ||--o{ ORDER : places
    ORDER ||--|{ ORDER_ITEM : contains
    OFFER ||--o{ ORDER_ITEM : "is bought as"
    ORDER_ITEM |o--o{ DIGITAL_KEY : delivers

    USER {
        string name
        string email
        string password
    }
    PRODUCT {
        string name
        string platform
        string region
        string genre
        string cover_image
        string description
    }
    SELLER {
        string name
        decimal rating
    }
    OFFER {
        int price_cents
        int old_price_cents "set for deals"
    }
    DIGITAL_KEY {
        string code
        string status "free, reserved or sold"
        datetime reserved_until
    }
    ORDER {
        string status "pending, paid or failed"
        int total_cents
    }
    ORDER_ITEM {
        int quantity
        int price_cents "price when bought"
    }
    HOMEPAGE_BLOCK {
        string type "banner, best sellers or deals"
        string title
        int position
        string banner_content "banner only"
    }
```

- **An offer connects a product and a seller.** This is what lets a buyer compare several sellers on one product page.
- **Stock is the number of free keys**, so there is no separate counter that could become wrong.
- **An order item keeps the price paid**, so later price changes do not alter old orders.
- **A reservation expires by time.** A reserved key whose `reserved_until` has passed counts as free.
- **Prices are stored in cents** to avoid rounding errors.
