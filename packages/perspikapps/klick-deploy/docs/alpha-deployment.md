# Alpha Deployment for Pull Requests

## Overview

The alpha deployment environment allows automatic deployment and testing of pull requests before they are merged. Each PR deployment gets a fresh database state, making it ideal for testing changes in isolation.

## How It Works

### Trigger

The alpha deployment is automatically triggered when:
- A pull request is opened
- New commits are pushed to a pull request (synchronized)
- A pull request is reopened

### Environment Detection

The deployment system detects pull requests via GitHub Actions `github.event_name`:
- `pull_request` events trigger alpha deployment
- `pull_request_target` events also trigger alpha deployment

### Database Refresh

For alpha environments only, the database is completely refreshed on each deployment:

```bash
php artisan migrate:fresh --seed --force
```

This ensures:
- Clean database state for testing
- Fresh seeded data for each deployment
- No data conflicts between deployments

## Configuration

### Host Configuration

Add alpha hosts to your `deploy.yml`:

```yaml
hosts:
  myapp-alpha.example.com:
    hostname: server.example.com
    labels:
      env: alpha           # Critical: identifies this as alpha environment
      runner: self-hosted  # or ubuntu-latest
      db: mysql
    deploy_path: /path/to/alpha_deployment
    remote_user: username
    modules: Module1 Module2
```

### Secrets Required

Ensure these secrets are configured in your repository:

- `SSH_PRIVATE_KEY`: SSH key for deployment access
- `KNOWN_HOSTS`: SSH known hosts for secure connection
- `DEFAULT_USER_MAIL`: Email for default user in database seeding
- `DEFAULT_USER_NAME`: Name for default user in database seeding

## Benefits

1. **Automatic Testing**: Every PR gets deployed for manual/automated testing
2. **Isolated Testing**: Fresh database prevents conflicts with other deployments
3. **Early Detection**: Issues can be found before merging to main branches
4. **Reviewer Convenience**: Reviewers can test changes on a live environment
5. **CI/CD Integration**: Acts as a quality gate before merge
