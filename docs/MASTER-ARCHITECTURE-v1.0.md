# AI BIJAN — MASTER TECHNICAL ARCHITECTURE & MIGRATION SPECIFICATION

**Version 1.0 — Final Architecture Direction** · Owner-approved 2026-12-07

| | |
|---|---|
| **Project** | AI BIJAN |
| **Positioning** | The AI-Native Business Growth Platform |
| **Tagline** | Every Business Deserves a Boardroom |
| **Vision** | Your AI Team, in the Room |
| **Initial market** | Malaysia |
| **Expansion** | Southeast Asia and Global |
| **Architecture** | Domain-Oriented Microservices |
| **Product strategy** | AI-Only SaaS |
| **Languages** | Bahasa Melayu and English |

> This document replaces **all** previous master blueprints in this repository
> (v2.x, v3.0, v4.x, v8.x, `BLUEPRINT-INDUK`, `SISTEM-PEMBANGUNAN-DARI-MULA`; all deleted
> from the repository on 2026-12-07).
> Where the code and this document disagree, the code is the truth about what
> exists today and this document is the truth about what must be built. Every
> claim in this repository about the AI BIJAN product must follow this file.

---

## 1. EXECUTIVE SUMMARY

AI BIJAN is an integrated AI SaaS platform built to help every kind of business use Artificial Intelligence to understand the business, produce content, make decisions, manage marketing, build automations and carry out tasks autonomously.

AI BIJAN is not merely an AI chatbot or a collection of AI tools.

AI BIJAN must be built as one AI ecosystem with:

- One Account
- One Business Identity
- One Business Brain
- One AI Gateway
- One AI Wallet
- One MCP Ecosystem
- One Agentic Intelligence Platform
- One Unified Customer Experience

Every AI BIJAN product must share the customer's identity, Business Memory, Knowledge, AI Gateway, credits, subscription, permissions and integrations.

Customers must not need to manage many accounts or re-enter business context again and again.

AI BIJAN must understand the customer's business, remember relevant information, connect to external applications, plan tasks, carry out actions and improve results from real data.

### 1.1 Official Architecture Decisions

| Component | Official Decision |
|---|---|
| Product | AI-only SaaS |
| Market | All industries and business types |
| Architecture | Domain-oriented microservices |
| AI Social | Full Autonomous, policy-controlled |
| Backend | Laravel |
| AI Execution | Python |
| Frontend | Next.js |
| Admin | Filament |
| Database | PostgreSQL |
| Messaging | RabbitMQ |
| Workflow | Temporal |
| Cache | Redis |
| Object Storage | S3 / Cloudflare R2 |
| Vector Database | Qdrant |
| Container | Docker |
| Orchestration | Kubernetes |
| API Gateway | Kong or equivalent |
| AI Gateway | Multi-provider |
| AI Protocol | MCP |
| Business Intelligence | BIJAN Business Brain |
| Agent Architecture | Multi-Agent Orchestration |
| Authentication | OAuth2 / OIDC |
| Observability | OpenTelemetry |
| Monetization | Subscription + Prepaid AI Credits |
| AI Retail Pricing | Provider Cost × 12 |
| Languages | Bahasa Melayu + English |

These are the target architecture decisions. They do not imply that every component must be deployed on day one.

---

## 2. PRODUCT ECOSYSTEM

AI BIJAN will provide a unified collection of AI products.

### 2.1 Customer-Facing Products

1. **AI Workspace** — AI chat, projects and business assistance.
2. **AI Creative Studio** — Image, video, audio and voice generation.
3. **AI Social** — Autonomous social media and marketing management.
4. **AI Agents** — Ready-made and custom AI agents.
5. **AI Automation** — Workflow automation and business processes.
6. **AI Knowledge** — Document intelligence, research and RAG.
7. **AI API** — Developer API and AI infrastructure access.
8. **Agent Marketplace** — Discover, deploy and monetize AI agents.

All products must share the same Business Brain, account, wallet, subscription and permissions.

### 2.2 AI Business Command Center

A centralized dashboard that shows:

- What AI agents are doing.
- Current tasks and execution status.
- Completed activities.
- Pending approvals.
- Business performance.
- Marketing performance.
- AI usage and credit consumption.
- Errors and warnings.
- Recommended actions.
- Business goals and progress.

The Command Center must provide transparency into autonomous AI activities.

---

## 3. TARGET SYSTEM ARCHITECTURE

AI BIJAN architecture consists of five major layers.

### 3.1 Edge and Access Layer

Components:

- Cloudflare DNS.
- CDN.
- WAF.
- DDoS protection.
- Rate limiting.
- API Gateway.
- JWT validation.
- Request logging.
- TLS management.
- Traffic routing.

Public endpoints:

- ai.bijan.my
- app.ai.bijan.my
- admin.ai.bijan.my
- api.ai.bijan.my
- auth.ai.bijan.my
- docs.ai.bijan.my
- status.ai.bijan.my

Internal services must not be unnecessarily exposed to the public internet.

### 3.2 Application Microservices Layer

Core application services:

