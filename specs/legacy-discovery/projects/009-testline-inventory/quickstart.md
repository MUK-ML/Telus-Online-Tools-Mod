# Quickstart — Testline Inventory

1. **Prereqs**: Docker, MySQL with two schemas (tool + Single Login). The tool schema DDL is not in the repo; obtain it from an environment (Q7).
2. **Environment** (do not commit): `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`, `DB_NAME_TESTLINE_INVENTORY`, `DB_NAME_SL`; build-time `AWS_SES_ACCESS_KEY`, `AWS_SES_SECRET_KEY`, and `DOMAIN_NAME` for Apache.
3. **Config rows** in `configuration`: `single_login_url`, `single_login_site_id`, `single_login_passcode` (must equal the SL `info_sites.passcode`), `session_timeout`, `sim_expiry_range`, `template` (`bootstrap5.0`), `default_record_limit`.
4. **SL side**: an `info_sites` row whose `login_url` points to `https://<host>/testline_inventory/index.php?module=login&do=single_login`; users linked through `users_references`.
5. **Build/run**: `docker build -t testline-inventory .` then run with the env above, mapping 8080. `docker-compose.yaml` maps 80→8080 with a bind mount (dev only); `init.sh` is a XAMPP helper.
6. **Verify**: `GET /healthz` returns `ok`; launch the tool from SL and expect a redirect to `index.php?module=index&do=main`; as a non-admin, `module=system` shows the access error.
7. **Smoke**: create a SIM with a test ICCID, change a field, confirm a history row; export CSV; bulk-delete the test SIM.
8. **Mailer**: not wired to a scheduler; see Q2.
9. **Deploy**: `cicd/deployment/skaffold*.yaml` + Helm values `testline-inventory-{dev,st,pr}.yaml`; secrets from a mounted `secretRef`.
