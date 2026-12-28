<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled Audit Domains
    |--------------------------------------------------------------------------
    |
    | Domains scoped for an audit. The agent will use the workflow skill to
    | select the relevant domains for the actual application, but this list
    | defines the default scope and the domains advertised in reports.
    |
    */

    'domains' => [
        'security',
        'performance',
        'architecture',
        'database',
        'testing',
        'conventions',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rule Discovery
    |--------------------------------------------------------------------------
    |
    | Directories (relative to the application base) that contain additional
    | rule definition files. Rules follow the same schema as the package's
    | built-in rules.
    |
    */

    'rules' => [
        // base_path('auditor/rules'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Standalone Agent Resources Target
    |--------------------------------------------------------------------------
    |
    | Where the standalone installer publishes agent-facing resources when
    | Laravel Boost is not present. When Boost is installed, resources are
    | consumed through Boost instead.
    |
    */

    'resources_target' => '.ai',

    /*
    |--------------------------------------------------------------------------
    | Default Agents
    |--------------------------------------------------------------------------
    |
    | Agents configured when `auditor:install` runs non-interactively. When
    | empty, the installer detects agents from project markers. When nothing
    | is configured or detected, no agents are wired. Accepted values are
    | built-in keys (opencode, claude_code, cursor, copilot, gemini, codex,
    | junie, zed) or any key from custom_agents.
    |
    */

    'agents' => [],

    /*
    |--------------------------------------------------------------------------
    | Custom Agents
    |--------------------------------------------------------------------------
    |
    | Additional standalone installer targets beyond the built-in Boost-aligned
    | agents. Each entry uses the same shape the installer already understands:
    | a guidelines file, a native skills directory, optional JSON or TOML MCP
    | config, and project markers used for detection. Use this for any agent
    | that is not in the built-in list.
    |
    | MCP auto-registration only writes JSON or TOML files. Leave
    | mcp_config_path empty when the agent has no project-local MCP config.
    |
    */

    'custom_agents' => [
        // 'my_agent' => [
        //     'display_name' => 'My Agent',
        //     'guidelines_path' => 'AGENTS.md',
        //     'skills_path' => '.my-agent/skills',
        //     'mcp_config_path' => '.my-agent/mcp.json',
        //     'mcp_config_key' => 'mcpServers',
        //     'detect_files' => [],
        //     'detect_paths' => ['.my-agent'],
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Context Collector Options
    |--------------------------------------------------------------------------
    |
    | Toggles for individual context collectors. These affect read-only data
    | gathering only; nothing here ever mutates the audited application.
    |
    */

    'context' => [
        /*
        | Best-effort `composer audit` call from the dependencies collector.
        | On by default so AUD-DEP-001 can use advisory data instead of an
        | empty payload that agents misread as "no vulnerabilities". The
        | collector still fails soft (no throw) when Composer, the network,
        | or a lock file is missing. The call hits the network and waits up
        | to 60 seconds per collection; set this to false to skip the
        | shell-out when context collection must stay fully offline or fast.
        */
        'composer_audit' => true,

        /*
        | Audit exact composer.lock versions instead of installed vendor
        | packages. Opt in for lockfile-only CI checkouts. The existing
        | installed-package audit remains the default for compatibility.
        */
        'composer_audit_locked' => false,

        /*
        | Limit Composer security advisories to production dependencies.
        | Disabled by default to preserve existing full dependency coverage.
        | Include development dependencies for local / general audits.
        */
        'composer_audit_no_dev' => false,
        /*
        | Opt-in production npm vulnerability scan. Requires npm and an npm
        | lockfile. Runs `npm audit --omit=dev` without installing or fixing
        | packages. Does not apply to Yarn or pnpm lockfiles.
        */
        'npm_audit' => false,

        /*
        | Best-effort `pest --list-tests` / `phpunit --list-tests` call from
        | the tests collector to report accurate test case counts. Off by
        | default so context collection does not launch the test runner; the
        | collector then falls back to counting test files.
        */
        'test_listing' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Changed Files Options
    |--------------------------------------------------------------------------
    |
    | Options for the `changed_files` collector and for the `--dirty` and
    | `--base` scopes on `auditor:report` and `auditor:ci`. Git is an optional
    | host tool: when it or the repository is unavailable the collector returns
    | `available: false` with a reason and never throws. A scoped command fails
    | instead, so a gate is never silently skipped.
    |
    | `ignore` entries are repository-relative path prefixes matched on whole
    | path segments, so `storage` also excludes `storage/framework`. `ignore`
    | and `max_files` apply to the collector and to both scope flags.
    | For generated skills, append only the directories you trust to the
    | defaults below, e.g. '.claude/skills', '.agents/skills', '.github/skills'.
    | This also filters related paths in review_scope. Keep workflows and
    | agent configuration in scope by avoiding whole agent directories.
    | `include_untracked` applies to the collector and to `--dirty` only.
    | `--base` is the committed diff since a ref and does not include
    | untracked files. A scoped command fails when the change set exceeds
    | `max_files` rather than gating on a partial list.
    |
    */

    'changed_files' => [
        'include_untracked' => true,
        'ignore' => [
            'vendor',
            'node_modules',
            'storage',
            'bootstrap/cache',
        ],
        'max_files' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Report Defaults
    |--------------------------------------------------------------------------
    |
    | Default renderer used by `auditor:report` when --format is omitted.
    |
    */

    'report' => [
        'format' => 'markdown',
    ],

];
