# Execution (Layer 3: Deterministic Tools)

This directory contains deterministic Python scripts that handle API calls, data processing, database operations, and file handling.

## Guidelines
- Scripts must be deterministic, fast, testable, and well-commented.
- Credentials and environment-specific settings belong in `.env`.
- Scripts are invoked by the orchestration layer according to `directives/`.
