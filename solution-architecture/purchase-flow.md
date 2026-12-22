# Purchase flow

Built, except the homepage. A purchase starts from the homepage or from search.

```mermaid
sequenceDiagram
    actor Buyer
    participant Web as React app
    participant API as Laravel API
    participant DB as PostgreSQL
    participant Pay as Simulated payment

    Buyer->>Web: Open a product from homepage or search
    Web->>API: Get product and offers
    API->>DB: Read product, offers and stock
    API-->>Web: Product and offers
    Buyer->>Web: Add an offer to the cart (kept in the browser)
    Buyer->>Web: Go to checkout
    opt Not signed in
        Buyer->>Web: Sign in or sign up
        Web->>API: Send sign-in details
        API-->>Web: Signed in
    end
    Web->>API: Create order
    API->>DB: In one transaction: lock free keys, reserve them, save order
    alt Not enough keys
        API-->>Web: Offer is out of stock
    else Keys reserved
        API-->>Web: Pending order, keys held for 10 minutes
        Buyer->>Web: Pay, choosing success or decline
        Web->>API: Pay order
        API->>DB: Check the reservation has not expired
        API->>Pay: Take payment with the chosen result
        alt Payment succeeds
            Pay-->>API: Paid
            API->>DB: Mark order paid and keys sold
            API-->>Web: Order with digital keys
            Web-->>Buyer: Show the keys
        else Payment fails
            Pay-->>API: Declined
            API->>DB: Release keys and mark order failed
            API-->>Web: Payment failed
        end
    end
```

- **Why lock the keys?** Two buyers may want the last key at the same moment. Locking the row means only one of them can reserve it. A checkout skips keys another one has locked (`SKIP LOCKED`) instead of waiting for them.
- **One pending order per account.** A new checkout releases the buyer's earlier unpaid order, so one account cannot hold all the stock.
- **Purchase limits.** At most 10 keys in an order and 20 paid keys per account in 24 hours.
- **An order can be paid once.** Paying locks the order and checks that its keys are still reserved for it.
- **Prices come from the database**, never from the browser, so a buyer cannot change them.
- **Reservations last 10 minutes**, so a buyer who leaves during payment does not hold a key forever. No background job is needed: the next purchase treats an expired reservation as free.
