// HotelFlow AI — PRD & Architecture Blueprint v1.0
// Content model: faithful transcription of the source baseline into typed blocks.
// Block types: h1, h2, h3, p, lead, quote, bul, num, code, note, table

const B = [];
const h1   = t => B.push({ t: "h1", text: t });
const h2   = t => B.push({ t: "h2", text: t });
const h3   = t => B.push({ t: "h3", text: t });
const p    = t => B.push({ t: "p", text: t });
const lead = t => B.push({ t: "lead", text: t });
const quote = t => B.push({ t: "quote", text: t });
const bul  = a => B.push({ t: "bul", items: a });
const num  = a => B.push({ t: "num", items: a });
const code = s => B.push({ t: "code", lines: String(s).split("\n") });
const note = t => B.push({ t: "note", text: t });
const end  = t => B.push({ t: "end", text: t });
const tbl  = (header, rows, widths) => B.push({ t: "table", header, rows, widths });

// ─────────────────────────────────────────────────────────────────────
// PART A — PRODUCT REQUIREMENTS DOCUMENT
// ─────────────────────────────────────────────────────────────────────
h1("PART A — Product Requirements Document");

h2("1. Product Overview");
p("HotelFlow AI is a centralized hotel management and automation platform designed to digitize guest registration, room management, guest communication, hotel services, staff coordination, financial tracking, invoicing and payment collection.");
p("The platform uses one official hotel WhatsApp Business number as the primary guest communication channel.");
p("Guests communicate with an intelligent AI hotel assistant through WhatsApp. The agent converts guest requests into structured hotel operations and communicates with the backend through controlled APIs.");
p("Hotel staff operate through a centralized responsive web dashboard.");
p("Every guest service, booking, room charge, restaurant order and other approved financial activity is tracked against the guest's individual stay account.");
p("The system automatically maintains a transparent running guest folio and generates the final invoice during checkout.");

h2("2. Business Objectives");
bul([
  "BO-01: Eliminate unnecessary paper-based guest registration.",
  "BO-02: Reduce manual data entry through document scanning and OCR.",
  "BO-03: Provide a single WhatsApp-based guest communication channel.",
  "BO-04: Automate service requests and departmental task assignment.",
  "BO-05: Improve staff accountability through task tracking.",
  "BO-06: Maintain accurate, transaction-based guest financial accounts.",
  "BO-07: Provide guests with continuous visibility of their expenses.",
  "BO-08: Automate invoice generation and payment collection.",
  "BO-09: Reduce manual accounting and checkout workload.",
  "BO-10: Establish an architecture that can later evolve into a multi-hotel SaaS product.",
]);

h2("3. Product Goals and Success Metrics");
p("The following targets define the initial product acceptance criteria for the HotelFlow AI platform. They are intended as measurable gates for release readiness, not as claims of achieved performance.");
tbl(
  ["KPI", "Initial target"],
  [
    ["Digital guest registration", "At least 90%"],
    ["Standard service request creation", "Under 30 seconds"],
    ["Automatic eligible charge posting", "100%"],
    ["Duplicate financial postings", "Zero"],
    ["Guest live statement availability", "Near real-time"],
    ["Staff task traceability", "100%"],
    ["Invoice calculation accuracy", "100% against approved test cases"],
    ["Payment reconciliation", "100% of gateway transactions"],
    ["Critical workflow availability", "99.9% target"],
  ],
  [55, 45]
);
note("These are product acceptance targets, not claims of achieved performance.");

h2("4. User Personas");
h3("4.1 Hotel Administrator");
bul([
  "Configures hotel operations.",
  "Creates staff accounts.",
  "Defines rooms and tariffs.",
  "Configures services and taxes.",
  "Monitors revenue and operational reports.",
  "Controls permissions.",
]);
h3("4.2 Receptionist");
bul([
  "Registers guests.",
  "Scans identity documents.",
  "Manages reservations.",
  "Assigns rooms.",
  "Performs check-in and checkout.",
  "Reviews guest folios.",
  "Handles billing exceptions.",
]);
h3("4.3 Department Staff");
bul([
  "Receives assigned service tasks.",
  "Accepts or rejects tasks.",
  "Updates task progress.",
  "Confirms service completion.",
  "Records exceptional service issues.",
]);
h3("4.4 Accountant");
bul([
  "Reviews folios.",
  "Monitors payments.",
  "Reviews adjustments and refunds.",
  "Generates financial reports.",
  "Performs payment reconciliation.",
]);
h3("4.5 Hotel Guest");
bul([
  "Communicates through WhatsApp.",
  "Requests hotel services.",
  "Tracks orders.",
  "Views running bills.",
  "Raises billing disputes.",
  "Requests checkout.",
  "Pays outstanding balances.",
]);
h3("4.6 Hotel Manager");
bul([
  "Monitors all departments.",
  "Reviews escalations.",
  "Approves exceptional charges.",
  "Monitors staff performance.",
  "Reviews financial and operational analytics.",
]);

h2("5. Functional Requirements");

h3("FR-01: Hotel Configuration");
p("The system shall support:");
bul([
  "Hotel profile.",
  "Legal business details.",
  "GSTIN configuration, where applicable.",
  "Address and contact information.",
  "Room floors.",
  "Room categories.",
  "Room tariff plans.",
  "Tax configurations.",
  "Service operating hours.",
  "Payment methods.",
  "Hotel policies.",
]);

