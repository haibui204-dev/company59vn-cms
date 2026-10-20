# Directives (Layer 1: SOPs)

This directory contains natural language Standard Operating Procedures (SOPs) written in Markdown.

## Guidelines
- Directives specify **what to do** (goals, inputs, script references, expected outputs, edge cases).
- Orchestration agents read these directives and invoke deterministic Python scripts in `execution/`.
- Update directives when new API constraints, timing requirements, or edge cases are discovered during execution.
