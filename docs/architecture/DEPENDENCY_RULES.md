# Dependency rules

- Domain is framework-independent in new code.
- Application depends on domain contracts, not transport or Eloquent.
- Infrastructure implements contracts and wraps legacy persistence.
- Presentation invokes application use cases.
- Resolve dependencies through Laravel's container.
- Cross-module access uses explicit public contracts or use cases.
- Shared must not depend on modules.
