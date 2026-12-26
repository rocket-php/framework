# What is not included

- **Database**: use PDO or any library, registered in a [service provider](container.md).
- **Templates**: return `Response::html()` with the renderer of your choice.
- **Sessions, users, CSRF protection, password reset**: none are built in. If you authenticate with cookies, you must add CSRF protection yourself.
- **Rate limiting and CORS**: write [middleware](middleware.md).
- **Queues, scheduling, mail, caching**: none.
- **Route and service cache**: discovery runs on every request, which is the first thing to change for performance.
- **Translated messages**: validation messages are English only.
- **Streaming responses**: the body is a string held in memory.
