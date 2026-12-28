# Self-hosted Database Agent AI gateway

The admin page can call a separately hosted, self-managed inference gateway. The gateway is not part of Render and must not expose Ollama directly to the public internet.

## Render environment variables

Set both variables on the NEET Society web service:

- `NEET_AI_GATEWAY_URL`: full HTTPS URL for the gateway diagnosis endpoint, for example `https://your-private-gateway.example/diagnose`.
- `NEET_AI_GATEWAY_TOKEN`: a long random bearer token shared only with the gateway.

Do not commit either value to GitHub or place them in frontend JavaScript.

## HTTP contract

Render sends an authenticated HTTPS POST:

```json
{
  "findings": [
    {
      "title": "Unexpected account roles",
      "description": "Accounts whose role is not student or admin.",
      "count": 0
    }
  ],
  "total_issues": 0
}
```

The gateway must validate the bearer token, cap request size, validate the fields and counts, and pass only these aggregate findings to the self-hosted model. It must not have access to Render's database credentials or run SQL.

Expected JSON response:

```json
{
  "status": "completed",
  "diagnosis": "The supplied integrity checks passed.",
  "risk_level": "low",
  "recommended_action": "No action is required for these checks."
}
```

The response fields `diagnosis` and `recommended_action` are required strings. `risk_level` may be `low`, `medium`, `high`, or `unknown`.

## Security and deployment notes

- Use HTTPS with certificate verification; do not disable TLS checks.
- Keep the Ollama listener private. Do not publish port 11434.
- Use a private network or authenticated tunnel between the gateway and the inference machine.
- The model is advisory only. This integration does not implement database repairs, SQL execution, or automatic actions.
- The gateway should return a small JSON response and enforce a short inference timeout.
- Colab is suitable for temporary testing only; it is not a persistent production host. A stopped Colab runtime makes the diagnosis unavailable.
- Until a persistent self-hosted inference host and gateway are deployed, leave the Render environment variables unset. The existing integrity scan continues to work without AI.