1. Identity Service.
2. Billing Service.
3. Wallet Service.
4. AI Gateway Service.
5. Workspace Service.
6. Media Service.
7. Agent Service.
8. Social Service.
9. Automation Service.
10. Knowledge Service.
11. Integration Service.
12. Analytics Service.

### 3.3 Intelligence Layer

Additional intelligence capabilities:

13. MCP Gateway and Registry.
14. Business Memory Engine.
15. Context Engine.
16. Business Knowledge Graph.
17. AI Evaluation and Guardrails Engine.
18. Agent Marketplace and Agent Management.

These are 18 logical domain capabilities, not a requirement to create 18 independent deployments immediately.

Some capabilities may share a deployment during early development, provided domain ownership and interfaces remain independent.

### 3.4 Infrastructure Layer

- PostgreSQL.
- Redis.
- RabbitMQ.
- Temporal.
- Qdrant.
- S3 / Cloudflare R2.
- Kubernetes.
- Docker.
- OpenTelemetry.
- Prometheus.
- Grafana.
- Loki.
- Secret Manager.

### 3.5 External Ecosystem

AI providers:

- OpenAI.
- Anthropic.
- Google.
- Other compatible LLM providers.
- Image generation providers.
- Video generation providers.
- Voice and audio providers.

Business integrations:

- Google Workspace.
- Microsoft 365.
- Facebook.
- Instagram.
- TikTok.
- YouTube.
- Shopify.
- WooCommerce.
- WordPress.
- CRM platforms.
- Email providers.
- Messaging providers.
- Payment gateways.
- Customer-owned MCP servers.
- Custom APIs.

Provider support must be implemented through adapters and permission-controlled integrations.

---

## 4. MICROSERVICE DOMAIN SPECIFICATIONS

Each service must have:

- Clear domain ownership.
- Independent API contracts.
- Independent data ownership.
- Independent deployment capability.
- Health and readiness endpoints.
- Structured logging.
- Metrics and tracing.
- Unit and integration tests.
- Database migrations.
- Docker image.
- CI/CD pipeline.

### 4.1 Identity Service

Technology: Laravel.

Responsibilities:

- User registration.
- Authentication.
- Tenant management.
- Organization management.
- User invitations.
- Role-based access control.
- Permission management.
- Session management.
- OAuth2 / OIDC.
- API key management.
- Account security.

### 4.2 Billing Service

Technology: Laravel.

Responsibilities:

- Subscription plans.
- Subscription lifecycle.
- Billing cycles.
- Invoices.
- Payment records.
- Discounts.
- Coupons.
- Plan upgrades and downgrades.
- Subscription entitlements.
- Billing history.

### 4.3 Wallet Service

Technology: Laravel.

Responsibilities:

- AI credit balances.
- Credit top-ups.
- Credit reservations.
- Credit capture.
- Credit release.
- Refunds.
- Ledger management.
- Transaction reconciliation.

Financial rules:

- Immutable transaction ledger.
- Atomic credit reservation.
- Idempotency keys.
- No duplicate debit.
- Auditable settlement.
- No direct balance manipulation.
- Reconciliation between payment, credit and usage records.

Wallet Service is the sole authoritative writer for wallet transactions.

### 4.4 AI Gateway Service

Technology: Laravel + Python.

Responsibilities:

- Model catalog.
- Provider adapters.
- Model routing.
- Provider health monitoring.
- Usage metering.
- Pricing engine.
- Token calculation.
- Image, video and audio pricing.
- Failover routing.
- Retry management.
- Provider cost tracking.

All AI products must use the centralized AI Gateway.

No customer-facing product should independently implement its own provider billing or credit deduction.

### 4.5 Workspace Service

Technology: Laravel.

Responsibilities:

- Conversations.
- Projects.
- Chat history.
- File attachments.
- AI sessions.
- Shared workspace.
- Business context access.

### 4.6 Media Service

Technology: Python.

Responsibilities:

- Image generation.
- Video generation.
- Audio generation.
- Voice generation.
- Speech-to-text.
- Text-to-speech.
- Media processing.
- Job management.
- Storage management.

Long-running generation must use asynchronous jobs.

### 4.7 Agent Service

Technology: Python.

Responsibilities:

- Agent lifecycle.
- Agent execution.
- Tool calling.
- Task delegation.
- Agent state.
- Multi-agent coordination.
- Execution limits.
- Agent permissions.
- Agent version management.

### 4.8 Social Service

Technology: Laravel + Python.

Responsibilities:

- Brand profiles.
- Social account connections.
- Campaign management.
- Content calendars.
- Social publishing.
- Post monitoring.
- Comment monitoring.
- Engagement analytics.
- Lead detection.
- Campaign optimization.

### 4.9 Automation Service

Technology: Temporal + Python workers.

Responsibilities:

- Workflow management.
- Scheduled jobs.
- Event triggers.
- Conditional execution.
- Long-running workflows.
- Retry handling.
- Timeout management.
- Failure recovery.

### 4.10 Knowledge Service

Technology: Python.

Responsibilities:

- Document ingestion.
- Document parsing.
- Embedding generation.
- Vector indexing.
- Semantic search.
- RAG retrieval.
- Knowledge permissions.
- Document lifecycle.

### 4.11 Integration Service

Technology: Laravel.

Responsibilities:

- OAuth connections.
- External API connections.
- Webhooks.
- Credential management.
- Token refresh.
- Integration monitoring.
- External system synchronization.

### 4.12 Analytics Service

Technology: Python + SQL.

Responsibilities:

- AI usage analytics.
- Provider cost analytics.
- Revenue analytics.
- Profitability.
- Agent performance.
- Social performance.
- Business KPIs.
- Reporting.
- Historical analysis.

Analytics consumes domain events and maintains read models. It does not modify financial source records.

### 4.13 MCP Gateway and Registry

Responsibilities:

- MCP server registration.
- MCP server discovery.
- Tool discovery.
- Tool execution routing.
- Authorization.
- Tenant isolation.
- Tool allowlists.
- Credential management.
- Rate limits.
- Execution timeouts.
- Audit logs.
- Connection revocation.

MCP must support approved internal and external tools.

Every MCP tool call must be checked against the requesting tenant, user, agent and permission scope.

MCP is an integration protocol, not a replacement for the security or authorization architecture.

### 4.14 Business Memory Engine

Responsibilities:

- Persistent business memory.
- Memory extraction.
- Memory classification.
- Memory retrieval.
- Memory updates.
- Memory validation.
- Memory expiration.
- Memory versioning.
- Memory correction.
- Memory deletion.
- Memory export.

### 4.15 Context Engine

Responsibilities:

- Task-specific context selection.
- Context prioritization.
- Memory retrieval.
- Knowledge retrieval.
- Permission filtering.
- Token budgeting.
- Context compression.
- Context assembly.
- Relevance scoring.

### 4.16 Business Knowledge Graph

Responsibilities:

- Business entities.
- Products.
- Customers.
- Campaigns.
- Leads.
- Sales relationships.
- Business objectives.
- Historical relationships.
- Entity linking.
- Relationship queries.

The initial implementation may use PostgreSQL relational tables and graph extensions or an appropriate graph database later.

### 4.17 AI Evaluation and Guardrails Engine

Responsibilities:

- Output evaluation.
- Factual verification.
- Brand compliance.
- Tool execution validation.
- Safety checks.
- Policy enforcement.
- Risk classification.
- Human approval requirements.
- Model quality evaluation.
- Regression testing.

### 4.18 Agent Marketplace and Management

Responsibilities:

- Agent catalog.
- Agent discovery.
- Agent templates.
- Agent deployment.
- Agent versioning.
- Agent publishing.
- Agent permissions.
- Agent subscriptions.
- Agent monetization.
- Agent reviews.
- Agent ownership.

Marketplace agents must pass security and evaluation checks before publication.

---

## 5. BIJAN BUSINESS BRAIN

**The Intelligence Behind Every Business**

Business Brain is the central intelligence layer of AI BIJAN.

It connects business identity, persistent memory, knowledge, context, integrations and AI agents.

Its purpose is to ensure that every AI product understands the same business context according to its permissions.

### 5.1 Business Brain Capabilities

- **UNDERSTAND** — understand the business, industry, products, customers and objectives.
- **REMEMBER** — retain verified business information and relevant history.
- **CONNECT** — connect business systems, documents, applications and external tools.
- **REASON** — analyze information and generate recommendations.
- **EXECUTE** — perform authorized business tasks through AI agents.
- **IMPROVE** — learn from outcomes, feedback and measurable performance.

### 5.2 Business Memory Types

1. **Profile Memory** — business name, industry, location, business model, business objectives.
2. **Semantic Memory** — business facts, documents, product knowledge, policies, industry knowledge.
3. **Episodic Memory** — past conversations, decisions, campaign history, agent execution history, important events.
4. **Procedural Memory** — standard operating procedures, business workflows, instructions, operational rules.
5. **Performance Memory** — successful campaigns, failed campaigns, conversion performance, historical outcomes, optimization insights.

Additional memory categories:

- Brand Memory.
- Product Memory.
- Customer Memory.
- Strategy Memory.
- Operational Memory.

### 5.3 Memory Record Requirements

Every memory record must contain:

- memory_id.
- tenant_id.
- memory_type.
- content.
- source.
- source_reference.
- confidence_score.
- verification_status.
- created_at.
- updated_at.
- valid_from.
- valid_until.
- owner.
- sensitivity_level.
- version.
- retention_policy.

Memory records must distinguish:

- Verified facts.
- Customer instructions.
- AI-generated assumptions.
- Recommendations.
- Historical information.
- Expired information.

Never silently convert an AI assumption into a verified business fact.

Customers must be able to view, correct, export and delete their business memories.

### 5.4 Business Brain Example

A restaurant customer provides:

- Industry: Restaurant.
- Cuisine: Malay food.
- Target market: Office workers.
- Brand voice: Casual.
- Main product: Lunch sets.
- Marketing objective: Increase weekday sales.

Several months later, the customer requests:

> "Plan next month's campaign."