h3("FR-02: Guest Management");
p("The system shall support:");
bul([
  "New guest registration.",
  "Returning guest identification.",
  "Guest profile management.",
  "Multiple occupants.",
  "Primary WhatsApp contact.",
  "Additional authorized guest contacts.",
  "Guest document records.",
  "Guest registration history.",
  "Consent management.",
]);

h3("FR-03: OCR Registration");
p("The system shall support:");
bul([
  "Camera-based capture.",
  "File upload.",
  "Image cropping.",
  "Image rotation.",
  "OCR extraction.",
  "Automatic form population.",
  "Manual correction.",
  "Duplicate detection.",
  "Human identity verification.",
  "Secure document storage.",
]);
p("OCR output must remain unverified until approved by authorized staff.");

h3("FR-04: Reservation and Room Management");
p("The system shall support:");
bul([
  "Reservation creation.",
  "Walk-in booking.",
  "Room availability.",
  "Room allocation.",
  "Check-in.",
  "Room transfer.",
  "Stay extension.",
  "Early check-in.",
  "Late checkout.",
  "Cancellation.",
  "Checkout.",
  "Room cleaning status.",
  "Maintenance blocking.",
]);

h3("FR-05: WhatsApp Integration");
p("The system shall:");
bul([
  "Integrate with the official WhatsApp Business Cloud API.",
  "Receive guest messages.",
  "Send responses.",
  "Track message delivery.",
  "Maintain conversation history.",
  "Map verified phone numbers to active guest stays.",
  "Send welcome messages.",
  "Support service requests.",
  "Support billing queries.",
  "Support human handover.",
  "Maintain opt-out records.",
]);

h3("FR-06: AI Agent");
p("The agent shall:");
bul([
  "Understand English, Hindi and Bengali.",
  "Interpret natural language requests.",
  "Retrieve authorized guest information.",
  "Retrieve service catalogues.",
  "Check prices and availability.",
  "Create structured orders.",
  "Retrieve order status.",
  "Retrieve live statements.",
  "Create maintenance requests.",
  "Initiate checkout requests.",
  "Escalate uncertain requests.",
]);
p("The agent shall never independently modify financial records.");

h3("FR-07: Service Management");
p("Initial service categories:");
bul([
  "Restaurant.",
  "Food and beverages.",
  "Room service.",
  "Housekeeping.",
  "Laundry.",
  "Maintenance.",
  "Transportation.",
  "Concierge.",
  "Additional hotel services.",
]);
p("Each service must have configurable prices, availability, department, billing rules and service completion requirements.");

h3("FR-08: Staff Operations");
p("The system shall support:");
bul([
  "Staff registry.",
  "Departments.",
  "Staff availability.",
  "Task assignment.",
  "Manual reassignment.",
  "Priority management.",
  "SLA tracking.",
  "Task acknowledgement.",
  "Task execution.",
  "Completion verification.",
  "Escalation.",
  "Task history.",
]);
p("Staff shall operate through the web dashboard in version 1.");

h3("FR-09: Guest Folio");
p("Every active stay must have an independent financial folio.");
p("The system shall support:");
bul([
  "Room charges.",
  "Food orders.",
  "Laundry charges.",
  "Other services.",
  "Discounts.",
  "Taxes.",
  "Advance payments.",
  "Payment credits.",
  "Adjustments.",
  "Reversals.",
  "Refunds.",
]);
p("Posted financial transactions must be immutable.");

h3("FR-10: Guest Bill Visibility");
p("The guest shall be able to:");
bul([
  "Request a running statement through WhatsApp.",
  "Access a secure mobile billing page.",
  "View all posted charges.",
  "View individual order details.",
  "View transaction dates.",
  "View taxes and discounts.",
  "View payments.",
  "View outstanding balance.",
  "Raise billing disputes.",
]);

h3("FR-11: Invoice Management");
p("The system shall:");
bul([
  "Generate running statements.",
  "Generate final invoices.",
  "Maintain invoice numbering.",
  "Preserve invoice snapshots.",
  "Generate downloadable PDF documents.",
  "Support credit/debit notes where applicable.",
  "Track invoice status.",
  "Maintain invoice history.",
]);

h3("FR-12: Payment Management");
p("The system shall support:");
bul([
  "UPI.",
  "Payment links.",
  "Cards.",
  "Cash.",
  "Bank transfers.",
  "Advance payments.",
  "Partial payments.",
  "Multiple payments.",
  "Refunds.",
  "Payment reconciliation.",
]);
p("Gateway transactions must be independently verified.");

h3("FR-13: Reports");
p("The system shall provide:");
bul([
  "Daily revenue.",
  "Monthly revenue.",
  "Occupancy.",
  "Room revenue.",
  "Service revenue.",
  "Department revenue.",
  "Outstanding balances.",
  "Payment reports.",
  "Tax reports.",
  "Staff performance.",
  "Guest history.",
  "Cancelled services.",
  "Refunds and adjustments.",
]);

h3("FR-14: Audit and Compliance");
p("The system shall maintain:");
bul([
  "User login history.",
  "Guest registration activity.",
  "Document access history.",
  "Order status changes.",
  "Staff task history.",
  "Financial transaction history.",
  "Invoice history.",
  "Payment history.",
  "Approval records.",
  "Administrative changes.",
]);

