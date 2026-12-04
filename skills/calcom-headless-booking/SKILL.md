---
name: calcom-headless-booking
description: Implementa un sistema de reservas headless y white-label sobre la Platform API v2 de Cal.com, sin iframes ni widgets — Drawer responsivo multi-paso en React + TypeScript (shadcn/ui, Tailwind, TanStack Query, Zod), proxy en Cloudflare Workers que protege la API Key con caché KV de disponibilidad y circuit breaker ante 429, y webhook con firma HMAC que envía correos de confirmación y cancelación con la marca propia vía Resend. Úsala cuando pidan integrar Cal.com, "agendamiento", "reservas", "agendar cita/reunión", un calendario de disponibilidad propio, reemplazar el embed de Cal.com o enviar correos de reserva con branding propio.
inclusion: manual
---

# Cal.com Headless Booking System

Implementar un sistema de reservas headless que consume la Platform API v2 de Cal.com con control total white-label sobre la interfaz. El sistema tiene tres capas: un Drawer responsivo React/TypeScript, un proxy serverless en Cloudflare Workers con caché KV y rate limiting, y un webhook handler que despacha correos transaccionales white-label via Resend.

## When to use

- El proyecto necesita un sistema de reservas/agendamiento integrado
- Se requiere control total sobre la UI (sin iframes ni widgets de Cal.com)
- Se quiere enviar correos transaccionales con branding propio (no los de Cal.com)
- El frontend es React/TypeScript con shadcn/ui y Tailwind CSS
- Se necesita proteger la API Key de Cal.com mediante un proxy serverless

## Prerequisites

- Cuenta en Cal.com con al menos un Event Type configurado
- Cuenta en Cloudflare (plan gratuito funciona)
- Cuenta en Resend con dominio verificado para correos transaccionales
- Proyecto frontend con React, TypeScript, Tailwind CSS y shadcn/ui
- TanStack Query (`@tanstack/react-query`) instalado en el proyecto
- `zod` y `react-hook-form` con `@hookform/resolvers` instalados

## Architecture overview

```
Frontend (React SPA)
    │
    ├── GET  /api/availability ──→ Proxy Worker (Cloudflare)
    │                                 ├── KV: Availability Cache (TTL 5min)
    │                                 ├── KV: Rate Limit State
    │                                 └── Cal.com API v2
    │
    ├── POST /api/bookings ─────→ Proxy Worker (Cloudflare)
    │                                 └── Cal.com API v2
    │
    └── (async) Cal.com webhooks
              │
              └── POST /webhook/cal ─→ Webhook Worker (Cloudflare)
                                          └── Resend API (email)
```

## Implementation steps

### 1. Create shared TypeScript types

Create a types file with all the interfaces needed by frontend and workers:

```typescript
// Proxy API types
interface AvailabilityRequest {
  eventTypeId: number;
  start: string;        // ISO date YYYY-MM-DD
  end: string;          // ISO date YYYY-MM-DD
  timeZone: string;     // IANA timezone
}

interface AvailabilityResponse {
  slots: Record<string, string[]>; // { "2025-07-15": ["2025-07-15T09:00:00Z", ...] }
  cached: boolean;
  stale: boolean;
}

interface CreateBookingRequest {
  eventTypeId: number;
  start: string;        // ISO datetime of selected slot
  name: string;         // 2-100 chars
  email: string;        // valid email, max 254 chars
  notes?: string;       // max 500 chars
  timeZone: string;
}

interface BookingResponse {
  uid: string;
  title: string;
  startTime: string;
  endTime: string;
  attendee: { name: string; email: string };
}

interface ConflictResponse {
  error: string;
  code: 'SLOT_UNAVAILABLE';
}

interface ErrorResponse {
  error: string;
  missingParams?: string[];
}

// Webhook types
interface CalWebhookPayload {
  triggerEvent: 'BOOKING_CREATED' | 'BOOKING_CANCELLED';
  payload: {
    uid: string;
    title: string;
    startTime: string;
    endTime: string;
    attendees: Array<{ name: string; email: string; timeZone: string }>;
    organizer: { name: string; email: string };
  };
}

// Frontend flow types
type BookingStep = 'date' | 'time' | 'form' | 'result';

interface BookingState {
  step: BookingStep;
  selectedDate: Date | null;
  selectedSlot: string | null;
  formData: { name: string; email: string; notes: string };
  result: BookingResult | null;
}

type BookingResult =
  | { status: 'success'; booking: BookingSummary }
  | { status: 'error'; error: string; retryable: boolean };

interface BookingSummary {
  uid: string;
  title: string;
  startTime: string;
  endTime: string;
  guestName: string;
}

// Email template props
interface ConfirmationEmailProps {
  guestName: string;
  meetingDate: string;   // "lunes 15 de julio de 2025"
  meetingTime: string;   // "9:00 AM (America/Bogota)"
  cancelUrl: string;
  siteLogoUrl: string;
  siteName: string;
}

interface CancellationEmailProps {
  guestName: string;
  meetingDate: string;
  meetingTime: string;
  siteName: string;
  siteLogoUrl: string;
}
```

