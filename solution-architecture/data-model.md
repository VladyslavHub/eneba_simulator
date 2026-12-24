# Data model

Built: the tables and seed data exist. Only the important fields are shown.

```mermaid
erDiagram
    PRODUCT ||--o{ OFFER : "is sold through"
    SELLER ||--o{ OFFER : makes
    OFFER ||--o{ DIGITAL_KEY : "has in stock"
    USER ||--o{ ORDER : places
    ORDER ||--|{ ORDER_ITEM : contains
    OFFER ||--o{ ORDER_ITEM : "is bought as"
    ORDER_ITEM |o--o{ DIGITAL_KEY : delivers
    USER ||--o{ WISHLIST_ITEM : saves
    PRODUCT ||--o{ WISHLIST_ITEM : "is saved as"
    USER ||--o{ PRODUCT_VOTE : casts
    PRODUCT ||--o{ PRODUCT_VOTE : receives

    USER {
        string name
        string email
        string password
        datetime email_verified_at "null until verified"
        int balance_cents "demo money, never negative"
    }
    PRODUCT {
        string name
        string slug UK "used in the page address"
        string platform
        string region
        string category "game, gift card, software or subscription"
        string genre "games only"
        string developer "games only"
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
        string code UK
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
    PRODUCT_VOTE {
        boolean is_like "false means dislike"
    }
    HOMEPAGE_BLOCK {
        string type "banner, genres, best_sellers or deals"
        string title
        int position
        string banner_content "banner only"
    }
```

- **An offer connects a product and a seller.** This is what lets a buyer compare several sellers on one product page.
- **A key points to the order item** that reserved or bought it. A free key points to none, and the database enforces this.
- **A user has at most one wishlist entry and one vote per product.** Unique constraints enforce this, even for parallel requests.
- **Stock is the number of free keys**, so there is no separate counter that could become wrong.
- **An order item keeps the price paid**, so later price changes do not alter old orders.
- **A reservation expires by time.** A reserved key whose `reserved_until` has passed counts as free.
- **Prices are stored in cents** to avoid rounding errors.