Business Brain retrieves the relevant information and provides it to AI CMO without requiring the customer to repeat everything.

---

## 6. MCP ECOSYSTEM

MCP is a core integration capability.

Architecture:

```
AI AGENT ENGINE
      ↓
MCP GATEWAY
      ↓
MCP SERVER REGISTRY
      ↓
AUTHORIZED MCP SERVERS
      ↓
EXTERNAL BUSINESS SYSTEMS
```

Supported integration categories:

- Google Drive.
- Gmail.
- Google Calendar.
- Microsoft 365.
- WhatsApp through approved providers.
- Facebook.
- Instagram.
- YouTube.
- TikTok.
- Shopify.
- WooCommerce.
- WordPress.
- CRM.
- ERP where permitted.
- Customer databases.
- Custom APIs.
- Customer-hosted MCP servers.

Each integration must support:

- Tenant-scoped authorization.
- OAuth where supported.
- Encrypted credentials.
- Read-only and write permissions.
- Tool allowlists.
- Rate limits.
- Timeouts.
- Approval policies.
- Audit logs.
- Credential rotation.
- Revocation.

MCP servers must be isolated and treated as untrusted external execution environments.

Do not allow MCP tools to bypass AI BIJAN authorization or wallet controls.

---

## 7. AI GATEWAY, PRICING AND WALLET ENGINE

This is the central commercial infrastructure.

### 7.1 AI Request Lifecycle

1. Customer submits an AI request.
2. Product service validates the request.
3. Identity and entitlement permissions are checked.
4. AI Gateway identifies model and provider.
5. Pricing Engine estimates the cost.
6. Wallet reserves the required credits atomically.
7. AI Gateway routes the request.
8. Provider processes the request.
9. Usage metadata is collected.
10. Wallet captures the final charge.
11. Unused reservation is released.
12. Analytics receives cost and revenue events.

### 7.2 Retail Pricing Formula

Official pricing direction:

```
Customer AI Price = Provider Cost × 12
```

The multiplier must be configurable by Super Admin.

The pricing engine must support:

- Provider input tokens.
- Provider output tokens.
- Image generation.
- Video generation.
- Audio generation.
- Voice generation.
- Transcription.
- Embeddings.
- Other billable operations.

Provider pricing must be versioned with effective dates.

Currency conversion, rounding and applicable taxes must be handled separately.

The platform must disclose estimated charges before execution and actual charges after settlement.

### 7.3 Financial Safety

Mandatory requirements:

- Immutable ledger.
- Atomic reservation.
- Idempotency keys.
- Duplicate request protection.
- Retry-safe execution.
- Refund handling.
- Provider failure handling.
- Partial usage settlement.
- Transaction reconciliation.
- Audit history.

A provider retry must not create duplicate customer charges.

---

## 8. AI SOCIAL — FULL AUTONOMOUS MARKETING SYSTEM

AI Social is a central AI BIJAN product.

It must operate as an autonomous marketing management system for all supported industries.

### 8.1 AI CMO Structure

AI CMO acts as the central marketing intelligence and decision engine.

Specialized agents:

1. AI Strategist.
2. AI Researcher.
3. AI Planner.
4. AI Copywriter.
5. AI Designer.
6. AI Video Producer.
7. AI Publisher.
8. AI Community Manager.
9. AI Analyst.
10. AI Optimizer.

### 8.2 Autonomous Marketing Lifecycle

1. Business onboarding.
2. Business and brand understanding.
3. Market research.
4. Audience research.
5. Competitor research.
6. Marketing strategy.
7. Campaign planning.
8. Content calendar generation.
9. Copywriting.
10. Image generation.
11. Video and voice generation.
12. Publishing.
13. Comment monitoring.
14. Lead detection.
15. Performance measurement.
16. Strategy optimization.

Continuous cycle:

```
MEASURE → LEARN → PLAN → CREATE → PUBLISH → ANALYZE → OPTIMIZE
```

### 8.3 Autonomous Policies

Full Autonomous does not mean unrestricted access.

Each tenant must configure:

- Authorized social platforms.
- Connected accounts.
- Daily posting limits.
- Monthly posting limits.
- Campaign budgets.
- Approved topics.
- Restricted topics.
- Brand guidelines.
- Promotion rules.
- Pricing rules.
- Discount permissions.
- Comment response rules.
- Messaging permissions.
- Approval requirements.
- Emergency stop.

High-risk actions must require human approval according to policy.

Publishing and monitoring must use officially supported APIs and approved permissions.

Platform capabilities and application approval requirements must be respected.

---

## 9. MULTI-AGENT ORCHESTRATION

AI BIJAN must support coordinated agent execution.

Example — customer goal: increase restaurant sales.

1. AI CMO defines the objective.
2. AI Researcher studies the market.
3. AI Strategist proposes the campaign.
4. AI Planner creates the schedule.
5. AI Copywriter creates content.
6. AI Designer generates visuals.
7. AI Video Producer generates videos.
8. AI Publisher schedules authorized content.
9. AI Analyst measures results.
10. AI Optimizer recommends improvements.

The orchestrator must support:

