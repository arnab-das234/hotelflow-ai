# Product Requirements — HotelFlow AI

Source: the approved baseline "HotelFlow AI — PRD & Software Architecture Blueprint v1.0" (supplied by the product owner). This document is the working product definition for the codebase; where the two differ, the baseline wins and this file is corrected.

## 1. Product summary

HotelFlow AI is a hotel management and guest-service automation platform for one independent hotel in India. It digitizes guest registration (with OCR of identity documents), room and reservation management, guest communication over WhatsApp with an AI assistant, departmental service tasks, the guest financial folio, invoicing and payment collection.

- **Guest interface:** one official WhatsApp Business number.
- **Staff interface:** a responsive web dashboard (React + TypeScript) backed by the Laravel REST API.
- **Billing policy:** eligible charges are posted to the guest folio automatically, exactly once; the invoice is generated at checkout.
- **Architecture:** API-first modular monolith on Laravel and PostgreSQL, with Redis queues for asynchronous work.

## 2. Users and what they need

| Persona | Main needs |
|---|---|
| Hotel Administrator | Configure the hotel, rooms, tariffs, taxes, services, staff accounts and permissions; monitor revenue. |
| Receptionist | Register guests, scan identity documents, manage reservations, assign rooms, check guests in and out, review folios. |
| Department Staff | Receive, accept or reject, execute and confirm service tasks. |
| Accountant | Review folios, payments, adjustments and refunds; reconcile gateway transactions; produce reports. |
| Hotel Guest | Chat on WhatsApp, request services, track orders, see a running bill, dispute charges, request checkout, pay. |
| Hotel Manager | Monitor all departments, approve exceptional charges, review escalations and analytics. |

## 3. Core workflows

1. **Guest registration** — capture identity document → OCR → staff verifies and corrects → guest and occupants saved → WhatsApp contact verified → room assigned → active stay and folio created → welcome message sent.
2. **WhatsApp service request** — guest message → webhook stored once → guest and stay resolved → AI interprets and calls an approved backend tool → order and staff task created → staff completes the service → charge posted to the folio exactly once → guest notified.
3. **Automatic billing** — on verified service completion, with a valid stay, captured price and no prior transaction for the billable event: calculate line amount and taxes, post one debit transaction, update the balance, publish a billing event, notify the guest.
4. **Checkout** — confirm request → check pending orders and tasks → post room and eligible charges → apply discounts and taxes → reconcile the folio → snapshot the final invoice → take and verify payment → issue receipt → close the stay → room released for cleaning. A manager may allow checkout with an outstanding balance under an approved credit policy; the exception is recorded.

## 4. Scope

### Functional requirements (baseline FR-01 to FR-14)

| ID | Area | Summary |
|---|---|---|
| FR-01 | Hotel configuration | Hotel profile, legal details, GSTIN, address, floors, room categories, tariffs, taxes, service hours, payment methods, policies. |
| FR-02 | Guest management | Registration, returning-guest lookup, profiles, multiple occupants, WhatsApp contact, documents, history, consent. |
| FR-03 | OCR registration | Capture, upload, crop, rotate, OCR, form population, manual correction, duplicate detection, human verification, secure storage. OCR output is unverified until staff approve it. |
| FR-04 | Reservations and rooms | Reservations, walk-ins, availability, allocation, check-in, transfers, extensions, early/late checkout, cancellation, checkout, cleaning status, maintenance blocking. |
| FR-05 | WhatsApp integration | WhatsApp Business Cloud API: receive and send, delivery tracking, conversation history, phone-to-stay mapping, welcome messages, human handover, opt-out. |
| FR-06 | AI agent | Understands English, Hindi and Bengali; answers questions; creates orders and requests; escalates uncertainty. It never modifies financial records. |
| FR-07 | Service management | Restaurant, food and beverage, room service, housekeeping, laundry, maintenance, transportation, concierge; each with price, availability, department, billing rule and completion rule. |
| FR-08 | Staff operations | Staff registry, departments, availability, task assignment and reassignment, priority, SLA tracking, acknowledgement, completion, escalation, history. |
| FR-09 | Guest folio | One folio per stay; room, food, laundry and other charges; discounts, taxes, advance payments, credits, adjustments, reversals, refunds. Posted transactions are immutable. |
| FR-10 | Bill visibility | Running statement over WhatsApp and a secure mobile billing page; charge, tax, discount, payment and balance detail; disputes. |
| FR-11 | Invoices | Running statements, final invoices, numbering, snapshots, PDF, credit and debit notes, status and history. |
| FR-12 | Payments | UPI, payment links, cards, cash, bank transfer, advances, partial and multiple payments, refunds, reconciliation. Gateway transactions are verified independently. |
| FR-13 | Reports | Revenue (daily, monthly, by room, service, department), occupancy, outstanding balances, payments, tax, staff performance, guest history, cancellations, refunds. |
| FR-14 | Audit and compliance | Login, registration, document access, order status, task, financial, invoice, payment, approval and administrative history. |

