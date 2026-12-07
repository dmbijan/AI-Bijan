# Implementation status vs MASTER-ARCHITECTURE v1.0

**Measured 2026-12-07 against the code on `rilis/ai-bijan-my` + branch `t251-integrasi` (not deployed).**
Only five states are allowed, per §25 of the master document: Planned, Implemented, Tested,
Verified in staging, Verified in production.

| Master § | Capability | State | Evidence / what is missing |
|---|---|---|---|
| §1.1 | Laravel backend, Filament admin | Verified in production | Live at ai.bijan.my, admin at `/admin`. |
| §1.1 | PostgreSQL | Planned | Production and dev both run SQLite. |
| §1.1 | Domain-oriented microservices | Planned | One monolith; module folders in `app/Modules/` are the interim domain boundary. |
| §1.1 | RabbitMQ, Temporal, Redis-as-infra, Qdrant, Kubernetes | Planned | None installed. |
| §5 | Business Brain: profile + verified memory + knowledge into every AI call | Tested | `BrainContextService`, `BusinessBrainTest` 8/8, branch `t251-brain-context`. Not deployed. |
| §5.3 | Memory record fields (source, confidence, version, retention) | Partially implemented | Verify each field against `ai_memory_items` before claiming §5.3. |
| §7 | AI Gateway: provider adapters, usage metering, cost × 12 | Verified in production (text path) | `AiModelRatesTest` 6/6; 11 catalog models carry provider costs. |
| §7.1 | Atomic wallet reservation → capture → release | Verified in production | T-248 wallet spend + lhdn credit reservations live (`53eb5ff`, `1a13a31`). |
| §7.2 | Image / video / audio priced through the pricing engine | Tested (image, video), not production | Image and AI-video branches price jobs in `gen_ai_jobs.cost_rm`; flat rates, not provider-cost × 12 yet. |
| §8 | AI Social: write → image → schedule → publish | Tested (branches), publishing Verified in production for manual posts | 10 real connectors; OAuth built (`t251b-oauth`, 17 tests) but inactive without Meta/TikTok app credentials; schedule jobs live (every minute / 5 minutes). |
| §8.1 | AI CMO with 10 specialised agents | Planned | Agent roster does not yet contain the ten roles. |
| §8.3 | Autonomy policies, emergency stop | Verified in production | `SocialPolicyService`, policy endpoints. |
| §9 | Multi-agent orchestration | Planned | Single-agent tool use only. |
| §12 | Command Center, Goal Manager | Partially implemented | Dashboard modules exist; Goal Manager does not. |
| §13 | Industry packs | Planned | No pack format in code. |
| §14 | Tenant isolation | Tested | `AUDIT-TENANT-ISOLATION.md` + tenant isolation tests; no cross-tenant leak found so far, no external audit. |
| §14 | OAuth2 / OIDC, API key rotation, Vault | Partially implemented | Sanctum bearer tokens + permissions; no OIDC or secret manager. |
| §15 | Per-service databases, event bus | Planned | Single SQLite database; no domain events. |
| §21 | Strangler migration | Planned | Phase 0 audit exists (`AUDIT-BASELINE.md`); phases 1–8 not started. |

**Rule:** update this table whenever a row changes state, and cite the test or deploy that
proves it. A row may not move to "Verified in production" from a branch alone.