- Task decomposition.
- Agent delegation.
- Dependency management.
- Parallel execution.
- Sequential execution.
- Shared task context.
- Agent handoffs.
- Execution monitoring.
- Retry and recovery.
- Budget enforcement.
- Cancellation.
- Human approvals.

Temporal should manage durable long-running workflows.

Agents must never receive unrestricted access to all tenant tools.

---

## 10. AI EVALUATION AND GOVERNANCE

AI BIJAN must evaluate both AI outputs and AI actions.

Evaluation dimensions:

- Factual accuracy.
- Brand consistency.
- Instruction compliance.
- Tool execution success.
- Task completion.
- Output quality.
- Cost efficiency.
- Latency.
- Safety.
- Campaign performance.

Every important agent execution should have:

- Execution ID.
- Tenant ID.
- Agent ID.
- Model ID.
- Prompt version.
- Tool calls.
- Input and output references.
- Cost.
- Duration.
- Evaluation result.
- Failure reason.
- Approval history.

Implement versioned evaluation datasets and regression testing before deploying changes to production agents or models.

---

## 11. BUSINESS KNOWLEDGE GRAPH

Business Memory stores information. Business Knowledge Graph stores relationships.

Example:

```
Business A
 → owns Product B
 → targets Customer Segment C
 → promotes Product B through Campaign D
 → Campaign D generates Lead E
 → Lead E converts into Customer F
 → Customer F purchases Product B
```

The system must support:

- Entity identification.
- Relationship mapping.
- Entity resolution.
- Historical relationships.
- Graph retrieval.
- Permission-aware queries.

This allows agents to reason across related business information instead of relying only on keyword search.

---

## 12. BUSINESS COMMAND CENTER AND GOAL MANAGER

The customer dashboard must provide a centralized view of business AI activities.

Required modules:

- AI Daily Briefing.
- Active Agent Monitoring.
- Task Manager.
- Goal Manager.
- Approval Center.
- Business Performance.
- Marketing Performance.
- AI Credit Usage.
- Cost Intelligence.
- Notifications.
- Error and Alert Center.
- Audit History.

Goal Manager:

1. Customer defines a business goal.
2. AI breaks the goal into objectives.
3. Agent Orchestrator assigns tasks.
4. Agents execute authorized tasks.
5. Command Center monitors progress.
6. Analytics measures outcomes.
7. Business Brain updates relevant performance knowledge.

---

## 13. INDUSTRY INTELLIGENCE PACKS

AI BIJAN must support all industries without becoming a traditional ERP platform.

Industry packs provide reusable configurations and domain intelligence.

Initial industry categories:

- Restaurant and F&B.
- Retail and E-commerce.
- Beauty and Personal Care.
- Healthcare administration, subject to applicable regulations.
- Education.
- Real Estate.
- Professional Services.
- Automotive.
- Hospitality.
- Events.
- Construction.
- Manufacturing.
- Digital Agencies.
- Logistics.
- Financial Services.

Each industry pack may contain:

- Business templates.
- Industry terminology.
- Agent templates.
- Marketing strategies.
- Workflow templates.
- Knowledge templates.
- KPI definitions.
- Prompt configurations.
- Compliance guidance.

Industry packs must be modular and independently versioned.

---

## 14. MULTI-TENANCY AND SECURITY

Security must be implemented across every service.

Mandatory controls:

- Tenant isolation.
- RBAC.
- Scoped permissions.
- OAuth2 / OIDC.
- API key rotation.
- Encrypted credentials.
- TLS.
- Private databases.
- Least privilege.
- Audit logs.
- Secret management.
- Rate limiting.
- Sandboxed execution.
- Tool allowlists.
- Backup encryption.
- Disaster recovery.

Tenant isolation must cover:

- Database records.
- Object storage.
- Documents.
- Vector indexes.
- Business memories.
- Knowledge graph.
- Conversations.
- Agent execution.
- MCP connections.
- Social credentials.
- API keys.
- Logs.
- Analytics.

Use defense in depth, including database-level access controls where appropriate.

Never trust a tenant ID supplied by an untrusted client without validating it against the authenticated principal.

AI agents must not execute arbitrary shell commands or access unrestricted infrastructure.

---

## 15. DATA ARCHITECTURE

Each service owns its own database.

Initial logical PostgreSQL databases:

- identity_db
- billing_db
- wallet_db
- ai_gateway_db
- workspace_db
- media_db
- agent_db
- social_db
- automation_db
- knowledge_db
- integration_db
- analytics_db
- memory_db
- context_db
- mcp_db
- evaluation_db

Additional domain data may be placed in service-owned schemas where appropriate.

A shared PostgreSQL cluster may be used initially to reduce infrastructure costs, but each service must use independent credentials and ownership boundaries.

No direct cross-service SQL queries. Use APIs or domain events.

### 15.1 Event Architecture

RabbitMQ handles asynchronous domain messaging.

Important events include:

