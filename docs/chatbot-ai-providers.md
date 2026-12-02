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
