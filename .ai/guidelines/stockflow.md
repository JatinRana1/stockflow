# StockFlow - Project Guidelines

## Project Overview

StockFlow is a professional inventory management
system for small and medium-sized businesses.

The goal is to build a portfolio-ready MVP within
five days.

## Technology Stack

- Laravel
- MySQL
- Livewire
- Blade
- Tailwind CSS
- Alpine.js
- Chart.js
- Pest
- Laravel Sail

Use the installed dependency versions.

## Core Modules

- Authentication
- Admin and staff authorization
- Dashboard
- Category management
- Product management
- Supplier management
- Customer management
- Purchase management
- Sales management
- Stock movement history
- Reports and CSV exports
- REST API

## Business Rules

- Inventory must never become negative.
- Purchases increase available stock.
- Sales decrease available stock.
- Every stock change creates a stock movement.
- Inventory operations must be atomic.
- Use database transactions and row-level locking.
- Product SKUs must be unique.
- Use decimal columns for monetary values.
- Calculate transaction totals on the server.

## Development Rules

- Follow existing Laravel Boost guidelines.
- Follow Laravel conventions.
- Use Eloquent relationships.
- Use policies for authorization.
- Use service classes for complex business logic.
- Avoid unnecessary abstractions.
- Prevent N+1 queries.
- Use pagination.
- Create factories and seeders.
- Write tests for critical business operations.
- Never hardcode credentials.

## UI Guidelines

- Modern SaaS dashboard.
- Responsive sidebar navigation.
- Consistent typography and spacing.
- Reusable UI components.
- Searchable and paginated tables.
- Loading, empty and error states.
- Confirmation before destructive actions.
- Accessible forms and navigation.

## AI Agent Workflow

- Inspect existing code before implementation.
- Read project documentation.
- Plan before implementing.
- Implement one module at a time.
- Do not modify unrelated functionality.
- Do not install unnecessary dependencies.
- Run relevant tests after implementation.
- Explain significant architectural decisions.
- Update the task checklist after completion.
- Do not commit or push without approval.

## Scope Limitations

- Single warehouse.
- Two roles: Admin and Staff.
- No payment gateway.
- No multi-tenancy.
- No barcode scanning in the MVP.
