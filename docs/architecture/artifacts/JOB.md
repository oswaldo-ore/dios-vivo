# JOB

## Responsibility
Execute one queued responsibility.

## Location
Presentation/Jobs/

## Rules
- One file per job.
- Delegate to Action.
- Use a dedicated coordinator to dispatch related jobs when needed.
- Define retries and idempotency.

## Testing
Test dispatch, retries and duplicate delivery as applicable.
