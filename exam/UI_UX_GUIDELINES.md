# UI/UX Guidelines & Component Architecture

## 1. Design Tokens

| Token | Light Mode | Dark Mode |
| :--- | :--- | :--- |
| Primary | `#4F46E5` (Indigo 600) | `#6366F1` (Indigo 500) |
| Secondary | `#0EA5E9` (Sky 500) | `#38BDF8` (Sky 400) |
| Background | `#F8FAFC` | `#0B1120` |
| Surface | `#FFFFFF` | `#111827` |
| Main Text | `#0F172A` | `#F8FAFC` |
| Secondary Text | `#64748B` | `#94A3B8` |
| Success | `#16A34A` | `#22C55E` |
| Warning | `#F59E0B` | `#FBBF24` |
| Error | `#DC2626` | `#EF4444` |
| Border | `#E2E8F0` | `#1E293B` |

- **Headings Font**: `Plus Jakarta Sans`
- **Body Font**: `Inter`

## 2. Reusable Component Architecture (`frontend/src/components/`)

- `ui/`: Button, Input, Select, Textarea, Card, Badge, Modal/Dialog, Drawer, Table, Tabs, Toast, Skeleton, EmptyState, ConfirmDialog, Dropdown
- `layout/`: `AppShell` (collapsible sidebar, topbar, breadcrumbs, theme toggle, notification bell, user menu), `AuthLayout`, `ExamLayout` (distraction-free CBT shell)
- `shared/`: `DataTable` (pagination, sort, search, filters), `KpiCard`, `StatusBadge`, `MathRenderer` (KaTeX), `RichTextEditor`
- `exam/`: `QuestionPalette` (5-state accessible color legend), `ExamTimer` (server-synced), `SyncStatusBadge`, `QuestionRenderer` (all 12 question types)