// ─────────────────────────────────────────────────────────────────────
// PART B — BUSINESS WORKFLOWS
// ─────────────────────────────────────────────────────────────────────
h1("PART B — Business Workflows");

h2("6. Guest Registration Workflow");
num([
  "Guest arrives at reception.",
  "Receptionist creates or retrieves reservation.",
  "Guest identity document is captured.",
  "OCR extracts supported fields.",
  "Receptionist verifies extracted information.",
  "Guest information is saved.",
  "Additional occupants are registered.",
  "WhatsApp contact is verified.",
  "Room is assigned.",
  "Active stay is created.",
  "Guest folio is created.",
  "WhatsApp welcome message is sent.",
  "Guest can start using hotel services.",
]);

h2("7. WhatsApp Service Workflow");
num([
  "Guest sends a message.",
  "WhatsApp webhook receives the message.",
  "Messaging service validates and stores the event.",
  "System identifies the verified guest contact.",
  "Active stay is retrieved.",
  "AI interprets the request.",
  "AI calls an approved backend tool.",
  "Backend validates permissions, pricing and availability.",
  "Structured service order is created.",
  "Staff task is generated.",
  "Assigned staff receives dashboard notification.",
  "Staff accepts the task.",
  "Staff executes the service.",
  "Staff confirms completion.",
  "Backend validates billing eligibility.",
  "Folio transaction is posted exactly once.",
  "Guest receives completion notification and updated bill availability.",
]);

h2("8. Automatic Billing Workflow");
p("Trigger: Eligible service completion.");
p("Preconditions:");
bul([
  "Active stay exists.",
  "Guest and stay relationship is valid.",
  "Order is confirmed.",
  "Service completion is verified.",
  "Price is captured from the approved pricing record.",
  "No previous transaction exists for the same billable event.",
  "No unresolved billing hold exists.",
]);
p("Actions:");
num([
  "Generate unique billing event reference.",
  "Calculate line amount.",
  "Calculate applicable taxes.",
  "Create folio debit transaction.",
  "Record the service reference.",
  "Update the folio balance.",
  "Publish a billing event.",
  "Notify the guest.",
]);
p("If any operation fails, the transaction must roll back or be safely retried without duplication.");

h2("9. Checkout Workflow");
num([
  "Guest requests checkout.",
  "Reception confirms the request.",
  "System checks the active stay.",
  "Pending orders are identified.",
  "Outstanding service tasks are reviewed.",
  "Room charges are calculated.",
  "Eligible additional charges are posted.",
  "Discounts and taxes are calculated.",
  "Final folio is reconciled.",
  "Final invoice snapshot is generated.",
  "Payment request is created.",
  "Payment gateway result is verified.",
  "Receipt is issued.",
  "Stay is closed according to settlement policy.",
  "Room becomes available for cleaning and inspection.",
]);
p("An authorized manager may permit checkout with an outstanding balance under an approved credit policy. Such exceptions must be recorded.");

// ─────────────────────────────────────────────────────────────────────
// PART C — SOFTWARE ARCHITECTURE
// ─────────────────────────────────────────────────────────────────────
h1("PART C — Software Architecture");

h2("10. Architecture Principles");
num([
  "Modular monolith.",
  "API-first development.",
  "Domain-driven module boundaries.",
  "Centralized business logic.",
  "PostgreSQL transactional integrity.",
  "Asynchronous processing through queues.",
  "AI tools with restricted permissions.",
  "Immutable financial transaction history.",
  "Secure integration adapters.",
  "Extensible multi-property design.",
]);

h2("11. Technology Architecture");
h3("Frontend");
bul([
  "React.",
  "TypeScript.",
  "Vite.",
  "Tailwind CSS.",
  "TanStack Query.",
  "React Hook Form.",
  "Zod.",
  "React Router.",
  "Charting library.",
]);
h3("Backend");
bul([
  "Latest supported stable Laravel release at implementation.",
  "PHP 8.4 or supported compatible version.",
  "Laravel Sanctum.",
  "REST API.",
  "Laravel Events and Listeners.",
  "Laravel Queues.",
  "Scheduled Jobs.",
  "Service classes.",
  "Policies and Gates.",
]);
h3("Database");
bul([
  "PostgreSQL.",
  "UUID primary keys.",
  "Foreign keys.",
  "Unique constraints.",
  "Appropriate indexes.",
  "Transactional writes.",
  "Database migrations.",
]);
h3("Infrastructure");
bul([
  "Redis.",
  "Nginx.",
  "Docker/Podman.",
  "Linux VPS.",
  "S3-compatible private storage.",
  "HTTPS.",
  "Automated backup.",
  "Monitoring and centralized logs.",
]);
h3("External integrations");
bul([
  "Meta WhatsApp Cloud API.",
  "OCR provider or self-hosted OCR.",
  "LLM provider.",
  "Razorpay or equivalent payment provider.",
  "Email/SMS provider where required.",
]);

