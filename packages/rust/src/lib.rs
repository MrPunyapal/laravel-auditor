//! Native portable structural observation support.
#![forbid(unsafe_code)]

mod portable;
mod strict_json;

pub use portable::{Comparison, Error, Observation, Section};
