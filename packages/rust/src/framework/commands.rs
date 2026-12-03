use std::collections::BTreeMap;
use std::path::{Path, PathBuf};

use laravel::Application;
use laravel::console::{Console, clap};

use crate::{Observation, Section, capture_route_context};

/// Capture the currently supported route context as a portable observation.
#[derive(clap::Parser)]
#[command(name = "auditor:context", visible_alias = "auditor:snapshot")]
pub(super) struct Context;

#[laravel::console::command]
impl Context {
    async fn handle(self, app: &Application, console: &mut Console) -> laravel::Result<u8> {
        match capture_route_context(app).and_then(|observation| observation.to_json()) {
            Ok(json) => {
                console.line(json);
                Ok(0)
            }
            Err(error) => {
                console.error(error.to_string());
                Ok(1)
            }
        }
    }
}

/// Compare two saved portable observations without collecting new evidence.
#[derive(clap::Parser)]
#[command(name = "auditor:compare")]
pub(super) struct Compare {
    /// Path to the earlier observation.
    before: PathBuf,
    /// Path to the later observation.
    after: PathBuf,
    /// Compare one section, rather than returning a map of all six sections.
    #[arg(long, value_parser = ["routes", "route_order", "schema", "dependencies", "authorization", "migrations"])]
    section: Option<String>,
}

#[laravel::console::command]
impl Compare {
    async fn handle(self, console: &mut Console) -> laravel::Result<u8> {
        match compare_files(&self.before, &self.after, self.section.as_deref()) {
            Ok(json) => {
                console.line(json);
                Ok(0)
            }
            Err(message) => {
                console.error(message);
                Ok(1)
            }
        }
    }
}

fn read_observation(path: &Path, label: &str) -> Result<Observation, String> {
    let input = std::fs::read_to_string(path)
        .map_err(|_| format!("could not read the {label} observation as UTF-8 JSON"))?;
    Observation::from_json(&input).map_err(|error| format!("invalid {label} observation: {error}"))
}

fn compare_files(before: &Path, after: &Path, section: Option<&str>) -> Result<String, String> {
    let before = read_observation(before, "before")?;
    let after = read_observation(after, "after")?;
    if let Some(name) = section {
        let section = Section::ALL
            .into_iter()
            .find(|section| section.as_str() == name)
            .ok_or_else(|| "unknown comparison section".to_owned())?;
        let result = before
            .compare(&after, section)
            .map_err(|error| error.to_string())?;
        return serde_json::to_string(&result)
            .map_err(|_| "could not encode comparison".to_owned());
    }
    let results = Section::ALL
        .into_iter()
        .map(|section| {
            before
                .compare(&after, section)
                .map(|result| (section.as_str(), result))
        })
        .collect::<Result<BTreeMap<_, _>, _>>()
        .map_err(|error| error.to_string())?;
    serde_json::to_string(&results).map_err(|_| "could not encode comparison".to_owned())
}