### 2. Create the Proxy Worker (Cloudflare Workers)

Directory: `workers/proxy/`

**Key files:**
- `index.ts` — Main fetch handler with CORS, routing, availability + booking handlers
- `cache.ts` — KV cache layer (TTL 5min, max 50 entries, LRU eviction)
- `rate-limit.ts` — Circuit breaker (60min cooldown after 429)
- `wrangler.toml` — Deployment config
- `.dev.vars` — Local secrets (gitignored)

**Critical Cal.com API details (learned the hard way):**

1. **Availability endpoint**: `GET https://api.cal.com/v2/slots/available`
   - Parameters: `eventTypeId`, `startTime`, `endTime` (NOT `start`/`end`)
   - `startTime` and `endTime` MUST be full ISO 8601 with timezone: `2025-07-01T00:00:00.000Z`
   - Headers: `Authorization: Bearer {API_KEY}`, `cal-api-version: 2024-08-13`

2. **Booking endpoint**: `POST https://api.cal.com/v2/bookings`
   - Body structure:
     ```json
     {
       "eventTypeId": 123,
       "start": "2025-07-15T09:00:00-05:00",
       "attendee": { "name": "...", "email": "...", "timeZone": "America/Bogota" },
       "metadata": { "notes": "..." }
     }
     ```
   - Response `data` may use `startTime`/`endTime` or `start`/`end` depending on API version — handle both

3. **CORS**: Check `Origin` header against `ALLOWED_ORIGIN` env var. Return 403 for unauthorized origins.

4. **Rate limiting**: Store state in KV. When Cal.com returns 429, enter "quota-exhausted" state for 60 minutes, returning 503 directly without forwarding. After 60min, forward the next request as a recovery probe.

**wrangler.toml template:**

```toml
name = "booking-proxy"
main = "index.ts"
compatibility_date = "2024-12-01"
compatibility_flags = ["nodejs_compat"]

[vars]
ALLOWED_ORIGIN = "https://your-domain.com"

[[kv_namespaces]]
binding = "AVAILABILITY_CACHE"
id = "REPLACE_AFTER_CREATION"

[[kv_namespaces]]
binding = "RATE_LIMIT_KV"
id = "REPLACE_AFTER_CREATION"
```

**`.dev.vars` (for local development):**

```
CAL_API_KEY=cal_live_xxxxx
ALLOWED_ORIGIN=http://localhost:YOUR_PORT
```

### 3. Create the Webhook Worker (Cloudflare Workers)

Directory: `workers/webhook/`

**Key files:**
- `index.ts` — POST /webhook/cal handler with HMAC-SHA256 verification
- `email-dispatch.ts` — Resend API integration with 30s retry
- `email-templates.ts` — HTML template strings (no React runtime in Workers)
- `wrangler.toml` — Deployment config
- `.dev.vars` — Local secrets (gitignored)

**Webhook signature verification:**

