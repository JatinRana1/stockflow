# StockFlow design system

Use a light SaaS interface with locally bundled Inter and Lucide icons. Blade provides page structure, Tailwind CSS defines visual styles and Alpine.js handles navigation and account disclosure.

| Property | Value |
|---|---|
| Primary color | `#4F46E5` |
| Background | `#F8FAFC` |
| Card background | `#FFFFFF` |
| Primary text | `#0F172A` |
| Secondary text | `#64748B` |
| Border | `#E2E8F0` |
| Success | `#16A34A` |
| Danger | `#DC2626` |
| Warning | `#D97706` |
| Font | Inter |
| Border radius | 8px |
| Icons | Lucide |
| Sidebar width | 256px |

## Usage

- Use the shared page, brand, auth, field, new-password, flash and app components. Keep the main heading at 24px, panel headings at 16px and body text at 14px.
- Use 16px mobile gutters and 32px on larger screens. Collapse the sidebar into an overlay below 1024px. Keep wide tables scrollable within their panels.
- Highlight the current page in indigo. Mark unavailable modules with “Soon” and omit links. Hide restricted actions. Always enforce access on the server.
- Use visible labels, keyboard focus outlines and text alongside icons. Announce errors and status messages. Confirm changes to account access.
- Show descriptive empty states until data is available. Never substitute zero for an unknown value. Format future monetary values in INR and use Chart.js when analytics are implemented.