h2("12. Logical Architecture");
code(`                    GUEST
                      |
                      v
             WHATSAPP BUSINESS API
                      |
                      v
             MESSAGE WEBHOOK LAYER
                      |
                      v
             AI AGENT ORCHESTRATOR
                      |
             CONTROLLED TOOL CALLS
                      |
                      v
+------------------------------------------------+
|               LARAVEL APPLICATION              |
|                                                |
|  Authentication & Authorization               |
|  Hotel Configuration                           |
|  Guest Registry & OCR                          |
|  Reservation & Stay Management                 |
|  Room Management                               |
|  WhatsApp & Conversation Management            |
|  AI Tool Gateway                               |
|  Service Catalogue                             |
|  Order Management                              |
|  Staff Task Management                         |
|  Guest Folio & Financial Ledger                |
|  Invoice Management                            |
|  Payment Management                            |
|  Reports & Audit                               |
+------------------------------------------------+
          |              |              |
          v              v              v
     POSTGRESQL        REDIS       OBJECT STORAGE
                         |
                         v
                   QUEUE WORKERS
                         |
             +-----------+-----------+
             |           |           |
             v           v           v
          WHATSAPP     EMAIL      BILLING EVENTS

                  STAFF DASHBOARD
                         |
                         v
                   LARAVEL API

                  GUEST BILL PORTAL
                         |
                         v
                   LARAVEL API`);

h2("13. Application Layer Structure");
p("Use a domain-oriented structure:");
code(`app/
├── Domain/
│   ├── Hotel/
│   ├── Guest/
│   ├── Reservation/
│   ├── Stay/
│   ├── Room/
│   ├── Registration/
│   ├── Messaging/
│   ├── AI/
│   ├── Catalogue/
│   ├── Orders/
│   ├── Staff/
│   ├── Folio/
│   ├── Billing/
│   ├── Payments/
│   ├── Inventory/
│   ├── Reports/
│   └── Compliance/
│
├── Application/
│   ├── Actions/
│   ├── DTOs/
│   ├── Services/
│   └── Workflows/
│
├── Infrastructure/
│   ├── WhatsApp/
│   ├── Payments/
│   ├── OCR/
│   ├── AI/
│   └── Storage/
│
├── Http/
│   ├── Controllers/
│   ├── Requests/
│   ├── Resources/
│   └── Middleware/
│
└── Providers/`);
p("Each domain should own its business rules and expose application services to other domains.");
p("Do not allow frontend controllers, AI agents or external integrations to bypass application services.");

h2("14. Frontend Structure");
code(`frontend/
└── src/
    ├── app/
    ├── components/
    ├── layouts/
    ├── features/
    │   ├── dashboard/
    │   ├── guests/
    │   ├── registration/
    │   ├── reservations/
    │   ├── rooms/
    │   ├── stays/
    │   ├── whatsapp/
    │   ├── services/
    │   ├── orders/
    │   ├── staff/
    │   ├── folio/
    │   ├── invoices/
    │   ├── payments/
    │   ├── inventory/
    │   └── reports/
    ├── hooks/
    ├── services/
    ├── schemas/
    ├── types/
    └── utils/`);
p("Use feature-based components rather than a large collection of unrelated pages.");

// ─────────────────────────────────────────────────────────────────────
// PART D — DATABASE DESIGN
// ─────────────────────────────────────────────────────────────────────
h1("PART D — Database Design");

h2("15. Database Domains and Tables");
h3("A. Hotel Configuration");
bul([
  "hotels",
  "hotel_settings",
  "floors",
  "room_types",
  "rooms",
  "tariff_plans",
  "hotel_tax_profiles",
  "service_departments",
]);
h3("B. Guest Registry");
bul([
  "guests",
  "guest_contacts",
  "guest_documents",
  "guest_document_verifications",
  "guest_consents",
  "guest_emergency_contacts",
]);
h3("C. Reservation and Stay");
bul([
  "reservations",
  "reservation_guests",
  "reservation_rooms",
  "guest_stays",
  "stay_guests",
  "room_assignments",
  "stay_status_history",
]);
h3("D. Service Catalogue");
bul([
  "service_categories",
  "services",
  "service_price_versions",
  "service_availability",
  "service_billing_rules",
]);
h3("E. Service Orders");
bul([
  "service_orders",
  "service_order_items",
  "order_status_history",
  "order_cancellations",
  "order_attachments",
]);
h3("F. Staff Operations");
bul([
  "users",
  "roles",
  "permissions",
  "staff_profiles",
  "departments",
  "staff_availability",
  "staff_tasks",
  "staff_task_history",
  "staff_task_assignments",
]);
h3("G. WhatsApp and AI");
bul([
  "whatsapp_accounts",
  "whatsapp_contacts",
  "whatsapp_messages",
  "whatsapp_webhook_events",
  "conversations",
  "conversation_messages",
  "agent_sessions",
  "agent_tool_calls",
  "human_handover_records",
  "message_templates",
]);
h3("H. Guest Folio");
bul([
  "guest_folios",
  "folio_transactions",
  "folio_adjustments",
  "folio_reversals",
  "folio_disputes",
]);
h3("I. Invoice");
bul([
  "invoices",
  "invoice_items",
  "invoice_tax_breakdowns",
  "credit_notes",
  "debit_notes",
  "invoice_number_sequences",
]);
h3("J. Payment");
bul([
  "payment_transactions",
  "payment_allocations",
  "payment_gateway_events",
  "refunds",
  "payment_reconciliations",
  "payment_receipts",
]);
h3("K. Compliance and Audit");
bul([
  "audit_logs",
  "document_access_logs",
  "approval_records",
  "retention_policies",
  "integration_logs",
]);

