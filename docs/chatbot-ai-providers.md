# Chatbot AI providers

The public real-estate chatbot uses the existing `PublicRealEstateAssistant` and its read-only CRM search tools. Select a text provider and a compatible model with environment variables; provider changes do not change the tools, CRM search services, database, session handling, routes, or widget.

## Gemini development setup

Add these values to the local `.env` file:

```dotenv
CHATBOT_AI_PROVIDER=gemini
CHATBOT_AI_MODEL=gemini-3.5-flash-lite
GEMINI_API_KEY=YOUR_GEMINI_API_KEY
OPENAI_STORE=false
```

The model identifier is a configurable example. Confirm that it is currently available to your Gemini API account and compatible with Laravel AI SDK 1.4.3 before testing. Gemini Free Tier is for development testing only. Use synthetic, non-sensitive questions and do not assume requests are unlimited; quotas and availability can vary.

## OpenAI setup

To switch the chatbot to OpenAI, set:

```dotenv
CHATBOT_AI_PROVIDER=openai
CHATBOT_AI_MODEL=YOUR_SELECTED_OPENAI_MODEL
OPENAI_API_KEY=YOUR_OPENAI_API_KEY
OPENAI_STORE=false
```

Choose a currently available model compatible with the installed SDK and your account. The application does not select or hardcode an OpenAI model. Keep the Gemini key/configuration if you want to switch back during development.

`OPENAI_STORE=false` disables the SDK's OpenAI response storage option. It is not a Zero Data Retention guarantee.

## Apply configuration changes

After editing `.env`, clear cached Laravel configuration:

```sh
php artisan config:clear
```

The selected provider key and a model are required. The public chatbot returns its generic French 503 response if either is missing or if the provider call fails.

## Public request timeouts and bounded agent steps

The public agent uses a 30-second HTTP timeout for each provider generation request and a maximum of three SDK generation steps by default. Both are configurable with `CHATBOT_AI_REQUEST_TIMEOUT_SECONDS` (bounded to 5–60 seconds) and `CHATBOT_AI_MAX_STEPS` (bounded to 1–5). A semantic embedding request has its separate `RAG` timeout in `config/chatbot-rag.php` (20 seconds by default).

In the installed Laravel AI SDK v1.4.3, `maxSteps` is the maximum number of sequential provider generation steps. Tools requested in the final step are not executed; the SDK returns a failed tool result identifying that the step budget was reached. The controller treats that specific result as an incomplete turn and does not save it. The configured agent maximum remains 3 until the operator completes the controlled four-step test against the existing Edge session.

The SDK's `HandlesFailoverErrors` wrapper calls Laravel's `retry()` with two total attempts for HTTP 429 and overloaded statuses (502, 503, 504, 520, 522, 524) only when the response has an integer `Retry-After` header from 0 through 10 seconds. That means at most one retry, after the indicated delay. Connection exceptions are not retried by this wrapper. This behavior is internal to the installed SDK; there is no application `.env` setting to tune it. The configured single Gemini provider also means provider failover does not add another provider attempt.

`CHATBOT_PHP_MAX_EXECUTION_SECONDS` controls PHP's per-request execution limit separately (180 seconds by default, bounded to 30–300). The normal upper budget at defaults is three generation requests plus at most two tool-result rounds; a semantic tool call can add its separate embedding request. Provider or database latency and multiple tool calls in one provider step still affect wall time, so this is a bounded request budget, not a response-time guarantee. The SDK's maximum steps bound the generation loop; they do not guarantee the model will choose the correct tools.

For a four-step diagnostic run at 30 seconds per generation request, generation takes up to 120 seconds without retries. One 20-second semantic embedding call brings that planned path to about 140 seconds plus database/tool work. If every generation call qualifies for the SDK retry, its theoretical maximum is 4 × (2 × 30 + 10) = 280 seconds; one semantic embedding call can add up to 2 × 20 + 10 = 50 seconds. That is 330 seconds plus database/tool work, above the current 180-second PHP limit. Three semantic tool rounds could raise the same theoretical estimate to 430 seconds plus database/tool work. Those retry maxima require each response to have an eligible `Retry-After` header, and PHP would terminate the request at its configured limit. Repeated tool calls therefore mean `max_steps` is not a strict wall-clock bound. Measure the controlled operator run before changing defaults or server limits.

The serving stack must permit the PHP request to finish first. For a 180-second application limit, configure PHP `max_execution_time` to at least 180 seconds, PHP-FPM `request_terminate_timeout` above that (for example 210 seconds), and any outer proxy timeout above the FPM limit. For Nginx FastCGI deployments, set `fastcgi_read_timeout` above the FPM limit; for Apache deployments, ensure `Timeout` and any `ProxyTimeout` are also higher. These are deployment settings and are not changed by Laravel's `set_time_limit()` call. Validate the effective values in the actual hosting environment.

Optional safe per-turn diagnostics are disabled by default. Set `CHATBOT_DIAGNOSTICS_ENABLED=true` temporarily when investigating. Logs then contain provider status codes, tool names and success flags, semantic search outcome, embedding/retrieval outcomes, and SQLite accepted/rejected counts. They do not include the visitor message, tool arguments/results, CRM text, provider exception messages, request bodies, or credentials. Turn diagnostics are request-scoped and do not register global event listeners.

## Optional provider smoke test

The command is opt-in and refuses to run in production. It makes real provider requests only when explicitly invoked with `--live`:

```sh
php artisan chatbot:provider-smoke-test --live
```

It tests the provider/model in `.env` and runs both the available-property and published-project prompts. To override the values for this invocation:

```sh
php artisan chatbot:provider-smoke-test --live --provider=gemini --model=gemini-3.5-flash-lite --check=property
php artisan chatbot:provider-smoke-test --live --provider=openai --model=YOUR_SELECTED_OPENAI_MODEL --check=project
```

Use `--check=property`, `--check=project`, or `--check=both`. The command reports elapsed time and considers a check successful only when the expected tool call appears in the SDK response and has a successful result. It does not print model answers or CRM results and does not save conversation history. Each check can incur provider usage. Automated tests fake the Agent and do not make provider requests.

## Browser widget check

1. Configure the desired provider, model, and API key, then run `php artisan config:clear`.
2. Start the application with the project's normal local development command and open the public site in a browser.
3. Ask one question about currently available properties and another about published projects.
4. Confirm the widget displays a response and that its reset action clears the displayed conversation.
5. If the provider returns the generic unavailable response, check the local application log for the safe provider/model/exception-class diagnostic. Do not paste prompts, customer information, or API keys into logs or support reports.

## Privacy and troubleshooting

- Test with synthetic, non-sensitive prompts. Do not use real client, employee, inquiry, or transaction information.
- Keep API keys only in local environment configuration or a secret manager. Never commit `.env` or include keys in screenshots, logs, or command output.
- The chatbot's CRM tools search only published and available properties or published projects. The smoke command uses those same tools and performs no CRM writes.
- A 401 or 403 from a provider commonly indicates an invalid key, missing access, or account/project permission issue.
- A 404 commonly indicates that the configured model or endpoint is unavailable to the account.
- A 429 commonly indicates a rate limit, request quota, or billing limit. Free access does not imply unlimited requests.
- Provider 5xx or connection errors may be temporary; check provider status and retry later.
- The public endpoint intentionally returns a generic 503 for provider failures. Its server log records only the provider, model, and exception class, never prompt text, credentials, conversation history, or response content.
