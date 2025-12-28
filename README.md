# Attribo

Attribo is a multi-tenant affiliate marketing SaaS focused on **promo-code attribution**. It allows merchants to track influencer performance and manage commissions without the need for complex link or click tracking in its initial phase.

## Key Features (MVP)

- **Multi-tenancy**: Workspace-based isolation for different businesses.
- **Promo-Code Attribution**: Unique global promo codes per workspace.
- **Commission Engine**: Ledger-based tracking of earnings and adjustments (refunds).
- **Integration API**: Backend-only server-to-server integration for orders and refunds.
- **Operational Queues**: Handle unattributed orders and items needing review.
- **Merchant & Affiliate Portals**: Dedicated dashboards for both businesses and influencers.

## Documentation

Detailed documentation for the project can be found in the `docs/affiliate-saas` folder:

- [01 — Overview](./docs/affiliate-saas/01-overview.md)
- [02 — Data Model](./docs/affiliate-saas/02-data-model.md)
- [03 — Commission Engine](./docs/affiliate-saas/03-commission-engine.md)
- [04 — Integration API](./docs/affiliate-saas/04-integration-api.md)
- [05 — Merchant & Affiliate UX](./docs/affiliate-saas/05-merchant-affiliate-ux.md)
- [06 — Build Plan](./docs/affiliate-saas/06-build-plan.md)

## Installation

This project uses [ServersideUp Spin](https://serversideup.net/open-source/spin/) (Docker wrapper) for local development.

### Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop)
- Composer (optional, if you want to run commands outside Docker)

### Setup Instructions

1. **Clone the repository:**
   ```bash
   git clone https://github.com/davorminchorov/attribo.git
   cd attribo
   ```

2. **Install dependencies:**
   If you have PHP and Composer installed locally:
   ```bash
   composer install
   ```

3. **Configure environment:**
   ```bash
   cp .env.example .env
   ```
   *Note: Update the database credentials and other settings in `.env` if necessary.*

4. **Start the application:**
   ```bash
   spin up -d
   ```

5. **Generate application key:**
   ```bash
   spin run php artisan key:generate
   ```

6. **Run migrations:**
   ```bash
   spin run php artisan migrate
   ```

7. **Install Frontend dependencies and build:**
   ```bash
   spin run php npm install
   spin run php npm run build
   ```

8. **Access the application:**
   The application will be available at [https://attribo.dev.test/](https://attribo.dev.test/) (or the URL defined in your `.env` file).
