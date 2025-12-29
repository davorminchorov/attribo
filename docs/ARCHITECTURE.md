# Architecture Documentation

## Overview

Attribo is a Laravel application implementing **Domain-Driven Design (DDD)** principles with a focus on:
- Bounded contexts for separation of concerns
- CQRS (Command Query Responsibility Segregation)
- Event-driven architecture
- Rich domain models with aggregates and value objects
- Vertical slice architecture for context autonomy

## Table of Contents

1. [Bounded Contexts](#bounded-contexts)
2. [Architectural Patterns](#architectural-patterns)
3. [Domain Model](#domain-model)
4. [Event-Driven Architecture](#event-driven-architecture)
5. [Infrastructure](#infrastructure)
6. [Folder Structure](#folder-structure)
7. [Design Decisions](#design-decisions)

---

## Bounded Contexts

The application is organized into **5 primary bounded contexts**:

### 1. Attribution (Core Domain)
**Location**: `/Attribution`

**Responsibility**: Manages the attribution of orders to affiliates via promo codes.

**Components**:
- **Aggregates**: `Integration\Order` (aggregate root)
- **Entities**: `OrderAttribution`, `PromoCode`, `Affiliate`
- **Commands**: `AttributeOrderCommand`, `ManuallyAttributeOrderCommand`
- **Command Handlers**: `AttributeOrderHandler`, `ManuallyAttributeOrderHandler`
- **Events**: `OrderAttributed`
- **Listeners**: `AttributeOrderOnIngestion`
- **Enums**: `AttributionMethod` (PromoCode, Manual)

**Business Rules**:
- Orders can be attributed via promo code or manually
- Only unattributed orders can be attributed
- Attribution creates an immutable record linking order to affiliate

---

### 2. Commission (Core Domain)
**Location**: `/Commission`

**Responsibility**: Calculates and records commission earnings and adjustments for affiliates.

**Components**:
- **Aggregates**: `Integration\Order`, `CommissionEntry`
- **Entities**: `CommissionEntry`, `Order`, `Affiliate`
- **Value Objects**:
  - `Money` - Immutable monetary amounts with business rules
  - `CommissionRate` - Encapsulates commission calculation logic
- **Commands**: `RecordCommissionCommand`, `RecordRefundAdjustmentCommand`
- **Command Handlers**: `RecordCommissionHandler`, `RecordRefundAdjustmentHandler`
- **Events**: `CommissionRecorded`
- **Listeners**: `RecordCommissionOnAttribution`, `AdjustCommissionOnRefund`
- **Enums**: `CommissionType` (PercentNet, FixedPerOrder)

**Business Rules**:
- Commission calculated based on affiliate contract rate
- Refunds create negative adjustment entries
- Commission is proportionally reduced for partial refunds
- All amounts must be non-negative (enforced by `Money` value object)

---

### 3. Integration (Supporting Domain)
**Location**: `/Integration`

**Responsibility**: Handles external system integration for order ingestion, refunds, and promo code validation.

**Subdomains**:
- **OrderIngestion** - Ingesting orders from external systems (e.g., Shopify)
- **RefundProcessing** - Processing refund events
- **PromoCodeValidation** - Validating promo codes for external systems

**Components**:
- **Aggregates**: `Order` (main aggregate root with extensive business methods)
- **Value Objects**:
  - `OrderTotals` - Order financial data with validation
  - `Money` - Monetary amounts
- **Commands**: `IngestOrderCommand`, `ProcessRefundCommand`
- **Command Handlers**: `IngestOrderHandler`, `ProcessRefundHandler`
- **Events**: `OrderIngested`, `OrderRefunded`, `OrderMarkedForReview`
- **Enums**: `OrderStatus`, `AttributionStatus`

**Business Rules**:
- Orders are idempotent (duplicate external IDs rejected)
- Order totals must be mathematically valid
- Invalid totals trigger "needs review" flag
- Refunds can only be processed for ingested orders

---

### 4. MerchantPortal (Application Layer)
**Location**: `/MerchantPortal`

**Responsibility**: Merchant-facing features and administration interfaces.

**Subdomains**:
- **ContractConfiguration** - Managing affiliate contracts
- **PromoCodeManagement** - CRUD operations for promo codes
- **Reporting** - Analytics, metrics, and data exports
- **NeedsReviewQueue** - Orders requiring manual review
- **UnattributedOrdersQueue** - Managing unattributed orders

**Components**:
- **Entities**: `AffiliateContract`, `Affiliate`, `PromoCode`
- **Value Objects**:
  - `DateRange` - Contract validity periods
  - `Money` - Context-specific money handling
- **Queries**:
  - `GetWorkspaceSummaryQuery`
  - `GetAffiliateMetricsQuery`
  - `GetPromoCodeMetricsQuery`
  - `ExportCommissionsQuery`
  - `GetNeedsReviewOrdersQuery`
  - `GetUnattributedOrdersQuery`
- **Query Handlers**: Corresponding handlers for each query
- **Controllers**: HTTP controllers for each subdomain
- **Form Requests**: Validation for contract and promo code operations

**Business Rules**:
- Contracts have validity date ranges
- Commission rates defined per contract
- Metrics aggregated by date ranges and affiliates

---

### 5. AffiliatePortal (Application Layer)
**Location**: `/AffiliatePortal`

**Responsibility**: Affiliate-facing features for viewing earnings and promo codes.

**Subdomains**:
- **Dashboard** - Affiliate dashboard overview
- **OrdersEarnings** - Viewing orders and commission earnings
- **MyCodes** - Viewing assigned promo codes

**Components**:
- **Entities**: Context-specific views of `Affiliate`, `Order`, `CommissionEntry`
- **Controllers**: Read-only HTTP controllers
- **Queries**: Affiliate-scoped data queries

---

## Architectural Patterns

### 1. CQRS (Command Query Responsibility Segregation)

**Write Side** - Commands modify state:
```
Command → CommandBus → CommandHandler → Aggregate → Domain Events
```

**Read Side** - Queries retrieve data:
```
Query → QueryBus → QueryHandler → Database/Projections → DTO
```

**Commands**:
- `AttributeOrderCommand`
- `ManuallyAttributeOrderCommand`
- `RecordCommissionCommand`
- `RecordRefundAdjustmentCommand`
- `IngestOrderCommand`
- `ProcessRefundCommand`

**Queries**:
- `GetWorkspaceSummaryQuery`
- `GetAffiliateMetricsQuery`
- `GetPromoCodeMetricsQuery`
- `ExportCommissionsQuery`
- `GetNeedsReviewOrdersQuery`
- `GetUnattributedOrdersQuery`

**Infrastructure**:
- `CommandBus` interface → `LaravelCommandBus` implementation
- `QueryBus` interface → `LaravelQueryBus` implementation
- Registered in `AppServiceProvider`

---

### 2. Command Handler Pattern

All command handlers follow a consistent structure:

```php
class ExampleCommandHandler
{
    public function __construct(
        private readonly SomeRepository $repository
    ) {}

    public function handle(ExampleCommand $command): void
    {
        // 1. Idempotency check (handler responsibility)
        if ($this->alreadyProcessed($command)) {
            return;
        }

        // 2. Load aggregate (handler responsibility - infrastructure concern)
        $aggregate = $this->repository->find($command->id);

        // 3. Execute business logic (aggregate responsibility)
        $aggregate->performBusinessOperation($command->data);

        // 4. Persist aggregate
        $this->repository->save($aggregate);

        // 5. Dispatch domain events (handler responsibility)
        $this->dispatchEvents($aggregate);
    }
}
```

**Responsibilities**:
- **Handler**: Orchestration, idempotency, infrastructure, event dispatching
- **Aggregate**: Business logic, invariant enforcement, event recording

---

### 3. Event-Driven Architecture

Cross-context communication happens exclusively through domain events:

```
Integration Context              Attribution Context          Commission Context
     |                                  |                            |
OrderIngested Event ─────────────────► Listener ───────────────────►│
                                        ├─ Dispatch Command          │
                                        ├─ Execute Handler           │
                                        └─ OrderAttributed Event ────┤
                                                                     │
                                                      Listener ◄─────┘
                                                      ├─ Dispatch Command
                                                      ├─ Execute Handler
                                                      └─ CommissionRecorded Event
```

**Key Characteristics**:
- Events are immutable records of what happened
- Listeners are asynchronous (queued)
- Events dispatched after database transaction commits
- Each context can react independently

---

### 4. Vertical Slice Architecture

Each bounded context has its own model classes, even when mapping to the same database table:

```
Integration/Models/Order.php        ← Aggregate root with business methods
Commission/Models/Order.php         ← Minimal projection for commission queries
MerchantPortal/Models/Order.php     ← Projection for merchant views
AffiliatePortal/Models/Order.php    ← Projection for affiliate views
```

**Benefits**:
- Context autonomy - each context loads only needed relationships
- Clear boundaries - prevents tight coupling
- Independent evolution - contexts can change separately

**Trade-offs**:
- Model duplication across contexts
- Need for careful management of shared factories/migrations
- Potential confusion about which model to use

---

## Domain Model

### Primary Aggregate Root: `Integration\Order`

The `Order` aggregate is the main aggregate root with extensive business logic:

**Business Methods**:
```php
class Order extends Model
{
    use RecordsEvents;

    // Attribution
    public function canBeAttributed(): bool
    public function attributeToAffiliate(Affiliate $affiliate, PromoCode $promoCode): void
    public function manuallyAttributeToAffiliate(Affiliate $affiliate, User $user): void

    // Commission
    public function recordCommission(Money $amount, CommissionType $type, ?AffiliateContract $contract): void

    // Integration
    public function ingest(array $data): void
    public function refund(Money $refundAmount): void
    public function markAsNeedsReview(string $reason): void

    // Value Object
    public function getTotals(): OrderTotals
}
```

**Invariants Enforced**:
- Only unattributed orders can be attributed
- Orders must have valid totals
- Status transitions follow defined rules

---

### Secondary Aggregate: `CommissionEntry`

**Business Methods**:
```php
class CommissionEntry extends Model
{
    use RecordsEvents;

    public static function createRefundAdjustment(
        Order $order,
        Money $refundAmount,
        CommissionEntry $originalEntry
    ): self
}
```

**Invariants**:
- Refund adjustments are proportional to original commission
- All entries are immutable once created

---

### Value Objects

#### `Money`
Immutable monetary value with multi-currency support and business rules:

```php
final readonly class Money
{
    public static function fromMinorUnits(int $minorUnits, Currency $currency): self
    public function toMinorUnits(): int
    public function currency(): Currency
    public function add(Money $other): self
    public function subtract(Money $other): self
    public function multiply(float $multiplier): self
    public function percentage(float $percentage): self
    public function equals(Money $other): bool
    public function isGreaterThan(Money $other): bool
}
```

**Invariants**:
- Amounts must be non-negative
- All operations return new instances (immutability)
- Currency is required and immutable
- Arithmetic operations validate same currency (throws `CurrencyMismatchException` for cross-currency operations)

**Multi-Currency Support**:
- Amounts stored in minor units (cents/denari) for precision
- Currency enum supports MKD, USD, EUR
- No automatic currency conversion (track-only approach)
- Reporting aggregations grouped by currency

#### `OrderTotals`
Order financial data with validation:

```php
final readonly class OrderTotals
{
    public function __construct(
        public Money $subtotal,
        public Money $discount,
        public Money $tax,
        public Money $shipping,
        public Money $total,
    ) {}

    public function needsReview(): bool
    public function getNetAmount(): Money
    public function currency(): Currency
}
```

**Invariants**:
- Total must equal subtotal - discount + tax + shipping
- Invalid totals flagged for review
- All five Money amounts must have the same currency (throws `MixedCurrencyException` otherwise)

#### `CommissionRate`
Commission calculation logic:

```php
final readonly class CommissionRate
{
    public static function percentage(float $percentage): self
    public static function fixed(int $amount, Currency $currency): self
    public function calculate(Money $basis): Money
}
```

**Multi-Currency**:
- Percentage-based rates are currency-agnostic (10% works for any currency)
- Fixed-rate commissions require explicit currency specification
- Calculation validates currency compatibility

#### `DateRange`
Contract validity periods:

```php
final readonly class DateRange
{
    public function contains(Carbon $date): bool
    public function isActive(): bool
}
```

---

## Event-Driven Architecture

### Domain Events

All domain events extend `App\Bus\DomainEvent`:

```php
abstract class DomainEvent implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly string $aggregateId,
        public readonly Carbon $occurredAt,
    ) {}
}
```

**Available Events**:
- `OrderIngested` - Order successfully ingested from external system
- `OrderAttributed` - Order attributed to affiliate
- `OrderRefunded` - Order refund processed
- `OrderMarkedForReview` - Order flagged for manual review
- `CommissionRecorded` - Commission entry created

---

### Event Flow

**Example: Order Ingestion → Attribution → Commission**

```
1. Integration\IngestOrderHandler
   ├─ Order::ingest()
   ├─ Records OrderIngested event
   └─ Event dispatched after commit

2. Attribution\AttributeOrderOnIngestion (listener)
   ├─ Listens to OrderIngested
   ├─ Dispatches AttributeOrderCommand
   └─ Runs on 'attribution' queue

3. Attribution\AttributeOrderHandler
   ├─ Order::attributeToAffiliate()
   ├─ Records OrderAttributed event
   └─ Event dispatched after commit

4. Commission\RecordCommissionOnAttribution (listener)
   ├─ Listens to OrderAttributed
   ├─ Dispatches RecordCommissionCommand
   └─ Runs on 'commissions' queue

5. Commission\RecordCommissionHandler
   ├─ Order::recordCommission()
   ├─ Records CommissionRecorded event
   └─ Event dispatched after commit
```

---

### Event Infrastructure

**Recording Events** (`RecordsEvents` trait):
```php
trait RecordsEvents
{
    private array $events = [];

    protected function recordEvent(DomainEvent $event): void
    {
        $this->events[] = $event;
    }

    public function releaseEvents(): array
    {
        $events = $this->events;
        $this->events = [];
        return $events;
    }
}
```

**Dispatching Events** (`DispatchesDomainEvents` trait):
```php
trait DispatchesDomainEvents
{
    protected function dispatchEvents(RecordsEvents $aggregate): void
    {
        foreach ($aggregate->releaseEvents() as $event) {
            event($event);
        }
    }
}
```

---

## Infrastructure

### Shared Kernel

**Common Infrastructure** (`app/Bus`):
- `Command` and `Query` interfaces
- `CommandBus` and `QueryBus` implementations
- `DomainEvent` base class
- `RecordsEvents` trait
- `DispatchesDomainEvents` trait

**Shared Models** (`app/Models`):
- `Workspace` - Multi-tenant root entity
- `User` - Authentication and authorization

**Shared Traits** (`app/Traits`):
- `BelongsToWorkspace` - Multi-tenancy scoping

---

### Database Schema

**Shared Tables** (used by multiple contexts):
- `orders` - Used by Integration, Commission, MerchantPortal, AffiliatePortal contexts
- `affiliates` - Used by Attribution, Commission, MerchantPortal, AffiliatePortal contexts
- `promo_codes` - Used by Attribution, Integration, MerchantPortal contexts
- `commission_entries` - Used by Commission, AffiliatePortal contexts

**Context-Specific Tables**:
- `order_attributions` - Attribution context
- `affiliate_contracts` - MerchantPortal context

---

## Folder Structure

### Root Level - Bounded Contexts

```
/Attribution/               ← Attribution bounded context
  /Commands/
  /Handlers/
  /Events/
  /Listeners/
  /Models/
  /Enums/
  /Tests/

/Commission/                ← Commission bounded context
  /Commands/
  /Handlers/
  /Events/
  /Listeners/
  /Models/
  /ValueObjects/
  /Enums/
  /Tests/

/Integration/               ← Integration bounded context
  /OrderIngestion/
    /Commands/
    /Handlers/
    /Tests/
  /RefundProcessing/
    /Commands/
    /Handlers/
    /Tests/
  /PromoCodeValidation/
    /Http/Controllers/
    /Tests/
  /Models/
  /ValueObjects/
  /Events/
  /Enums/

/MerchantPortal/            ← Merchant application layer
  /ContractConfiguration/
    /Models/
    /Http/Controllers/
    /Http/Requests/
    /Policies/
    /Factories/
    /Tests/
  /PromoCodeManagement/
    /Models/
    /Http/Controllers/
    /Tests/
  /Reporting/
    /Queries/
    /Handlers/
    /Http/Controllers/
    /Tests/
  /NeedsReviewQueue/
    /Queries/
    /Handlers/
    /Http/Controllers/
    /Tests/
  /UnattributedOrdersQueue/
    /Queries/
    /Handlers/
    /Http/Controllers/
    /Tests/

/AffiliatePortal/           ← Affiliate application layer
  /Dashboard/
    /Http/Controllers/
  /OrdersEarnings/
    /Http/Controllers/
  /MyCodes/
    /Http/Controllers/
  /Models/

/app/                       ← Shared kernel & Laravel defaults
  /Bus/                     ← CQRS infrastructure
  /Models/                  ← Shared models (Workspace, User)
  /Traits/                  ← Shared traits
  /Http/                    ← HTTP layer
  /Providers/               ← Service providers
```

### Folder Structure Analysis

**Strengths**:
✅ Clear separation of bounded contexts at root level
✅ Each context is self-contained with its own models, commands, handlers
✅ Subdomain organization within Integration and MerchantPortal contexts
✅ Tests co-located with their respective contexts

**Considerations**:
⚠️ Model duplication across contexts (intentional for vertical slices)
⚠️ MerchantPortal/AffiliatePortal are application layers, not true bounded contexts
⚠️ Shared database tables accessed via context-specific models

**Recommendations**:
1. **Keep the current structure** - It aligns well with DDD bounded contexts
2. **Consider renaming** MerchantPortal/AffiliatePortal to clarify they're application/presentation layers
3. **Document model usage** - Add README in each context explaining which model to use when
4. **Add context map** - Create a visual diagram showing context relationships and events

---

## Design Decisions

### 1. Vertical Slice Architecture with Model Duplication

**Decision**: Each bounded context has its own Eloquent model classes, even when mapping to the same database table.

**Rationale**:
- **Context Autonomy** - Each context can evolve independently
- **Clear Boundaries** - Prevents leaking domain logic across contexts
- **Optimized Relationships** - Each model loads only needed relationships
- **Ubiquitous Language** - Models can have context-specific method names

**Trade-offs**:
- Increased file count
- Potential confusion about which model to use
- Need for careful factory/migration management

---

### 2. Events as Primary Cross-Context Communication

**Decision**: Bounded contexts communicate exclusively through domain events, not direct method calls.

**Rationale**:
- **Loose Coupling** - Contexts don't depend on each other's internals
- **Scalability** - Async processing via queues
- **Auditability** - Events provide audit trail
- **Extensibility** - New contexts can subscribe to existing events

**Trade-offs**:
- Eventual consistency (not immediate)
- Debugging complexity (distributed flow)
- Need for idempotency in handlers

---

### 3. Rich Aggregates Over Anemic Models

**Decision**: Business logic resides in aggregate methods, not in services or handlers.

**Rationale**:
- **Domain Encapsulation** - Invariants enforced by aggregates
- **Testability** - Business logic can be unit tested
- **Clarity** - Domain rules co-located with data
- **DDD Alignment** - Follows tactical DDD patterns

**Recent Refactoring**:
- Phase 6: Strengthened aggregates with business methods
- Phase 7: Moved business logic from handlers to aggregates
- Handlers are now thin orchestrators

---

### 4. CQRS with Separate Buses

**Decision**: Commands and queries use separate buses with dedicated handlers.

**Rationale**:
- **Clarity** - Intent is clear (write vs read)
- **Scalability** - Reads and writes can scale independently
- **Optimization** - Queries can bypass domain model for performance
- **Future-Proofing** - Can add read models/projections later

---

### 5. Value Objects for Domain Concepts

**Decision**: Core domain concepts like Money, OrderTotals, CommissionRate are immutable value objects.

**Rationale**:
- **Correctness** - Invariants enforced at construction
- **Immutability** - Prevents accidental modification
- **Expressiveness** - Rich API for domain operations
- **Testability** - Easy to test in isolation

---

## Migration History

Based on git commit history, the architecture has evolved through several phases:

1. **Phase 1-5**: Initial bounded context separation
2. **Phase 6**: Strengthened aggregates with business methods
3. **Phase 7**: Moved business logic from handlers to aggregates
4. **Recent**: Implemented domain events for event-driven architecture
5. **Current**: Mature DDD implementation with CQRS and rich domain model

---

## Future Considerations

### Potential Improvements

1. **Context Map Documentation**
   - Create visual diagram of context relationships
   - Document integration points and events
   - Clarify upstream/downstream relationships

2. **Read Models / Projections**
   - Consider denormalized read models for complex queries
   - Optimize reporting queries with dedicated projections

3. **Saga Pattern**
   - For complex multi-context workflows
   - Coordinate distributed transactions

4. **Event Store**
   - Consider event sourcing for critical aggregates
   - Full audit trail of all changes

5. **API Versioning**
   - Structure for versioned APIs
   - Support multiple client versions

---

## References

- **Domain-Driven Design** by Eric Evans
- **Implementing Domain-Driven Design** by Vaughn Vernon
- **Laravel Documentation**: https://laravel.com/docs
- **CQRS Pattern**: https://martinfowler.com/bliki/CQRS.html
- **Event-Driven Architecture**: https://martinfowler.com/articles/201701-event-driven.html