- TenantCreated
- UserCreated
- SubscriptionActivated
- SubscriptionCancelled
- WalletCredited
- WalletReservationCreated
- WalletReservationCaptured
- WalletReservationReleased
- AIUsageReserved
- AIRequestCompleted
- AIRequestFailed
- MediaGenerationCompleted
- AgentExecutionStarted
- AgentExecutionCompleted
- MCPToolExecuted
- BusinessMemoryUpdated
- KnowledgeIndexed
- SocialPostPublished
- SocialMetricsUpdated
- WorkflowCompleted
- EvaluationCompleted

Use transactional outbox and idempotent consumers.

Every event must have:

- Event ID.
- Event type.
- Event version.
- Tenant ID where applicable.
- Aggregate ID.
- Correlation ID.
- Timestamp.
- Producer.
- Payload.

Events must be versioned and backward compatible where possible.

### 15.2 Storage

Object storage:

- Customer files.
- Generated images.
- Generated videos.
- Audio.
- Voice files.
- Documents.
- Export files.

Vector database:

- Semantic embeddings.
- Knowledge retrieval.
- Business memory retrieval where appropriate.

Use tenant-scoped storage keys and authorization checks.

Files must not be publicly accessible by default.

---

## 16. DEPLOYMENT TOPOLOGY

Production orchestration: Kubernetes.

Infrastructure:

- Docker.
- Kubernetes.
- Cloudflare.
- Kong API Gateway.
- PostgreSQL.
- Redis.
- RabbitMQ.
- Temporal.
- Qdrant.
- S3 / Cloudflare R2.
- OpenTelemetry.
- Prometheus.
- Grafana.
- Loki.
- Vault or managed secrets.

Kubernetes workloads:

1. Next.js frontend.
2. Laravel application services.
3. Python AI services.
4. AI worker pools.
5. Social workers.
6. Media workers.
7. MCP workers.
8. Temporal workers.
9. Queue consumers.
10. Monitoring services.

Use independent horizontal scaling.

Media and AI workloads should have dedicated worker pools with resource limits.

GPU workloads, if introduced, must use separate scheduling and resource policies.

Use managed PostgreSQL and managed infrastructure when economically practical.

A single VPS Docker Compose deployment may be used for development or early testing, not as a substitute for the target high-availability architecture.

---

## 17. REPOSITORY STRUCTURE

Use a monorepo with independent service builds and deployments.

```
ai-bijan/
│
├── apps/
│   ├── landing-web/
│   ├── customer-app/
│   ├── super-admin/
│   └── developer-portal/
│
├── services/
│   ├── identity-service/
│   ├── billing-service/
│   ├── wallet-service/
│   ├── ai-gateway-service/
│   ├── workspace-service/
│   ├── media-service/
│   ├── agent-service/
│   ├── social-service/
│   ├── automation-service/
│   ├── knowledge-service/
│   ├── integration-service/
│   ├── analytics-service/
│   ├── mcp-gateway-service/
│   ├── business-memory-service/
│   ├── context-service/
│   ├── knowledge-graph-service/
│   ├── evaluation-service/
│   └── agent-marketplace-service/
│
├── shared/
│   ├── api-contracts/
│   ├── event-schemas/
│   ├── sdk/
│   ├── design-system/
│   └── testing/
│
├── infrastructure/
│   ├── kubernetes/
│   ├── helm/
│   ├── terraform/
│   ├── monitoring/
│   ├── secrets/
│   └── ci-cd/
│
├── docs/
│   ├── architecture/
│   ├── api/
│   ├── database/
│   ├── migration/
│   ├── security/
│   └── runbooks/
│
└── README.md
```

Every service must have its own Dockerfile, API specification, migrations, tests, health checks, metrics, logs, deployment manifests and operational runbook.

---

## 18. ADMIN AND COMMERCIAL MANAGEMENT

Super Admin must control:

- Tenant management.
- User management.
- Subscription plans.
- Custom pricing.
- AI provider configuration.
- Model catalog.
- Provider cost.
- Retail pricing multiplier.
- AI wallet.
- Credit packages.
- Refunds.
- Transaction audit.
- AI usage.
- Agent catalog.
- MCP registry.
- Integration management.
- Industry packs.
- Feature flags.
- Marketplace management.
- System monitoring.
- Security policies.

Subscription plans and feature entitlements must be configurable without code changes.

Prepaid credit packages must support configurable pricing and credit quantities.

The platform must separate subscription entitlements from AI credit balances.

---

## 19. SAAS CUSTOMER EXPERIENCE

The onboarding journey must be simple.

1. Register account.
2. Create business workspace.
3. Enter business profile.
4. Select industry.
5. Add brand identity.
6. Add products and services.
7. Define target audience.
8. Connect authorized applications.
9. Configure AI permissions.
10. Select subscription.
11. Top up AI credits.
12. Activate AI products.
13. Start using Business Brain.

Customers must have:

- Team collaboration.
- Usage alerts.
- Billing history.
- Credit history.
- Data export.
- Data deletion.
- Notification settings.
- Language settings.
- Security settings.
- Integration management.
- Memory management.

Support white-label functionality for agency and reseller distribution as a later expansion capability.

---

## 20. LEGAL, PRIVACY AND COMPLIANCE

AI BIJAN must implement privacy and governance controls suitable for Malaysia and international expansion.

