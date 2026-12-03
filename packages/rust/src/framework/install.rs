use std::io::{self, Read, Write};
use std::path::{Path, PathBuf};

use cap_std::ambient_authority;
use cap_std::fs::{Dir, OpenOptions};
use laravel::console::{Console, clap};
use serde_json::json;

const SKILLS: &[(&str, &str)] = &[
    (
        "laravel-rust-audit",
        include_str!("../../resources/skills/laravel-rust-audit/SKILL.md"),
    ),
    (
        "laravel-rust-audit-database",
        include_str!("../../resources/skills/laravel-rust-audit-database/SKILL.md"),
    ),
    (
        "laravel-rust-audit-dependencies",
        include_str!("../../resources/skills/laravel-rust-audit-dependencies/SKILL.md"),
    ),
];

#[derive(Clone, Copy, clap::ValueEnum)]
enum Agent {
    Codex,
    #[value(alias = "claude-code", alias = "claude_code")]
    Claude,
}

/// Install native Rust auditing skills in an existing project.
#[derive(clap::Parser)]
#[command(name = "auditor:install")]
pub(super) struct Install {
    #[arg(long, value_enum)]
    agent: Agent,
    #[arg(long, default_value = ".")]
    root: PathBuf,
    #[arg(long)]
    dry_run: bool,
}

#[laravel::console::command]
impl Install {
    async fn handle(self, console: &mut Console) -> laravel::Result<u8> {
        match install(&self.root, self.agent, self.dry_run) {
            Ok(changes) => {
                console.line(json!({"dry_run": self.dry_run, "skills": changes}).to_string());
                Ok(0)
            }
            Err(error) => {
                console.error(if error.kind() == io::ErrorKind::AlreadyExists {
                    "an existing skill differs or is not a regular file; installation stopped"
                } else {
                    "could not install skills within the selected project"
                });
                Ok(1)
            }
        }
    }
}

fn install(root: &Path, agent: Agent, dry_run: bool) -> io::Result<Vec<serde_json::Value>> {
    let project = Dir::open_ambient_dir(root, ambient_authority())?;
    let prefix = match agent {
        Agent::Codex => ".agents",
        Agent::Claude => ".claude",
    };
    let mut changes = Vec::new();
    let mut missing = Vec::new();
    for (name, contents) in SKILLS {
        let path = format!("{prefix}/skills/{name}/SKILL.md");
        let mut parents = PathBuf::new();
        for component in [prefix, "skills", name] {
            parents.push(component);
            match project.symlink_metadata(&parents) {
                Ok(meta) if meta.is_dir() => {}
                Ok(_) => return Err(conflict()),
                Err(error) if error.kind() == io::ErrorKind::NotFound => break,
                Err(error) => return Err(error),
            }
        }
        let action = match project.symlink_metadata(&path) {
            Ok(meta) if meta.is_file() => {
                let mut existing = Vec::new();
                project
                    .open(&path)?
                    .take(contents.len() as u64 + 1)
                    .read_to_end(&mut existing)?;
                if existing != contents.as_bytes() {
                    return Err(conflict());
                }
                "unchanged"
            }
            Ok(_) => return Err(conflict()),
            Err(error) if error.kind() == io::ErrorKind::NotFound => {
                missing.push((path, *contents));
                if dry_run {
                    "would_install"
                } else {
                    "installed"
                }
            }
            Err(error) => return Err(error),
        };
        changes.push(json!({"name": name, "status": action}));
    }
    if !dry_run {
        for (path, contents) in missing {
            let relative = Path::new(&path);
            project.create_dir_all(relative.parent().ok_or_else(conflict)?)?;
            let mut file =
                project.open_with(relative, OpenOptions::new().write(true).create_new(true))?;
            if let Err(error) = file.write_all(contents.as_bytes()) {
                drop(file);
                let _ = project.remove_file(relative);
                return Err(error);
            }
        }
    }
    Ok(changes)
}

fn conflict() -> io::Error {
    io::ErrorKind::AlreadyExists.into()
}
