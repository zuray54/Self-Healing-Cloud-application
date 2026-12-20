# Self-Healing Cloud — PHP Demo Application

This is the application component for the Self-Healing Cloud project. It provides a dashboard, a password-protected controlled-failure button, and a health endpoint for a Kubernetes liveness probe.

## Requirements

- Docker Desktop
- Docker Compose
- A modern web browser

## Run locally

1. Open PowerShell in this project folder.
2. Copy `.env.example` to `.env`.
3. Change `CRASH_PASSWORD` in `.env` to a strong demo-only password.
4. Build and start:

```powershell
docker compose up --build -d
```

5. Open `http://localhost:8085`.
6. Health endpoint: `http://localhost:8085/health.php`.

Check container logs:

```powershell
docker compose logs -f
```

Stop the app:

```powershell
docker compose down
```

## How the controlled failure works

- The Crash Me form sends a password-protected POST request with a CSRF token.
- The app writes `/tmp/self-healing-cloud-crash.flag` inside the container.
- `/health.php` returns HTTP 500 while that marker exists.
- The Kubernetes liveness probe will restart the affected container after its failure threshold is reached.
- The marker is stored in the container's temporary filesystem, so it disappears when the container restarts.

This is intentionally a controlled health-check failure, not an operating-system crash. It lets Kubernetes demonstrate recovery in a repeatable way.

## Kubernetes

A sample single-node K3s Deployment is in `k8s/deployment.yaml`. Before applying it, create a Kubernetes Secret for `CRASH_PASSWORD` and replace the sample image name with the image you build and push.

```bash
kubectl create secret generic self-healing-app-secret \
  --from-literal=CRASH_PASSWORD='YOUR_STRONG_DEMO_PASSWORD'
```

Then edit the image in `k8s/deployment.yaml` and apply:

```bash
kubectl apply -f k8s/deployment.yaml
kubectl get pods -w
```

The sample uses two replicas, a ClusterIP Service, and an HTTP liveness probe on `/health.php`.

## Security notes

- Do not commit `.env` or real credentials.
- In Kubernetes, store the crash password in a Secret.
- The crash endpoint requires a password and CSRF token.
- The failure simulation is intended only for a controlled academic demo.
- This application does not yet include the Prometheus rules, Alertmanager receiver, Python AI integration, Telegram bot, or GitHub Actions workflow. Those are later project phases.
