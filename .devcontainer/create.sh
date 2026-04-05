#!/bin/sh

### Ensure correct access rights
sudo chown -Rf vscode:vscode ${containerWorkspaceFolder:-.}/* ${containerWorkspaceFolder:-.}/.*
sudo chmod -Rf 755 ${containerWorkspaceFolder:-.}/* ${containerWorkspaceFolder:-.}/.*

### Configure git to use tracked hooks as fallback (githooks feature will override if available)
git config core.hooksPath .githooks
