# Graph Report - DeTai  (2026-12-27)

## Corpus Check
- 63 files · ~21,283 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 5 file(s) not represented in the graph (top: (none) 4, .example 1)

## Summary
- 290 nodes · 693 edges · 16 communities (11 shown, 5 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 59 edges (avg confidence: 0.86)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `61200488`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Backend Controllers & Auth
- Frontend Catalog Components
- Frontend Package Dependencies
- Architecture Docs & Specs
- Backend Entry & Controllers
- Frontend API & Hooks
- Backend Env & JWT
- Backend HTTP Router
- Legacy Client & Modal
- Auth Middleware
- Public Icon Sprite
- Oxlint Configuration
- Hero Isometric Graphic
- Favicon Vector Asset
- Vite Logo Asset
- React Logo Asset

## God Nodes (most connected - your core abstractions)
1. `Request` - 62 edges
2. `HomePage()` - 15 edges
3. `Response` - 14 edges
4. `Database` - 12 edges
5. `Validator` - 11 edges
6. `react` - 11 edges
7. `OrderController` - 10 edges
8. `ProductController` - 10 edges
9. `AuthController` - 9 edges
10. `Router` - 9 edges

## Surprising Connections (you probably didn't know these)
- `VÉLA Studio App Shell` --conceptually_related_to--> `Frontend Stack (React 19, Vite 8, oxlint)`  [INFERRED]
  frontend/index.html → AGENTS.md
- `React + Vite + Oxlint Setup` --conceptually_related_to--> `Frontend Stack (React 19, Vite 8, oxlint)`  [INFERRED]
  frontend/README.md → AGENTS.md
- `Clothing Store PHP REST API` --conceptually_related_to--> `Backend Stack (Pure PHP >= 8.0, PDO, JWT HS256)`  [INFERRED]
  backend/README.md → AGENTS.md
- `Modular Frontend Directory Architecture` --conceptually_related_to--> `Frontend Stack (React 19, Vite 8, oxlint)`  [INFERRED]
  docs/frontend-structure.md → AGENTS.md
- `Orders API & State Machine (/api/orders/*)` --implements--> `DB Transaction & Deadlock Prevention Pattern`  [INFERRED]
  backend/README.md → AGENTS.md

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Clothing Store Full-Stack Architecture** — agents_clothing_store, agents_frontend_stack, agents_backend_stack, agents_mysql_schema [EXTRACTED 1.00]

## Communities (16 total, 5 thin omitted)

### Community 0 - "Backend Controllers & Auth"
Cohesion: 0.14
Nodes (6): AuthController, CategoryController, OrderController, ProductController, VariantController, Request

### Community 1 - "Frontend Catalog Components"
Cohesion: 0.08
Nodes (26): App(), CatalogToolbar(), CategoryTabs(), FilterControls(), ProductCard(), ProductGrid(), ProductModal(), ProductSkeleton() (+18 more)

### Community 2 - "Frontend Package Dependencies"
Cohesion: 0.08
Nodes (30): dependencies, react@^19.3.1, react-dom@^19.3.1, devDependencies, oxlint@^1.97.0, @types/react@^19.3.3, @types/react-dom@^19.3.0, vite@^8.4.3 (+22 more)

### Community 3 - "Architecture Docs & Specs"
Cohesion: 0.07
Nodes (17): Backend Stack (Pure PHP >= 8.0, PDO, JWT HS256), Clothing Store (DeTai), Frontend Stack (React 19, Vite 8, oxlint), MySQL 8.0 Database (clothing_store), Admin Stats API (/api/admin/stats), Auth API (/api/auth/*), Categories API (/api/categories/*), Orders API & State Machine (/api/orders/*) (+9 more)

### Community 4 - "Backend Entry & Controllers"
Cohesion: 0.12
Nodes (6): Database, AdminController, HealthController, UserController, Response, Validator

### Community 5 - "Frontend API & Hooks"
Cohesion: 0.27
Nodes (9): getCategories(), checkHealth(), API_BASE, apiGet(), getProductById(), getProducts(), PAGE_LIMIT, useHealthCheck() (+1 more)

### Community 6 - "Backend Env & JWT"
Cohesion: 0.22
Nodes (3): {closure#2}(), Env, Jwt

### Community 8 - "Legacy Client & Modal"
Cohesion: 0.36
Nodes (6): API_BASE, formatPriceVND(), GENDER_LABELS, CategoryArtwork(), ProductCard(), ProductModal()

### Community 10 - "Public Icon Sprite"
Cohesion: 0.29
Nodes (6): bluesky-icon, discord-icon, documentation-icon, github-icon, social-icon, x-icon

### Community 11 - "Oxlint Configuration"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 12 - "Hero Isometric Graphic"
Cohesion: 0.83
Nodes (3): Dashed Alignment Guides, Lower Purple Gradient Slab, Upper Wireframe Slab

## Knowledge Gaps
- **19 isolated node(s):** `MySQL 8.0 Database (clothing_store)`, `Admin Stats API (/api/admin/stats)`, `Auth API (/api/auth/*)`, `Categories API (/api/categories/*)`, `Products & Variants API (/api/products/*, /api/variants/*)` (+14 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 69 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **5 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Request` connect `Backend Controllers & Auth` to `Backend Entry & Controllers`, `Backend HTTP Router`, `Auth Middleware`?**
  _High betweenness centrality (0.083) - this node is a cross-community bridge._
- **What connects `MySQL 8.0 Database (clothing_store)`, `Admin Stats API (/api/admin/stats)`, `Auth API (/api/auth/*)` to the rest of the system?**
  _19 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Backend Controllers & Auth` be split into smaller, more focused modules?**
  _Cohesion score 0.13541666666666666 - nodes in this community are weakly interconnected._
- **Why does `react` connect `Frontend Catalog Components` to `Frontend Package Dependencies`, `Frontend API & Hooks`, `Legacy Client & Modal`?**
  _High betweenness centrality (0.079) - this node is a cross-community bridge._
- **Should `Frontend Catalog Components` be split into smaller, more focused modules?**
  _Cohesion score 0.07918552036199095 - nodes in this community are weakly interconnected._
- **Why does `Router` connect `Backend HTTP Router` to `Backend Entry & Controllers`?**
  _High betweenness centrality (0.020) - this node is a cross-community bridge._
- **Should `Frontend Package Dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.08266129032258064 - nodes in this community are weakly interconnected._