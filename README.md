# Self-Healing Cloud

An auto-recovery system with AI-powered incident explanation.

When the application crashes, Kubernetes restarts it automatically, Prometheus observes the restart and fires an alert, and an AI service reads the pod logs and sends a plain-language explanation of the cause to your phone through Telegram.

**Detect → Heal → Explain**, built with free and open-source tools (except the AWS EC2 host).

---

## Table of Contents

- [Problem](#problem)
- [How It Works](#how-it-works)
- [Architecture](#architecture)
- [Tech Stack](#tech-stack)
- [Getting Started](#getting-started)
- [Demo](#demo)
- [Security](#security)
- [Cost](#cost)
- [Scope and Limitations](#scope-and-limitations)
- [Team](#team)

---

## Problem

Cloud applications crash. Traditional incident response relies on manual failure detection, manual log reading and slow root cause analysis. This project heals the application on its own and also explains **what happened and why**, without an engineer digging through logs.

## How It Works

1. A PHP app runs in K3s with 2 replicas. A password-protected **Crash Me** button triggers a controlled failure.
2. Kubernetes' **liveness probe** detects the failed pod and restarts it. The second replica keeps the app available.
3. **Prometheus** observes the restart (via kube-state-metrics) and fires an alert.
4. **Alertmanager** sends the alert to a Python script through a webhook.
5. The script fetches the pod logs, **removes secrets**, and sends them to an **AI API**.
6. The AI's explanation is delivered to your phone by a **Telegram bot**.
7. **GitHub Actions** builds and deploys the app on every push.

## Architecture

```mermaid
flowchart LR
    GHA[GitHub Actions<br/>build and deploy] --> APP

    subgraph K3S[AWS EC2 - K3s cluster]
        APP[PHP app<br/>2 replicas + liveness probe]
        PROM[Prometheus<br/>+ kube-state-metrics]
        GRAF[Grafana dashboards]
        ALERT[Alertmanager]
        APP -->|metrics| PROM
        PROM --> GRAF
        PROM -->|alert| ALERT
    end

    ALERT -->|webhook| PY[Python script<br/>fetch logs, remove secrets]
    PY -->|logs| AI[AI API]
    AI -->|explanation| PY
    PY -->|message| TG[Telegram bot]
    TG --> PHONE[Phone]
```

| Component | Role |
| --- | --- |
| PHP app | Web app with a password-protected "Crash Me" button |
| Docker | Packages the app as a container image |
| K3s | Lightweight Kubernetes on AWS EC2; runs pods, replicas and the liveness probe |
| Prometheus | Collects restart counts and CPU metrics, evaluates alert rules |
| Grafana | Dashboards for restarts and CPU usage |
| Alertmanager | Routes alerts to the Python script by webhook |
| Python script | Fetches logs, removes secrets, calls the AI API, sends to Telegram |
| AI API | Explains the crash in plain language |
| Telegram bot | Delivers the explanation to the phone |
| GitHub Actions | Automatic build and deployment |

## Tech Stack

| Layer | Technology |
| --- | --- |
| Application | PHP |
| Containers | Docker |
| Orchestration | K3s (Kubernetes) |
| Cloud | AWS EC2 |
| CI/CD | GitHub Actions |
| Monitoring | Prometheus, kube-state-metrics |
| Dashboards | Grafana |
| Alerting | Alertmanager |
| Automation | Python |
| AI | Groq free tier (for example Llama 3.1 8B), OpenRouter free model as fallback |
| Notifications | Telegram Bot API |

## Getting Started

### Prerequisites

- An AWS account and an EC2 instance (t3.small recommended, t3.medium if memory is tight)
- Docker and a Docker Hub account
- A Telegram bot token (from [@BotFather](https://t.me/BotFather)) and your chat ID
- An API key for the AI provider
- `kubectl` and `helm`

### 1. Clone the repository

```bash
git clone https://github.com/zuray54/Self-Healing-Cloud-application.git
cd Self-Healing-Cloud-application
```

### 2. Build and push the app image

```bash
docker build -t zuhrarehman/self-healing-app:latest .
docker push zuhrarehman/self-healing-app:latest
```

### 3. Install K3s on the EC2 instance

```bash
curl -sfL https://get.k3s.io | sh -
sudo k3s kubectl get nodes
```

### 4. Deploy the app

Apply your Kubernetes manifests (2 replicas and a liveness probe):

```bash
kubectl apply -f k8s/
```

### 5. Install monitoring

The `kube-prometheus-stack` Helm chart includes Prometheus, Grafana, Alertmanager and kube-state-metrics:

```bash
helm repo add prometheus-community https://prometheus-community.github.io/helm-charts
helm repo update
helm install monitoring prometheus-community/kube-prometheus-stack
```

Then add an alert rule for pod restarts and point Alertmanager's webhook receiver at the Python script.

### 6. Run the Python script

Store secrets as environment variables or Kubernetes Secrets, never in the code:

```bash
export AI_API_KEY="<your-ai-api-key>"
export TELEGRAM_BOT_TOKEN="<your-bot-token>"
export TELEGRAM_CHAT_ID="<your-chat-id>"
python alert_handler.py
```

### 7. Enable CI/CD

Add these secrets in your repository settings (**Settings → Secrets and variables → Actions**):

- `DOCKERHUB_USERNAME`
- `DOCKERHUB_TOKEN`

Every push to `main` then builds and deploys the app through GitHub Actions.

## Demo

1. Open the app and press **Crash Me** (enter the password).
2. The crash appears in Grafana as the restart count rises.
3. Kubernetes restarts the pod while the second replica keeps the app available.
4. Alertmanager sends the alert to the Python script.
5. The script removes secrets, calls the AI API and receives an explanation.
6. A Telegram message arrives on the phone explaining what happened and why.

## Security

- The **Crash Me** button is password-protected and meant for demos only.
- API keys and the Telegram token live in Kubernetes Secrets and GitHub Secrets, never in source code or logs.
- Logs are sanitised before they are sent to the AI API (passwords, keys and tokens are removed).
- The Telegram bot only sends messages, accepts no commands, and is restricted to the demo chat ID.
- The Python script runs on the EC2 host and its webhook port is closed in the AWS security group, so only components on the instance can reach it.

## Cost

Everything is free and open source except AWS EC2. To keep costs low:

- Use a small instance and stop it when idle.
- Set an AWS budget alert.
- Use free-tier AI models.

## Scope and Limitations

The project covers one application on a single-node K3s cluster with one alert type (pod crash or restart). Multi-node clusters, other alert types and production-grade high availability are out of scope.

## Team

**Zuhra Rehman** and **Areesha**
Department of Computer Science, Sarhad University of Science and Information Technology

## License

Add a license of your choice (for example MIT) before publishing.
