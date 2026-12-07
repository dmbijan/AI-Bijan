<p align="center">
  <h1>AI BIJAN</h1>
  <p><em>Your AI Team, in the Room.</em></p>
  <p><strong>The AI-Native Business Growth Platform</strong> · Malaysia first, then Southeast Asia and global</p>
  <p><em>Every Business Deserves a Boardroom.</em></p>
</p>

<p align="center">
  <a href="docs/MASTER-ARCHITECTURE-v1.0.md"><strong>Master architecture</strong></a> ·
  <a href="docs/README.md"><strong>Documentation index</strong></a> ·
  <a href="docs/AUDIT-BASELINE.md"><strong>Baseline counts</strong></a> ·
  <a href="docs/getting-started.md"><strong>Getting started</strong></a>
</p>

---

## What it is

AI BIJAN is an AI SaaS for any business: one account, one business identity, one Business
Brain, one AI Gateway, one AI wallet, one MCP ecosystem and one agentic platform. Products
(AI Workspace, AI Creative Studio, AI Social, AI Agents, AI Automation, AI Knowledge, AI API,
Agent Marketplace) all share the customer's business context, credits and permissions.

The single strategy and architecture source is
**[docs/MASTER-ARCHITECTURE-v1.0.md](docs/MASTER-ARCHITECTURE-v1.0.md)** (owner-approved
2026-12-07). It replaced every earlier blueprint. The owner had those deleted from the repository on
2026-12-07; `docs/CHANGELOG.md` records what was removed.

## Status: `DEVELOPMENT`

The code is a Laravel monolith with modules in `app/Modules/`, deployed on one VPS at
`ai.bijan.my` (SQLite). The target architecture is domain-oriented microservices
(PostgreSQL, RabbitMQ, Temporal, Qdrant, Kubernetes) — see §21 of the master document for
the migration phases. Not yet production-ready for commercial use:

- 🔌 **No outside integration is fully live yet** — Meta/Instagram/TikTok OAuth code is
  built but needs the owner's app credentials and App Review; payment and e-Invoice
  providers need accounts and approval.
- 🗄️ **Not verified on PostgreSQL yet** — development runs on SQLite.
- 🔐 **No penetration test, load test or restore drill has been done.**
- 📋 **Compliance not verified** — PDPA, tax and e-Invoice pending professional review.

## Quick start

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php skrip/sync-perm.php          # required — synchronises permissions
php artisan serve --host=127.0.0.1 --port=8145
```

Open `http://127.0.0.1:8145`. Full guide: [docs/getting-started.md](docs/getting-started.md).

## Rules for anyone (human or AI) changing this repo

The master document §25 is mandatory. In short: audit before editing; never assume a
feature exists; never delete modules or tables without approval; tenant isolation in every
query; all AI usage through the AI Gateway; provider cost × 12 retail pricing; no secrets in
code or logs; every critical operation has a test; report Planned / Implemented / Tested /
Verified separately.