```typescript
// Cal.com sends signature in 'x-cal-signature-256' header
// Compute HMAC-SHA256 of raw body using WEBHOOK_SECRET
// Use timing-safe comparison
async function computeHmacSignature(secret: string, message: string): Promise<string> {
  const encoder = new TextEncoder();
  const key = await crypto.subtle.importKey(
    'raw', encoder.encode(secret),
    { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']
  );
  const signature = await crypto.subtle.sign('HMAC', key, encoder.encode(message));
  return Array.from(new Uint8Array(signature))
    .map(b => b.toString(16).padStart(2, '0')).join('');
}
```

**Email dispatch with retry:**
- First attempt inline
- If fails: `ctx.waitUntil(delay(30000).then(retryFn))`
- If retry fails: log `[CRITICAL]` and give up

**WEBHOOK_SECRET**: Generate it yourself (`node -e "console.log(require('crypto').randomBytes(32).toString('hex'))"`) and put the SAME value in both Cal.com webhook config and the worker's secret.

### 4. Create frontend components

**Component hierarchy:**

```
src/components/booking/
├── BookingDrawer.tsx        # vaul-based responsive drawer
├── BookingFlow.tsx          # Multi-step orchestrator
├── BookingProgress.tsx      # Step indicator
├── BookingTrigger.tsx       # Button to open drawer
└── steps/
    ├── EventTypeStep.tsx    # Event type selection (if multiple)
    ├── DatePickerStep.tsx   # Calendar with availability indicators
    ├── TimeSlotStep.tsx     # Time slot grid
    ├── ConfirmationForm.tsx # Zod + react-hook-form
    └── ResultStep.tsx       # Success/error views
```

**Custom hooks:**

```
src/hooks/
├── useBookingFlow.ts      # useReducer state machine + sessionStorage persistence
├── useAvailability.ts     # TanStack Query for monthly availability
├── useCreateBooking.ts    # TanStack Query mutation (no auto-retry)
└── useIsDesktop.ts        # matchMedia hook for responsive drawer direction
```

**Key behaviors:**
- Drawer: `direction="right"` on desktop (≥1024px), `direction="bottom"` on mobile
- State machine: sequential steps, GO_BACK preserves previous data
- SessionStorage: persist state across drawer close/reopen (clear on success)
- Availability hook: fetches full month, 5min stale time, 3 retries with exponential backoff
- Booking mutation: no retry (user decides), invalidates availability queries on success

**Dependencies to install:**

```bash
npm install vaul @tanstack/react-query zod react-hook-form @hookform/resolvers
npm install -D @cloudflare/workers-types
```

### 5. Create Zod validation schemas

```typescript
import { z } from 'zod';

export const bookingFormSchema = z.object({
  name: z.string().min(2).max(100),
  email: z.string().email().max(254),
  notes: z.string().max(500).optional().default(''),
});
```

### 6. Create email templates (for the webhook worker)

Since Cloudflare Workers don't have a React runtime, use template literal HTML functions:

```typescript
export function renderConfirmationEmail(props: ConfirmationEmailProps): string {
  // Return full HTML document string with inline styles
  // Include: logo, greeting, date/time details, cancel link, footer
}

export function renderCancellationEmail(props: CancellationEmailProps): string {
  // Return full HTML document string with inline styles
  // Include: logo, greeting, cancelled meeting details, footer
}
```

For date formatting in the webhook worker (Spanish locale):
```typescript
function formatMeetingDate(isoDate: string, timeZone: string): string {
  const date = new Date(isoDate);
  const dayOfWeek = date.toLocaleDateString('es-CO', { weekday: 'long', timeZone });
  const day = date.toLocaleDateString('es-CO', { day: 'numeric', timeZone });
  const month = date.toLocaleDateString('es-CO', { month: 'long', timeZone });
  const year = date.toLocaleDateString('es-CO', { year: 'numeric', timeZone });
  return `${dayOfWeek} ${day} de ${month} de ${year}`;
}
```

## Environment setup

### Development

| File | Location | Purpose |
|------|----------|---------|
| `.env.development` | Project root | `VITE_PROXY_URL=http://localhost:8787` |
| `.dev.vars` | `workers/proxy/` | `CAL_API_KEY=...` and `ALLOWED_ORIGIN=http://localhost:PORT` |
| `.dev.vars` | `workers/webhook/` | `WEBHOOK_SECRET=...` and `RESEND_API_KEY=...` |

