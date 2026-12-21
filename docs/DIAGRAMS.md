# StockFlow diagrams

## 1. Business data and API credentials

Selected columns only. The token owner is polymorphic. The two party keys are nullable in the schema, with supplier required for purchases and customer optional for sales.

```mermaid
erDiagram
    categories ||--o{ products : groups
    users ||--o{ inventory_transactions : posts
    users ||..o{ personal_access_tokens : owns
    suppliers o|--o{ inventory_transactions : supplies
    customers o|--o{ inventory_transactions : buys
    inventory_transactions ||--|{ stock_movements : contains
    products ||--o{ stock_movements : changes
    products {
        bigint id PK
        bigint category_id FK
        string sku UK
        decimal sale_price
        int stock
        int reorder_point
    }
    inventory_transactions {
        bigint id PK
        bigint user_id FK
        bigint supplier_id FK
        bigint customer_id FK
        string type
        string request_key
        string request_hash
        date document_date
        datetime posted_at
        decimal total
    }
    stock_movements {
        bigint id PK
        bigint inventory_transaction_id FK
        bigint product_id FK
        string sku
        string product_name
        decimal unit_price
        int quantity_delta
        int balance_before
        int balance_after
    }
```

## 2. Application

```mermaid
flowchart LR
    Browser[Blade and Alpine.js] --> Web[Web routes and session middleware]
    Web --> Controllers[Controllers and policy checks]
    Controllers -->|post| InventoryService
    Controllers -->|HTML and CSV queries| ReportService
    Controllers -->|dashboard and lists| DB[(MySQL)]
    InventoryService --> DB
    ReportService --> DB
    Client[Bearer client] --> API[Sanctum and InventoryRequest]
    API --> InventoryController --> DB
    InventoryController --> Resources[API Resources] --> Client
```

## 3. Receiving

```mermaid
flowchart TD
    A[PurchaseController and StorePurchaseRequest] --> B[InventoryService validates Admin and normalizes costs]
    B --> C[Begin transaction and lock actor. Recheck permission]
    C --> D{Existing key for actor?}
    D -->|same hash| E[Return existing receipt]
    D -->|different hash| F[Abort with 409]
    D -->|new| G[Lock active supplier and products by ascending ID]
    G --> H[Check total in paise and insert header]
    H --> I[Check stock cap and add units per line. Save positive movements]
    I --> J[Commit and return receipt]
    G -->|invalid| K[Roll back]
    H -->|overflow| K
    I -->|failure| K
```

## 4. Selling

```mermaid
flowchart TD
    A[SaleController and StoreSaleRequest] --> B[InventoryService normalizes distinct lines]
    B --> C[Begin transaction. Lock actor and recheck sale access]
    C --> D{Existing key for actor?}
    D -->|same hash| E[Return existing receipt]
    D -->|different hash| F[Abort with 409]
    D -->|new| G[Lock named customer if supplied. Lock products by ascending ID]
    G --> H[Compare quotes with locked prices and compute paise total]
    H --> I[Insert header and check each remaining balance]
    I -->|sufficient| J[Deduct units and save negative movements]
    J --> K[Commit all lines]
    G -->|archived| L[Roll back entire sale]
    H -->|stale or overflow| L
    I -->|shortfall| L
    J -->|failure| L
```

## 5. Two different actors selling the final unit

```mermaid
sequenceDiagram
    participant A as Sale A
    participant DB as MySQL InnoDB
    participant B as Sale B
    A->>DB: Lock product for update
    DB-->>A: Stock 1
    B->>DB: Request lock on same product
    Note over B,DB: Second locking read waits
    A->>DB: Save header, balance 0 and delta -1
    A->>DB: Commit and release lock
    DB-->>B: Stock 0
    B->>DB: Roll back on insufficient stock
```

## 6. Access controls

```mermaid
flowchart TD
    Web[Web request] --> Demo{Public demo enabled?}
    Demo -->|yes| Read[Allowlisted pages and login or logout only. Require demo Staff for workspace]
    Read --> Session
    Demo -->|no| Session[Session authentication and active account]
    Session --> Policy[Route and controller permissions]
    Policy --> Views[Authorized views and actions]
    Policy -->|private workspace| Token[Current password and allowed read abilities]
    Token --> PAT[30-day Sanctum token]
    API[API request] --> Public{Public demo enabled?}
    Public -->|yes| Deny[Forbidden]
    Public -->|no| Auth[Sanctum bearer authentication]
    PAT -.-> Auth
    Auth --> Rate[60 requests per minute per user]
    Rate --> Check[Active account, role, token ability and policy]
    Check -->|allowed| JSON[Validated request and explicit resource fields]
    Check -->|denied| Deny
```