h2("16. Important Entity Relationships");
code(`GUEST
  |
  +---- RESERVATIONS
  |
  +---- STAY_GUESTS
              |
              v
          GUEST_STAYS
              |
       +------+------+
       |             |
       v             v
   ROOM_ALLOC.   GUEST_FOLIOS
                     |
              +------+------+
              |      |      |
              v      v      v
           CHARGES PAYMENTS INVOICES
              ^
              |
         SERVICE ORDERS
              |
              v
          STAFF TASKS`);
p("Key constraints:");
bul([
  "One active stay must not have multiple unintended primary room assignments.",
  "Each stay has its own folio.",
  "Every service order must belong to an authorized stay.",
  "Every posted charge must reference its source.",
  "Each billable event can post only once.",
  "Each payment allocation must reference a valid financial account.",
  "Invoice snapshots must preserve the exact financial details used at finalization.",
]);
p("Use composite uniqueness and database constraints for critical business invariants.");

h2("17. Financial Transaction Design");
p("Suggested `folio_transactions` structure:");
code(`id
hotel_id
folio_id
stay_id
transaction_reference
source_module
source_reference_id
transaction_type
description
quantity
unit_price
taxable_amount
tax_breakdown
debit_amount
credit_amount
currency
status
posted_at
created_by
created_at`);
p("Use DECIMAL/NUMERIC for money, never floating-point data types.");
p("Recommended initial accounting convention:");
bul([
  "Debit = charge added to guest account.",
  "Credit = payment or valid credit reducing the guest balance.",
  "Balance = total debits minus total credits.",
]);
p("A transaction should be posted only after all validations succeed.");

// ─────────────────────────────────────────────────────────────────────
// PART E — API ARCHITECTURE
// ─────────────────────────────────────────────────────────────────────
h1("PART E — API Architecture");

h2("18. REST API Convention");
p("Base URL: `/api/v1`");
p("Use:");
bul([
  "Consistent JSON responses.",
  "Request validation.",
  "Resource transformers.",
  "Pagination.",
  "Filtering.",
  "Sorting.",
  "Authorization policies.",
  "Standard error formats.",
  "API versioning.",
]);
h3("Authentication");
code(`POST /auth/login
POST /auth/logout
POST /auth/refresh
GET  /auth/me`);
h3("Guests");
code(`GET    /guests
POST   /guests
GET    /guests/{id}
PUT    /guests/{id}
POST   /guests/{id}/documents
POST   /guests/{id}/verify
GET    /guests/{id}/history`);
h3("Registration");
code(`POST /registration/sessions
POST /registration/sessions/{id}/capture
POST /registration/sessions/{id}/extract
POST /registration/sessions/{id}/verify
POST /registration/sessions/{id}/complete`);
h3("Reservations and Stays");
code(`GET  /reservations
POST /reservations
GET  /reservations/{id}
POST /reservations/{id}/confirm
POST /reservations/{id}/check-in

GET  /stays
GET  /stays/{id}
POST /stays/{id}/assign-room
POST /stays/{id}/extend
POST /stays/{id}/request-checkout
POST /stays/{id}/complete-checkout`);
h3("Services and Orders");
code(`GET  /services
POST /services
PUT  /services/{id}

GET  /orders
POST /orders
GET  /orders/{id}
POST /orders/{id}/confirm
POST /orders/{id}/cancel
POST /orders/{id}/complete
GET  /orders/{id}/history`);
h3("Staff");
code(`GET  /staff
POST /staff
GET  /staff/tasks
POST /staff/tasks/{id}/accept
POST /staff/tasks/{id}/reject
POST /staff/tasks/{id}/start
POST /staff/tasks/{id}/complete
POST /staff/tasks/{id}/reassign`);
h3("Folio");
code(`GET  /folios
GET  /folios/{id}
GET  /folios/{id}/transactions
GET  /folios/{id}/statement
POST /folios/{id}/adjustments
POST /folios/{id}/disputes`);
h3("Invoices");
code(`GET  /invoices
GET  /invoices/{id}
POST /invoices/preview
POST /invoices/finalize
GET  /invoices/{id}/pdf
POST /invoices/{id}/credit-notes`);
h3("Payments");
code(`POST /payments/create
GET  /payments/{id}
POST /payments/{id}/verify
POST /payments/webhooks/{provider}
POST /payments/{id}/refund
GET  /payments/reconciliation`);
h3("WhatsApp");
code(`GET  /integrations/whatsapp/webhook
POST /integrations/whatsapp/webhook
POST /integrations/whatsapp/send
GET  /conversations
GET  /conversations/{id}
POST /conversations/{id}/handover
POST /conversations/{id}/resume`);
h3("Guest Portal");
code(`GET  /guest-portal/stay
GET  /guest-portal/folio
GET  /guest-portal/orders
GET  /guest-portal/invoices
POST /guest-portal/disputes`);
p("Guest endpoints must use secure, scoped authorization rather than trusting IDs supplied by the browser.");

// ─────────────────────────────────────────────────────────────────────
// PART F — EVENT-DRIVEN WORKFLOW
// ─────────────────────────────────────────────────────────────────────
h1("PART F — Event-Driven Workflow");

