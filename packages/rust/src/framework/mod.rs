//! Integration with the official Laravel Rust 0.1.5 application.
mod commands;
mod routes;

use laravel::container::Registrar;
use laravel::foundation::ServiceProvider;

pub use routes::capture_route_context;

/// Explicit, development-only registration. No HTTP routes or boot hooks.
#[derive(Debug, Default)]
pub struct AuditorServiceProvider;

impl ServiceProvider for AuditorServiceProvider {
    fn register(&self, app: &mut Registrar) {
        app.commands().add::<commands::Context>();
        app.commands().add::<commands::Compare>();
    }
}
