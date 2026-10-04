# GadingPro Surabaya

Laravel 12 (PHP 8.2), Blade, Tailwind 4, Alpine, AOS, Vite, MySQL.

## Schema and relationships
users.role: admin/agent/customer; users hasMany properties via agent_id.
properties hasMany property_images, belongsTo agent, belongsToMany facilities via property_facilities.
users belongsToMany favorite properties via favorites (unique user_id + property_id).
Prices: IDR decimal(16,2), rent prices are per year. Public states: active/sold/rented; draft/inactive hidden.

## Routes and security
Public: /, /properties, /properties/{slug}, /agents, /agents/{id}, /about, /contact.
Guest: /login, /register, /forgot-password, /reset-password/{token}.
Customer: /favorites. Authenticated: /profile and POST /logout.
Agent: /agent/dashboard and /agent/properties resource.
Admin: /admin/dashboard, /admin/properties, /admin/agents, /admin/customers.
RoleMiddleware gates dashboard routes. PropertyPolicy enforces ownership on edit/delete, including direct URL access. Public registration always creates customer; role excluded from mass assignment. Login rate limited. Laravel password broker, CSRF, server validation, escaped Blade output.

## Responsibilities
PublicPropertyController handles discovery; AgentController profiles; FavoriteController saved properties.
ManagedPropertyController delegates transactions/image persistence to PropertyService and validation to PropertyRequest.
DashboardController statistics, AdminUserController agent management, ProfileController account details.
Blade components provide navigation, cards, form controls, badges, search, filters, modal, statistics, empty states, pagination, sidebar.

## Implementation order
1. Schema, models, auth and access policy.
2. Public discovery and property/agent detail.
3. Dashboard CRUD, images and favorites.
4. Admin management, responsive interface, animations and verification.

Seed content is explicitly demonstration data. Local SVG architecture illustrations are placeholders, never external image APIs. Replace through listing upload before public launch. Contact numbers are intentionally empty until the team supplies verified contacts.