h2("19. Domain Events");
p("Use domain events to connect modules without creating unnecessary direct dependencies.");
p("Examples:");
code(`GuestRegistered
GuestContactVerified
ReservationConfirmed
GuestCheckedIn
RoomAssigned
StayExtended
ServiceOrderCreated
ServiceOrderConfirmed
StaffTaskAssigned
StaffTaskAccepted
ServiceStarted
ServiceCompleted
FolioChargePosted
PaymentInitiated
PaymentSucceeded
PaymentFailed
InvoiceFinalized
CheckoutRequested
StayCheckedOut
RoomCleaningRequired`);
h3("Example event flow");
code(`ServiceCompleted
       |
       v
BillingEligibilityListener
       |
       v
FolioPostingService
       |
       v
FolioChargePosted
       |
       +------> Update Guest Statement
       |
       +------> Notify Guest
       |
       +------> Update Revenue Analytics
       |
       +------> Record Audit Event`);
p("Implement a transactional outbox pattern for reliable publication of important business events.");
p("Use idempotency keys for incoming webhooks and billable operations.");

// ─────────────────────────────────────────────────────────────────────
// PART G — AI AND WHATSAPP ARCHITECTURE
// ─────────────────────────────────────────────────────────────────────
h1("PART G — AI and WhatsApp Architecture");

h2("20. AI Agent Architecture");
p("The AI agent should be separated into five logical layers:");
num([
  "Message ingestion.",
  "Guest identity and context resolution.",
  "Intent understanding.",
  "Controlled tool execution.",
  "Response generation.",
]);
h3("Tool permission categories");
lead("READ");
bul([
  "Guest profile.",
  "Active stay.",
  "Service catalogue.",
  "Order status.",
  "Guest statement.",
]);
lead("REQUEST");
bul([
  "Food order.",
  "Housekeeping.",
  "Laundry.",
  "Maintenance.",
  "Transportation.",
  "Checkout.",
]);
lead("RESTRICTED");
bul([
  "Discounts.",
  "Financial adjustments.",
  "Refunds.",
  "Room transfers.",
  "Invoice corrections.",
  "Exceptional charges.",
]);
p("Restricted operations must require authorized staff approval.");
h3("Example agent execution");
lead("Guest");
quote("Please send two cups of tea and one sandwich to my room.");
lead("AI");
num([
  "Identify guest.",
  "Retrieve active stay.",
  "Retrieve service menu.",
  "Check availability.",
  "Calculate quotation through backend.",
  "Present order summary.",
  "Obtain guest confirmation.",
  "Call create_service_order.",
  "Return order reference.",
  "Notify restaurant.",
]);
p("The AI must never invent the order price or assume that an unconfirmed request is a completed order.");

// ─────────────────────────────────────────────────────────────────────
// PART H — SECURITY AND COMPLIANCE
// ─────────────────────────────────────────────────────────────────────
h1("PART H — Security and Compliance");

h2("21. Security Requirements");
bul([
  "Role-based access control.",
  "Least privilege.",
  "MFA for administrators.",
  "Secure password hashing.",
  "HTTPS everywhere.",
  "Encryption at rest.",
  "Secure identity-document storage.",
  "Signed temporary download URLs.",
  "Webhook signature verification.",
  "Rate limiting.",
  "CSRF protection.",
  "XSS prevention.",
  "SQL injection prevention.",
  "Session management.",
  "Audit history.",
  "Secure backups.",
  "Secret management.",
  "Access revocation.",
]);
h3("Financial controls");
bul([
  "Immutable posted transactions.",
  "Double-entry-style debit/credit folio convention.",
  "Idempotent posting.",
  "Reversal entries.",
  "Authorized adjustment workflows.",
  "Payment signature verification.",
  "Gateway reconciliation.",
  "Final invoice snapshots.",
  "Unique invoice numbering.",
]);
h3("India-specific compliance");
p("Before production, validate:");
bul([
  "Applicable GST invoicing requirements.",
  "GST tax classifications and rates.",
  "Applicable hotel guest-register requirements.",
  "Foreign guest reporting and Form C obligations.",
  "Digital personal data protection requirements.",
  "WhatsApp messaging consent and template rules.",
  "Payment gateway requirements.",
]);
p("Do not hardcode tax rates or assume that all guests and services follow the same tax treatment.");

// ─────────────────────────────────────────────────────────────────────
// PART I — NON-FUNCTIONAL REQUIREMENTS
// ─────────────────────────────────────────────────────────────────────
h1("PART I — Non-Functional Requirements");

h2("22. Performance and Reliability");
p("Initial targets:");
bul([
  "API p95 response under 500 ms for normal internal operations.",
  "No duplicate posted charges.",
  "No lost verified payment callbacks.",
  "Idempotent webhook handling.",
  "Queue retry and dead-letter handling.",
  "Database backup and recovery testing.",
  "Secure document storage.",
  "Responsive dashboard.",
  "Graceful handling of external provider downtime.",
]);
p("External integrations must use timeouts, retry policies, circuit-breaking where appropriate and clear failure states.");

h2("23. Scalability");
p("Although the first installation serves one hotel, the schema should include `hotel_id` where appropriate.");
p("Avoid designing all tables around a hardcoded hotel identifier.");
p("Future expansion may include:");
bul([
  "Multiple hotels.",
  "Multiple branches.",
  "Central management.",
  "SaaS subscriptions.",
  "Tenant-specific WhatsApp accounts.",
  "Tenant-specific payment gateways.",
  "Custom branding.",
  "Per-hotel billing policies.",
]);
p("Multi-tenant authorization and data isolation must be designed from the beginning, even if only one hotel is enabled initially.");

