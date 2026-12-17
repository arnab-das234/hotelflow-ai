# Data scope and boundaries

## Ownership

| Data | Owner | Who may read | Who may write |
|---|---|---|---|
| Hotel configuration (`hotels` and future settings, rooms, tariffs, taxes, services) | HotelFlow AI application | hotel staff according to role | administrators through the dashboard |
| Guest profiles, contacts, identity documents | HotelFlow AI application | reception, accounts and manager roles per purpose; document contents only through audited signed URLs | reception through registration; OCR output only after staff verification |
| Reservations, stays, room assignments | HotelFlow AI application | staff; the guest sees their own stay through the bill portal | reception and managers |
| WhatsApp conversations and AI tool-call logs | HotelFlow AI application | communication and manager roles | the application (agents and staff can add handover notes) |
| Folios, folio transactions, invoices, payments | HotelFlow AI application | accounts and manager roles; the guest sees their own statements | the application only; never edited directly by a person |
| Audit and approval records | HotelFlow AI application | administrator and manager roles | append-only by the application |
| Queue payloads and cache | Redis (planned) / database tables | workers only | the application |

External providers (Meta, the LLM provider, the OCR provider, the payment gateway) receive only the data needed for their task: message text and phone number for WhatsApp; the document image for OCR; the guest's message and the limited tool results for the LLM; amount and reference for payments. They never receive folio history, other guests' data or credentials.

## Access boundaries

- **Guest access** is scoped to the verified phone number of an active stay. A guest can read their own stay, orders, statement and invoices and raise disputes; nothing else. Guest endpoints authorize by the verified contact, not by an ID supplied by the browser (baseline section 18).
- **Staff access** is role-based (administrator, receptionist, department staff, accountant, manager) and scoped to the current hotel.
- **AI agent access** is limited to tool categories: read (profile, stay, catalogue, order status, statement), request (orders, housekeeping, maintenance, checkout) and restricted (discounts, adjustments, refunds, transfers, corrections, exceptional charges), where restricted tools need staff approval (baseline section 20).
- **Rust component (if ever added)** has no database access and no Laravel credentials; see decision D-2 in [architecture.md](architecture.md).

## Privacy

- Identity documents are encrypted at rest in private object storage, never publicly linked, and downloaded only through short-lived signed URLs with an audit record per access.
- Personal data is never written to application logs. Use IDs in log context.
- The application stores only the personal data the workflows need. Fields not required by the baseline (for example date of birth, payment card numbers) are not collected. Card data never touches the application; the payment gateway handles it.
- Guests can request that their contact details be corrected; consent records (`guest_consents`) are kept for WhatsApp communication.

## Retention

Retention periods are an open business decision ("identity document types and retention period") in the baseline until the product owner confirms them and applicable Indian law is reviewed (see the compliance list in section 21 of the baseline, including the Digital Personal Data Protection Act). Until then:

| Data | Working retention | Replace with |
|---|---|---|
| Financial records (folios, transactions, invoices, payments) | Indefinite; required for accounting and tax | Confirmed statutory period |
| Audit and approval records | Indefinite | Confirmed statutory period |
| Guest profiles and stay history | Until the guest asks for removal, except records that must remain for financial audit | Confirmed policy |
| Identity-document images | Until confirmed | Product owner decision plus legal review (assumption to raise) |
| WhatsApp messages | Until confirmed | Product owner decision plus legal review |
| Webhook and integration logs | 90 days (working default; not yet implemented) | Confirmed policy |
| Local development databases | Disposable | n/a |

Retention rules will be implemented as scheduled cleanup jobs with auditable deletion once the periods are confirmed; see [background-jobs.md](background-jobs.md).