**Run locally:**
1. Terminal 1: `cd workers/proxy && wrangler dev`
2. Terminal 2: `cd workers/webhook && wrangler dev --port 8788` (optional)
3. Terminal 3: `npm run dev`

### Production

| File | Location | Purpose |
|------|----------|---------|
| `.env.production` | Project root | `VITE_PROXY_URL=https://your-proxy.workers.dev` |
| `wrangler.toml` | `workers/proxy/` | KV namespace IDs, `ALLOWED_ORIGIN` |
| `wrangler.toml` | `workers/webhook/` | Worker name |

**Secrets (set via CLI, never in files):**
```bash
cd workers/proxy && wrangler secret put CAL_API_KEY
cd workers/webhook && wrangler secret put WEBHOOK_SECRET
cd workers/webhook && wrangler secret put RESEND_API_KEY
```

**Deploy:**
```bash
cd workers/proxy && wrangler deploy
cd workers/webhook && wrangler deploy
npm run build && firebase deploy  # or your hosting CLI
```

### KV Namespace creation

```bash
cd workers/proxy
wrangler kv namespace create "AVAILABILITY_CACHE"
wrangler kv namespace create "RATE_LIMIT_KV"
# Paste the returned IDs into wrangler.toml
```

## Cal.com configuration

1. **API Key**: Settings → Developer → API Keys → Create (Platform API v2)
2. **Event Type IDs**: Found in the URL when editing an event type (`/event-types/12345`)
3. **Webhook**: Settings → Developer → Webhooks → Create
   - URL: `https://your-webhook-worker.workers.dev/webhook/cal`
   - Events: `BOOKING_CREATED`, `BOOKING_CANCELLED`
   - Secret: your generated WEBHOOK_SECRET
4. **Disable Cal.com emails**: Settings → General → disable "Cal.com emails to attendees" (so only YOUR emails arrive)

## Resend configuration

1. Add and verify your domain in Resend → Domains
2. Create an API Key in Resend → API Keys
3. Set the `from` address to match your verified domain (e.g., `YourBrand <hello@yourdomain.com>`)

## Common pitfalls

1. **Cal.com API parameters**: The availability endpoint uses `startTime`/`endTime` (NOT `start`/`end`). Must be full ISO 8601 with `Z` or offset.
2. **Cal.com booking response**: Fields may be `startTime`/`endTime` or `start`/`end` depending on API version — handle both with fallback.
3. **CORS in dev**: The `.dev.vars` `ALLOWED_ORIGIN` must match your frontend dev server URL exactly (including port).
4. **Wrangler KV commands**: Use `wrangler kv namespace create` (spaces, not colons) in Wrangler v3+.
5. **Webhook secret**: You generate it yourself and put the same value in both Cal.com's webhook config AND your worker's secret.
6. **Date formatting crashes**: Always wrap `new Date(string)` + `Intl.DateTimeFormat.format()` in try/catch — Cal.com may return unexpected date formats.
7. **Rate limit state**: After the first 429, subsequent requests return 503 immediately (from KV state) — that's why you see fast 502s after the first one.
8. **Vite env files**: `.env.development` is auto-loaded by `npm run dev`, `.env.production` by `npm run build`. No need to switch manually.

## Testing strategy

- **Property-based tests** (fast-check): Test correctness properties like "API key never leaks", "cache never exceeds max size", "sequential flow enforcement"
- **Unit tests**: Individual components and hooks with mocked APIs
- **Integration tests**: Full flow with MSW-mocked proxy, webhook handler with signature verification
- **Tools**: Vitest, fast-check, @testing-library/react, msw

## Accessibility checklist

- Drawer: `role="dialog"`, `aria-modal="true"`, `aria-labelledby`
- Focus trap: Tab/Shift+Tab cycling within drawer
- Calendar: `aria-disabled`, `aria-selected`, `aria-label` with full date + availability state
- Form: `aria-invalid`, `aria-describedby` for validation errors
- Step changes: `aria-live="polite"` region announcing new step
- Return focus to trigger on drawer close
- Escape key closes the drawer