// ─────────────────────────────────────────────────────────────────────
// PART J — UI/UX REQUIREMENTS
// ─────────────────────────────────────────────────────────────────────
h1("PART J — UI/UX Requirements");

h2("24. Admin Navigation");
code(`DASHBOARD

FRONT OFFICE
  Reservations
  Guest Registry
  Registration & OCR
  Check-in
  Checkout
  Room Management

COMMUNICATION
  WhatsApp Inbox
  AI Agent Monitoring
  Human Handover

OPERATIONS
  Service Catalogue
  Orders
  Staff Tasks
  Departments
  Housekeeping
  Maintenance
  Laundry
  Restaurant

FINANCE
  Guest Folios
  Running Statements
  Invoices
  Payments
  Refunds
  Reconciliation

MANAGEMENT
  Inventory
  Reports
  Analytics
  Audit Logs

SETTINGS
  Hotel Configuration
  Room Tariffs
  Tax Configuration
  Users & Roles
  Integrations
  AI Configuration`);

h2("25. Main Screens");
num([
  "Login.",
  "Dashboard.",
  "Guest registration wizard.",
  "OCR scanner.",
  "Guest profile.",
  "Reservation calendar.",
  "Room availability board.",
  "Check-in interface.",
  "Active stay detail.",
  "WhatsApp conversation inbox.",
  "Service catalogue editor.",
  "Order management.",
  "Staff task board.",
  "Guest folio detail.",
  "Running bill.",
  "Invoice preview.",
  "Final invoice.",
  "Payment reconciliation.",
  "Analytics.",
  "Audit log.",
  "System configuration.",
]);
h3("UX design principles");
bul([
  "Professional hospitality interface.",
  "Compact layouts.",
  "Fast reception workflows.",
  "Clear transaction history.",
  "Consistent status indicators.",
  "Responsive desktop and tablet design.",
  "Minimal unnecessary animations.",
  "Accessible forms.",
  "Clear error messages.",
  "Confirmation before sensitive operations.",
]);

// ─────────────────────────────────────────────────────────────────────
// PART K — DEVELOPMENT ROADMAP
// ─────────────────────────────────────────────────────────────────────
h1("PART K — Development Roadmap");

h2("26. Implementation Phases");
h3("Phase 1 — Architecture and Foundation");
p("Weeks 1–2");
bul([
  "Repository setup.",
  "Backend initialization.",
  "Frontend initialization.",
  "PostgreSQL.",
  "Authentication.",
  "RBAC.",
  "Hotel configuration.",
  "UI design system.",
]);
h3("Phase 2 — Guest and Front Office");
p("Weeks 3–4");
bul([
  "Guest registry.",
  "OCR.",
  "Reservation.",
  "Rooms.",
  "Room allocation.",
  "Check-in and checkout.",
]);
h3("Phase 3 — Service Operations");
p("Weeks 5–6");
bul([
  "Service catalogue.",
  "Restaurant orders.",
  "Housekeeping.",
  "Laundry.",
  "Maintenance.",
  "Staff management.",
  "Task assignment.",
]);
h3("Phase 4 — Financial Core");
p("Weeks 7–8");
bul([
  "Folio.",
  "Transaction ledger.",
  "Billing rules.",
  "Tax calculation.",
  "Running statements.",
  "Invoice snapshots.",
  "PDF generation.",
]);
h3("Phase 5 — WhatsApp and AI");
p("Weeks 9–10");
bul([
  "WhatsApp Cloud API.",
  "Webhook.",
  "Messaging.",
  "Guest mapping.",
  "AI agent.",
  "Tool calling.",
  "Human handover.",
]);
h3("Phase 6 — Payments and Automation");
p("Weeks 11–12");
bul([
  "Payment gateway.",
  "Payment webhooks.",
  "Reconciliation.",
  "Automatic billing triggers.",
  "Checkout automation.",
]);
h3("Phase 7 — Reporting and Quality");
p("Weeks 13–14");
bul([
  "Reports.",
  "Analytics.",
  "Audit.",
  "Security review.",
  "Integration testing.",
  "User acceptance testing.",
]);
h3("Phase 8 — Production");
p("Weeks 15–16");
bul([
  "Production deployment.",
  "Backups.",
  "Monitoring.",
  "WhatsApp activation.",
  "Staff training.",
  "Pilot operation.",
]);
note("These are indicative estimates for a focused team, subject to integration approvals and actual development capacity.");

// ─────────────────────────────────────────────────────────────────────
// PART L — TESTING AND ACCEPTANCE CRITERIA
// ─────────────────────────────────────────────────────────────────────
h1("PART L — Testing and Acceptance Criteria");

