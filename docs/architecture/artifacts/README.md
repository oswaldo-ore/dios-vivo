# Artifact index

## Reading policy

Start with the relevant artifact's **Quick Contract** and **Naming Convention** sections to identify its purpose, boundaries, dependencies and artifact-specific naming. Read the rest of that same file when implementation details, exceptions, integration behavior or tests matter. Do not load every artifact by default. Quick Contracts summarize the specifications; they are not a separate source of normative authority. Architecture standards remain authoritative, and each artifact specification specializes them. If the Quick Contract, detailed specification or general standard conflict, stop and report the conflict.


Read only relevant artifact rules. Each artifact's Naming Convention is the source for its names. Cross-cutting standards are authoritative in [dependency injection](../DEPENDENCY_INJECTION.md) and [dependency rules](../DEPENDENCY_RULES.md). Artifact examples illustrate these rules; if inconsistent, stop and report the conflict. All examples are illustrative and require adaptation to audited schema and SDK. Supporting ports such as ExpenseAuthorizerInterface and IdGeneratorInterface belong in Application/Contracts/ and must be defined before implementation.

- [domain/ENTITY](domain/ENTITY.md)
- [domain/VALUE_OBJECT](domain/VALUE_OBJECT.md)
- [domain/DOMAIN_CONTRACT](domain/DOMAIN_CONTRACT.md)
- [domain/REPOSITORY_CONTRACT](domain/REPOSITORY_CONTRACT.md)
- [domain/AGGREGATE](domain/AGGREGATE.md)
- [domain/DOMAIN_SERVICE](domain/DOMAIN_SERVICE.md)
- [domain/DOMAIN_EVENT](domain/DOMAIN_EVENT.md)
- [domain/SPECIFICATION](domain/SPECIFICATION.md)
- [domain/DOMAIN_EXCEPTION](domain/DOMAIN_EXCEPTION.md)
- [domain/ENUM](domain/ENUM.md)
- [application/DTO](application/DTO.md)
- [application/APPLICATION_CONTRACT](application/APPLICATION_CONTRACT.md)
- [application/ACTION](application/ACTION.md)
- [application/APPLICATION_SERVICE](application/APPLICATION_SERVICE.md)
- [application/WORKFLOW](application/WORKFLOW.md)
- [application/APPLICATION_EXCEPTION](application/APPLICATION_EXCEPTION.md)
- [infrastructure/MODEL](infrastructure/MODEL.md)
- [infrastructure/MAPPER](infrastructure/MAPPER.md)
- [infrastructure/REPOSITORY](infrastructure/REPOSITORY.md)
- [infrastructure/ADAPTER](infrastructure/ADAPTER.md)
- [infrastructure/CLIENT](infrastructure/CLIENT.md)
- [infrastructure/PROVIDER](infrastructure/PROVIDER.md)
- [infrastructure/CACHE_ADAPTER](infrastructure/CACHE_ADAPTER.md)
- [infrastructure/QUEUE_DISPATCHER](infrastructure/QUEUE_DISPATCHER.md)
- [infrastructure/AUTHORIZATION_ADAPTER](infrastructure/AUTHORIZATION_ADAPTER.md)
- [presentation/CONTROLLER](presentation/CONTROLLER.md)
- [presentation/REQUEST](presentation/REQUEST.md)
- [presentation/INPUT](presentation/INPUT.md)
- [presentation/RESOURCE](presentation/RESOURCE.md)
- [presentation/MIDDLEWARE](presentation/MIDDLEWARE.md)
- [presentation/VALIDATION_RULE](presentation/VALIDATION_RULE.md)
- [presentation/TOOL](presentation/TOOL.md)
- [presentation/MCP_SERVER](presentation/MCP_SERVER.md)
- [presentation/JOB](presentation/JOB.md)
- [presentation/CONSOLE_COMMAND](presentation/CONSOLE_COMMAND.md)
- [presentation/LISTENER](presentation/LISTENER.md)
- [testing/TEST](testing/TEST.md)
- [testing/MOCK](testing/MOCK.md)
- [testing/FAKE](testing/FAKE.md)
- [testing/FIXTURE](testing/FIXTURE.md)

- [shared/BASE_DTO](shared/BASE_DTO.md)
- [shared/HELPER](shared/HELPER.md)