Requirements:

- PDPA compliance assessment.
- Consent management.
- Data processing records.
- Data retention policies.
- Data deletion workflows.
- Data export.
- Cross-border data transfer assessment.
- Credential protection.
- Access audit.
- Incident response.
- Provider data handling review.
- AI-generated content disclosure where required.
- Platform API policy compliance.

For regulated industries, additional industry-specific controls must be implemented before enabling relevant workflows.

---

## 21. MIGRATION STRATEGY

Use the Strangler Migration Pattern. Do not immediately replace or delete the existing system.

### Phase 0 — Existing System Audit

Audit: repository, branches, framework versions, dependencies, database schema, existing APIs, frontend modules, AI providers, authentication, tenants, permissions, subscription, wallet, payments, BPOS dependencies, cron jobs, queue workers, webhooks, VPS, domains, SSL, storage, backups.

Classify every existing component:

| Class | Meaning |
|---|---|
| KEEP | Reuse without significant changes. |
| REFACTOR | Retain and improve. |
| EXTRACT | Move into an independent service. |
| REPLACE | Replace with a new implementation. |
| RETIRE | Remove after dependency verification. |
| UNKNOWN | Insufficient evidence. |

Do not delete existing tables or modules before dependency analysis.

### Phase 1 — Infrastructure Foundation

Build: monorepo, service templates, Kubernetes environment, API Gateway, service discovery, RabbitMQ, Temporal, PostgreSQL, Redis, observability, secrets management, CI/CD, automated testing.

### Phase 2 — Core Platform

Extract: Identity, Tenant, Billing, Wallet, Payment integration.

Migrate existing customer records with reconciliation.

Only one authoritative system may write wallet balances and transactions during each migration stage.

### Phase 3 — AI Gateway

Build: provider adapters, model catalog, model routing, pricing engine, usage metering, credit reservation, settlement, refund, idempotency, retry protection.

Run old and new AI usage calculations in comparison mode before switching billing authority.

### Phase 4 — AI Products

Migrate: AI Workspace, AI Creative Studio, AI Knowledge, AI Agents, AI Automation, AI API.

### Phase 5 — Intelligence Layer

Implement: MCP Gateway, Business Memory, Context Engine, Business Knowledge Graph, Evaluation and Guardrails, Agent Orchestrator, Agent Marketplace.

### Phase 6 — Autonomous AI Social

Implement: business onboarding, brand intelligence, market research, AI CMO, content calendar, creative generation, social OAuth, publishing, community management, lead detection, analytics, optimization, autonomy policies.

### Phase 7 — Retire Non-AI Dependencies

After full dependency and migration verification:

- Remove BPOS navigation.
- Retire non-AI POS functions.
- Retire unrelated ERP functions.
- Remove unused routes.
- Archive required historical data.
- Disable obsolete jobs.
- Remove obsolete dependencies.

Do not remove shared identity, payment, tenant or integration components merely because they were previously used by BPOS.

### Phase 8 — Production Cutover

- Gradual traffic migration.
- Monitoring.
- Billing reconciliation.
- Wallet reconciliation.
- Backup verification.
- Disaster recovery tests.
- Security testing.
- Rollback validation.
- Legacy retirement.

---

## 22. DEVELOPMENT PRIORITIES

Development must be phased.

| Wave | Contents |
|---|---|
| **WAVE 1 — FOUNDATION** | Identity, Tenant, Billing, Wallet, API Gateway, RabbitMQ, PostgreSQL, Security, Observability |
| **WAVE 2 — AI ENGINE** | AI Gateway, model catalog, provider adapters, pricing, usage metering, credit settlement |
| **WAVE 3 — AI PRODUCTS** | Workspace, Creative Studio, Knowledge, AI API |
| **WAVE 4 — BUSINESS BRAIN** | Business Memory, Context Engine, Knowledge Graph, MCP Gateway, Business Command Center |
| **WAVE 5 — AGENTIC PLATFORM** | Agent Orchestrator, Multi-Agent System, Agent Builder, Automation, Evaluation, Guardrails |
| **WAVE 6 — AUTONOMOUS MARKETING** | AI Social, AI CMO, publishing, community management, analytics, optimization |
| **WAVE 7 — GLOBAL ECOSYSTEM** | Agent Marketplace, white-label, Industry Intelligence Packs, international payments, regional deployment, advanced analytics |

---

## 23. PRODUCTION ACCEPTANCE CRITERIA

The system must pass:

**Tenant Security**
- No cross-tenant data leakage.
- Tenant-scoped authorization.
- Isolated file access.
- Isolated memory retrieval.
- Isolated MCP connections.

**Wallet and Billing**
- No duplicate debit during retries.
- Correct reservation and settlement.
- Complete transaction audit.
- Successful reconciliation.

**AI Gateway**
- Provider routing works.
- Usage is recorded.
- Costs are calculated correctly.
- Failover is controlled.

**Media**
- Jobs recover after worker failure.
- Job status is persistent.
- Storage permissions work.

**Agent**
- Tool permissions enforced.
- Execution limits enforced.
- Budget limits enforced.
- Agent cancellation works.
- Execution audit is complete.

