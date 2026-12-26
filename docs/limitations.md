# What is not included

- **Database**: use PDO or any library, registered in a [service provider](container.md).
- **Templates**: return `Response::html()` with the renderer of your choice.
- **Sessions, users, CSRF protection, password reset**: none are built in. If you authenticate with cookies, you must add CSRF protection yourself.
- **Rate limiting and CORS**: write [middleware](middleware.md).
- **Queues, scheduling, mail, caching**: none.
- **Compiled matching and autowiring**: the [discovery cache](operations.md#discovery-cache) skips scanning, but routes are still matched one by one and constructors are still reflected.
- **Translated messages**: validation messages are English only.
- **Streaming responses**: the body is a string held in memory.