### MVP (first usable release)

Admin login and permissions, hotel configuration, guest registration, basic OCR, room management, reservations and check-in, WhatsApp integration, AI guest assistant, service catalogue, staff dashboard, task management, guest folio, running bill, final invoice, payment collection, checkout, audit logging.

Out of the MVP: inventory forecasting, advanced AI analytics, multi-hotel subscription management.

### Must hold from day one

- Money is stored as exact decimal values, never floating point.
- A billable event posts at most one folio transaction, including after retries.
- Posted financial transactions are immutable; corrections are new reversal or adjustment entries.
- Every record that belongs to a hotel carries `hotel_id`, even though only one hotel is enabled initially.
- Identity documents are stored privately and access is audited.

## 5. Acceptance criteria

Product-level targets from the baseline (acceptance targets, not measured results):

| Criterion | Target |
|---|---|
| Digital guest registration | at least 90% of check-ins |
| Standard service request creation | under 30 seconds |
| Eligible charges posted automatically | 100% |
| Duplicate financial postings | zero |
| Guest live statement availability | near real-time |
| Staff task traceability | 100% |
| Invoice calculation accuracy | 100% against approved test cases |
| Payment reconciliation | 100% of gateway transactions |
| Critical workflow availability | 99.9% |

A module is complete only when its migrations, API, authorization, validation, error handling, automated tests and documentation exist and the workflow passes end to end. A screen or endpoint without authorization and tests is not complete.

Critical test scenarios that the test suite must eventually cover are listed in the baseline (registration, booking, WhatsApp, service operations, financial, payments, checkout) and are added to `backend/tests/` as the corresponding modules are built.

## 6. Open business decisions

These must be confirmed by the product owner during detailed design and must be configurable, not hardcoded: room count and categories; restaurant and food-service availability; laundry and other billable services; check-in and checkout policy; tax configuration; advance-payment policy; whether checkout with an outstanding balance is allowed; whether multiple WhatsApp numbers per stay are authorized; accepted identity-document types and retention period; payment gateway and merchant account; hosting provider and budget; local guest-register and foreign-guest reporting requirements.

## 7. Delivery phases (indicative)

1. Architecture and foundation — repository, backend, database, authentication, RBAC, hotel configuration, design system.
2. Guest and front office — guest registry, OCR, reservations, rooms, check-in and checkout.
3. Service operations — catalogue, orders, housekeeping, laundry, maintenance, staff and tasks.
4. Financial core — folio, ledger, billing rules, taxes, statements, invoice snapshots, PDF.
5. WhatsApp and AI — Cloud API, webhooks, guest mapping, agent, tools, handover.
6. Payments and automation — gateway, webhooks, reconciliation, automatic billing, checkout automation.
7. Reporting and quality — reports, analytics, audit, security review, integration and acceptance testing.
8. Production — deployment, backups, monitoring, WhatsApp activation, training, pilot.