**MCP**
- Unauthorized tools cannot execute.
- Revoked credentials cannot be reused.
- Tool calls are audited.
- Tenant isolation is enforced.

**Business Brain**
- Memory sources are traceable.
- Verified facts are distinguished from assumptions.
- Retrieval respects permissions.
- Memory correction and deletion work.

**Social**
- Publishing follows tenant permissions.
- Rate limits work.
- Emergency stop works.
- Platform API restrictions are respected.

**Infrastructure**
- Backups work.
- Restore is tested.
- Rollback works.
- Monitoring alerts work.
- No secrets are exposed in logs.

Initial operational availability target: 99.9%, subject to actual load testing and operational capability.

---

## 24. TECHNICAL DOCUMENTATION REQUIRED

Before major production implementation, create:

1. System Architecture Document.
2. Deployment Architecture Document.
3. Microservice Technical Specifications.
4. Database ERD for each service.
5. API Contracts.
6. Event Schemas.
7. Authentication Design.
8. Tenant Isolation Design.
9. AI Gateway Specification.
10. Wallet and Pricing Algorithms.
11. MCP Security Specification.
12. Business Memory Data Model.
13. Context Engine Specification.
14. Knowledge Graph Model.
15. Multi-Agent Execution Specification.
16. AI Social Autonomous Workflow.
17. AI Evaluation Framework.
18. Kubernetes Infrastructure Specification.
19. CI/CD Pipeline Specification.
20. Migration Mapping.
21. Rollback Plan.
22. Disaster Recovery Plan.
23. Security and Privacy Specification.
24. Production Runbooks.
25. Testing and Acceptance Plan.

All documentation must be version-controlled.

---

## 25. MASTER DEVELOPMENT INSTRUCTIONS FOR AI CODING AGENTS

You are working on AI BIJAN, an AI-native multi-tenant SaaS platform.

Your responsibility is to implement the approved architecture, not independently redesign the product or remove existing functionality.

**MANDATORY RULES:**

1. Audit the existing repository before modifying code.
2. Identify the active production branch and current deployment.
3. Inspect database schema and dependencies.
4. Never assume a feature exists without verifying its implementation.
5. Never claim a migration is complete without evidence.
6. Never delete existing modules or database tables without approval and dependency verification.
7. Follow domain ownership.
8. Do not access another service's database directly.
9. Use documented APIs and versioned events.
10. Enforce tenant isolation in every service.
11. Protect wallet transactions using atomic operations and idempotency.
12. Route all AI usage through AI Gateway.
13. Enforce the official provider-cost multiplier of 12, subject to configurable Super Admin pricing.
14. Use MCP through the authorized gateway and registry.
15. Use Business Brain for persistent business context.
16. Enforce Context Engine permission filtering.
17. Use Temporal for durable long-running workflows.
18. Use RabbitMQ for asynchronous domain events.
19. Use OpenAPI for REST API contracts.
20. Use automated tests for every critical operation.
21. Never expose API keys or credentials.
22. Never execute unrestricted agent tools.
23. Preserve customer data during migration.
24. Provide rollback procedures for production changes.
25. Document every architecture change.

For every implementation task, report:

- Objective.
- Existing implementation.
- Files affected.
- Database changes.
- API changes.
- Event changes.
- Security implications.
- Tests executed.
- Test results.
- Deployment impact.
- Rollback plan.
- Remaining issues.

Use evidence from the repository, database and runtime environment.

Do not mark features as completed merely because code has been generated.

Distinguish clearly between: **Planned**, **Implemented**, **Tested**, **Verified in staging**, **Verified in production**.

If critical information is missing, investigate before making assumptions.

Do not perform destructive production operations without explicit approval.

---

## 26. FINAL ARCHITECTURE VISION

AI BIJAN must evolve into a global AI Business Growth Platform.

The platform must provide:

- **ONE ACCOUNT** — One unified identity.
- **ONE BUSINESS BRAIN** — One persistent business intelligence layer.
- **ONE MEMORY** — Shared, controlled business context.
- **ONE MCP ECOSYSTEM** — Connected business tools and applications.
- **ONE AI GATEWAY** — Multi-provider AI infrastructure.
- **ONE WALLET** — Unified prepaid AI credits.
- **ONE AGENTIC PLATFORM** — Autonomous and collaborative AI agents.
- **ONE COMMAND CENTER** — Centralized business AI management.
- **ONE ECOSYSTEM** — Multiple AI products serving every industry.

The strategic advantage of AI BIJAN is not merely access to different AI models.

Its long-term value comes from combining:

- Persistent Business Intelligence.
- Business Memory.
- MCP Integrations.
- Multi-Agent Orchestration.
- Autonomous Execution.
- Business Knowledge.
- Performance Learning.
- Unified AI Infrastructure.

**AI BIJAN — The Intelligence Behind Every Business.**

*Every Business Deserves a Boardroom.*

*Your AI Team, in the Room.*

---

**END OF MASTER TECHNICAL ARCHITECTURE SPECIFICATION v1.0**
