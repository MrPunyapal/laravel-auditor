//! Native portable structural observation support.
#![forbid(unsafe_code)]

pub mod findings;
mod portable;
mod strict_json;

pub use portable::{Comparison, Error, Observation, Section};

/// Parse portable JSON tokens without validating a particular document schema.
pub use strict_json::parse as parse_portable_json;

#[cfg(feature = "framework")]
mod framework;

#[cfg(feature = "framework")]
pub use framework::{AuditorServiceProvider, capture_route_context};