h2("27. Critical Test Scenarios");
h3("Registration");
bul([
  "Register a new guest.",
  "Register a returning guest.",
  "Extract OCR fields.",
  "Correct OCR fields.",
  "Detect duplicate documents.",
  "Register multiple occupants.",
  "Reject an unverified identity record.",
]);
h3("Booking");
bul([
  "Allocate an available room.",
  "Prevent conflicting allocations.",
  "Handle room transfers.",
  "Extend stays.",
  "Prevent unauthorized checkout.",
]);
h3("WhatsApp");
bul([
  "Receive a guest message.",
  "Resolve the correct guest.",
  "Handle an unknown number.",
  "Handle expired stays.",
  "Prevent duplicate webhook processing.",
  "Escalate to reception.",
  "Handle multilingual messages.",
]);
h3("Service Operations");
bul([
  "Create an order.",
  "Validate service price.",
  "Assign a staff task.",
  "Reject and reassign a task.",
  "Complete an order.",
  "Prevent billing before completion.",
  "Prevent duplicate billing after retry.",
]);
h3("Financial");
bul([
  "Create a folio.",
  "Post a room charge.",
  "Post a restaurant charge.",
  "Record an advance payment.",
  "Record partial payment.",
  "Calculate outstanding balance.",
  "Reverse an incorrect charge.",
  "Generate final invoice.",
  "Prevent invoice alteration.",
]);
h3("Payments");
bul([
  "Successful payment.",
  "Failed payment.",
  "Delayed callback.",
  "Duplicate callback.",
  "Partial payment.",
  "Refund.",
  "Reconciliation mismatch.",
]);
h3("Checkout");
bul([
  "Checkout with no pending orders.",
  "Checkout with pending tasks.",
  "Checkout with outstanding balance.",
  "Checkout with a disputed charge.",
  "Checkout with a failed payment.",
  "Authorized credit checkout.",
]);

h2("28. Definition of Done");
p("A module can only be marked COMPLETE when:");
num([
  "Database migrations are implemented.",
  "Backend APIs are implemented.",
  "Frontend functionality is connected.",
  "Authorization is enforced.",
  "Validation is implemented.",
  "Automated tests pass.",
  "Error handling is implemented.",
  "Documentation is updated.",
  "No critical known defect remains.",
  "The workflow is verified end-to-end.",
]);
p("A UI-only implementation is not considered a completed module.");

// ─────────────────────────────────────────────────────────────────────
// PART M — DEPLOYMENT ARCHITECTURE
// ─────────────────────────────────────────────────────────────────────
h1("PART M — Deployment Architecture");

h2("29. Initial Production Deployment");
code(`INTERNET
   |
   v
NGINX / HTTPS
   |
   +----------------------+
   |                      |
   v                      v
REACT FRONTEND       LARAVEL API
                          |
             +------------+------------+
             |            |            |
             v            v            v
         POSTGRESQL      REDIS       STORAGE
                          |
                          v
                     QUEUE WORKERS
                          |
                +---------+---------+
                |         |         |
                v         v         v
             WHATSAPP   EMAIL    AI PROVIDER
                |
                v
          GUEST MESSAGES

PAYMENT GATEWAY
      |
      v
SIGNED WEBHOOK
      |
      v
LARAVEL PAYMENT SERVICE`);
p("Use separate environments:");
bul([
  "Local development.",
  "Testing/staging.",
  "Production.",
]);
p("Production secrets must not be committed to Git.");
p("Implement database backup, object-storage backup, monitoring, error tracking and documented restoration procedures.");

// ─────────────────────────────────────────────────────────────────────
// PART N — INITIAL PRODUCT RELEASE
// ─────────────────────────────────────────────────────────────────────
h1("PART N — Initial Product Release");

h2("30. MVP Scope");
p("The first usable release must include:");
num([
  "Admin login and permissions.",
  "Hotel configuration.",
  "Guest registration.",
  "Basic OCR.",
  "Room management.",
  "Reservations and check-in.",
  "WhatsApp integration.",
  "AI guest assistant.",
  "Service catalogue.",
  "Staff dashboard.",
  "Service task management.",
  "Guest folio.",
  "Running bill.",
  "Final invoice.",
  "Payment collection.",
  "Checkout.",
  "Audit logging.",
]);
p("Advanced inventory forecasting, sophisticated AI analytics and multi-hotel subscription management are outside the initial MVP.");

// ─────────────────────────────────────────────────────────────────────
// PART O — OPEN BUSINESS DECISIONS
// ─────────────────────────────────────────────────────────────────────
h1("PART O — Open Business Decisions");

h2("31. Decisions Required Before Production");
p("The following details need confirmation during detailed design:");
num([
  "Exact hotel room count and room categories.",
  "Restaurant and food service availability.",
  "Laundry and other billable services.",
  "Hotel check-in and checkout policy.",
  "Applicable tax configuration.",
  "Guest advance payment policy.",
  "Whether checkout can occur with outstanding balances.",
  "Whether multiple WhatsApp numbers per stay should be authorized.",
  "Identity document types and retention period.",
  "Payment gateway and merchant account.",
  "Hosting provider and operational budget.",
  "Applicable local guest-register and foreign guest-reporting requirements.",
]);
p("Use configurable business rules rather than hardcoding these decisions.");

// ─────────────────────────────────────────────────────────────────────
// FINAL ARCHITECTURAL DIRECTIVE
// ─────────────────────────────────────────────────────────────────────
h1("Final Architectural Directive");
p("HOTELFLOW AI must be developed as a reliable hotel operating platform.");
p("The AI agent is the communication and orchestration layer.");
p("The Laravel application is the business-rule and transaction-processing layer.");
p("PostgreSQL is the authoritative operational and financial data store.");
p("The guest folio is the central financial record for each stay.");
p("The staff dashboard is the operational execution interface.");
p("WhatsApp is the guest-facing interface.");
p("The invoice engine is the final billing authority.");
p("No AI-generated response, unverified staff action or external webhook may bypass these controls.");
end("END OF HOTELFLOW AI PRD & ARCHITECTURE BLUEPRINT — VERSION 1.0");

module.exports = B;
